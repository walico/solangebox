<?php
$platformName = $platform_name ?? (string) config('platform.name', 'ShopPane');
$success = flash('success');
$error = flash('error');
$platformCss = ROOT_PATH . '/public/assets/css/app.css';
$onLogin = ($content_template ?? '') === 'platform/login';
$onHome = ($content_template ?? '') === 'platform/home';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(($title ?? $platformName) . ' · ' . $platformName) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset('css/app.css') . '?v=' . (is_file($platformCss) ? (string) filemtime($platformCss) : '1')) ?>">
    <?php $favicon = ROOT_PATH . '/public/assets/images/favicon.svg'; ?>
    <link rel="icon" href="<?= e(asset('images/favicon.svg') . '?v=' . (is_file($favicon) ? (string) filemtime($favicon) : '1')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/banners.css') . '?v=' . filemtime(ROOT_PATH . '/public/assets/css/banners.css')) ?>">
</head>
<body class="platform-body<?= $onHome ? ' platform-home' : '' ?>">
    <header class="platform-top">
        <div class="platform-wrap platform-top-inner">
            <a class="platform-logo" href="<?= e(url()) ?>"><?= e(strtolower($platformName)) ?>.</a>
            <nav class="platform-nav" aria-label="Primary">
                <a class="platform-nav-link" href="<?= e(url()) ?>#features">Features</a>
                <a class="platform-nav-link" href="<?= e(url()) ?>#how-it-works">How it works</a>
                <a class="platform-nav-link" href="<?= e(url('pricing')) ?>">Pricing</a>
                <a class="platform-login<?= $onLogin ? ' is-current' : '' ?>" href="<?= e(url('login')) ?>">Log in</a>
                <a class="platform-trial" href="<?= e(url('signup')) ?>">Start free trial</a>
            </nav>
        </div>
    </header>
    <main class="platform-main">
        <?php if ($success): ?><div class="platform-wrap"><div class="flash flash-ok"><?= e($success) ?></div></div><?php endif; ?>
        <?php if ($error): ?><div class="platform-wrap"><div class="flash flash-err"><?= e($error) ?></div></div><?php endif; ?>
        <?php require ROOT_PATH . '/app/views/' . $content_template . '.php'; ?>
    </main>
    <footer class="platform-foot">
        <div class="platform-wrap platform-foot-inner">
            <a class="platform-logo" href="<?= e(url()) ?>"><?= e(strtolower($platformName)) ?>.</a>
            <p>Catalog, inventory, sales, shipping, and finance in one admin.</p>
            <div class="platform-foot-links">
                <a href="<?= e(url('pricing')) ?>">Pricing</a>
                <a href="<?= e(url('terms')) ?>">Terms</a>
                <a href="<?= e(url('privacy')) ?>">Privacy</a>
                <a href="<?= e(url('refunds')) ?>">Refunds</a>
                <a href="<?= e(url('login')) ?>">Log in</a>
                <a href="<?= e(url('signup')) ?>">Start free trial</a>
            </div>
        </div>
    </footer>
    <?php if ($onHome): ?>
    <script>
    (() => {
        const top = document.querySelector('.platform-top');
        const hero = document.querySelector('.land-hero');
        const paint = () => {
            const features = document.querySelector('#features');
            const pastHero = features ? features.getBoundingClientRect().top <= 96 : window.scrollY > 24;
            top.classList.toggle('is-scrolled', window.scrollY > 24 && !pastHero);
            top.classList.toggle('is-light', pastHero);
        };
        paint();
        window.addEventListener('scroll', paint, { passive: true });

        const orbit = document.querySelector('[data-orbit]');
        if (orbit) {
            const features = [...orbit.querySelectorAll('.orbit-feature')];
            const image = orbit.querySelector('[data-orbit-image]');
            const title = document.querySelector('[data-orbit-title]');
            const copy = document.querySelector('[data-orbit-copy]');
            const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            let angle = -90;
            let activeId = features[0]?.dataset.feature || '';
            let paused = false;

            const setActive = (feature) => {
                if (!feature || feature.dataset.feature === activeId) return;
                activeId = feature.dataset.feature;
                features.forEach((item) => item.classList.toggle('is-active', item === feature));
                if (image) {
                    image.style.opacity = '0';
                    window.setTimeout(() => {
                        image.src = feature.dataset.image;
                        image.style.opacity = '1';
                    }, 160);
                }
                if (title) title.textContent = feature.textContent.trim();
                if (copy) copy.textContent = feature.dataset.copy || '';
            };

            const place = () => {
                const radius = Math.min(orbit.clientWidth, orbit.clientHeight) * 0.46;
                features.forEach((feature, index) => {
                    const theta = ((angle + index * (360 / features.length)) * Math.PI) / 180;
                    const x = Math.cos(theta) * radius;
                    const y = Math.sin(theta) * radius;
                    feature.style.transform = `translate(calc(-50% + ${x}px), calc(-50% + ${y}px))`;
                });
                const nearest = features.reduce((best, feature, index) => {
                    const theta = ((angle + index * (360 / features.length)) % 360 + 360) % 360;
                    const dist = Math.min(Math.abs(theta - 270), 360 - Math.abs(theta - 270));
                    return !best || dist < best.dist ? { feature, dist } : best;
                }, null);
                if (nearest) setActive(nearest.feature);
            };

            features.forEach((feature) => {
                feature.addEventListener('click', () => {
                    const index = features.indexOf(feature);
                    angle = 270 - index * (360 / features.length);
                    place();
                });
            });
            orbit.addEventListener('mouseenter', () => { paused = true; });
            orbit.addEventListener('mouseleave', () => { paused = false; });

            const tick = () => {
                if (!paused && !reduceMotion) angle = (angle + 0.18) % 360;
                place();
                window.requestAnimationFrame(tick);
            };
            place();
            window.requestAnimationFrame(tick);
            window.addEventListener('resize', place);
        }

        const drops = [...document.querySelectorAll('[data-drop]')];
        if (drops.length) {
            let dropIndex = 0;
            const review = document.querySelector('[data-map-review]');
            const showDrop = (index) => {
                dropIndex = index;
                drops.forEach((drop, i) => drop.classList.toggle('is-open', i === dropIndex));
                const tip = drops[dropIndex]?.querySelector('.map-tip');
                if (review && tip) {
                    review.querySelector('strong').textContent = tip.querySelector('strong')?.textContent || '';
                    review.querySelector('span').textContent = [...tip.childNodes].filter((node) => node.nodeType === Node.TEXT_NODE).map((node) => node.textContent.trim()).join(' ').trim();
                }
            };
            drops.forEach((drop, index) => {
                drop.addEventListener('click', () => showDrop(index));
            });
            showDrop(0);
            window.setInterval(() => showDrop((dropIndex + 1) % drops.length), 3200);
        }
    })();
    </script>
    <?php endif; ?>
</body>
</html>
