<?php

declare(strict_types=1);

final class AdminUserController
{
    public function index(): void
    {
        Auth::requirePermission('users.manage');
        Permissions::groupLegacyEmployees();
        $plan = Shop::plan();
        $used = AdminUser::countActive();
        $limit = (int) $plan['max_users'];
        $tab = is_string($_GET['tab'] ?? null) ? $_GET['tab'] : 'roles';
        if ($tab === 'staff') {
            if (!empty($_GET['employee'])) {
                redirect('admin/users/' . (int) $_GET['employee'] . '?from=payroll');
            }
            if (isset($_GET['role'])) {
                redirect('admin/users?tab=roles');
            }
            $search = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
            redirect('admin/payroll?tab=employees' . ($search !== '' ? '&q=' . urlencode($search) : ''));
        }
        if (!in_array($tab, ['roles', 'devices', 'activity'], true)) {
            $tab = 'roles';
        }
        $q = trim((string) ($_GET['q'] ?? ''));
        $kind = (string) ($_GET['kind'] ?? '');
        $who = (int) ($_GET['who'] ?? 0);
        $users = AdminUser::all();
        $presets = Permissions::presets();
        if ($q !== '') {
            $needle = strtolower($q);
            $users = array_values(array_filter($users, static function ($row) use ($needle, $presets) {
                $roleLabel = $presets[$row['role'] ?? '']['label'] ?? '';
                return str_contains(strtolower(($row['full_name'] ?? '') . ' ' . $row['username'] . ' ' . ($row['email'] ?? '') . ' ' . ($row['role'] ?? '') . ' ' . $roleLabel), $needle);
            }));
        }

        $utc = new DateTimeZone('UTC');
        $today = new DateTimeImmutable('today');
        $from = $today->setTimezone($utc)->format('Y-m-d H:i:s');
        $to = $today->modify('+1 day')->setTimezone($utc)->format('Y-m-d H:i:s');
        $stmt = db()->prepare('SELECT COUNT(*) FROM shop_activity WHERE created_at >= :from AND created_at < :to');
        $stmt->execute(['from' => $from, 'to' => $to]);
        $loggedToday = (int) $stmt->fetchColumn();
        $till = PosService::openSession();
        $stmt = db()->prepare('SELECT DISTINCT user_id FROM shop_activity WHERE created_at >= :from AND created_at < :to AND user_id IS NOT NULL');
        $stmt->execute(['from' => $from, 'to' => $to]);
        $activeToday = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
        if ($till && !empty($till['cashier_id'])) {
            $activeToday[] = (int) $till['cashier_id'];
        }
        $onShift = [];
        foreach (AdminUser::all() as $person) {
            $seen = (string) ($person['last_seen_at'] ?? '');
            if ((int) $person['is_active'] === 1 && (in_array((int) $person['id'], $activeToday, true) || ($seen >= $from && $seen < $to))) {
                $onShift[] = (int) $person['id'];
            }
        }
        layout('admin', 'admin/users/index', [
            'title' => 'Security',
            'hide_page_title' => true,
            'tab' => $tab,
            'q' => $q,
            'kind' => $kind,
            'who' => $who,
            'users' => $users,
            'all_users' => AdminUser::all(),
            'plan' => $plan,
            'used' => $used,
            'limit' => $limit,
            'devices' => DeviceService::all(),
            'activity' => ShopActivity::recent($kind, $who ?: null),
            'activity_counts' => ShopActivity::counts(),
            'presets' => $presets,
            'logged_today' => $loggedToday,
            'on_shift' => $onShift,
            'security_till' => $till,
        ]);
    }

