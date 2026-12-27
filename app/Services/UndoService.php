<?php

declare(strict_types=1);

final class UndoService
{
    private static bool $active = false;
    private static array $tables = [];
    private static array $files = [];
    private static string $path = '';
    private static int $userId = 0;
    private static ?array $result = null;

    private static function q(string $name): string
    {
        return '"' . str_replace('"', '""', $name) . '"';
    }

    private static function dir(): string
    {
        $dir = ROOT_PATH . '/storage/undo';
        if (!is_dir($dir)) {
            @mkdir($dir, 0777, true);
            @chmod($dir, 0777);
        }
        return $dir;
    }

    private static function metadata(PDO $pdo): array
    {
        $tables = [];
        $names = $pdo->query("SELECT name FROM main.sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%'")->fetchAll(PDO::FETCH_COLUMN);
        foreach ($names as $name) {
            $name = (string) $name;
            if ($name === 'shop_activity') {
                continue;
            }
            $info = $pdo->query('PRAGMA main.table_info(' . self::q($name) . ')')->fetchAll();
            $columns = [];
            $pk = [];
            foreach ($info as $col) {
                $columns[] = (string) $col['name'];
                if ((int) $col['pk'] > 0) {
                    $pk[(int) $col['pk']] = (string) $col['name'];
                }
            }
            ksort($pk);
            if (!$pk) {
                continue;
            }
            $tables[$name] = ['columns' => $columns, 'pk' => array_values($pk)];
        }
        return $tables;
    }

    private static function jsonSql(array $columns, string $prefix): string
    {
        $parts = [];
        foreach (array_chunk($columns, 40) as $chunk) {
            $args = [];
            foreach ($chunk as $col) {
                $args[] = "'" . str_replace("'", "''", $col) . "'";
                $args[] = $prefix . '.' . self::q($col);
            }
            $parts[] = 'json_object(' . implode(', ', $args) . ')';
        }
        if (count($parts) === 1) {
            return "'[' || " . $parts[0] . " || ']'";
        }
        return "'[' || " . implode(" || ',' || ", $parts) . " || ']'";
    }

    public static function begin(string $method, string $path): void
    {
        if ($method !== 'POST' || is_platform() || !str_starts_with($path, '/admin/') || !Auth::check()) {
            return;
        }
        $skip = [
            '/admin/login', '/admin/logout', '/admin/handoff', '/admin/forgot', '/admin/reset',
            '/admin/undo', '/admin/devices/heartbeat', '/admin/activity/theme', '/admin/pos/unlock',
        ];
        if (in_array($path, $skip, true) || preg_match('#^/admin/users/[^/]+/pin/generate$#', $path)) {
            return;
        }
        try {
            self::cleanup();
            $pdo = db();
            self::$tables = self::metadata($pdo);
            $pdo->exec('CREATE TEMP TABLE IF NOT EXISTS undo_changes (seq INTEGER PRIMARY KEY AUTOINCREMENT, tbl TEXT NOT NULL, before_data TEXT, after_data TEXT)');
            $pdo->exec('DELETE FROM temp.undo_changes');
            $i = 0;
            $sql = '';
            foreach (self::$tables as $table => $meta) {
                $literal = "'" . str_replace("'", "''", $table) . "'";
                $old = self::jsonSql($meta['columns'], 'OLD');
                $new = self::jsonSql($meta['columns'], 'NEW');
                $on = 'main.' . self::q($table);
                $sql .= "CREATE TEMP TRIGGER undo_i_{$i} AFTER INSERT ON {$on} BEGIN INSERT INTO undo_changes(tbl, before_data, after_data) VALUES ({$literal}, NULL, {$new}); END;";
                $sql .= "CREATE TEMP TRIGGER undo_u_{$i} AFTER UPDATE ON {$on} BEGIN INSERT INTO undo_changes(tbl, before_data, after_data) VALUES ({$literal}, {$old}, {$new}); END;";
                $sql .= "CREATE TEMP TRIGGER undo_d_{$i} AFTER DELETE ON {$on} BEGIN INSERT INTO undo_changes(tbl, before_data, after_data) VALUES ({$literal}, {$old}, NULL); END;";
                $i++;
            }
            $pdo->exec($sql);
            self::$path = $path;
            self::$userId = (int) Auth::id();
            self::$active = true;
        } catch (Throwable $e) {
            self::$active = false;
            error_log('Undo tracking could not start: ' . $e->getMessage());
        }
    }

