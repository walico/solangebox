<div class="admin-toolbar">
    <form method="get" action="<?= e(url('admin/finance')) ?>">
        <input type="date" name="from" value="<?= e($finance['from']) ?>">
        <input type="date" name="to" value="<?= e($finance['to']) ?>">
        <button class="btn btn-ghost" type="submit">Apply</button>
    </form>
    <a class="btn btn-gold" href="<?= e(url('admin/finance/export?from=' . urlencode($finance['from']) . '&to=' . urlencode($finance['to']))) ?>">Export expenses</a>
</div>
<section class="kpi-row" style="margin-bottom:16px">
    <?php
    $cards = [
        ['Revenue', money($finance['revenue'])],
        ['Expenses', money($finance['expenses'])],
        ['Net profit', money($finance['profit'])],
        ['Average order', money($finance['aov'])],
    ];
    foreach ($cards as [$label, $value]):
    ?>
        <article class="dash-card kpi-card">
            <span class="kpi-label"><?= e($label) ?></span>
            <strong class="kpi-value"><?= e($value) ?></strong>
        </article>
    <?php endforeach; ?>
</section>
<div class="dash-row-2">
    <article class="dash-card">
        <div class="dash-card-head"><h2>Revenue and expenses</h2></div>
        <div class="chart-legend">
            <span><i style="background:#7b7ff6"></i> Revenue</span>
            <span><i style="background:#3ecf8e"></i> Expenses</span>
        </div>
        <?php admin_partial('chart-line', ['series' => $finance['series']]); ?>
    </article>
    <article class="dash-card">
        <div class="dash-card-head"><h2>Expenses by category</h2></div>
        <?php admin_partial('chart-donut', ['slices' => $finance['expense_slices'], 'donut_center' => money($finance['expenses'])]); ?>
    </article>
    <article class="dash-card">
        <div class="dash-card-head"><h2>Sales by channel</h2></div>
        <?php admin_partial('bar-list', ['bars' => $finance['by_channel'], 'bar_format' => 'money', 'empty_text' => 'No paid sales in this range.']); ?>
        <div class="dash-card-head" style="margin-top:16px"><h2>Payment method</h2></div>
        <?php admin_partial('bar-list', ['bars' => $finance['by_method'], 'bar_format' => 'money', 'empty_text' => 'No paid sales in this range.']); ?>
    </article>
</div>

<div class="admin-split" style="margin-top:16px">
    <form class="stack-form" method="post" action="<?= e(url('admin/finance/expenses')) ?>">
        <?= Csrf::field() ?>
        <h2>Add expense</h2>
        <label>Date
            <input type="date" name="spent_on" value="<?= e(date('Y-m-d')) ?>" required>
        </label>
        <label>Category
            <select name="category_id">
                <?php foreach ($finance['categories'] as $category): ?>
                    <option value="<?= (int) $category['id'] ?>"><?= e($category['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Amount
            <input type="number" name="amount" min="1" required>
        </label>
        <label>Method
            <select name="method">
                <option value="cash">Cash</option>
                <option value="mobile">Mobile money</option>
                <option value="card">Card</option>
                <option value="bank">Bank</option>
            </select>
        </label>
        <label>Note
            <input type="text" name="note" placeholder="Optional">
        </label>
        <button class="btn btn-gold" type="submit">Save expense</button>
    </form>
    <article class="dash-card">
        <h2>Expenses</h2>
        <table class="data">
            <thead><tr><th>Date</th><th>Category</th><th class="num">Amount</th><th>Method</th><th></th></tr></thead>
            <tbody>
                <?php if (empty($finance['expense_rows'])): ?>
                    <tr><td colspan="5" class="empty">No expenses in this range.</td></tr>
                <?php endif; ?>
                <?php foreach ($finance['expense_rows'] as $row): ?>
                    <tr>
                        <td><?= e($row['spent_on']) ?></td>
                        <td><?= e($row['category_name'] ?: '—') ?><?php if ($row['note']): ?><br><span class="muted"><?= e($row['note']) ?></span><?php endif; ?></td>
                        <td class="num"><?= e(money($row['amount'])) ?></td>
                        <td><?= e($row['method']) ?></td>
                        <td>
                            <form method="post" action="<?= e(url('admin/finance/expenses/delete')) ?>" onsubmit="return confirm('Delete this expense?');">
                                <?= Csrf::field() ?>
                                <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                <button class="table-icon-action is-delete" type="submit" aria-label="Delete" title="Delete"><?= admin_icon('delete') ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </article>
</div>