    public function saveRolePermissions(): void
    {
        Auth::requirePermission('users.manage');
        Csrf::verify();
        $ajax = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest';
        $fail = static function (string $message, int $status = 422) use ($ajax): never {
            if ($ajax) {
                json_response(['ok' => false, 'error' => $message], $status);
            }
            flash('error', $message);
            redirect('admin/users?tab=staff');
        };

        $pdo = db();
        $pdo->beginTransaction();
        try {
            setting_flush();
            $presets = Permissions::presets();
            $changes = [];
            if (isset($_POST['permission'])) {
                $role = is_string($_POST['role'] ?? null) ? $_POST['role'] : '';
                $permission = is_string($_POST['permission']) ? $_POST['permission'] : '';
                $enabled = $_POST['enabled'] ?? null;
                if (!isset($presets[$role]) || in_array($role, ['owner', 'custom'], true)
                    || !array_key_exists($permission, Permissions::catalog())
                    || !in_array($enabled, ['0', '1'], true)) {
                    $pdo->rollBack();
                    $fail('This permission cannot be changed.');
                }
                $changes[] = [$role, $permission, $enabled === '1'];
            } else {
                $matrix = $_POST['matrix'] ?? [];
                if (!is_array($matrix)) {
                    $pdo->rollBack();
                    $fail('Invalid permissions.');
                }
                foreach ($presets as $role => $preset) {
                    if (in_array($role, ['owner', 'custom'], true)) {
                        continue;
                    }
                    $roleFilter = is_string($_POST['role_filter'] ?? null) ? $_POST['role_filter'] : '';
                    if ($roleFilter !== '' && $roleFilter !== $role) {
                        continue;
                    }
                    $selected = Permissions::normalize($matrix[$role] ?? []);
                    foreach (Permissions::allKeys() as $permission) {
                        $enabled = in_array($permission, $selected, true);
                        if ($enabled !== in_array($permission, $preset['permissions'], true)) {
                            $changes[] = [$role, $permission, $enabled];
                        }
                    }
                }
            }

            $me = Auth::user() ?: [];
            $saved = json_decode((string) setting('security_role_permissions', '{}'), true);
            if (!is_array($saved)) {
                $saved = [];
            }
            foreach ($changes as [$role, $permission, $enabled]) {
                if (($me['role'] ?? '') !== 'owner') {
                    if (!Auth::can($permission)) {
                        $pdo->rollBack();
                        $fail('You can only change permissions that you have yourself.', 403);
                    }
                    if (($me['role'] ?? '') === $role && $permission === 'users.manage' && !$enabled) {
                        $pdo->rollBack();
                        $fail('You cannot remove your own access to manage staff and roles.');
                    }
                }
                $current = $presets[$role]['permissions'];
                $current = array_values(array_diff($current, [$permission]));
                if ($enabled) {
                    $current[] = $permission;
                }
                $presets[$role]['permissions'] = Permissions::normalize($current);
                $saved[$role] = $presets[$role]['permissions'];

                $stmt = $pdo->prepare('SELECT id, permissions_json FROM admin_users WHERE role = :role');
                $stmt->execute(['role' => $role]);
                $update = $pdo->prepare('UPDATE admin_users SET permissions_json = :permissions WHERE id = :id');
                foreach ($stmt->fetchAll() as $person) {
                    $perms = array_values(array_diff(Permissions::normalize($person['permissions_json'] ?? []), [$permission]));
                    if ($enabled) {
                        $perms[] = $permission;
                    }
                    $update->execute(['permissions' => Permissions::encode($perms), 'id' => (int) $person['id']]);
                }
            }
            Setting::put(['security_role_permissions' => json_encode($saved)]);
            $pdo->commit();
            setting_flush();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            setting_flush();
            $fail('Could not save the permissions. Please try again.', 500);
        }
        foreach ($changes as [$role, $permission, $enabled]) {
            ShopActivity::log('staff', ($enabled ? 'Granted ' : 'Removed ') . Permissions::catalog()[$permission] . ' for ' . $presets[$role]['label']);
        }
        if ($ajax) {
            json_response(['ok' => true]);
        }
        flash('success', 'Role permissions saved.');
        redirect('admin/users?tab=staff');
    }

    public function reconnectTill(): void
    {
        Auth::requirePermission('users.manage');
        Auth::requirePermission('pos.use');
        Csrf::verify();
        if (!Auth::requireFeature('pos')) {
            redirect('admin/users');
        }
        DeviceService::touch();
        db()->prepare('UPDATE devices SET is_till = 1 WHERE token = :token')
            ->execute(['token' => (string) ($_COOKIE[DeviceService::COOKIE] ?? '')]);
        redirect('admin/pos');
    }