    private static function decode(?string $json): ?array
    {
        if ($json === null) {
            return null;
        }
        $parts = json_decode($json, true);
        $row = [];
        foreach (is_array($parts) ? $parts : [] as $part) {
            foreach ($part as $key => $value) {
                $row[$key] = self::norm($value);
            }
        }
        return $row;
    }

    private static function norm(mixed $value): ?string
    {
        return $value === null ? null : (string) $value;
    }

    private static function normalize(?array $row): ?array
    {
        if ($row === null) {
            return null;
        }
        foreach ($row as $key => $value) {
            $row[$key] = self::norm($value);
        }
        return $row;
    }

    private static function ignored(string $table): array
    {
        return match ($table) {
            'admin_users' => ['last_seen_at'],
            'devices' => ['last_seen_at', 'battery_note'],
            default => [],
        };
    }

    private static function same(string $table, ?array $a, ?array $b): bool
    {
        if ($a === null || $b === null) {
            return $a === $b;
        }
        foreach (self::ignored($table) as $col) {
            unset($a[$col], $b[$col]);
        }
        ksort($a);
        ksort($b);
        return $a === $b;
    }

    private static function key(string $table, array $row): array
    {
        $key = [];
        foreach (self::$tables[$table]['pk'] as $pk) {
            $key[$pk] = self::norm($row[$pk] ?? null);
        }
        return $key;
    }

    private static function irreversible(string $path): bool
    {
        return str_starts_with($path, '/admin/billing')
            || $path === '/admin/pos/sale'
            || $path === '/admin/help'
            || str_ends_with($path, '/email')
            || str_starts_with($path, '/admin/archive/exports');
    }

    private static function fingerprint(array $user): string
    {
        return hash('sha256', json_encode([(string) ($user['role'] ?? ''), (string) ($user['permissions_json'] ?? '')]));
    }

    public static function deleteFile(string $file): void
    {
        if (!self::$active) {
            @unlink($file);
            return;
        }
        if (!is_file($file)) {
            return;
        }
        $backup = self::dir() . '/file-' . bin2hex(random_bytes(16));
        if (@copy($file, $backup)) {
            self::$files[] = ['path' => $file, 'backup' => $backup];
            @unlink($file);
            return;
        }
        @unlink($file);
        self::$files[] = ['path' => $file, 'backup' => null];
    }

