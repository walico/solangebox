<?php
$tenant_base_domain = $tenant_base_domain ?? 'localhost';
$startStep = max(1, min(5, (int) old('step', '1')));
$industries = ['Beauty & fragrance', 'Fashion', 'Electronics', 'Food & grocery', 'Home', 'General retail', 'Other'];
$countries = ['Malawi', 'South Africa', 'Zambia', 'Zimbabwe', 'Kenya', 'Tanzania', 'United Kingdom', 'United States', 'Other'];
$currencies = ['MWK' => 'Malawi kwacha (MK)', 'USD' => 'US dollar ($)', 'ZAR' => 'South African rand (R)', 'GBP' => 'British pound (£)'];
$icon = static function (string $name): string {
    $icons = [
        'user' => '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="3.2" fill="none" stroke="currentColor" stroke-width="1.7"/><path d="M5.5 19.2c1.3-2.8 3.5-4.2 6.5-4.2s5.2 1.4 6.5 4.2" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>',
        'shop' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 9.5 5.4 5.5h13.2L20 9.5" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><path d="M4 9.5h16v1.2a2.2 2.2 0 0 1-2.2 2.2h-.2a2.2 2.2 0 0 1-2.2-2.2 2.2 2.2 0 0 1-2.2 2.2h-.4a2.2 2.2 0 0 1-2.2-2.2 2.2 2.2 0 0 1-2.2 2.2h-.2A2.2 2.2 0 0 1 4 10.7V9.5Z" fill="none" stroke="currentColor" stroke-width="1.7"/><path d="M6.2 13.2V19h11.6v-5.8" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg>',
        'lock' => '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="6" y="11" width="12" height="8" rx="1.6" fill="none" stroke="currentColor" stroke-width="1.7"/><path d="M8.5 11V8.6a3.5 3.5 0 0 1 7 0V11" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>',
        'card' => '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="6" width="17" height="12" rx="2" fill="none" stroke="currentColor" stroke-width="1.7"/><path d="M3.5 10h17" stroke="currentColor" stroke-width="1.7"/></svg>',
        'check' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 12.5 10 16.5 18 8" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>',
    ];
    return $icons[$name] ?? '';
};
?>
<div class="setup-page" id="setup-wizard" data-start="<?= $startStep ?>">
    <a class="setup-close" href="<?= e(url()) ?>">Close</a>
    <div class="setup-progress">
        <div class="setup-meta">
            <small id="setup-step-count">Step 1/5</small>
            <strong id="setup-step-name">Contact details</strong>
        </div>
        <ol class="setup-steps" aria-label="Setup progress">
            <li data-step="1"><span class="setup-dot"><span class="setup-step-icon"><?= $icon('user') ?></span><span class="setup-step-check"><?= $icon('check') ?></span></span></li>
            <li data-step="2"><span class="setup-dot"><span class="setup-step-icon"><?= $icon('shop') ?></span><span class="setup-step-check"><?= $icon('check') ?></span></span></li>
            <li data-step="3"><span class="setup-dot"><span class="setup-step-icon"><?= $icon('lock') ?></span><span class="setup-step-check"><?= $icon('check') ?></span></span></li>
            <li data-step="4"><span class="setup-dot"><span class="setup-step-icon"><?= $icon('card') ?></span><span class="setup-step-check"><?= $icon('check') ?></span></span></li>
            <li data-step="5"><span class="setup-dot"><span class="setup-step-icon"><?= $icon('check') ?></span><span class="setup-step-check"><?= $icon('check') ?></span></span></li>
        </ol>
    </div>

    <form method="post" action="<?= e(url('signup')) ?>" class="setup-form" id="signup-form" novalidate>
        <?= Csrf::field() ?>

        <section class="setup-panel" data-panel="1">
            <h1>We can't wait to meet you.</h1>
            <p class="setup-lead">Please fill in the details below so that we can get in contact with you. You can change these later in settings.</p>
            <div class="setup-fields">
                <div class="setup-field" data-field="admin_name">
                    <div class="setup-label-row">
                        <label for="admin_name">Your name</label>
                        <span class="setup-field-error" hidden></span>
                    </div>
                    <div class="setup-control">
                        <input id="admin_name" type="text" name="admin_name" value="<?= e(old('admin_name')) ?>" maxlength="80" autocomplete="name" placeholder="Tom Bekker">
                    </div>
                </div>
                <div class="setup-field" data-field="phone">
                    <div class="setup-label-row">
                        <label for="phone">Phone number</label>
                        <span class="setup-field-error" hidden></span>
                    </div>
                    <div class="setup-control">
                        <input id="phone" type="tel" name="phone" value="<?= e(old('phone')) ?>" maxlength="30" autocomplete="tel" placeholder="(+265) 999 000 000">
                    </div>
                </div>
                <div class="setup-field" data-field="email">
                    <div class="setup-label-row">
                        <label for="email">Email</label>
                        <span class="setup-field-error" hidden></span>
                    </div>
                    <div class="setup-control">
                        <input id="email" type="email" name="email" value="<?= e(old('email')) ?>" maxlength="120" autocomplete="email" placeholder="tom@shop.com">
                    </div>
                </div>
                <div class="setup-field" data-field="website">
                    <div class="setup-label-row">
                        <label for="website">Website (optional)</label>
                        <span class="setup-field-error" hidden></span>
                    </div>
                    <div class="setup-control">
                        <input id="website" type="text" name="website" value="<?= e(old('website')) ?>" maxlength="180" autocomplete="url" placeholder="https://" inputmode="url">
                    </div>
                </div>
            </div>
        </section>

        <section class="setup-panel" data-panel="2" hidden>
            <h1>Tell us about the shop.</h1>
            <p class="setup-lead">These details describe the shop customers will see.</p>
            <div class="setup-fields">
                <div class="setup-field setup-span" data-field="shop_name">
                    <div class="setup-label-row">
                        <label for="shop_name">Shop name</label>
                        <span class="setup-field-error" hidden></span>
                    </div>
                    <div class="setup-control">
                        <input id="shop_name" type="text" name="shop_name" value="<?= e(old('shop_name')) ?>" maxlength="80" placeholder="Acme Scents">
                    </div>
                </div>
                <input id="signup-slug" type="hidden" name="slug" value="<?= e(old('slug')) ?>">
                <div class="setup-field" data-field="industry">
                    <div class="setup-label-row">
                        <label for="industry">Industry</label>
                        <span class="setup-field-error" hidden></span>
                    </div>
                    <div class="setup-control">
                        <select id="industry" name="industry">
                            <option value="">Select industry</option>
                            <?php foreach ($industries as $industry): ?>
                                <option value="<?= e($industry) ?>" <?= old('industry') === $industry ? 'selected' : '' ?>><?= e($industry) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="setup-field" data-field="country">
                    <div class="setup-label-row">
                        <label for="country">Country</label>
                        <span class="setup-field-error" hidden></span>
                    </div>
                    <div class="setup-control">
                        <select id="country" name="country">
                            <option value="">Select country</option>
                            <?php foreach ($countries as $country): ?>
                                <option value="<?= e($country) ?>" <?= old('country') === $country ? 'selected' : '' ?>><?= e($country) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="setup-field setup-span" data-field="about">
                    <div class="setup-label-row">
                        <label for="signup-about">Brief shop description (optional)</label>
                        <span class="setup-count"><span id="about-count">0</span> / 500</span>
                    </div>
                    <div class="setup-control">
                        <textarea id="signup-about" name="about" maxlength="500" rows="2" placeholder="What you sell, and who it is for."><?= e(old('about')) ?></textarea>
                    </div>
                </div>
            </div>
        </section>

        <section class="setup-panel" data-panel="3" hidden>
            <h1>Create your login.</h1>
            <p class="setup-lead">Use this username and password to sign in and manage the shop.</p>
            <div class="setup-fields">
                <div class="setup-field" data-field="username">
                    <div class="setup-label-row">
                        <label for="username">Username</label>
                        <span class="setup-field-error" hidden></span>
                    </div>
                    <div class="setup-control">
                        <input id="username" type="text" name="username" value="<?= e(old('username')) ?>" maxlength="60" autocomplete="username" placeholder="tom">
                    </div>
                </div>
                <div class="setup-field" data-field="password">
                    <div class="setup-label-row">
                        <label for="password">Password</label>
                        <span class="setup-field-error" hidden></span>
                    </div>
                    <div class="setup-control">
                        <input id="password" type="password" name="password" minlength="8" autocomplete="new-password" placeholder="At least 8 characters">
                    </div>
                </div>
                <div class="setup-field setup-span" data-field="password_confirm">
                    <div class="setup-label-row">
                        <label for="password_confirm">Confirm password</label>
                        <span class="setup-field-error" hidden></span>
                    </div>
                    <div class="setup-control">
                        <input id="password_confirm" type="password" name="password_confirm" minlength="8" autocomplete="new-password" placeholder="Repeat the password">
                    </div>
                </div>
            </div>
        </section>

        <section class="setup-panel" data-panel="4" hidden>
            <h1>Set up billing.</h1>
            <p class="setup-lead">Your first <?= (int) ($trial_days ?? 14) ?> days are free. No card is charged now. After the trial, pay from the shop admin Billing page.</p>
            <div class="setup-fields">
                <div class="setup-field" data-field="plan">
                    <div class="setup-label-row">
                        <label for="plan">Plan</label>
                    </div>
                    <div class="setup-control">
                        <select id="plan" name="plan">
                            <?php foreach (($plans ?? []) as $plan): ?>
                                <option value="<?= e($plan['slug']) ?>" <?= old('plan', 'starter') === $plan['slug'] ? 'selected' : '' ?>>
                                    <?= e($plan['name']) ?> — <?= e(platform_money($plan['price_monthly'])) ?> / month after trial
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="setup-field" data-field="currency">
                    <div class="setup-label-row">
                        <label for="currency">Shop currency</label>
                    </div>
                    <div class="setup-control">
                        <select id="currency" name="currency">
                            <?php foreach ($currencies as $code => $label): ?>
                                <option value="<?= e($code) ?>" <?= old('currency', 'MWK') === $code ? 'selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>
        </section>

        <section class="setup-panel" data-panel="5" hidden>
            <h1>Review your shop.</h1>
            <p class="setup-lead">Check the details, then create the shop.</p>
            <dl class="setup-review" id="setup-review"></dl>
            <label class="setup-field" data-field="accept_terms" style="margin-top:16px">
                <input type="checkbox" name="accept_terms" value="1" <?= old('accept_terms') === '1' ? 'checked' : '' ?>>
                I accept the <a href="<?= e(url('terms')) ?>" target="_blank" rel="noopener">Terms</a> and <a href="<?= e(url('privacy')) ?>" target="_blank" rel="noopener">Privacy policy</a>.
            </label>
        </section>

        <div class="setup-actions">
            <button class="setup-back" type="button" id="setup-back" hidden>Back</button>
            <button class="setup-next" type="button" id="setup-next">Next Step</button>
            <button class="setup-next" type="submit" id="setup-create" hidden>Create shop</button>
        </div>
    </form>