    public function saveRole(string $id): void
    {
        Auth::requirePermission('users.manage');
        Csrf::verify();
        $member = AdminUser::find((int) $id);
        if (!$member) {
            json_response(['ok' => false, 'error' => 'User not found.'], 404);
        }
        if (($member['role'] ?? '') === 'owner') {
            json_response(['ok' => false, 'error' => 'The owner role stays as it is.'], 422);
        }
        $role = is_string($_POST['role'] ?? null) ? $_POST['role'] : '';
        $presets = Permissions::presets();
        $error = null;
        if (!isset($presets[$role]) || $role === 'owner') {
            $error = 'Choose a valid role.';
        }
        $perms = $error === null ? $presets[$role]['permissions'] : [];
        if ($error === null && !$this->viewerIsOwner()) {
            $previous = Permissions::normalize($member['permissions_json'] ?? []);
            foreach (array_merge(array_diff($perms, $previous), array_diff($previous, $perms)) as $permission) {
                if (!Auth::can($permission)) {
                    $error = 'You can only change permissions that you have yourself.';
                }
            }
            if ((int) $id === (int) Auth::id() && !in_array('users.manage', $perms, true)) {
                $error = 'You cannot remove your own access to manage staff and roles.';
            }
        }
        if ($error !== null) {
            if (strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest') {
                json_response(['ok' => false, 'error' => $error], 422);
            }
            flash('error', $error);
            redirect('admin/users/' . (int) $id);
        }
        AdminUser::update((int) $id, [
            'username' => $member['username'],
            'full_name' => $member['full_name'],
            'email' => $member['email'],
            'role' => $role,
            'permissions_json' => Permissions::encode($perms),
            'is_active' => (int) $member['is_active'],
        ]);
        ShopActivity::log('staff', 'Changed role for ' . ($member['full_name'] ?: $member['username']) . ' to ' . $role, [
            'type' => 'user',
            'id' => (int) $id,
        ]);
        $ajax = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest';
        if ($ajax) {
            json_response(['ok' => true]);
        }
        flash('success', 'Role saved.');
        redirect('admin/payroll?tab=employees');
    }

    public function saveAccess(string $id): void
    {
        Auth::requirePermission('users.manage');
        Csrf::verify();
        $this->saveRole($id);
    }

    public function generatePin(string $id): void
    {
        Auth::requirePermission('users.manage');
        Csrf::verify();
        header('Cache-Control: no-store');
        $member = AdminUser::find((int) $id);
        if (!$member || (int) ($member['login_enabled'] ?? 1) !== 1) {
            json_response(['ok' => false, 'error' => 'This employee does not have login access.'], 422);
        }
        $pin = PinService::generate();
        $_SESSION['pending_pin_reset'] = [
            'shop_id' => Shop::id(),
            'user_id' => (int) $id,
            'pin' => $pin,
            'expires' => time() + 600,
        ];
        json_response(['ok' => true, 'pin' => $pin]);
    }

    public function resetPin(string $id): void
    {
        Auth::requirePermission('users.manage');
        Csrf::verify();
        $member = AdminUser::find((int) $id);
        if (!$member) {
            redirect('admin/payroll?tab=employees');
        }
        $pending = $_SESSION['pending_pin_reset'] ?? null;
        if (!is_array($pending)
            || (int) ($pending['shop_id'] ?? 0) !== (int) Shop::id()
            || (int) ($pending['user_id'] ?? 0) !== (int) $id
            || (int) ($pending['expires'] ?? 0) < time()
            || ($_POST['pin_copied'] ?? '') !== '1'
            || !PinService::valid((string) ($pending['pin'] ?? ''))
            || (int) ($member['login_enabled'] ?? 1) !== 1) {
            flash('error', 'Generate and copy a new PIN before confirming the reset.');
            redirect('admin/payroll?tab=employees');
        }
        $pin = (string) $pending['pin'];
        unset($_SESSION['pending_pin_reset']);
        PinService::reset((int) $id, $pin);
        $wasLocked = !empty($member['pin_locked']);
        ShopActivity::log('staff', 'Reset PIN for ' . ($member['full_name'] ?: $member['username']) . ($wasLocked ? ' and unlocked the account' : ''), [
            'type' => 'user',
            'id' => (int) $id,
        ]);
        flash('success', $wasLocked ? 'PIN reset. The account is unlocked.' : 'PIN saved.');
        redirect('admin/payroll?tab=employees');
    }

    public function ownPin(): void
    {
        Auth::requireLogin();
        layout('admin', 'admin/users/own-pin', [
            'title' => 'Change PIN',
            'hide_page_title' => true,
        ]);
    }