    public static function finish(): void
    {
        if (!self::$active) {
            return;
        }
        self::$active = false;
        try {
            $pdo = db();
            $logs = $pdo->query('SELECT tbl, before_data, after_data FROM temp.undo_changes ORDER BY seq')->fetchAll();
            $changes = [];
            foreach ($logs as $log) {
                $table = (string) $log['tbl'];
                $before = self::decode($log['before_data']);
                $after = self::decode($log['after_data']);
                $entries = [];
                if ($before !== null && $after !== null && self::key($table, $before) !== self::key($table, $after)) {
                    $entries[] = [$before, null];
                    $entries[] = [null, $after];
                } else {
                    $entries[] = [$before, $after];
                }
                foreach ($entries as [$b, $a]) {
                    $key = self::key($table, $a ?? $b);
                    $id = $table . ':' . json_encode($key);
                    if (isset($changes[$id])) {
                        $changes[$id]['after'] = $a;
                    } else {
                        $changes[$id] = ['table' => $table, 'key' => $key, 'before' => $b, 'after' => $a];
                    }
                }
            }
            $changes = array_values(array_filter($changes, static fn ($c) => !self::same($c['table'], $c['before'], $c['after'])));
            $flashes = $_SESSION['_flash'] ?? [];
            $success = isset($flashes['success']) ? (string) $flashes['success'] : '';
            $error = isset($flashes['error']) ? (string) $flashes['error'] : '';
            $ajax = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest'
                || (string) ($_POST['ajax'] ?? '') === '1'
                || (string) ($_SERVER['HTTP_SEC_FETCH_DEST'] ?? '') === 'empty';

            $missingFile = false;
            foreach (self::$files as $file) {
                if ($file['backup'] === null) {
                    $missingFile = true;
                }
            }

            $user = Auth::user();
            $canUndo = $changes !== [] && $user !== null && (int) $user['id'] === self::$userId
                && !self::irreversible(self::$path) && !$missingFile
                && ($error === '' || $success !== '');

            $token = null;
            if ($canUndo) {
                $token = bin2hex(random_bytes(24));
                $record = [
                    'user_id' => self::$userId,
                    'shop_id' => (int) Shop::id(),
                    'fingerprint' => self::fingerprint($user),
                    'expires' => time() + 60,
                    'path' => self::$path,
                    'changes' => $changes,
                    'files' => self::$files,
                ];
                $file = self::dir() . '/' . $token . '.json';
                if (@file_put_contents($file, json_encode($record, JSON_THROW_ON_ERROR), LOCK_EX) === false) {
                    throw new RuntimeException('Could not store undo data.');
                }
                @chmod($file, 0666);
                $_SESSION['_undo_tokens'][] = $token;
                $_SESSION['_undo_tokens'] = array_slice($_SESSION['_undo_tokens'], -10);
                self::$files = [];
            } else {
                foreach (self::$files as $file) {
                    if ($file['backup'] !== null) {
                        @unlink($file['backup']);
                    }
                }
                self::$files = [];
            }

            if ($changes !== [] || $success !== '') {
                $message = $success !== '' ? $success : 'Changes saved.';
                if ($error !== '' && $success === '') {
                    return;
                }
                self::$result = ['message' => $message, 'undo' => $token];
                if ($ajax) {
                    if ($token !== null) {
                        $file = self::dir() . '/' . $token . '.json';
                        $record = json_decode((string) file_get_contents($file), true);
                        if (is_array($record)) {
                            $record['expires'] = time() + 12;
                            @file_put_contents($file, json_encode($record), LOCK_EX);
                        }
                    }
                    if (!headers_sent()) {
                        $payload = rawurlencode(json_encode(self::$result, JSON_UNESCAPED_UNICODE));
                        header('X-Action-Toast: ' . $payload);
                        setcookie('shoppane_action_toast', json_encode(self::$result, JSON_UNESCAPED_UNICODE), [
                            'expires' => time() + 15,
                            'path' => '/',
                            'secure' => request_is_https(),
                            'httponly' => false,
                            'samesite' => 'Lax',
                        ]);
                    }
                    if ($success !== '') {
                        unset($_SESSION['_flash']['success']);
                    }
                } else {
                    $_SESSION['_action_toast'] = self::$result;
                }
            }
        } catch (Throwable $e) {
            error_log('Undo tracking could not finish: ' . $e->getMessage());
        }
    }

    public static function consume(): ?array
    {
        $toast = $_SESSION['_action_toast'] ?? null;
        unset($_SESSION['_action_toast']);
        if (is_array($toast) && !empty($toast['undo'])) {
            $token = (string) $toast['undo'];
            $file = self::dir() . '/' . $token . '.json';
            if (preg_match('/\A[a-f0-9]{48}\z/', $token) && is_file($file)) {
                $record = json_decode((string) file_get_contents($file), true);
                if (is_array($record)) {
                    $record['expires'] = time() + 12;
                    @file_put_contents($file, json_encode($record), LOCK_EX);
                }
            }
        }
        return is_array($toast) ? $toast : null;
    }

    private static function readRow(PDO $pdo, string $table, array $key): ?array
    {
        $where = [];
        foreach ($key as $col => $value) {
            $where[] = self::q((string) $col) . ' IS ?';
        }
        $stmt = $pdo->prepare('SELECT * FROM main.' . self::q($table) . ' WHERE ' . implode(' AND ', $where));
        $stmt->execute(array_values($key));
        $row = $stmt->fetch();
        return $row ? self::normalize($row) : null;
    }

