<?php
$activityLabels = ['sale' => 'Sale', 'refund' => 'Refund', 'cash' => 'Cash', 'stock' => 'Stock', 'staff' => 'Staff', 'settings' => 'Settings', 'signin' => 'Sign-in'];
$activityCounts = $activity_counts;
if (!empty($who)) {
    $activityCounts = array_fill_keys(array_merge(['all'], array_keys($activityLabels)), 0);
    $stmt = db()->prepare('SELECT kind, COUNT(*) AS c FROM shop_activity WHERE user_id = :who GROUP BY kind');
    $stmt->execute(['who' => (int) $who]);
    foreach ($stmt->fetchAll() as $row) {
        $activityCounts[$row['kind']] = (int) $row['c'];
        $activityCounts['all'] += (int) $row['c'];
    }
}
$activityTotal = (int) ($activityCounts[($kind ?? '') !== '' ? $kind : 'all'] ?? count($activity));
$grouped = [];
foreach ($activity as $row) {
    $date = (new DateTimeImmutable((string) $row['created_at'], new DateTimeZone('UTC')))->setTimezone(new DateTimeZone(date_default_timezone_get()));
    $row['_date'] = $date;
    $grouped[$date->format('Y-m-d')][] = $row;
}
$activityLink = static fn (string $k): string => url('admin/users?tab=activity' . ($k !== '' ? '&kind=' . $k : '') . (!empty($who) ? '&who=' . (int) $who : ''));
?>
<article class="board-card security-card security-activity">
    <div class="security-card-head activity-head">
        <div>
            <h2>Everything that happened</h2>
            <p><?= $activityTotal ?> <?= $activityTotal === 1 ? 'entry' : 'entries' ?>, newest first · kept for 90 days<?= $activityTotal > count($activity) ? ' · showing the latest ' . count($activity) : '' ?></p>
        </div>
        <form method="get" action="<?= e(url('admin/users')) ?>">
            <input type="hidden" name="tab" value="activity">
            <?php if (!empty($kind)): ?><input type="hidden" name="kind" value="<?= e($kind) ?>"><?php endif; ?>
            <select class="security-role" name="who" aria-label="Filter activity by person" onchange="this.form.submit()">
                <option value="">Everyone</option>
                <?php foreach ($all_users as $person): ?>
                    <option value="<?= (int) $person['id'] ?>" <?= (int) ($who ?? 0) === (int) $person['id'] ? 'selected' : '' ?>><?= e($person['full_name'] ?: $person['username']) ?></option>
                <?php endforeach; ?>
            </select>
            <noscript><button type="submit">Filter</button></noscript>
        </form>
    </div>
    <nav class="security-filters activity-filters" aria-label="Filter activity by type">
        <a href="<?= e($activityLink('')) ?>" class="<?= ($kind ?? '') === '' ? 'is-active' : '' ?>">All <b><?= (int) $activityCounts['all'] ?></b></a>
        <?php foreach ($activityLabels as $k => $label): ?>
            <a href="<?= e($activityLink($k)) ?>" class="<?= ($kind ?? '') === $k ? 'is-active' : '' ?>"><?= e($label) ?> <b><?= (int) ($activityCounts[$k] ?? 0) ?></b></a>
        <?php endforeach; ?>
    </nav>
    <?php if (!$grouped): ?><p class="security-activity-empty">No activity matches these filters.</p><?php endif; ?>
    <?php foreach ($grouped as $day => $rows): ?>
        <?php
        $recentDay = $day === date('Y-m-d') || $day === date('Y-m-d', strtotime('yesterday'));
        $dayLabel = $day === date('Y-m-d') ? 'Today' : ($recentDay ? 'Yesterday' : $rows[0]['_date']->format('D, M j'));
        ?>
        <section class="security-activity-day">
            <h3><?= e($dayLabel) ?> <span><?= count($rows) ?> <?= count($rows) === 1 ? 'entry' : 'entries' ?></span></h3>
            <ol>
                <?php foreach ($rows as $row): ?>
                    <?php
                    $actor = (string) ($row['full_name'] ?: ($row['username'] ?: 'System'));
                    $rowKind = (string) $row['kind'];
                    $tone = abs((int) ($row['user_id'] ?? 0)) % 6;
                    ?>
                    <li>
                        <span class="security-activity-avatar tone-<?= $tone ?>" aria-hidden="true"><?= e($initials(['full_name' => $actor, 'username' => $actor])) ?></span>
                        <div class="security-activity-text">
                            <strong><?= e($row['summary']) ?></strong>
                            <small><?= e($actor) ?> · <?= e($row['_date']->format($recentDay ? 'g:i A' : 'M j, g:i A')) ?></small>
                        </div>
                        <span class="security-activity-tag kind-<?= e($rowKind) ?>"><i></i><?= e($activityLabels[$rowKind] ?? ucfirst($rowKind)) ?></span>
                    </li>
                <?php endforeach; ?>
            </ol>
        </section>
    <?php endforeach; ?>
</article>