    public function saveOwnPin(): void
    {
        Auth::requireLogin();
        Csrf::verify();
        $input = static fn (string $key): string => is_string($_POST[$key] ?? null) ? $_POST[$key] : '';
        $newPin = $input('new_pin');
        $confirm = $input('confirm_pin');
        if (!PinService::valid($newPin)) {
            flash('error', 'Enter a new PIN with exactly 4 digits.');
            redirect('admin/account/pin');
        }
        if (!hash_equals($newPin, $confirm)) {
            flash('error', 'The new PINs do not match.');
            redirect('admin/account/pin');
        }
        $id = (int) Auth::id();
        $result = PinService::verify($id, $input('current_secret'), $newPin);
        if (!$result['ok']) {
            flash('error', $result['error']);
            redirect(!empty($result['locked']) ? 'admin/login' : 'admin/account/pin');
        }
        $user = Auth::user() ?: [];
        ShopActivity::log('staff', (string) (($user['full_name'] ?? '') ?: ($user['username'] ?? 'Staff')) . ' changed their own PIN', [
            'type' => 'user',
            'id' => $id,
        ]);
        flash('success', 'Your PIN has been saved.');
        redirect('admin/account/pin');
    }

    public function deviceStatus(): void
    {
        Auth::requirePermission('users.manage');
        $out = [];
        foreach (DeviceService::all() as $device) {
            $seen = (string) ($device['last_seen_at'] ?? '');
            $formatted = 'Never';
            if ($seen !== '') {
                $date = (new DateTimeImmutable($seen, new DateTimeZone('UTC')))->setTimezone(new DateTimeZone(date_default_timezone_get()));
                $day = $date->format('Y-m-d');
                $formatted = ($day === date('Y-m-d') ? 'Today' : ($day === date('Y-m-d', strtotime('yesterday')) ? 'Yesterday' : $date->format('M j'))) . ', ' . $date->format('g:i A');
            }
            $note = trim((string) ($device['battery_note'] ?? ''));
            $battery = preg_match('/^(\d{1,3})\s*%?$/', $note, $m) ? max(0, min(100, (int) $m[1])) : null;
            $out[] = [
                'id' => (int) $device['id'],
                'online' => DeviceService::isOnline($seen),
                'pending' => DeviceService::isPending($device),
                'peripheral' => DeviceService::isPeripheral($device),
                'seen' => $formatted,
                'battery' => $battery,
                'battery_note' => $note,
            ];
        }
        header('Cache-Control: no-store');
        json_response(['ok' => true, 'devices' => $out, 'checked' => date('g:i A')]);
    }

    public function addDevice(): void
    {
        Auth::requirePermission('users.manage');
        Csrf::verify();
        $input = static fn (string $key): string => is_string($_POST[$key] ?? null) ? $_POST[$key] : '';
        try {
            $type = $input('device_type');
            $connection = $input('connection');
            $isTill = $input('is_till') === '1';
            if ($isTill && !DeviceService::isPeripheral(['device_type' => $type])) {
                if (!Auth::can('pos.use') || !feature('pos')) {
                    throw new RuntimeException('You do not have access to use a device as a till.');
                }
            }
            $id = DeviceService::add($input('label'), $type, $connection, $isTill);
            ShopActivity::log('settings', 'Added device ' . trim($input('label')), ['type' => 'device', 'id' => $id]);
            if (DeviceService::isPeripheral(['device_type' => $type]) || $connection === 'current') {
                flash('success', 'Device saved.');
            } else {
                flash('success', 'Device added. Open its connection link on the other device to finish connecting it.');
            }
        } catch (RuntimeException $e) {
            flash('error', $e instanceof PDOException ? 'Could not add this device. Please try again.' : $e->getMessage());
            $_SESSION['_old'] = [
                'device_label' => $input('label'),
                'device_type' => $input('device_type'),
                'device_connection' => $input('connection'),
                'device_is_till' => $input('is_till'),
                'device_add_error' => '1',
            ];
        }
        redirect('admin/users?tab=devices');
    }

    public function renewDevicePairing(string $id): void
    {
        Auth::requirePermission('users.manage');
        Csrf::verify();
        try {
            DeviceService::renewPairing((int) $id);
            flash('success', 'New connection link created.');
        } catch (RuntimeException $e) {
            flash('error', $e->getMessage());
        }
        redirect('admin/users?tab=devices');
    }