    public static function undo(): void
    {
        Auth::requireLogin();
        Csrf::verify();
        $token = is_string($_POST['token'] ?? null) ? $_POST['token'] : '';
        $tokens = $_SESSION['_undo_tokens'] ?? [];
        if (!preg_match('/\A[a-f0-9]{48}\z/', $token) || !in_array($token, $tokens, true)) {
            json_response(['ok' => false, 'error' => 'This action can no longer be undone.'], 410);
        }
        $file = self::dir() . '/' . $token . '.json';
        $record = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;
        $user = Auth::user() ?: [];
        if (!is_array($record) || (int) $record['expires'] < time()
            || (int) $record['user_id'] !== (int) Auth::id()
            || (int) $record['shop_id'] !== (int) Shop::id()) {
            json_response(['ok' => false, 'error' => 'The time to undo this action has expired.'], 410);
        }
        if (!hash_equals((string) $record['fingerprint'], self::fingerprint($user))) {
            json_response(['ok' => false, 'error' => 'Your access changed, so this action cannot be undone.'], 409);
        }

        $pdo = db();
        try {
            self::$tables = self::metadata($pdo);
            $changes = $record['changes'];

            foreach ($changes as $change) {
                if ($change['table'] === 'admin_users' && $change['before'] !== null) {
                    $before = $change['before'];
                    $after = $change['after'];
                    if ($after === null || strtolower((string) $before['username']) !== strtolower((string) $after['username'])) {
                        if (Shop::usernameTaken((string) $before['username'], Shop::id(), $after !== null ? (int) $after['id'] : null)) {
                            throw new RuntimeException('The previous username is now used by another account.');
                        }
                    }
                }
            }

            $pdo->exec('PRAGMA busy_timeout = 5000');
            $pdo->exec('BEGIN IMMEDIATE');
            $pdo->exec('PRAGMA defer_foreign_keys = ON');
            $seatsBefore = AdminUser::countActive();

            foreach ($changes as $change) {
                $table = (string) $change['table'];
                if (!isset(self::$tables[$table])) {
                    throw new RuntimeException('This action can no longer be undone.');
                }
                $current = self::readRow($pdo, $table, $change['key']);
                if (!self::same($table, $current, $change['after'])) {
                    throw new RuntimeException('This data has changed since the action, so it cannot be undone.');
                }
            }

            // Delete rows created by the original action, starting with the most recent.
            foreach (array_reverse($changes) as $change) {
                if ($change['before'] === null && $change['after'] !== null) {
                    self::assertNoDependents($pdo, $change, $changes);
                }
            }

            // Remove newly created rows first only after checking dependencies.
            // Restore and update rows, then delete created rows in reverse order.
            foreach ($changes as $change) {
                $table = (string) $change['table'];
                $before = $change['before'];
                if ($before === null) {
                    continue;
                }
                $columns = array_values(array_intersect(self::$tables[$table]['columns'], array_keys($before)));
                if ($change['after'] === null) {
                    $stmt = $pdo->prepare(
                        'INSERT INTO main.' . self::q($table) . ' (' . implode(', ', array_map([self::class, 'q'], $columns)) . ') VALUES ('
                        . implode(', ', array_fill(0, count($columns), '?')) . ')'
                    );
                    $stmt->execute(array_map(static fn ($col) => $before[$col], $columns));
                } else {
                    $sets = [];
                    $values = [];
                    foreach ($columns as $col) {
                        if (in_array($col, self::ignored($table), true)) {
                            continue;
                        }
                        $sets[] = self::q($col) . ' = ?';
                        $values[] = $before[$col];
                    }
                    $where = [];
                    foreach ($change['key'] as $col => $value) {
                        $where[] = self::q((string) $col) . ' IS ?';
                        $values[] = $value;
                    }
                    $stmt = $pdo->prepare('UPDATE main.' . self::q($table) . ' SET ' . implode(', ', $sets) . ' WHERE ' . implode(' AND ', $where));
                    $stmt->execute($values);
                }
            }

            foreach (array_reverse($changes) as $change) {
                if ($change['before'] !== null || $change['after'] === null) {
                    continue;
                }
                $where = [];
                foreach ($change['key'] as $col => $value) {
                    $where[] = self::q((string) $col) . ' IS ?';
                }
                $stmt = $pdo->prepare('DELETE FROM main.' . self::q((string) $change['table']) . ' WHERE ' . implode(' AND ', $where));
                $stmt->execute(array_values($change['key']));
            }

            $seatsAfter = AdminUser::countActive();
            $limit = Shop::seatLimit();
            if ($limit >= 0 && $seatsAfter > $limit && $seatsAfter > $seatsBefore) {
                throw new RuntimeException('There are no login seats available to undo this action.');
            }
            $me = AdminUser::find((int) Auth::id());
            if (!$me || (int) $me['is_active'] !== 1 || (int) ($me['login_enabled'] ?? 1) !== 1 || !empty($me['pin_locked'])) {
                throw new RuntimeException('Undoing this action would disable your account.');
            }
            if (AdminUser::countOwners() < 1) {
                throw new RuntimeException('The shop must keep an active owner.');
            }

            $pdo->exec('COMMIT');
        } catch (Throwable $e) {
            try {
                $pdo->exec('ROLLBACK');
            } catch (Throwable $ignored) {
            }
            $message = $e instanceof PDOException
                ? 'This action cannot be undone because related data has changed.'
                : $e->getMessage();
            json_response(['ok' => false, 'error' => $message], 409);
        }

        foreach ($record['files'] as $saved) {
            if (!empty($saved['backup']) && is_file($saved['backup'])) {
                if (!is_file($saved['path'])) {
                    @copy($saved['backup'], $saved['path']);
                }
                @unlink($saved['backup']);
            }
        }
        @unlink($file);
        $_SESSION['_undo_tokens'] = array_values(array_diff($tokens, [$token]));
        setting_flush();
        ShopActivity::log('settings', 'Undid action ' . (string) $record['path']);

        $return = is_string($_POST['return'] ?? null) ? $_POST['return'] : '';
        $parsed = parse_url($return);
        $base = BASE_PATH;
        $returnPath = is_array($parsed) ? (string) ($parsed['path'] ?? '') : '';
        $local = $base !== '' && str_starts_with($returnPath, $base) ? substr($returnPath, strlen($base)) : $returnPath;
        $validReturn = is_array($parsed) && !isset($parsed['host']) && !isset($parsed['scheme'])
            && ($local === '/admin' || str_starts_with($local, '/admin/'))
            && !str_contains($return, '\\') && !str_contains($return, "\r") && !str_contains($return, "\n");

        $destination = $validReturn ? $return : url('admin');
        foreach ($record['changes'] as $change) {
            if ($change['before'] === null && $change['after'] !== null) {
                $id = (string) ($change['key']['id'] ?? '');
                if ($id !== '' && preg_match('#/' . preg_quote($id, '#') . '(/|$)#', $local)) {
                    $destination = url(self::section((string) $record['path']));
                    break;
                }
            }
        }
        $_SESSION['_action_toast'] = ['message' => 'Action undone.', 'undo' => null];
        json_response(['ok' => true, 'redirect' => $destination]);
    }

