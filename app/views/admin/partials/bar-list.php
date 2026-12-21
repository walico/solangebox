<?php if (empty($bars)): ?>
    <?php admin_partial('empty-state', ['empty_text' => $empty_text ?? 'No location sales yet.']); ?>
<?php else: ?>
    <div class="bar-list">
        <?php foreach ($bars as $bar): ?>
            <div class="bar-row">
                <span><?= e($bar['name']) ?></span>
                <strong><?php
                    if (($bar_format ?? 'money') === 'money') {
                        echo e(money($bar['amount']));
                    } elseif (($bar_format ?? '') === 'platform') {
                        echo e(platform_money($bar['amount']));
                    } else {
                        echo e((string) $bar['amount']);
                    }
                ?></strong>
                <div class="bar-track"><div class="bar-fill" style="width: <?= (int) $bar['pct'] ?>%"></div></div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