    public function showDeviceConnect(): void
    {
        $code = is_string($_GET['code'] ?? null) ? DeviceService::normalizeCode($_GET['code']) : '';
        if (!Auth::check()) {
            $_SESSION['device_connect'] = ['shop' => Shop::id(), 'code' => $code];
            flash('error', 'Sign in to this shop to connect this device.');
            redirect('admin/login');
        }
        $device = $code !== '' ? DeviceService::findPending($code) : null;
        $current = null;
        $stmt = db()->prepare('SELECT label FROM devices WHERE token = :token');
        $stmt->execute(['token' => (string) ($_COOKIE[DeviceService::COOKIE] ?? '')]);
        $current = $stmt->fetchColumn() ?: null;
        header('Cache-Control: no-store');
        layout('admin', 'admin/users/device-connect', [
            'title' => 'Connect device',
            'hide_page_title' => true,
            'code' => $code,
            'device' => $device,
            'current_device' => $current,
        ]);
    }

    public function connectDevice(): void
    {
        Auth::requireLogin();
        Csrf::verify();
        $code = is_string($_POST['code'] ?? null) ? $_POST['code'] : '';
        try {
            $label = DeviceService::connect($code);
            unset($_SESSION['device_connect']);
            ShopActivity::log('settings', 'Connected device ' . $label);
            flash('success', $label . ' is connected.');
            redirect(Auth::can('users.manage') ? 'admin/users?tab=devices' : 'admin');
        } catch (RuntimeException $e) {
            flash('error', $e instanceof PDOException ? 'Could not connect this device. Please try again.' : $e->getMessage());
            redirect('admin/devices/connect');
        }
    }

    public function renameDevice(string $id): void
    {
        Auth::requirePermission('users.manage');
        Csrf::verify();
        try {
            DeviceService::rename((int) $id, (string) ($_POST['label'] ?? ''));
            flash('success', 'Device renamed.');
        } catch (Throwable $e) {
            flash('error', $e->getMessage());
        }
        redirect('admin/users?tab=devices');
    }

    public function forgetDevice(string $id): void
    {
        Auth::requirePermission('users.manage');
        Csrf::verify();
        DeviceService::forget((int) $id);
        flash('success', 'Device forgotten.');
        redirect('admin/users?tab=devices');
    }

    public function createRole(): void
    {
        Auth::requirePermission('users.manage');
        layout('admin', 'admin/users/role-form', [
            'title' => 'New role',
            'hide_page_title' => true,
            'role_key' => null,
            'role_data' => ['label' => '', 'description' => '', 'permissions' => []],
        ]);
    }

    public function editRole(string $key): void
    {
        Auth::requirePermission('users.manage');
        $presets = Permissions::presets();
        if (!isset($presets[$key])) {
            flash('error', 'Role not found.');
            redirect('admin/users?tab=roles');
        }
        layout('admin', 'admin/users/role-form', [
            'title' => $key === 'owner' ? 'Owner role' : 'Edit role',
            'hide_page_title' => true,
            'role_key' => $key,
            'role_data' => $presets[$key],
        ]);
    }

    public function storeRole(): void
    {
        $this->writeRole(null);
    }

    public function updateRole(string $key): void
    {
        $this->writeRole($key);
    }

    private function writeRole(?string $key): void
    {
        Auth::requirePermission('users.manage');
        Csrf::verify();
        $pdo = db();
        $back = $key === null ? 'admin/users/roles/new' : 'admin/users/roles/' . $key;
        try {
            $pdo->beginTransaction();
            setting_flush();
            $presets = Permissions::presets();
            if ($key === 'owner') {
                throw new RuntimeException('The owner role always has full access.');
            }
            if ($key !== null && !isset($presets[$key])) {
                throw new RuntimeException('Role not found.');
            }
            $label = is_string($_POST['label'] ?? null) ? trim($_POST['label']) : '';
            $description = is_string($_POST['description'] ?? null) ? trim($_POST['description']) : '';
            if ($label === '' || mb_strlen($label) > 60) {
                throw new RuntimeException('Enter a role name of up to 60 characters.');
            }
            if (mb_strlen($description) > 300) {
                throw new RuntimeException('Use a description of up to 300 characters.');
            }
            if (Permissions::labelExists($presets, $label, $key)) {
                throw new RuntimeException('A role with this name already exists.');
            }
            $permissions = Permissions::normalize($_POST['permissions'] ?? []);
            $previous = $key !== null ? $presets[$key]['permissions'] : [];
            $me = Auth::user() ?: [];
            if (($me['role'] ?? '') !== 'owner') {
                $changed = array_merge(array_diff($permissions, $previous), array_diff($previous, $permissions));
                foreach ($changed as $permission) {
                    if (!Auth::can($permission)) {
                        throw new RuntimeException('You can only change permissions that you have yourself.');
                    }
                }
                if ($key !== null && ($me['role'] ?? '') === $key && !in_array('users.manage', $permissions, true)) {
                    throw new RuntimeException('You cannot remove your own access to manage staff and roles.');
                }
            }
            $definitions = Permissions::definitions();
            $creating = $key === null;
            if ($key === null) {
                do {
                    $key = 'role_' . bin2hex(random_bytes(6));
                } while (isset($presets[$key]) || isset($definitions[$key]));
            }
            $definitions[$key] = ['label' => $label, 'description' => $description];
            $saved = json_decode((string) setting('security_role_permissions', '{}'), true);
            if (!is_array($saved)) {
                $saved = [];
            }
            $saved[$key] = $permissions;
            Setting::put([
                'security_role_definitions' => json_encode($definitions, JSON_UNESCAPED_UNICODE),
                'security_role_permissions' => json_encode($saved),
            ]);
            $pdo->prepare('UPDATE admin_users SET permissions_json = ? WHERE role = ?')
                ->execute([Permissions::encode($permissions), $key]);
            $pdo->commit();
            setting_flush();
            clear_old();
            ShopActivity::log('staff', ($creating ? 'Added role ' : 'Updated role ') . $label);
            flash('success', $creating ? 'Role added.' : 'Role saved.');
            redirect('admin/users?tab=roles');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            setting_flush();
            remember_old([
                'role_label' => is_string($_POST['label'] ?? null) ? $_POST['label'] : '',
                'role_description' => is_string($_POST['description'] ?? null) ? $_POST['description'] : '',
                'role_permissions' => Permissions::normalize($_POST['permissions'] ?? []),
            ]);
            flash('error', $e instanceof PDOException ? 'Could not save this role. Please try again.' : $e->getMessage());
            redirect($back);
        }
    }