    private static function assertNoDependents(PDO $pdo, array $change, array $changes): void
    {
        $table = (string) $change['table'];
        foreach (self::$tables as $child => $meta) {
            $fks = $pdo->query('PRAGMA main.foreign_key_list(' . self::q((string) $child) . ')')->fetchAll();
            foreach ($fks as $fk) {
                if ((string) $fk['table'] !== $table) {
                    continue;
                }
                $to = (string) ($fk['to'] ?? '');
                if ($to === '') {
                    $to = (string) self::$tables[$table]['pk'][0];
                }
                $from = (string) $fk['from'];
                $value = $change['after'][$to] ?? null;
                if ($value === null) {
                    continue;
                }
                $stmt = $pdo->prepare('SELECT * FROM main.' . self::q((string) $child) . ' WHERE ' . self::q($from) . ' = ?');
                $stmt->execute([$value]);
                foreach ($stmt->fetchAll() as $row) {
                    $row = self::normalize($row);
                    $handled = false;
                    foreach ($changes as $other) {
                        if ($other['table'] === $child && $other['key'] == self::key((string) $child, $row)) {
                            if ($other['before'] === null || self::norm($other['before'][$from] ?? null) !== self::norm($value)) {
                                $handled = true;
                            }
                            break;
                        }
                    }
                    if (!$handled) {
                        throw new RuntimeException('This action cannot be undone because other records now depend on it.');
                    }
                }
            }
        }
    }

    private static function section(string $path): string
    {
        if (str_starts_with($path, '/admin/users')) {
            return str_starts_with($path, '/admin/users/roles') ? 'admin/users?tab=roles' : 'admin/payroll?tab=employees';
        }
        $parts = explode('/', trim($path, '/'));
        return 'admin/' . ($parts[1] ?? '');
    }

    private static function cleanup(): void
    {
        foreach (glob(self::dir() . '/*') ?: [] as $file) {
            if (!is_file($file) || filemtime($file) > time() - 300) {
                continue;
            }
            if (str_ends_with($file, '.json')) {
                $record = json_decode((string) @file_get_contents($file), true);
                foreach (($record['files'] ?? []) as $saved) {
                    if (!empty($saved['backup'])) {
                        @unlink((string) $saved['backup']);
                    }
                }
            }
            @unlink($file);
        }
    }
}
