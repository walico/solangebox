<table class="data">
    <thead>
        <tr><th>When</th><th>Actor</th><th>Action</th><th>Target</th><th>Detail</th><th>IP</th></tr>
    </thead>
    <tbody>
        <?php if (!$rows): ?>
            <tr><td colspan="6" class="empty">No audit events yet.</td></tr>
        <?php endif; ?>
        <?php foreach ($rows as $row): ?>
            <tr>
                <td><?= e($row['created_at']) ?></td>
                <td><?= e($row['actor_type']) ?><?= $row['actor_id'] ? ' #' . (int) $row['actor_id'] : '' ?></td>
                <td><?= e($row['action']) ?></td>
                <td><?= e(($row['target_type'] ?: '—') . ($row['target_id'] ? ' #' . (int) $row['target_id'] : '')) ?></td>
                <td><?= e($row['detail'] ?: '—') ?></td>
                <td><?= e($row['ip'] ?: '—') ?></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