    public function deleteRole(string $key): void
    {
        Auth::requirePermission('users.manage');
        Csrf::verify();
        $pdo = db();
        try {
            $pdo->beginTransaction();
            setting_flush();
            $presets = Permissions::presets();
            if ($key === 'owner' || !isset($presets[$key])) {
                throw new RuntimeException('This role cannot be deleted.');
            }
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM admin_users WHERE role = ?');
            $stmt->execute([$key]);
            if ((int) $stmt->fetchColumn() > 0) {
                throw new RuntimeException('Assign the employees in this role to another role before deleting it.');
            }
            if (!$this->viewerIsOwner()) {
                foreach ($presets[$key]['permissions'] as $permission) {
                    if (!Auth::can($permission)) {
                        throw new RuntimeException('You can only delete roles whose permissions you have yourself.');
                    }
                }
            }
            $definitions = Permissions::definitions();
            $definitions[$key] = ['deleted' => true];
            $saved = json_decode((string) setting('security_role_permissions', '{}'), true);
            if (!is_array($saved)) {
                $saved = [];
            }
            unset($saved[$key]);
            Setting::put([
                'security_role_definitions' => json_encode($definitions, JSON_UNESCAPED_UNICODE),
                'security_role_permissions' => json_encode($saved),
            ]);
            $pdo->commit();
            setting_flush();
            ShopActivity::log('staff', 'Deleted role ' . $presets[$key]['label']);
            flash('success', 'Role deleted.');
            redirect('admin/users?tab=roles');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            setting_flush();
            flash('error', $e instanceof PDOException ? 'Could not delete this role. Please try again.' : $e->getMessage());
            redirect('admin/users?tab=roles');
        }
    }

    public function create(): void
    {
        Auth::requirePermission('users.manage');
        Permissions::groupLegacyEmployees();
        layout('admin', 'admin/users/form', [
            'title' => 'Add employee',
            'hide_page_title' => true,
            'from_payroll' => ($_GET['from'] ?? '') === 'payroll',
            'member' => null,
            'presets' => Permissions::presets(),
            'catalog' => Permissions::catalog(),
            'can_add' => Shop::seatsAvailable(),
            'plan' => Shop::plan(),
        ]);
    }

