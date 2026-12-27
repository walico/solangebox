<?php

declare(strict_types=1);

function sqlite_columns(PDO $pdo, string $table): array
{
    $cols = [];
    foreach ($pdo->query('PRAGMA table_info(' . $table . ')')->fetchAll() as $row) {
        $cols[(string) $row['name']] = true;
    }
    return $cols;
}

function sqlite_add_column(PDO $pdo, string $table, string $column, string $definition): void
{
    $cols = sqlite_columns($pdo, $table);
    if (!isset($cols[$column])) {
        $pdo->exec('ALTER TABLE ' . $table . ' ADD COLUMN ' . $column . ' ' . $definition);
    }
}

function sqlite_has_table(PDO $pdo, string $table): bool
{
    $stmt = $pdo->prepare("SELECT name FROM sqlite_master WHERE type = 'table' AND name = :name");
    $stmt->execute(['name' => $table]);
    return (bool) $stmt->fetchColumn();
}

function migrate_central(PDO $pdo): void
{
    $version = (int) $pdo->query('PRAGMA user_version')->fetchColumn();
    if ($version < 1) {
        sqlite_add_column($pdo, 'plans', 'price_monthly', 'INTEGER NOT NULL DEFAULT 0');
        sqlite_add_column($pdo, 'plans', 'max_users', 'INTEGER NOT NULL DEFAULT 1');
        sqlite_add_column($pdo, 'plans', 'max_products', 'INTEGER NOT NULL DEFAULT -1');
        sqlite_add_column($pdo, 'plans', 'features_json', 'TEXT');
        sqlite_add_column($pdo, 'plans', 'is_active', 'INTEGER NOT NULL DEFAULT 1');

        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS superadmin_users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                username TEXT NOT NULL UNIQUE,
                full_name TEXT,
                email TEXT,
                password_hash TEXT NOT NULL,
                created_at TEXT NOT NULL DEFAULT (datetime(\'now\'))
            )'
        );

        $pdo->exec('PRAGMA user_version = 1');
    }

    if ($version < 2) {
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS login_handoffs (
                token_hash TEXT PRIMARY KEY,
                shop_id INTEGER NOT NULL,
                admin_user_id INTEGER NOT NULL,
                expires_at TEXT NOT NULL,
                used_at TEXT,
                created_at TEXT NOT NULL DEFAULT (datetime(\'now\')),
                FOREIGN KEY (shop_id) REFERENCES shops(id) ON DELETE CASCADE
            )'
        );
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_login_handoffs_expires ON login_handoffs(expires_at)');
        $pdo->exec('PRAGMA user_version = 2');
    }

    if ($version < 3) {
        sqlite_add_column($pdo, 'shops', 'billing_status', "TEXT NOT NULL DEFAULT 'trial'");
        sqlite_add_column($pdo, 'shops', 'trial_ends_at', 'TEXT');
        sqlite_add_column($pdo, 'shops', 'current_period_end', 'TEXT');

        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS subscriptions (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                shop_id INTEGER NOT NULL UNIQUE,
                plan_id INTEGER,
                status TEXT NOT NULL DEFAULT \'trialing\',
                trial_ends_at TEXT,
                current_period_start TEXT,
                current_period_end TEXT,
                created_at TEXT NOT NULL DEFAULT (datetime(\'now\')),
                updated_at TEXT NOT NULL DEFAULT (datetime(\'now\')),
                FOREIGN KEY (shop_id) REFERENCES shops(id) ON DELETE CASCADE,
                FOREIGN KEY (plan_id) REFERENCES plans(id)
            )'
        );
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS invoices (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                shop_id INTEGER NOT NULL,
                subscription_id INTEGER,
                number TEXT NOT NULL UNIQUE,
                amount INTEGER NOT NULL DEFAULT 0,
                currency TEXT NOT NULL DEFAULT \'MWK\',
                status TEXT NOT NULL DEFAULT \'open\',
                period_start TEXT,
                period_end TEXT,
                due_at TEXT,
                paid_at TEXT,
                payment_token TEXT NOT NULL UNIQUE,
                created_at TEXT NOT NULL DEFAULT (datetime(\'now\')),
                FOREIGN KEY (shop_id) REFERENCES shops(id) ON DELETE CASCADE,
                FOREIGN KEY (subscription_id) REFERENCES subscriptions(id) ON DELETE SET NULL
            )'
        );
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_invoices_shop ON invoices(shop_id, status)');
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS invoice_payments (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                invoice_id INTEGER NOT NULL,
                provider TEXT NOT NULL,
                reference TEXT,
                amount INTEGER NOT NULL DEFAULT 0,
                status TEXT NOT NULL,
                created_at TEXT NOT NULL DEFAULT (datetime(\'now\')),
                FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE
            )'
        );
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS login_attempts (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                ip TEXT NOT NULL,
                username TEXT NOT NULL,
                scope TEXT NOT NULL,
                success INTEGER NOT NULL DEFAULT 0,
                attempted_at TEXT NOT NULL DEFAULT (datetime(\'now\'))
            )'
        );
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_login_attempts_lookup ON login_attempts(ip, scope, attempted_at)');
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS audit_logs (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                actor_type TEXT NOT NULL,
                actor_id INTEGER,
                action TEXT NOT NULL,
                target_type TEXT,
                target_id INTEGER,
                detail TEXT,
                ip TEXT,
                created_at TEXT NOT NULL DEFAULT (datetime(\'now\'))
            )'
        );
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS password_resets (
                token_hash TEXT PRIMARY KEY,
                account_type TEXT NOT NULL,
                account_id INTEGER NOT NULL,
                shop_id INTEGER,
                expires_at TEXT NOT NULL,
                used_at TEXT,
                created_at TEXT NOT NULL DEFAULT (datetime(\'now\'))
            )'
        );

        $periodEnd = date('Y-m-d H:i:s', strtotime('+30 days'));
        $shops = $pdo->query('SELECT id, plan_id FROM shops')->fetchAll();
        $insertSub = $pdo->prepare(
            'INSERT OR IGNORE INTO subscriptions (shop_id, plan_id, status, current_period_start, current_period_end)
             VALUES (:shop_id, :plan_id, :status, datetime(\'now\'), :period_end)'
        );
        $updateShop = $pdo->prepare(
            'UPDATE shops SET billing_status = :status, current_period_end = :period_end WHERE id = :id'
        );
        foreach ($shops as $shop) {
            $insertSub->execute([
                'shop_id' => (int) $shop['id'],
                'plan_id' => $shop['plan_id'] !== null ? (int) $shop['plan_id'] : null,
                'status' => 'active',
                'period_end' => $periodEnd,
            ]);
            $updateShop->execute([
                'status' => 'active',
                'period_end' => $periodEnd,
                'id' => (int) $shop['id'],
            ]);
        }

        $pdo->exec('PRAGMA user_version = 3');
    }

    if ($version < 4) {
        sqlite_add_column($pdo, 'superadmin_users', 'role', "TEXT NOT NULL DEFAULT 'owner'");
        sqlite_add_column($pdo, 'superadmin_users', 'is_active', 'INTEGER NOT NULL DEFAULT 1');
        sqlite_add_column($pdo, 'shop_domains', 'is_custom', 'INTEGER NOT NULL DEFAULT 0');
        sqlite_add_column($pdo, 'shop_domains', 'verified', 'INTEGER NOT NULL DEFAULT 1');
        sqlite_add_column($pdo, 'shop_domains', 'verify_token', 'TEXT');
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS platform_settings (
                key TEXT PRIMARY KEY,
                value TEXT NOT NULL
            )'
        );
        $pdo->prepare(
            'INSERT OR IGNORE INTO platform_settings (key, value) VALUES (:key, :value)'
        )->execute(['key' => 'shop_target', 'value' => '20']);
        $pdo->exec("UPDATE superadmin_users SET role = 'owner' WHERE role IS NULL OR role = ''");
        $pdo->exec('UPDATE superadmin_users SET is_active = 1 WHERE is_active IS NULL');

        $shops = $pdo->query('SELECT id FROM shops')->fetchAll();
        $addon = $pdo->prepare(
            'INSERT OR IGNORE INTO shop_addons (shop_id, addon, enabled) VALUES (:shop_id, :addon, 1)'
        );
        foreach ($shops as $shop) {
            $addon->execute(['shop_id' => (int) $shop['id'], 'addon' => 'blog']);
            $addon->execute(['shop_id' => (int) $shop['id'], 'addon' => 'whatsapp']);
        }

        $pdo->exec('PRAGMA user_version = 4');
    }

    if ($version < 5) {
        sqlite_add_column($pdo, 'shops', 'feature_overrides_json', 'TEXT');
        sqlite_add_column($pdo, 'invoices', 'type', "TEXT NOT NULL DEFAULT 'period'");
        sqlite_add_column($pdo, 'invoices', 'pending_plan_id', 'INTEGER');
        sqlite_add_column($pdo, 'subscriptions', 'scheduled_plan_id', 'INTEGER');

        $plans = $pdo->query('SELECT id, slug, features_json FROM plans')->fetchAll();
        $update = $pdo->prepare('UPDATE plans SET features_json = :json WHERE id = :id');
        foreach ($plans as $plan) {
            $raw = (string) ($plan['features_json'] ?? '');
            $decoded = $raw !== '' ? json_decode($raw, true) : null;
            $bullets = [];
            if (is_array($decoded) && array_is_list($decoded)) {
                foreach ($decoded as $item) {
                    $item = trim((string) $item);
                    if ($item !== '') {
                        $bullets[] = $item;
                    }
                }
            } elseif (is_array($decoded) && isset($decoded['bullets']) && is_array($decoded['bullets'])) {
                $bullets = $decoded['bullets'];
            }
            $modules = Feature::defaultsForSlug((string) $plan['slug']);
            if (is_array($decoded) && isset($decoded['modules']) && is_array($decoded['modules'])) {
                $modules = Feature::normalize($decoded['modules']);
            }
            $update->execute([
                'json' => json_encode(['modules' => $modules, 'bullets' => $bullets], JSON_UNESCAPED_UNICODE),
                'id' => (int) $plan['id'],
            ]);
        }

        $pdo->exec('PRAGMA user_version = 5');
    }

    seed_central_defaults($pdo);
}

function seed_central_defaults(PDO $pdo): void
{
    $plans = [
        ['slug' => 'starter', 'name' => 'Starter', 'price_monthly' => 15000, 'max_users' => 2, 'max_products' => 50],
        ['slug' => 'growth', 'name' => 'Growth', 'price_monthly' => 35000, 'max_users' => 5, 'max_products' => 500],
        ['slug' => 'enterprise', 'name' => 'Enterprise', 'price_monthly' => 75000, 'max_users' => 25, 'max_products' => -1],
    ];

    $find = $pdo->prepare('SELECT id FROM plans WHERE slug = :slug LIMIT 1');
    $insert = $pdo->prepare(
        'INSERT INTO plans (slug, name, price_monthly, max_users, max_products, features_json, is_active)
         VALUES (:slug, :name, :price_monthly, :max_users, :max_products, :features_json, 1)'
    );
    $update = $pdo->prepare(
        'UPDATE plans
         SET name = :name, price_monthly = :price_monthly, max_users = :max_users, max_products = :max_products
         WHERE slug = :slug AND (price_monthly = 0 AND max_users = 1)'
    );

    foreach ($plans as $plan) {
        $find->execute(['slug' => $plan['slug']]);
        if ($find->fetchColumn()) {
            $update->execute($plan);
            continue;
        }
        $insert->execute($plan + [
            'features_json' => json_encode([
                'modules' => Feature::defaultsForSlug($plan['slug']),
                'bullets' => [],
            ], JSON_UNESCAPED_UNICODE),
        ]);
    }

    $standardId = $pdo->query("SELECT id FROM plans WHERE slug = 'standard' LIMIT 1")->fetchColumn();
    $growthId = $pdo->query("SELECT id FROM plans WHERE slug = 'growth' LIMIT 1")->fetchColumn();
    if ($standardId && $growthId) {
        $pdo->prepare('UPDATE shops SET plan_id = :growth WHERE plan_id = :standard')
            ->execute(['growth' => (int) $growthId, 'standard' => (int) $standardId]);
        $pdo->prepare(
            "UPDATE plans SET is_active = 0, name = 'Standard (legacy)' WHERE slug = 'standard'"
        )->execute();
    }

    $hasSuper = (int) $pdo->query('SELECT COUNT(*) FROM superadmin_users')->fetchColumn();
    if ($hasSuper < 1) {
        $password = bin2hex(random_bytes(8));
        $pdo->prepare(
            'INSERT INTO superadmin_users (username, full_name, email, password_hash)
             VALUES (:u, :n, :e, :p)'
        )->execute([
            'u' => 'superadmin',
            'n' => 'Platform Owner',
            'e' => 'owner@shoppane.local',
            'p' => password_hash($password, PASSWORD_DEFAULT),
        ]);
        $dir = ROOT_PATH . '/storage';
        if (is_dir($dir)) {
            @file_put_contents(
                $dir . '/setup-password.txt',
                "Superadmin username: superadmin\nOne-time password: {$password}\nChange this password after the first sign-in, then delete this file.\n"
            );
            @chmod($dir . '/setup-password.txt', 0600);
        }
    }
}

function migrate_database(PDO $pdo): void
{
    $version = (int) $pdo->query('PRAGMA user_version')->fetchColumn();
    if ($version < 1) {
        migrate_database_v1($pdo);
        $version = 1;
    }
    if ($version < 2) {
        migrate_database_v2($pdo);
        $version = 2;
    }
    if ($version < 3) {
        migrate_database_v3($pdo);
        $version = 3;
    }
    if ($version < 4) {
        migrate_database_v4($pdo);
    }
    if ($version < 5) {
        sqlite_add_column($pdo, 'devices', 'device_type', 'TEXT');
        sqlite_add_column($pdo, 'devices', 'pairing_code', 'TEXT');
        sqlite_add_column($pdo, 'devices', 'pairing_expires_at', 'TEXT');
        $pdo->exec('PRAGMA user_version = 5');
    }
    if ($version < 6) {
        sqlite_add_column($pdo, 'cash_movements', 'category_id', 'INTEGER REFERENCES expense_categories(id) ON DELETE SET NULL');
        sqlite_add_column($pdo, 'cash_movements', 'expense_id', 'INTEGER REFERENCES expenses(id) ON DELETE SET NULL');
        $legacy = $pdo->query("SELECT * FROM cash_movements WHERE direction = 'out' AND expense_id IS NULL ORDER BY id")->fetchAll();
        foreach ($legacy as $movement) {
            $find = $pdo->prepare(
                "SELECT e.id, e.category_id FROM expenses e
                 WHERE e.method = 'cash' AND e.amount = :amount AND COALESCE(e.note, '') = :note
                   AND ABS(strftime('%s', e.created_at) - strftime('%s', :created)) <= 5
                   AND e.id NOT IN (SELECT expense_id FROM cash_movements WHERE expense_id IS NOT NULL)
                 ORDER BY e.id LIMIT 1"
            );
            $find->execute([
                'amount' => $movement['amount'],
                'note' => $movement['note'] ?: 'Pay out',
                'created' => $movement['created_at'],
            ]);
            $expense = $find->fetch();
            if ($expense) {
                $pdo->prepare('UPDATE cash_movements SET expense_id = :expense, category_id = :category WHERE id = :id')
                    ->execute(['expense' => $expense['id'], 'category' => $expense['category_id'], 'id' => $movement['id']]);
            }
        }
        $pdo->exec('PRAGMA user_version = 6');
    }
    if ($version < 7) {
        migrate_database_v7($pdo);
    }
    if ($version < 8) {
        migrate_database_v8($pdo);
    }
    if ($version < 9) {
        $pdo->exec('BEGIN IMMEDIATE');
        try {
            if ((int) $pdo->query('PRAGMA user_version')->fetchColumn() < 9) {
                sqlite_add_column($pdo, 'admin_users', 'pin_failed_attempts', 'INTEGER NOT NULL DEFAULT 0');
                sqlite_add_column($pdo, 'admin_users', 'pin_locked', 'INTEGER NOT NULL DEFAULT 0');
                sqlite_add_column($pdo, 'admin_users', 'pin_session_version', 'INTEGER NOT NULL DEFAULT 0');
                sqlite_add_column($pdo, 'admin_users', 'pin_legacy', 'INTEGER NOT NULL DEFAULT 0');
                $pdo->exec("UPDATE admin_users SET pin_legacy = 1 WHERE pin_hash IS NOT NULL AND pin_hash <> ''");
                $pdo->exec('PRAGMA user_version = 9');
            }
            $pdo->exec('COMMIT');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->exec('ROLLBACK');
            }
            throw $e;
        }
    }
}

function migrate_database_v8(PDO $pdo): void
{
    $pdo->exec('BEGIN IMMEDIATE');
    try {
        if ((int) $pdo->query('PRAGMA user_version')->fetchColumn() >= 8) {
            $pdo->exec('COMMIT');
            return;
        }
        sqlite_add_column($pdo, 'admin_users', 'phone', 'TEXT');
        sqlite_add_column($pdo, 'admin_users', 'job_title', 'TEXT');
        sqlite_add_column($pdo, 'admin_users', 'start_date', 'TEXT');
        sqlite_add_column($pdo, 'admin_users', 'salary', 'INTEGER NOT NULL DEFAULT 0');
        sqlite_add_column($pdo, 'admin_users', 'pay_method', "TEXT NOT NULL DEFAULT 'cash' CHECK (pay_method IN ('cash', 'mobile', 'bank', 'card'))");
        sqlite_add_column($pdo, 'admin_users', 'login_enabled', 'INTEGER NOT NULL DEFAULT 1 CHECK (login_enabled IN (0, 1))');

        if (sqlite_has_table($pdo, 'payroll_employees')) {
            $pdo->exec('CREATE TEMP TABLE payroll_employee_map (old_id INTEGER PRIMARY KEY, user_id INTEGER NOT NULL)');
            $find = $pdo->prepare('SELECT * FROM admin_users WHERE id = :id');
            $nameTaken = $pdo->prepare('SELECT 1 FROM admin_users WHERE LOWER(username) = LOWER(:u)');
            $update = $pdo->prepare(
                'UPDATE admin_users SET full_name = :name, email = :email, phone = :phone, job_title = :title,
                    start_date = :start, salary = :salary, pay_method = :method WHERE id = :id'
            );
            $insert = $pdo->prepare(
                'INSERT INTO admin_users
                    (username, password_hash, full_name, email, role, permissions_json, is_active, created_at,
                     phone, job_title, start_date, salary, pay_method, login_enabled)
                 VALUES (:username, :password, :name, :email, :role, :permissions, :active, :created,
                     :phone, :title, :start, :salary, :method, 0)'
            );
            $map = $pdo->prepare('INSERT INTO payroll_employee_map (old_id, user_id) VALUES (:old, :user)');
            foreach ($pdo->query('SELECT * FROM payroll_employees ORDER BY id')->fetchAll() as $employee) {
                $user = false;
                if (!empty($employee['admin_user_id'])) {
                    $find->execute(['id' => (int) $employee['admin_user_id']]);
                    $user = $find->fetch();
                    $find->closeCursor();
                }
                if ($user) {
                    $userId = (int) $user['id'];
                    $update->execute([
                        'name' => $employee['full_name'],
                        'email' => ($employee['email'] ?? '') !== '' && $employee['email'] !== null ? $employee['email'] : $user['email'],
                        'phone' => $employee['phone'],
                        'title' => $employee['job_title'],
                        'start' => $employee['start_date'],
                        'salary' => (int) $employee['salary'],
                        'method' => $employee['pay_method'],
                        'id' => $userId,
                    ]);
                } else {
                    do {
                        $username = 'employee-' . bin2hex(random_bytes(8));
                        $nameTaken->execute(['u' => $username]);
                        $taken = $nameTaken->fetchColumn();
                        $nameTaken->closeCursor();
                    } while ($taken);
                    $insert->execute([
                        'username' => $username,
                        'password' => '!' . bin2hex(random_bytes(32)),
                        'name' => $employee['full_name'],
                        'email' => $employee['email'],
                        'role' => 'custom',
                        'permissions' => '[]',
                        'active' => (int) $employee['is_active'],
                        'created' => $employee['created_at'],
                        'phone' => $employee['phone'],
                        'title' => $employee['job_title'],
                        'start' => $employee['start_date'],
                        'salary' => (int) $employee['salary'],
                        'method' => $employee['pay_method'],
                    ]);
                    $userId = (int) $pdo->lastInsertId();
                }
                $map->execute(['old' => (int) $employee['id'], 'user' => $userId]);
            }

            $sequences = [];
            foreach ($pdo->query("SELECT name, seq FROM sqlite_sequence WHERE name IN ('payroll_components', 'payroll_items')")->fetchAll() as $seq) {
                $sequences[$seq['name']] = (int) $seq['seq'];
            }

            $pdo->exec(
                "CREATE TABLE payroll_components_v8 (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    name TEXT NOT NULL,
                    kind TEXT NOT NULL CHECK (kind IN ('allowance', 'deduction')),
                    calc TEXT NOT NULL DEFAULT 'fixed' CHECK (calc IN ('fixed', 'percent')),
                    amount INTEGER NOT NULL DEFAULT 0,
                    employee_id INTEGER,
                    is_active INTEGER NOT NULL DEFAULT 1 CHECK (is_active IN (0, 1)),
                    created_at TEXT NOT NULL DEFAULT (datetime('now')),
                    FOREIGN KEY (employee_id) REFERENCES admin_users(id) ON DELETE CASCADE
                )"
            );
            $pdo->exec(
                'INSERT INTO payroll_components_v8 (id, name, kind, calc, amount, employee_id, is_active, created_at)
                 SELECT c.id, c.name, c.kind, c.calc, c.amount, m.user_id, c.is_active, c.created_at
                 FROM payroll_components c
                 LEFT JOIN payroll_employee_map m ON m.old_id = c.employee_id
                 WHERE c.employee_id IS NULL OR m.user_id IS NOT NULL'
            );
            $pdo->exec(
                'CREATE TABLE payroll_items_v8 (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    run_id INTEGER NOT NULL,
                    employee_id INTEGER,
                    employee_name TEXT NOT NULL,
                    job_title TEXT,
                    salary INTEGER NOT NULL DEFAULT 0,
                    allowances_json TEXT NOT NULL DEFAULT \'[]\',
                    deductions_json TEXT NOT NULL DEFAULT \'[]\',
                    bonus INTEGER NOT NULL DEFAULT 0,
                    extra_deduction INTEGER NOT NULL DEFAULT 0,
                    gross INTEGER NOT NULL DEFAULT 0,
                    deduction_total INTEGER NOT NULL DEFAULT 0,
                    net INTEGER NOT NULL DEFAULT 0,
                    paid_at TEXT,
                    pay_method TEXT,
                    pay_reference TEXT,
                    FOREIGN KEY (run_id) REFERENCES payroll_runs(id) ON DELETE CASCADE,
                    FOREIGN KEY (employee_id) REFERENCES admin_users(id) ON DELETE SET NULL,
                    UNIQUE (run_id, employee_id)
                )'
            );
            $cols = 'id, run_id, employee_id, employee_name, job_title, salary, allowances_json, deductions_json, bonus, extra_deduction, gross, deduction_total, net, paid_at, pay_method, pay_reference';
            $selected = 'i.id, i.run_id, m.user_id, i.employee_name, i.job_title, i.salary, i.allowances_json, i.deductions_json, i.bonus, i.extra_deduction, i.gross, i.deduction_total, i.net, i.paid_at, i.pay_method, i.pay_reference';
            $pdo->exec("INSERT INTO payroll_items_v8 ($cols) SELECT $selected FROM payroll_items i LEFT JOIN payroll_employee_map m ON m.old_id = i.employee_id");

            $pdo->exec('DROP TABLE payroll_components');
            $pdo->exec('DROP TABLE payroll_items');
            $pdo->exec('DROP TABLE payroll_employees');
            $pdo->exec('ALTER TABLE payroll_components_v8 RENAME TO payroll_components');
            $pdo->exec('ALTER TABLE payroll_items_v8 RENAME TO payroll_items');
            foreach ($sequences as $table => $seq) {
                $stmt = $pdo->prepare('SELECT seq FROM sqlite_sequence WHERE name = ?');
                $stmt->execute([$table]);
                $current = $stmt->fetchColumn();
                $stmt->closeCursor();
                if ($current === false) {
                    $pdo->prepare('INSERT INTO sqlite_sequence (name, seq) VALUES (?, ?)')->execute([$table, $seq]);
                } elseif ((int) $current < $seq) {
                    $pdo->prepare('UPDATE sqlite_sequence SET seq = ? WHERE name = ?')->execute([$seq, $table]);
                }
            }
            $pdo->exec('CREATE INDEX IF NOT EXISTS idx_payroll_components_employee ON payroll_components(employee_id)');
            $pdo->exec('CREATE INDEX IF NOT EXISTS idx_payroll_items_run ON payroll_items(run_id)');
            $pdo->exec('DROP TABLE payroll_employee_map');
        }

        $pdo->exec("UPDATE admin_users SET start_date = COALESCE(date(created_at), date('now')) WHERE start_date IS NULL OR start_date = ''");
        foreach (['payroll_components', 'payroll_items'] as $table) {
            if ($pdo->query('PRAGMA foreign_key_check(' . $table . ')')->fetch()) {
                throw new RuntimeException('Could not migrate payroll records to staff accounts.');
            }
        }
        $pdo->exec('PRAGMA user_version = 8');
        $pdo->exec('COMMIT');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->exec('ROLLBACK');
        }
        throw $e;
    }
}

function migrate_database_v7(PDO $pdo): void
{
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS payroll_employees (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            admin_user_id INTEGER UNIQUE,
            full_name TEXT NOT NULL,
            email TEXT,
            phone TEXT,
            job_title TEXT,
            start_date TEXT NOT NULL,
            salary INTEGER NOT NULL DEFAULT 0,
            pay_method TEXT NOT NULL DEFAULT \'cash\' CHECK (pay_method IN (\'cash\', \'mobile\', \'bank\', \'card\')),
            is_active INTEGER NOT NULL DEFAULT 1 CHECK (is_active IN (0, 1)),
            created_at TEXT NOT NULL DEFAULT (datetime(\'now\')),
            updated_at TEXT NOT NULL DEFAULT (datetime(\'now\')),
            FOREIGN KEY (admin_user_id) REFERENCES admin_users(id) ON DELETE SET NULL
        )'
    );
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS payroll_components (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            kind TEXT NOT NULL CHECK (kind IN (\'allowance\', \'deduction\')),
            calc TEXT NOT NULL DEFAULT \'fixed\' CHECK (calc IN (\'fixed\', \'percent\')),
            amount INTEGER NOT NULL DEFAULT 0,
            employee_id INTEGER,
            is_active INTEGER NOT NULL DEFAULT 1 CHECK (is_active IN (0, 1)),
            created_at TEXT NOT NULL DEFAULT (datetime(\'now\')),
            FOREIGN KEY (employee_id) REFERENCES payroll_employees(id) ON DELETE CASCADE
        )'
    );
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS payroll_runs (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            period TEXT NOT NULL UNIQUE,
            status TEXT NOT NULL DEFAULT \'draft\' CHECK (status IN (\'draft\', \'finalized\', \'paid\')),
            gross INTEGER NOT NULL DEFAULT 0,
            deductions INTEGER NOT NULL DEFAULT 0,
            net INTEGER NOT NULL DEFAULT 0,
            created_by INTEGER,
            finalized_at TEXT,
            paid_at TEXT,
            created_at TEXT NOT NULL DEFAULT (datetime(\'now\'))
        )'
    );
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS payroll_items (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            run_id INTEGER NOT NULL,
            employee_id INTEGER,
            employee_name TEXT NOT NULL,
            job_title TEXT,
            salary INTEGER NOT NULL DEFAULT 0,
            allowances_json TEXT NOT NULL DEFAULT \'[]\',
            deductions_json TEXT NOT NULL DEFAULT \'[]\',
            bonus INTEGER NOT NULL DEFAULT 0,
            extra_deduction INTEGER NOT NULL DEFAULT 0,
            gross INTEGER NOT NULL DEFAULT 0,
            deduction_total INTEGER NOT NULL DEFAULT 0,
            net INTEGER NOT NULL DEFAULT 0,
            paid_at TEXT,
            pay_method TEXT,
            pay_reference TEXT,
            FOREIGN KEY (run_id) REFERENCES payroll_runs(id) ON DELETE CASCADE,
            FOREIGN KEY (employee_id) REFERENCES payroll_employees(id) ON DELETE SET NULL,
            UNIQUE (run_id, employee_id)
        )'
    );
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_payroll_employees_active ON payroll_employees(is_active)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_payroll_components_employee ON payroll_components(employee_id)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_payroll_items_run ON payroll_items(run_id)');
    $pdo->exec('PRAGMA user_version = 7');
}

function migrate_database_v1(PDO $pdo): void
{

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS brands (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            slug TEXT NOT NULL UNIQUE,
            sort_order INTEGER NOT NULL DEFAULT 0
        )'
    );

    sqlite_add_column($pdo, 'products', 'brand_id', 'INTEGER');
    sqlite_add_column($pdo, 'products', 'sku', 'TEXT');
    sqlite_add_column($pdo, 'products', 'barcode', 'TEXT');
    sqlite_add_column($pdo, 'products', 'product_type', "TEXT NOT NULL DEFAULT 'general'");
    sqlite_add_column($pdo, 'products', 'unit', "TEXT NOT NULL DEFAULT 'pcs'");
    sqlite_add_column($pdo, 'products', 'cost_price', 'INTEGER');
    sqlite_add_column($pdo, 'products', 'weight_grams', 'INTEGER');
    sqlite_add_column($pdo, 'products', 'expiry_date', 'TEXT');
    sqlite_add_column($pdo, 'products', 'warranty_months', 'INTEGER');
    sqlite_add_column($pdo, 'products', 'option1_label', "TEXT NOT NULL DEFAULT 'Size'");
    sqlite_add_column($pdo, 'products', 'option2_label', "TEXT NOT NULL DEFAULT 'Colour'");

    sqlite_add_column($pdo, 'product_variants', 'sku', 'TEXT');
    sqlite_add_column($pdo, 'product_variants', 'barcode', 'TEXT');

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS discounts (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            type TEXT NOT NULL DEFAULT \'percent\' CHECK (type IN (\'percent\', \'fixed\')),
            value INTEGER NOT NULL DEFAULT 0,
            scope TEXT NOT NULL DEFAULT \'all\' CHECK (scope IN (\'all\', \'category\', \'product\')),
            scope_id INTEGER,
            starts_at TEXT,
            ends_at TEXT,
            is_flash INTEGER NOT NULL DEFAULT 0 CHECK (is_flash IN (0, 1)),
            active INTEGER NOT NULL DEFAULT 1 CHECK (active IN (0, 1)),
            created_at TEXT NOT NULL DEFAULT (datetime(\'now\'))
        )'
    );

    sqlite_add_column($pdo, 'admin_users', 'full_name', 'TEXT');
    sqlite_add_column($pdo, 'admin_users', 'email', 'TEXT');
    sqlite_add_column($pdo, 'admin_users', 'role', "TEXT NOT NULL DEFAULT 'owner'");
    sqlite_add_column($pdo, 'admin_users', 'permissions_json', 'TEXT');
    sqlite_add_column($pdo, 'admin_users', 'is_active', 'INTEGER NOT NULL DEFAULT 1');
    sqlite_add_column($pdo, 'admin_users', 'created_by', 'INTEGER');

    $all = json_encode(Permissions::allKeys(), JSON_UNESCAPED_UNICODE);
    $pdo->prepare(
        "UPDATE admin_users
         SET role = COALESCE(NULLIF(role, ''), 'owner'),
             permissions_json = COALESCE(permissions_json, :perms),
             is_active = COALESCE(is_active, 1)
         WHERE permissions_json IS NULL OR permissions_json = ''"
    )->execute(['perms' => $all]);

    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_products_brand ON products(brand_id)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_products_sku ON products(sku)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_orders_created ON orders(created_at)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_orders_payment ON orders(payment_status)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_order_items_product ON order_items(product_id)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_discounts_active ON discounts(active, starts_at, ends_at)');

    $pdo->exec('PRAGMA user_version = 1');
}

function migrate_database_v2(PDO $pdo): void
{
    sqlite_add_column($pdo, 'orders', 'channel', "TEXT NOT NULL DEFAULT 'online'");
    sqlite_add_column($pdo, 'orders', 'shipping_zone_id', 'INTEGER');
    sqlite_add_column($pdo, 'orders', 'shipping_fee', 'INTEGER NOT NULL DEFAULT 0');
    sqlite_add_column($pdo, 'orders', 'tracking_number', 'TEXT');
    sqlite_add_column($pdo, 'orders', 'courier', 'TEXT');
    sqlite_add_column($pdo, 'orders', 'shipped_at', 'TEXT');
    sqlite_add_column($pdo, 'orders', 'delivered_at', 'TEXT');
    sqlite_add_column($pdo, 'orders', 'cashier_id', 'INTEGER');
    sqlite_add_column($pdo, 'orders', 'payment_method', 'TEXT');
    sqlite_add_column($pdo, 'orders', 'pos_session_id', 'INTEGER');
    sqlite_add_column($pdo, 'orders', 'discount_amount', 'INTEGER NOT NULL DEFAULT 0');

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS shipping_zones (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            areas TEXT,
            fee INTEGER NOT NULL DEFAULT 0,
            free_over INTEGER,
            eta_days INTEGER NOT NULL DEFAULT 2,
            is_active INTEGER NOT NULL DEFAULT 1 CHECK (is_active IN (0, 1)),
            created_at TEXT NOT NULL DEFAULT (datetime(\'now\'))
        )'
    );
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS shipments (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            order_id INTEGER NOT NULL,
            courier TEXT,
            tracking TEXT,
            status TEXT NOT NULL DEFAULT \'pending\',
            events_json TEXT,
            created_at TEXT NOT NULL DEFAULT (datetime(\'now\')),
            updated_at TEXT NOT NULL DEFAULT (datetime(\'now\')),
            FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
        )'
    );
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_shipments_order ON shipments(order_id)');
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS pos_sessions (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            cashier_id INTEGER,
            cashier_name TEXT,
            opened_at TEXT NOT NULL DEFAULT (datetime(\'now\')),
            closed_at TEXT,
            opening_float INTEGER NOT NULL DEFAULT 0,
            closing_cash INTEGER,
            expected_cash INTEGER,
            notes TEXT
        )'
    );
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS expense_categories (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL UNIQUE
        )'
    );
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS expenses (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            spent_on TEXT NOT NULL,
            category_id INTEGER,
            amount INTEGER NOT NULL DEFAULT 0,
            note TEXT,
            method TEXT NOT NULL DEFAULT \'cash\',
            created_at TEXT NOT NULL DEFAULT (datetime(\'now\')),
            FOREIGN KEY (category_id) REFERENCES expense_categories(id) ON DELETE SET NULL
        )'
    );
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_expenses_spent ON expenses(spent_on)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_orders_channel ON orders(channel)');

    foreach (['Rent', 'Stock', 'Transport', 'Utilities', 'Wages', 'Other'] as $name) {
        $pdo->prepare('INSERT OR IGNORE INTO expense_categories (name) VALUES (:name)')->execute(['name' => $name]);
    }

    $pdo->exec('PRAGMA user_version = 2');
}

function migrate_database_v3(PDO $pdo): void
{
    sqlite_add_column($pdo, 'products', 'reorder_at', 'INTEGER');
    sqlite_add_column($pdo, 'brands', 'contact_name', 'TEXT');
    sqlite_add_column($pdo, 'brands', 'email', 'TEXT');
    sqlite_add_column($pdo, 'brands', 'lead_days', 'INTEGER');
    sqlite_add_column($pdo, 'brands', 'terms', 'TEXT');
    sqlite_add_column($pdo, 'brands', 'place', 'TEXT');
    sqlite_add_column($pdo, 'brands', 'since_year', 'INTEGER');
    $pdo->exec('PRAGMA user_version = 3');
}

function migrate_database_v4(PDO $pdo): void
{
    sqlite_add_column($pdo, 'customers', 'points', 'INTEGER NOT NULL DEFAULT 0');
    sqlite_add_column($pdo, 'customers', 'tier', "TEXT NOT NULL DEFAULT 'sprout'");
    sqlite_add_column($pdo, 'admin_users', 'pin_hash', 'TEXT');
    sqlite_add_column($pdo, 'admin_users', 'last_seen_at', 'TEXT');
    sqlite_add_column($pdo, 'orders', 'refunded_amount', 'INTEGER NOT NULL DEFAULT 0');

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS shop_activity (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER,
            kind TEXT NOT NULL,
            summary TEXT NOT NULL,
            target_type TEXT,
            target_id INTEGER,
            created_at TEXT NOT NULL DEFAULT (datetime(\'now\'))
        )'
    );
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_shop_activity_created ON shop_activity(created_at)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_shop_activity_kind ON shop_activity(kind)');

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS order_returns (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            order_id INTEGER NOT NULL,
            items_json TEXT NOT NULL,
            amount INTEGER NOT NULL DEFAULT 0,
            reason TEXT,
            status TEXT NOT NULL DEFAULT \'pending\' CHECK (status IN (\'pending\', \'approved\', \'declined\')),
            requested_by INTEGER,
            approved_by INTEGER,
            created_at TEXT NOT NULL DEFAULT (datetime(\'now\')),
            resolved_at TEXT,
            FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
        )'
    );
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_order_returns_status ON order_returns(status)');

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS parked_tickets (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            ticket_no TEXT NOT NULL,
            note TEXT,
            payload_json TEXT NOT NULL,
            customer_id INTEGER,
            created_by INTEGER,
            created_at TEXT NOT NULL DEFAULT (datetime(\'now\'))
        )'
    );

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS cash_movements (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            pos_session_id INTEGER,
            direction TEXT NOT NULL CHECK (direction IN (\'in\', \'out\')),
            amount INTEGER NOT NULL DEFAULT 0,
            note TEXT,
            user_id INTEGER,
            created_at TEXT NOT NULL DEFAULT (datetime(\'now\'))
        )'
    );
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_cash_movements_session ON cash_movements(pos_session_id)');

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS drawer_counts (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            pos_session_id INTEGER,
            denominations_json TEXT NOT NULL,
            counted INTEGER NOT NULL DEFAULT 0,
            expected INTEGER NOT NULL DEFAULT 0,
            variance INTEGER NOT NULL DEFAULT 0,
            user_id INTEGER,
            created_at TEXT NOT NULL DEFAULT (datetime(\'now\'))
        )'
    );

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS cash_deposits (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            pos_session_id INTEGER,
            amount INTEGER NOT NULL DEFAULT 0,
            status TEXT NOT NULL DEFAULT \'bagged\' CHECK (status IN (\'bagged\', \'picked_up\', \'banked\')),
            reference TEXT,
            user_id INTEGER,
            created_at TEXT NOT NULL DEFAULT (datetime(\'now\')),
            picked_up_at TEXT,
            banked_at TEXT
        )'
    );

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS z_reports (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            pos_session_id INTEGER,
            day TEXT NOT NULL,
            z_number INTEGER NOT NULL,
            net INTEGER NOT NULL DEFAULT 0,
            sales_count INTEGER NOT NULL DEFAULT 0,
            cash INTEGER NOT NULL DEFAULT 0,
            card INTEGER NOT NULL DEFAULT 0,
            other INTEGER NOT NULL DEFAULT 0,
            refunds INTEGER NOT NULL DEFAULT 0,
            expected_cash INTEGER NOT NULL DEFAULT 0,
            counted_cash INTEGER NOT NULL DEFAULT 0,
            variance INTEGER NOT NULL DEFAULT 0,
            closed_by TEXT,
            created_at TEXT NOT NULL DEFAULT (datetime(\'now\'))
        )'
    );
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_z_reports_day ON z_reports(day)');

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS exports (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            type TEXT NOT NULL,
            format TEXT NOT NULL DEFAULT \'csv\' CHECK (format IN (\'csv\', \'pdf\')),
            range_label TEXT,
            rows INTEGER NOT NULL DEFAULT 0,
            file_path TEXT,
            user_id INTEGER,
            created_at TEXT NOT NULL DEFAULT (datetime(\'now\'))
        )'
    );

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS devices (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            token TEXT NOT NULL UNIQUE,
            label TEXT,
            user_agent TEXT,
            last_seen_at TEXT,
            battery_note TEXT,
            is_till INTEGER NOT NULL DEFAULT 0 CHECK (is_till IN (0, 1)),
            user_id INTEGER,
            created_at TEXT NOT NULL DEFAULT (datetime(\'now\'))
        )'
    );

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS support_requests (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            topic TEXT NOT NULL,
            subject TEXT NOT NULL,
            body TEXT NOT NULL,
            status TEXT NOT NULL DEFAULT \'open\' CHECK (status IN (\'open\', \'answered\', \'closed\')),
            reference TEXT,
            user_id INTEGER,
            reply TEXT,
            created_at TEXT NOT NULL DEFAULT (datetime(\'now\'))
        )'
    );

    $closed = $pdo->query(
        'SELECT * FROM pos_sessions WHERE closed_at IS NOT NULL ORDER BY closed_at ASC, id ASC'
    )->fetchAll();
    $z = 0;
    $exists = $pdo->prepare('SELECT id FROM z_reports WHERE pos_session_id = :id');
    $insertZ = $pdo->prepare(
        'INSERT INTO z_reports (
            pos_session_id, day, z_number, net, sales_count, cash, card, other, refunds,
            expected_cash, counted_cash, variance, closed_by, created_at
         ) VALUES (
            :pos_session_id, :day, :z_number, :net, :sales_count, :cash, :card, :other, :refunds,
            :expected_cash, :counted_cash, :variance, :closed_by, :created_at
         )'
    );
    foreach ($closed as $session) {
        $exists->execute(['id' => (int) $session['id']]);
        if ($exists->fetchColumn()) {
            $z = max($z, (int) $pdo->query('SELECT COALESCE(MAX(z_number), 0) FROM z_reports')->fetchColumn());
            continue;
        }
        $z++;
        $sid = (int) $session['id'];
        $stats = $pdo->prepare(
            "SELECT
                COUNT(*) AS sales_count,
                COALESCE(SUM(total), 0) AS net,
                COALESCE(SUM(CASE WHEN payment_method = 'cash' THEN total ELSE 0 END), 0) AS cash,
                COALESCE(SUM(CASE WHEN payment_method = 'card' THEN total ELSE 0 END), 0) AS card,
                COALESCE(SUM(CASE WHEN IFNULL(payment_method, '') NOT IN ('cash', 'card') THEN total ELSE 0 END), 0) AS other,
                COALESCE(SUM(IFNULL(refunded_amount, 0)), 0) AS refunds
             FROM orders
             WHERE pos_session_id = :id AND payment_status = 'paid'"
        );
        $stats->execute(['id' => $sid]);
        $row = $stats->fetch() ?: [];
        $expected = (int) ($session['expected_cash'] ?? 0);
        $counted = (int) ($session['closing_cash'] ?? 0);
        $day = substr((string) ($session['closed_at'] ?? $session['opened_at'] ?? date('Y-m-d')), 0, 10);
        $insertZ->execute([
            'pos_session_id' => $sid,
            'day' => $day,
            'z_number' => $z,
            'net' => (int) ($row['net'] ?? 0),
            'sales_count' => (int) ($row['sales_count'] ?? 0),
            'cash' => (int) ($row['cash'] ?? 0),
            'card' => (int) ($row['card'] ?? 0),
            'other' => (int) ($row['other'] ?? 0),
            'refunds' => (int) ($row['refunds'] ?? 0),
            'expected_cash' => $expected,
            'counted_cash' => $counted,
            'variance' => $counted - $expected,
            'closed_by' => (string) ($session['cashier_name'] ?? ''),
            'created_at' => (string) ($session['closed_at'] ?? date('Y-m-d H:i:s')),
        ]);
    }

    $grove = 120000;
    $canopy = 350000;
    $customers = $pdo->query('SELECT id FROM customers')->fetchAll();
    $spendStmt = $pdo->prepare(
        "SELECT COALESCE(SUM(total), 0) FROM orders WHERE customer_id = :id AND payment_status = 'paid'"
    );
    $upd = $pdo->prepare('UPDATE customers SET points = :points, tier = :tier WHERE id = :id');
    foreach ($customers as $customer) {
        $spendStmt->execute(['id' => (int) $customer['id']]);
        $spent = (int) $spendStmt->fetchColumn();
        $tier = $spent >= $canopy ? 'canopy' : ($spent >= $grove ? 'grove' : 'sprout');
        $rate = $tier === 'canopy' ? 3 : ($tier === 'grove' ? 2 : 1);
        $upd->execute([
            'points' => (int) floor($spent / 100) * $rate,
            'tier' => $tier,
            'id' => (int) $customer['id'],
        ]);
    }

    $pdo->exec('PRAGMA user_version = 4');
}
