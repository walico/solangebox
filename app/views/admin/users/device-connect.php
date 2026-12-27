<div class="board-page security-page">
    <header class="board-hero">
        <div>
            <h1>Connect device</h1>
            <p>Link this browser to a device added by your shop admin.</p>
        </div>
        <div class="board-hero-actions">
            <a class="board-ghost" href="<?= e(url(Auth::can('users.manage') ? 'admin/users?tab=devices' : 'admin')) ?>">Back</a>
        </div>
    </header>
    <article class="board-card device-connect-card">
        <?php if ($device): ?>
            <h2>Connect as <?= e((string) $device['label']) ?></h2>
            <p>
                <?= e(DeviceService::types()[(string) $device['device_type']] ?? 'Device') ?>
                · <?= e((string) setting('shop_name', 'Shop')) ?>
                <?= !empty($device['is_till']) ? ' · Till' : '' ?>
            </p>
            <?php if ($current_device): ?>
                <p>This will replace this browser’s current entry, <strong><?= e((string) $current_device) ?></strong>, so the browser appears only once.</p>
            <?php endif; ?>
            <form method="post" action="<?= e(url('admin/devices/connect')) ?>">
                <?= Csrf::field() ?>
                <input type="hidden" name="code" value="<?= e($code) ?>">
                <button class="btn btn-ink" type="submit">Connect this browser</button>
            </form>
        <?php else: ?>
            <?php if ($code !== ''): ?>
                <p class="flash flash-err">This connection link is invalid, expired, or already used. Ask the shop admin for a new link.</p>
            <?php endif; ?>
            <h2>Enter connection code</h2>
            <p>The code is shown on the device card in Security → Devices.</p>
            <form class="stack-form" method="get" action="<?= e(url('admin/devices/connect')) ?>">
                <label>Connection code <input type="text" name="code" maxlength="20" autocomplete="off" autocapitalize="characters" placeholder="ABCDE-FGHJK" required></label>
                <button class="btn btn-ink" type="submit">Continue</button>
            </form>
        <?php endif; ?>
    </article>
</div>