    public function store(): void
    {
        Auth::requirePermission('users.manage');
        Csrf::verify();
        $fromPayroll = ($_POST['from'] ?? '') === 'payroll';
        try {
            $data = $this->payload(true);
            $employment = PayrollService::employmentData($_POST, null, $this->viewerIsOwner());
            if ((int) $data['login_enabled'] === 1 && (int) $data['is_active'] === 1 && !Shop::seatsAvailable()) {
                throw new RuntimeException('This package has no seats left. Upgrade the package, deactivate a user, or add this employee without login access.');
            }
            $pdo = db();
            $pdo->beginTransaction();
            try {
                $newId = AdminUser::create($data);
                $pdo->prepare('UPDATE admin_users SET login_enabled = ? WHERE id = ?')->execute([$data['login_enabled'], $newId]);
                PayrollService::saveEmployment($newId, $employment);
                $pdo->commit();
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $e;
            }
            ShopActivity::log('staff', 'Added user ' . ($data['full_name'] ?: $data['username']));
            clear_old();
            flash('success', 'Employee added.');
            redirect('admin/payroll?tab=employees');
        } catch (Throwable $e) {
            $old = $_POST;
            unset($old['password']);
            if (!$this->viewerIsOwner()) {
                unset($old['salary'], $old['pay_method']);
            }
            remember_old($old);
            flash('error', $e instanceof PDOException ? 'Could not save this employee. Please try again.' : $e->getMessage());
            redirect('admin/users/new' . ($fromPayroll ? '?from=payroll' : ''));
        }
    }

    public function edit(string $id): void
    {
        Auth::requirePermission('users.manage');
        Permissions::groupLegacyEmployees();
        $member = AdminUser::find((int) $id);
        if (!$member) {
            redirect('admin/payroll?tab=employees');
        }
        $editing = ($_GET['edit'] ?? '') === '1';
        layout('admin', 'admin/users/form', [
            'title' => $editing ? 'Edit employee' : 'Employee details',
            'employee_editing' => $editing,
            'hide_page_title' => true,
            'from_payroll' => ($_GET['from'] ?? '') === 'payroll',
            'member' => $member,
            'presets' => Permissions::presets(),
            'catalog' => Permissions::catalog(),
            'can_add' => true,
            'plan' => Shop::plan(),
        ]);
    }

    public function update(string $id): void
    {
        Auth::requirePermission('users.manage');
        Csrf::verify();
        $member = AdminUser::find((int) $id);
        if (!$member) {
            redirect('admin/payroll?tab=employees');
        }
        $fromPayroll = ($_POST['from'] ?? '') === 'payroll';
        try {
            $data = $this->payload(false, $member);
            $employment = PayrollService::employmentData($_POST, $member, $this->viewerIsOwner());
            if (($member['role'] ?? '') === 'owner') {
                $data['role'] = 'owner';
                $data['permissions_json'] = Permissions::encode(Permissions::allKeys());
                $data['is_active'] = 1;
                $data['login_enabled'] = 1;
            }
            $wasSeat = (int) $member['is_active'] === 1 && (int) ($member['login_enabled'] ?? 1) === 1;
            $isSeat = (int) $data['is_active'] === 1 && (int) $data['login_enabled'] === 1;
            if (!$wasSeat && $isSeat && !Shop::seatsAvailable()) {
                throw new RuntimeException('This package has no seats left. Upgrade the package or deactivate a user.');
            }
            if ((int) $member['id'] === (int) Auth::id() && ((int) $data['login_enabled'] !== 1 || (int) $data['is_active'] !== 1)) {
                throw new RuntimeException('You cannot disable your own account.');
            }
            $password = (int) $data['login_enabled'] === 1 ? (string) ($_POST['password'] ?? '') : '';
            if ($password !== '' && strlen($password) < 8) {
                throw new RuntimeException('Use a password of at least 8 characters.');
            }
            $pdo = db();
            $pdo->beginTransaction();
            try {
                AdminUser::update((int) $id, $data);
                $pdo->prepare('UPDATE admin_users SET login_enabled = ? WHERE id = ?')->execute([$data['login_enabled'], (int) $id]);
                if ($password !== '') {
                    AdminUser::updatePassword((int) $id, password_hash($password, PASSWORD_DEFAULT));
                }
                if ((int) $data['login_enabled'] === 0 && (int) ($member['login_enabled'] ?? 1) === 1) {
                    $pdo->prepare('UPDATE admin_users SET password_hash = ?, pin_hash = NULL WHERE id = ?')
                        ->execute(['!' . bin2hex(random_bytes(32)), (int) $id]);
                }
                PayrollService::saveEmployment((int) $id, $employment);
                $pdo->commit();
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $e;
            }
            ShopActivity::log('staff', 'Updated user ' . ($member['full_name'] ?: $member['username']), [
                'type' => 'user',
                'id' => (int) $id,
            ]);
            clear_old();
            flash('success', 'Employee saved.');
            redirect('admin/users/' . (int) $id . ($fromPayroll ? '?from=payroll' : ''));
        } catch (Throwable $e) {
            $old = $_POST;
            unset($old['password']);
            if (!$this->viewerIsOwner()) {
                unset($old['salary'], $old['pay_method']);
            }
            remember_old($old);
            flash('error', $e instanceof PDOException ? 'Could not save this employee. Please try again.' : $e->getMessage());
            redirect('admin/users/' . $id . '?edit=1' . ($fromPayroll ? '&from=payroll' : ''));
        }
    }

