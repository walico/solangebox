<?php
$deviceIcon = static function (string $name): string {
    $paths = [
        'monitor' => '<rect x="3" y="4" width="18" height="13" rx="2"/><path d="M8 21h8m-4-4v4"/>',
        'phone' => '<rect x="7" y="2" width="10" height="20" rx="2"/><path d="M11 18h2"/>',
        'printer' => '<path d="M6 9V3h12v6M6 17H4a2 2 0 0 1-2-2v-4a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v4a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="7"/>',
        'card' => '<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/>',
        'scanner' => '<path d="M4 8V4h4m8 0h4v4m0 8v4h-4M8 20H4v-4M7 8v8m3-8v8m4-8v8m3-8v8"/>',
        'wifi' => '<path d="M2.5 8.5a14 14 0 0 1 19 0M5.5 12a9.5 9.5 0 0 1 13 0M8.5 15.5a5 5 0 0 1 7 0"/><circle cx="12" cy="19" r=".8"/>',
        'edit' => '<path d="m15 5 4 4M4 20l4-1L20 7a2.8 2.8 0 0 0-4-4L4 15v5Z"/>',
        'refresh' => '<path d="M20 7v5h-5M4 17v-5h5"/><path d="M6.1 7a7 7 0 0 1 11.6-1L20 12M4 12l2.3 6a7 7 0 0 0 11.6-1"/>',
        'warning' => '<path d="m12 3 10 18H2L12 3Z"/><path d="M12 9v5m0 3h.01"/>',
    ];
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($paths[$name] ?? '') . '</svg>';
};
$deviceTime = static function (?string $value): string {
    if (!$value) return 'Never';
    $date = (new DateTimeImmutable($value, new DateTimeZone('UTC')))->setTimezone(new DateTimeZone(date_default_timezone_get()));
    $day = $date->format('Y-m-d');
    if ($day === date('Y-m-d')) return 'Today, ' . $date->format('g:i A');
    if ($day === date('Y-m-d', strtotime('yesterday'))) return 'Yesterday, ' . $date->format('g:i A');
    return $date->format('M j, g:i A');
};
$deviceBattery = static function (?string $note): ?int {
    $note = trim((string) $note);
    if (preg_match('/^(\d{1,3})\s*%?$/', $note, $m)) {
        return max(0, min(100, (int) $m[1]));
    }
    return null;
};
$deviceList = $devices;
usort($deviceList, static fn($a, $b) => (int) $a['id'] <=> (int) $b['id']);
$deviceOnlineCount = 0;
$deviceLowCount = 0;
foreach ($deviceList as $device) {
    if (DeviceService::isOnline($device['last_seen_at'] ?? null)) $deviceOnlineCount++;
    $battery = $deviceBattery($device['battery_note'] ?? null);
    if ($battery !== null && $battery < 20) $deviceLowCount++;
}
$deviceTotal = count($deviceList);
$deviceOfflineCount = count(array_filter($deviceList, static fn($d) => DeviceService::isOffline($d)));
$deviceHost = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
$deviceOrigin = (request_is_https() ? 'https://' : 'http://') . $deviceHost;
$deviceAddError = old('device_add_error') === '1';
$deviceOld = [
    'label' => (string) old('device_label', ''),
    'type' => (string) old('device_type', 'computer'),
    'connection' => (string) old('device_connection', 'other'),
    'till' => (string) old('device_is_till', '0'),
];
if ($deviceAddError) clear_old();
?>
<section class="devices-section" data-devices data-status-url="<?= e(url('admin/devices/status')) ?>">
    <div class="devices-toolbar">
        <div class="security-filters" role="group" aria-label="Filter devices">
            <?php foreach (['all' => ['All', $deviceTotal], 'online' => ['Online', $deviceOnlineCount], 'offline' => ['Offline', $deviceOfflineCount], 'low' => ['Low battery', $deviceLowCount]] as $key => [$label, $count]): ?>
                <button type="button" class="<?= $key === 'all' ? 'is-active' : '' ?>" data-device-filter="<?= e($key) ?>" aria-pressed="<?= $key === 'all' ? 'true' : 'false' ?>"><?= e($label) ?> <b data-device-count="<?= e($key) ?>"><?= (int) $count ?></b></button>
            <?php endforeach; ?>
        </div>
        <div class="devices-toolbar-actions">
            <p class="devices-checked" data-devices-checked><?= $deviceOnlineCount ?> of <?= $deviceTotal ?> answering · checked <?= e(date('g:i A')) ?></p>
            <a class="board-ghost devices-connect" href="<?= e(url('admin/devices/connect')) ?>">Connect this browser</a>
            <button type="button" class="board-export devices-add" data-device-add-open><?= admin_icon('plus') ?> Add device</button>
        </div>
    </div>
    <div class="devices-grid">
        <?php foreach ($deviceList as $device): ?>
            <?php
            $online = DeviceService::isOnline($device['last_seen_at'] ?? null);
            $pending = DeviceService::isPending($device);
            $peripheral = DeviceService::isPeripheral($device);
            $deviceType = (string) ($device['device_type'] ?? '');
            $battery = $deviceBattery($device['battery_note'] ?? null);
            $batteryNote = trim((string) ($device['battery_note'] ?? ''));
            $label = (string) ($device['label'] ?: 'Browser');
            $type = strtolower($label . ' ' . ($device['user_agent'] ?? ''));
            $icon = 'monitor';
            if ($deviceType !== '') {
                $icon = ['computer' => 'monitor', 'mobile' => 'phone', 'printer' => 'printer', 'scanner' => 'scanner', 'card' => 'card'][$deviceType] ?? 'monitor';
            } elseif (preg_match('/printer/', strtolower($label))) $icon = 'printer';
            elseif (preg_match('/card reader/', strtolower($label))) $icon = 'card';
            elseif (preg_match('/scanner|barcode/', strtolower($label))) $icon = 'scanner';
            elseif (preg_match('/iphone|android|mobile|ipad/', $type)) $icon = 'phone';
            $isCurrent = hash_equals((string) ($_COOKIE[DeviceService::COOKIE] ?? ''), (string) $device['token']);
            $person = (string) ($device['full_name'] ?: ($device['username'] ?: ''));
            $browser = DeviceService::browserName($device['user_agent'] ?? null);
            $details = array_unique(array_filter([$shop, $browser, $peripheral ? (DeviceService::types()[$deviceType] ?? '') : '', $person, !empty($device['is_till']) ? 'Till' : '', $isCurrent ? 'This device' : '']));
            $statusText = $peripheral ? 'Registered' : ($pending ? 'Waiting' : ($online ? 'Online' : 'Offline'));
            $offlineText = $peripheral ? '' : ($pending ? 'Waiting for this device to connect.' : 'Offline since ' . $deviceTime($device['last_seen_at'] ?? null));
            $pairCode = (string) ($device['pairing_code'] ?? '');
            $pairLink = $pending ? $deviceOrigin . url('admin/devices/connect?code=' . rawurlencode($pairCode)) : '';
            $pairExpired = $pending && (string) $device['pairing_expires_at'] < gmdate('Y-m-d H:i:s');
            ?>
            <article class="device-card <?= $online ? 'is-online' : 'is-offline' ?> <?= $pending || $peripheral ? 'is-untracked' : '' ?>" data-device-card="<?= (int) $device['id'] ?>" data-pending="<?= $pending ? '1' : '0' ?>" data-peripheral="<?= $peripheral ? '1' : '0' ?>" data-online="<?= $online ? '1' : '0' ?>" data-low="<?= $battery !== null && $battery < 20 ? '1' : '0' ?>" data-current="<?= $isCurrent ? '1' : '0' ?>">
                <div class="device-card-head">
                    <span class="device-card-icon"><?= $deviceIcon($icon) ?></span>
                    <div class="device-card-title">
                        <h2 title="<?= e($label) ?>"><?= e($label) ?></h2>
                        <p title="<?= e(implode(' · ', $details)) ?>"><?= e(implode(' · ', $details)) ?></p>
                    </div>
                    <span class="device-status"><i></i><span data-device-status><?= e($statusText) ?></span></span>
                </div>
                <div class="device-card-info">
                    <div class="device-battery">
                        <span>Battery</span>
                        <div class="device-battery-value">
                            <?php if ($battery !== null): ?>
                                <span class="device-battery-track"><i class="<?= $battery < 20 ? 'is-low' : '' ?>" style="width:<?= $battery ?>%"></i></span>
                                <strong><?= $battery ?>%</strong>
                            <?php else: ?>
                                <strong><?= e($batteryNote !== '' ? $batteryNote : 'Not reported') ?></strong>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="device-last-seen">
                        <span>Last seen</span>
                        <strong data-device-seen><?= e($deviceTime($device['last_seen_at'] ?? null)) ?></strong>
                    </div>
                </div>
                <div class="device-card-notice">
                <div class="device-offline-note" data-device-offline <?= $online || $peripheral ? 'hidden' : '' ?>>
                    <?= $deviceIcon('warning') ?><span data-device-offline-text><?= e($offlineText) ?></span>
                </div>
                <p class="device-ping-result" data-device-result role="status" hidden></p>
                </div>
                <?php if ($pending): ?>
                    <div class="device-pairing">
                        <?php if ($pairExpired): ?>
                            <p>The connection link has expired.</p>
                        <?php else: ?>
                            <p>Open the connection link on the other device, or enter this code there:</p>
                            <strong class="device-pairing-code"><?= e(substr($pairCode, 0, 5) . '-' . substr($pairCode, 5)) ?></strong>
                            <div class="device-pairing-actions">
                                <button type="button" class="device-action" data-device-copy="<?= e($pairLink) ?>">Copy connection link</button>
                            </div>
                        <?php endif; ?>
                        <form method="post" action="<?= e(url('admin/devices/' . $device['id'] . '/pairing')) ?>">
                            <?= Csrf::field() ?>
                            <button type="submit" class="device-action">Create new link</button>
                        </form>
                        <p class="device-copy-result" role="status" data-device-copy-result></p>
                    </div>
                <?php endif; ?>
                <div class="device-card-actions">
                    <?php if (!$online && !$pending && !$peripheral): ?>
                        <?php if ($isCurrent && Auth::can('pos.use') && feature('pos')): ?>
                            <form method="post" action="<?= e(url('admin/users/reconnect')) ?>">
                                <?= Csrf::field() ?>
                                <button type="submit" class="device-action device-reconnect"><?= $deviceIcon('refresh') ?> Reconnect</button>
                            </form>
                        <?php else: ?>
                            <button type="button" class="device-action device-reconnect" data-device-ping data-reconnect="1"><?= $deviceIcon('refresh') ?> Reconnect</button>
                        <?php endif; ?>
                    <?php endif; ?>
                    <?php if (!$pending && !$peripheral): ?>
                        <button type="button" class="device-action" data-device-ping><?= $deviceIcon('wifi') ?> Ping</button>
                    <?php endif; ?>
                    <button type="button" class="device-action" data-device-rename="<?= (int) $device['id'] ?>" data-device-name="<?= e($label) ?>" data-action="<?= e(url('admin/devices/' . $device['id'] . '/rename')) ?>"><?= $deviceIcon('edit') ?> Rename</button>
                    <form method="post" action="<?= e(url('admin/devices/' . $device['id'] . '/forget')) ?>" class="device-forget" data-device-forget>
                        <?= Csrf::field() ?>
                        <button type="submit" class="device-action" aria-label="Forget <?= e($label) ?>">Forget</button>
                    </form>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
    <article class="board-card devices-empty" data-devices-empty <?= $deviceTotal ? 'hidden' : '' ?>><?= $deviceTotal ? 'No devices match this filter.' : 'No devices registered yet.' ?></article>
