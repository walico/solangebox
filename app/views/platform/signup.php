<?php
$platform_name = $platform_name ?? 'Solange';
$tenant_base_domain = $tenant_base_domain ?? 'localhost';
$mark = strtoupper(substr($platform_name, 0, 1));
$startStep = max(1, min(4, (int) old('step', '1')));
$previewSlug = (string) old('slug', '');
if ($previewSlug === '') {
    $previewSlug = 'your-shop';
}
$industries = ['Beauty & fragrance', 'Fashion', 'Electronics', 'Food & grocery', 'Home', 'General retail', 'Other'];
$countries = ['Malawi', 'South Africa', 'Zambia', 'Zimbabwe', 'Kenya', 'Tanzania', 'United Kingdom', 'United States', 'Other'];
$currencies = ['MWK' => 'Malawi kwacha (MK)', 'USD' => 'US dollar ($)', 'ZAR' => 'South African rand (R)', 'GBP' => 'British pound (£)'];
?>
<div class="setup-card" id="setup-wizard" data-start="<?= $startStep ?>">
    <aside class="setup-side">
        <a class="setup-mark" href="<?= e(url()) ?>"><?= e($mark) ?>.</a>
        <h1>Setup your shop</h1>
        <ol class="setup-steps">
            <li data-step="1"><span class="setup-num">1</span><span>Admin profile</span><span class="setup-tick" aria-hidden="true"></span></li>
            <li data-step="2"><span class="setup-num">2</span><span>Shop details</span><span class="setup-tick" aria-hidden="true"></span></li>
            <li data-step="3"><span class="setup-num">3</span><span>Billing setup</span><span class="setup-tick" aria-hidden="true"></span></li>
            <li data-step="4"><span class="setup-num">4</span><span>Review</span><span class="setup-tick" aria-hidden="true"></span></li>
        </ol>
    </aside>

    <form method="post" action="<?= e(url('signup')) ?>" class="setup-form" id="signup-form" novalidate>
        <?= Csrf::field() ?>
        <a class="setup-close" href="<?= e(url()) ?>" aria-label="Close">×</a>

        <section class="setup-panel" data-panel="1">
            <div class="setup-grid">
                <label class="setup-span">Your name
                    <input type="text" name="admin_name" value="<?= e(old('admin_name')) ?>" maxlength="80" autocomplete="name" placeholder="Amina Banda">
                </label>
                <label class="setup-span">Email
                    <input type="email" name="email" value="<?= e(old('email')) ?>" maxlength="120" autocomplete="email" placeholder="amina@shop.com">
                </label>
                <label class="setup-span">Admin username
                    <input type="text" name="username" value="<?= e(old('username')) ?>" maxlength="60" autocomplete="username" placeholder="amina">
                </label>
                <label>Password
                    <input type="password" name="password" minlength="8" autocomplete="new-password" placeholder="At least 8 characters">
                </label>
                <label>Confirm password
                    <input type="password" name="password_confirm" minlength="8" autocomplete="new-password">
                </label>
            </div>
            <p class="setup-error" data-error="1" hidden></p>
        </section>

        <section class="setup-panel" data-panel="2" hidden>
            <div class="setup-grid">
                <label class="setup-span">Shop name
                    <input type="text" name="shop_name" value="<?= e(old('shop_name')) ?>" maxlength="80" placeholder="Acme Scents">
                </label>
                <label class="setup-span">Shop address
                    <input type="text" name="slug" id="signup-slug" value="<?= e(old('slug')) ?>" maxlength="40" placeholder="acme" autocapitalize="off" spellcheck="false">
                    <span class="setup-hint">Opens at <strong id="signup-host"><?= e($previewSlug) ?>.<?= e($tenant_base_domain) ?></strong></span>
                </label>
                <label>Industry
                    <select name="industry">
                        <option value="">Select industry</option>
                        <?php foreach ($industries as $industry): ?>
                            <option value="<?= e($industry) ?>" <?= old('industry') === $industry ? 'selected' : '' ?>><?= e($industry) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Country
                    <select name="country">
                        <option value="">Select country</option>
                        <?php foreach ($countries as $country): ?>
                            <option value="<?= e($country) ?>" <?= old('country') === $country ? 'selected' : '' ?>><?= e($country) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="setup-span">Brief shop description
                    <textarea name="about" id="signup-about" maxlength="500" rows="4" placeholder="What you sell, and who it is for."><?= e(old('about')) ?></textarea>
                    <span class="setup-count"><span id="about-count">0</span> / 500</span>
                </label>
            </div>
            <p class="setup-error" data-error="2" hidden></p>
        </section>

        <section class="setup-panel" data-panel="3" hidden>
            <div class="setup-grid">
                <label class="setup-span">Plan
                    <select name="plan">
                        <option value="standard" selected>Standard — included while billing is in setup</option>
                    </select>
                </label>
                <label class="setup-span">Shop currency
                    <select name="currency">
                        <?php foreach ($currencies as $code => $label): ?>
                            <option value="<?= e($code) ?>" <?= old('currency', 'MWK') === $code ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            </div>
            <p class="setup-note">No card is charged now. Checkout on the shop stays in sandbox until a live gateway is connected.</p>
            <p class="setup-error" data-error="3" hidden></p>
        </section>

        <section class="setup-panel" data-panel="4" hidden>
            <dl class="setup-review" id="setup-review"></dl>
            <p class="setup-error" data-error="4" hidden></p>
        </section>

        <footer class="setup-bar">
            <button class="setup-save" type="button" id="setup-save">Save and close</button>
            <div class="setup-nav">
                <button class="setup-back" type="button" id="setup-back" hidden>Back</button>
                <button class="setup-next" type="button" id="setup-next">Next</button>
                <button class="setup-next" type="submit" id="setup-create" hidden>Create shop</button>
            </div>
        </footer>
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
    const host = document.getElementById('signup-host');
    const about = document.getElementById('signup-about');
    const aboutCount = document.getElementById('about-count');
    const shopName = form.querySelector('[name="shop_name"]');
    const base = <?= json_encode($tenant_base_domain, JSON_UNESCAPED_SLASHES) ?>;
    const home = <?= json_encode(url()) ?>;
    let step = Number(root.dataset.start || 1);
    let slugTouched = slug.value.trim() !== '';

    const toSlug = (value) => value.toLowerCase().trim().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 40).replace(/-+$/g, '');
    const field = (name) => form.querySelector('[name="' + name + '"]');
    const text = (name) => (field(name)?.value || '').trim();

    const paintHost = () => {
        host.textContent = (slug.value.trim() || 'your-shop') + '.' + base;
    };
    const paintCount = () => { aboutCount.textContent = String(about.value.length); };

    const showError = (n, message) => {
        const el = form.querySelector('[data-error="' + n + '"]');
        if (!el) return;
        el.hidden = !message;
        el.textContent = message || '';
    };

    const validate = (n) => {
        if (n === 1) {
            if (!text('admin_name')) return 'Enter your name.';
            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(text('email'))) return 'Enter a valid email.';
            if (!/^[a-zA-Z0-9._@+-]+$/.test(text('username'))) return 'Choose a username using letters, numbers, and . _ @ + -.';
            if (text('password').length < 8) return 'Use a password of at least 8 characters.';
            if (field('password').value !== field('password_confirm').value) return 'The passwords do not match.';
        }
        if (n === 2) {
            if (!text('shop_name')) return 'Enter the shop name.';
            if (!/^[a-z0-9]+(?:-[a-z0-9]+)*$/.test(text('slug'))) return 'Use a shop address of letters, numbers, and hyphens.';
            if (!text('industry')) return 'Select an industry.';
            if (!text('country')) return 'Select a country.';
        }
        return '';
    };

    const esc = (value) => String(value).replace(/[&<>"']/g, (ch) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch]));
    const reviewRow = (label, value) => '<div><dt>' + esc(label) + '</dt><dd>' + esc(value || '—') + '</dd></div>';
    const paintReview = () => {
        const address = (text('slug') || 'your-shop') + '.' + base;
        document.getElementById('setup-review').innerHTML = [
            reviewRow('Admin', text('admin_name')),
            reviewRow('Email', text('email')),
            reviewRow('Username', text('username')),
            reviewRow('Shop', text('shop_name')),
            reviewRow('Address', address),
            reviewRow('Industry', text('industry')),
            reviewRow('Country', text('country')),
            reviewRow('Plan', 'Standard'),
            reviewRow('Currency', text('currency')),
            reviewRow('Description', text('about')),
        ].join('');
    };

    const paint = () => {
        panels.forEach((panel) => { panel.hidden = Number(panel.dataset.panel) !== step; });
        steps.forEach((item) => {
            const n = Number(item.dataset.step);
            item.classList.toggle('is-current', n === step);
            item.classList.toggle('is-done', n < step);
        });
        back.hidden = step === 1;
        next.hidden = step === 4;
        create.hidden = step !== 4;
        if (step === 4) paintReview();
    };

    const go = (n) => {
        step = n;
        paint();
    };

    next.addEventListener('click', () => {
        const message = validate(step);
        showError(step, message);
        if (message) return;
        go(step + 1);
    });
    back.addEventListener('click', () => {
        showError(step, '');
        go(Math.max(1, step - 1));
    });
    form.addEventListener('submit', (event) => {
        for (let n = 1; n <= 3; n += 1) {
            const message = validate(n);
            if (message) {
                event.preventDefault();
                go(n);
                showError(n, message);
                return;
            }
        }
    });

    slug.addEventListener('input', () => { slugTouched = true; paintHost(); });
    shopName.addEventListener('input', () => {
        if (!slugTouched) slug.value = toSlug(shopName.value);
        paintHost();
    });
    about.addEventListener('input', paintCount);

    document.getElementById('setup-save').addEventListener('click', () => {
        const draft = {};
        ['admin_name', 'email', 'username', 'shop_name', 'slug', 'industry', 'country', 'about', 'currency'].forEach((name) => {
            draft[name] = text(name);
        });
        draft.step = String(step);
        sessionStorage.setItem('solange-setup', JSON.stringify(draft));
        window.location.href = home;
    });

    const saved = sessionStorage.getItem('solange-setup');
    const hasServerValues = <?= old('admin_name') !== '' || old('shop_name') !== '' ? 'true' : 'false' ?>;
    if (saved && !hasServerValues) {
        try {
            const draft = JSON.parse(saved);
            Object.entries(draft).forEach(([name, value]) => {
                if (name === 'step') return;
                const input = field(name);
                if (input && value) input.value = value;
            });
            if (draft.slug) slugTouched = true;
            if (draft.step) step = Number(draft.step) || step;
        } catch (error) {
            sessionStorage.removeItem('solange-setup');
        }
    }

    paintHost();
    paintCount();
    paint();
})();
</script>