    public function destroy(string $id): void
    {
        Auth::requirePermission('users.manage');
        Csrf::verify();
        $member = AdminUser::find((int) $id);
        if (!$member) {
            redirect('admin/payroll?tab=employees');
        }
        if (($member['role'] ?? '') === 'owner' && AdminUser::countOwners() <= 1) {
            flash('error', 'The last owner cannot be deleted.');
            redirect('admin/payroll?tab=employees');
        }
        if ((int) $member['id'] === (int) Auth::id()) {
            flash('error', 'You cannot delete your own account.');
            redirect('admin/payroll?tab=employees');
        }
        AdminUser::delete((int) $id);
        flash('success', 'User deleted.');
        redirect('admin/payroll?tab=employees');
    }

    /** @param array<string, mixed>|null $existing */
    private function payload(bool $creating, ?array $existing = null): array
    {
        $username = trim((string) ($_POST['username'] ?? ''));
        $fullName = trim((string) ($_POST['full_name'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $role = $_POST['role'] ?? ($existing['role'] ?? '');
        $presets = Permissions::presets();
        $isOwnerMember = ($existing['role'] ?? '') === 'owner';
        if ($isOwnerMember) {
            $role = 'owner';
        } elseif (!is_string($role) || $role === 'owner' || !isset($presets[$role])) {
            throw new RuntimeException('Choose a role for this employee.');
        }
        $previousLogin = $existing ? (int) ($existing['login_enabled'] ?? 1) : 1;
        $loginEnabled = isset($_POST['login_enabled']) ? ((string) $_POST['login_enabled'] === '1' ? 1 : 0) : $previousLogin;
        if ($isOwnerMember) {
            $loginEnabled = 1;
        }
        $perms = $presets[$role]['permissions'];
        if (!$this->viewerIsOwner() && (!$existing || (string) $existing['role'] !== $role)) {
            $previous = $existing ? Permissions::normalize($existing['permissions_json'] ?? []) : [];
            $changed = array_merge(array_diff($perms, $previous), array_diff($previous, $perms));
            foreach ($changed as $permission) {
                if (!Auth::can($permission)) {
                    throw new RuntimeException('You can only change permissions that you have yourself.');
                }
            }
            if ($existing && (int) $existing['id'] === (int) Auth::id() && !in_array('users.manage', $perms, true)) {
                throw new RuntimeException('You cannot remove your own access to manage staff and roles.');
            }
        }
        if (!$loginEnabled) {
            if ($fullName === '') {
                throw new RuntimeException('Enter the employee name.');
            }
            $username = $existing ? (string) $existing['username'] : AdminUser::internalUsername();
        } elseif ($username === '' || !preg_match('/^[a-zA-Z0-9._@+-]+$/', $username)) {
            throw new RuntimeException('Choose a username with letters, numbers, and . _ @ + -.');
        }
        if ($loginEnabled && Shop::usernameTaken($username, Shop::id(), $existing ? (int) $existing['id'] : null)) {
            throw new RuntimeException('That username is already in use.');
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Enter a valid email address.');
        }
        $password = (string) ($_POST['password'] ?? '');
        if ($loginEnabled && ($creating || !$previousLogin) && strlen($password) < 8) {
            throw new RuntimeException('Use a password of at least 8 characters.');
        }
        return [
            'login_enabled' => $loginEnabled,
            'username' => $username,
            'full_name' => $fullName,
            'email' => $email,
            'role' => $role === 'owner' ? 'owner' : $role,
            'permissions_json' => Permissions::encode($perms),
            'is_active' => !empty($_POST['is_active']) ? 1 : 0,
            'password_hash' => $creating ? ($loginEnabled ? password_hash($password, PASSWORD_DEFAULT) : '!' . bin2hex(random_bytes(32))) : '',
            'created_by' => Auth::id(),
        ];
    }

    private function viewerIsOwner(): bool
    {
        return (Auth::user()['role'] ?? '') === 'owner';
    }
}