</section>
<div class="board-page managed-page admin-form-page" id="device-rename-modal" hidden>
    <div class="pay-card shortcuts-card">
        <div class="pay-head">
            <h2 id="device-rename-title">Rename device</h2>
            <button type="button" class="icon-btn" data-device-rename-close aria-label="Close">×</button>
        </div>
        <form class="stack-form" method="post" action="">
            <?= Csrf::field() ?>
            <label>Device name <input type="text" name="label" maxlength="100" required></label>
            <button class="btn btn-ink" type="submit">Save name</button>
        </form>
    </div>
</div>

<div class="board-page managed-page admin-form-page" id="device-add-modal" <?= $deviceAddError ? '' : 'hidden' ?>>
    <div class="pay-card shortcuts-card">
        <div class="pay-head">
            <h2 id="device-add-title">Add device</h2>
            <button type="button" class="icon-btn" data-device-add-close aria-label="Close">×</button>
        </div>
        <form class="stack-form" method="post" action="<?= e(url('admin/devices')) ?>">
            <?= Csrf::field() ?>
            <label>Device name <input type="text" name="label" maxlength="100" placeholder="Front counter" value="<?= e($deviceOld['label']) ?>" required></label>
            <label>Device type
                <select name="device_type" required>
                    <?php foreach (DeviceService::types() as $value => $name): ?>
                        <option value="<?= e($value) ?>" <?= $deviceOld['type'] === $value ? 'selected' : '' ?>><?= e($name) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label data-device-browser-field>Connect
                <select name="connection">
                    <option value="other" <?= $deviceOld['connection'] !== 'current' ? 'selected' : '' ?>>Another computer, phone, or tablet</option>
                    <option value="current" <?= $deviceOld['connection'] === 'current' ? 'selected' : '' ?>>This browser (update its existing entry)</option>
                </select>
            </label>
            <?php if (Auth::can('pos.use') && feature('pos')): ?>
                <label data-device-browser-field>Use as a till
                    <select name="is_till">
                        <option value="0" <?= $deviceOld['till'] !== '1' ? 'selected' : '' ?>>No</option>
                        <option value="1" <?= $deviceOld['till'] === '1' ? 'selected' : '' ?>>Yes</option>
                    </select>
                </label>
            <?php endif; ?>
            <p class="muted" data-device-add-help>After saving, open the connection link on the other device and sign in to this shop.</p>
            <button class="btn btn-ink" type="submit">Add device</button>
        </form>
    </div>
</div>
