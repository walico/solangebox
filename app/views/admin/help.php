<?php
$query = static function (array $overrides) use ($q, $topic, $status): string {
    $params = array_filter(['q' => $q, 'topic' => $topic, 'status' => $status], static fn ($v) => $v !== '');
    foreach ($overrides as $key => $value) {
        if ($value === '' || $value === null) {
            unset($params[$key]);
        } else {
            $params[$key] = $value;
        }
    }
    $qs = http_build_query($params);
    return 'admin/help' . ($qs !== '' ? '?' . $qs : '');
};
?>
<div class="board-page help-page">
    <header class="help-hero">
        <h1>Help centre</h1>
        <p>Answers for the till, the drawer, and the rest of the shop.</p>
        <form class="board-search help-search" method="get" action="<?= e(url('admin/help')) ?>">
            <?= admin_icon('search') ?>
            <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search answers">
        </form>
        <nav class="cat-pills">
            <a href="<?= e(url($query(['topic' => '']))) ?>" class="<?= $topic === '' ? 'is-active' : '' ?>">All topics</a>
            <?php foreach ($topics as $item): ?>
                <a href="<?= e(url($query(['topic' => $item]))) ?>" class="<?= $topic === $item ? 'is-active' : '' ?>"><?= e($item === 'members' ? 'Customers' : ucfirst($item)) ?></a>
            <?php endforeach; ?>
        </nav>
    </header>
    <div class="help-links">
        <a class="board-card" href="<?= e(url('admin/pos')) ?>"><strong>Open the register</strong><span>Start a sale or resume a parked ticket.</span></a>
        <a class="board-card" href="<?= e(url('admin/payouts?tab=drawer')) ?>"><strong>Count the drawer</strong><span>Pay in, pay out, and save a count.</span></a>
        <a class="board-card" href="<?= e(url('admin/orders?tab=returns')) ?>"><strong>Handle a return</strong><span>Approve or decline waiting requests.</span></a>
        <a class="board-card" href="<?= e(url('admin/settings')) ?>"><strong>Shop settings</strong><span>Receipt, alerts and store details.</span></a>
    </div>
    <article class="board-card">
        <div class="board-card-head"><div><h2>Common questions</h2></div></div>
        <div class="help-accordion">
            <?php if (!$articles): ?><p class="empty">No answers match that search.</p><?php endif; ?>
            <?php foreach ($articles as $i => $article): ?>
                <details <?= $i === 0 ? 'open' : '' ?>>
                    <summary><?= e($article['q']) ?></summary>
                    <p><?= e($article['a']) ?></p>
                </details>
            <?php endforeach; ?>
        </div>
    </article>
    <div class="settings-split">
        <form class="board-card stack-form" method="post" action="<?= e(url('admin/help')) ?>">
            <?= Csrf::field() ?>
            <h2>Contact support</h2>
            <label>Topic
                <select name="topic">
                    <?php foreach ($topics as $item): ?>
                        <option value="<?= e($item) ?>"><?= e($item === 'members' ? 'Customers' : ucfirst($item)) ?></option>
                    <?php endforeach; ?>
                    <option value="general">General</option>
                </select>
            </label>
            <label>Subject <input type="text" name="subject" maxlength="120" required></label>
            <label>Message
                <textarea name="body" rows="5" maxlength="2000" required data-help-body></textarea>
                <small><span data-help-count>0</span>/2000</small>
            </label>
            <button class="btn btn-ink" type="submit">Send request</button>
        </form>
        <article class="board-card">
            <div class="board-card-head"><div><h2>Your requests</h2></div></div>
            <div class="range-pills">
                <a href="<?= e(url($query(['status' => '']))) ?>" class="<?= $status === '' ? 'is-active' : '' ?>">All</a>
                <a href="<?= e(url($query(['status' => 'open']))) ?>" class="<?= $status === 'open' ? 'is-active' : '' ?>">Open</a>
                <a href="<?= e(url($query(['status' => 'answered']))) ?>" class="<?= $status === 'answered' ? 'is-active' : '' ?>">Answered</a>
                <a href="<?= e(url($query(['status' => 'closed']))) ?>" class="<?= $status === 'closed' ? 'is-active' : '' ?>">Closed</a>
            </div>
            <ul class="plain-list">
                <?php if (!$requests): ?><li class="muted">No requests yet.</li><?php endif; ?>
                <?php foreach ($requests as $row): ?>
                    <li>
                        <strong><?= e($row['subject']) ?></strong>
                        <span><?= e($row['reference']) ?> · <?= e(ucfirst((string) $row['status'])) ?></span>
                        <small><?= e($row['created_at']) ?></small>
                    </li>
                <?php endforeach; ?>
            </ul>
        </article>
    </div>
</div>
