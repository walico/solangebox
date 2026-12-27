<div class="board-page archive-page">
    <header class="board-hero">
        <div>
            <h1>Z-<?= (int) $report['z_number'] ?></h1>
            <p><?= e(date('l j F Y', strtotime((string) $report['day']))) ?> · closed by <?= e($report['closed_by'] ?: '—') ?></p>
        </div>
        <div class="board-hero-actions">
            <a class="btn btn-ghost board-ghost" href="<?= e(url('admin/archive')) ?>">Closed days</a>
            <button class="btn btn-terracotta board-export" type="button" onclick="window.print()">Print</button>
        </div>
    </header>
    <div class="insight-kpis">
        <article class="insight-kpi tone-peach"><span>Net</span><strong><?= e(money((int) $report['net'])) ?></strong><small><?= (int) $report['sales_count'] ?> sales</small></article>
        <article class="insight-kpi tone-sage"><span>Cash</span><strong><?= e(money((int) $report['cash'])) ?></strong><small>Till cash</small></article>
        <article class="insight-kpi tone-cream"><span>Card</span><strong><?= e(money((int) $report['card'])) ?></strong><small>Other <?= e(money((int) $report['other'])) ?></small></article>
        <article class="insight-kpi tone-sky"><span>Variance</span><strong><?= e(money((int) $report['variance'])) ?></strong><small>Counted <?= e(money((int) $report['counted_cash'])) ?></small></article>
    </div>
    <article class="board-card">
        <table class="insight-table">
            <tbody>
                <tr><th>Expected cash</th><td class="num"><?= e(money((int) $report['expected_cash'])) ?></td></tr>
                <tr><th>Counted cash</th><td class="num"><?= e(money((int) $report['counted_cash'])) ?></td></tr>
                <tr><th>Refunds</th><td class="num"><?= e(money((int) $report['refunds'])) ?></td></tr>
                <tr><th>Session</th><td class="num">#<?= (int) $report['pos_session_id'] ?></td></tr>
            </tbody>
        </table>
    </article>
</div>