</div>
<script>
(() => {
    const root = document.getElementById('setup-wizard');
    const form = document.getElementById('signup-form');
    const panels = [...form.querySelectorAll('.setup-panel')];
    const steps = [...root.querySelectorAll('.setup-steps li')];
    const back = document.getElementById('setup-back');
    const next = document.getElementById('setup-next');
    const create = document.getElementById('setup-create');
    const slug = document.getElementById('signup-slug');
    const about = document.getElementById('signup-about');
    const aboutCount = document.getElementById('about-count');
    const shopName = form.querySelector('[name="shop_name"]');
    const base = <?= json_encode($tenant_base_domain, JSON_UNESCAPED_SLASHES) ?>;
    let step = Number(root.dataset.start || 1);

    const toSlug = (value) => value.toLowerCase().trim().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 40).replace(/-+$/g, '');
    const field = (name) => form.querySelector('[name="' + name + '"]');
    const text = (name) => (field(name)?.value || '').trim();
    const wrapOf = (name) => form.querySelector('[data-field="' + name + '"]');
    const phoneOk = (value) => {
        const digits = value.replace(/\D/g, '');
        return digits.length >= 7 && digits.length <= 15;
    };
    const websiteOk = (value) => {
        if (!value) return true;
        const candidate = /^https?:\/\//i.test(value) ? value : 'https://' + value;
        try {
            const url = new URL(candidate);
            return url.hostname.includes('.');
        } catch (error) {
            return false;
        }
    };

    const paintSlug = () => {
        slug.value = toSlug(shopName.value) || '';
    };
    const paintCount = () => { aboutCount.textContent = String(about.value.length); };

    const syncFilled = (input) => {
        const wrap = input.closest('.setup-field');
        if (!wrap) return;
        wrap.classList.toggle('is-filled', input.value.trim() !== '');
    };

    const clearField = (name) => {
        const wrap = wrapOf(name);
        if (!wrap) return;
        wrap.classList.remove('is-invalid');
        const error = wrap.querySelector('.setup-field-error');
        if (!error) return;
        error.hidden = true;
        error.textContent = '';
    };

    const setFieldError = (name, message) => {
        const wrap = wrapOf(name);
        if (!wrap) return;
        wrap.classList.add('is-invalid');
        const error = wrap.querySelector('.setup-field-error');
        if (!error) return;
        error.hidden = false;
        error.textContent = message;
    };

    const checks = {
        1: [
            ['admin_name', () => text('admin_name') ? '' : 'Enter your name'],
            ['phone', () => phoneOk(text('phone')) ? '' : 'Enter a phone'],
            ['email', () => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(text('email')) ? '' : 'Enter a valid email'],
            ['website', () => websiteOk(text('website')) ? '' : 'Enter a valid link'],
        ],
        2: [
            ['shop_name', () => text('shop_name') ? '' : 'Enter the shop name'],
            ['industry', () => text('industry') ? '' : 'Select an industry'],
            ['country', () => text('country') ? '' : 'Select a country'],
        ],
        3: [
            ['username', () => /^[a-zA-Z0-9._@+-]+$/.test(text('username')) ? '' : 'Choose a username'],
            ['password', () => text('password').length >= 8 ? '' : 'Use at least 8 characters'],
            ['password_confirm', () => field('password').value === field('password_confirm').value && text('password_confirm') !== '' ? '' : 'Passwords do not match'],
        ],
    };

    const validate = (n) => {
        let first = '';
        (checks[n] || []).forEach(([name, check]) => {
            const message = check();
            if (message) {
                setFieldError(name, message);
                if (!first) first = name;
            } else {
                clearField(name);
            }
        });
        if (first) wrapOf(first)?.querySelector('input, select, textarea')?.focus();
        return first === '';
    };

    const esc = (value) => String(value).replace(/[&<>"']/g, (ch) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch]));
    const reviewRow = (label, value) => '<div><dt>' + esc(label) + '</dt><dd>' + esc(value || '—') + '</dd></div>';
    const paintReview = () => {
        paintSlug();
        const address = (text('slug') || 'your-shop') + '.' + base;
        document.getElementById('setup-review').innerHTML = [
            reviewRow('Name', text('admin_name')),
            reviewRow('Phone', text('phone')),
            reviewRow('Email', text('email')),
            reviewRow('Website', text('website')),
            reviewRow('Shop', text('shop_name')),
            reviewRow('Address', address),
            reviewRow('Industry', text('industry')),
            reviewRow('Country', text('country')),
            reviewRow('Username', text('username')),
            reviewRow('Plan', field('plan')?.selectedOptions?.[0]?.text || text('plan')),
            reviewRow('Currency', text('currency')),
            reviewRow('Description', text('about')),
        ].join('');
    };

    const stepNames = ['', 'Contact details', 'Shop details', 'Login', 'Billing setup', 'Review'];
    const paint = () => {
        panels.forEach((panel) => { panel.hidden = Number(panel.dataset.panel) !== step; });
        steps.forEach((item) => {
            const n = Number(item.dataset.step);
            item.classList.toggle('is-current', n === step);
            item.classList.toggle('is-done', n < step);
        });
        document.getElementById('setup-step-count').textContent = 'Step ' + step + '/5';
        document.getElementById('setup-step-name').textContent = stepNames[step] || '';
        back.hidden = step === 1;
        next.hidden = step === 5;
        create.hidden = step !== 5;
        if (step === 5) paintReview();
    };

    const go = (n) => {
        step = n;
        paint();
    };

    next.addEventListener('click', () => {
        if (!validate(step)) return;
        go(step + 1);
    });
    back.addEventListener('click', () => go(Math.max(1, step - 1)));
    form.addEventListener('submit', (event) => {
        for (let n = 1; n <= 4; n += 1) {
            if (!validate(n)) {
                event.preventDefault();
                go(n);
                return;
            }
        }
        if (!field('accept_terms')?.checked) {
            event.preventDefault();
            go(5);
            alert('Accept the Terms and Privacy policy to create the shop.');
        }
    });

    form.addEventListener('input', (event) => {
        const input = event.target;
        if (!(input instanceof HTMLElement) || !input.name) return;
        syncFilled(input);
        clearField(input.name);
    });
    form.addEventListener('change', (event) => {
        const input = event.target;
        if (!(input instanceof HTMLElement) || !input.name) return;
        syncFilled(input);
    });

    shopName.addEventListener('input', paintSlug);
    about.addEventListener('input', paintCount);

    const saved = sessionStorage.getItem('shoppane-setup');
    const hasServerValues = <?= old('admin_name') !== '' || old('shop_name') !== '' ? 'true' : 'false' ?>;
    if (saved && !hasServerValues) {
        try {
            const draft = JSON.parse(saved);
            Object.entries(draft).forEach(([name, value]) => {
                if (name === 'step') return;
                const input = field(name);
                if (input && value) input.value = value;
            });
            if (draft.step) step = Number(draft.step) || step;
        } catch (error) {
            sessionStorage.removeItem('shoppane-setup');
        }
    }

    form.querySelectorAll('input, select, textarea').forEach(syncFilled);
    paintSlug();
    paintCount();
    paint();
})();
</script>
