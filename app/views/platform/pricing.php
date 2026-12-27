<section class="land-login">
    <div class="platform-wrap">
        <p class="land-kicker">Pricing</p>
        <h1>Simple packages for every shop.</h1>
        <p class="land-lead">Start with a <?= (int) ($trial_days ?? 14) ?>-day free trial. Pay monthly after that.</p>
        <div class="dash-row-3" style="margin-top:32px">
            <?php foreach ($plans as $plan): ?>
                <article class="dash-card">
                    <h2><?= e($plan['name']) ?></h2>
                    <p><strong><?= e(platform_money($plan['price_monthly'])) ?></strong> / month</p>
                    <p><?= ((int) $plan['max_users'] < 0) ? 'Unlimited' : (int) $plan['max_users'] ?> users</p>
                    <p><?= ((int) $plan['max_products'] < 0) ? 'Unlimited' : (int) $plan['max_products'] ?> products</p>
                    <?php $features = Plan::features($plan); ?>
                    <?php if ($features): ?>
                        <ul>
                            <?php foreach ($features as $feature): ?>
                                <li><?= e($feature) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                    <p><a class="platform-trial" href="<?= e(url('signup')) ?>">Start free trial</a></p>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
