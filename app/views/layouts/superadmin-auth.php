<?php
$success = flash('success');
$error = flash('error');
$platformName = (string) config('platform.name', 'ShopPane');
$adminCss = ROOT_PATH . '/public/assets/css/admin.css';
$favicon = ROOT_PATH . '/public/assets/images/favicon.svg';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(($title ?? 'Sign in') . ' · ' . $platformName) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset('css/admin.css') . '?v=' . (is_file($adminCss) ? (string) filemtime($adminCss) : '1')) ?>">
    <link rel="icon" href="<?= e(asset('images/favicon.svg') . '?v=' . (is_file($favicon) ? (string) filemtime($favicon) : '1')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/banners.css') . '?v=' . filemtime(ROOT_PATH . '/public/assets/css/banners.css')) ?>">
</head>
<body class="auth-body">
    <div class="auth-card">
        <a class="admin-logo" href="<?= e(url('superadmin/login')) ?>">
            <span class="admin-logo-mark">∞</span>
            <span><?= e($platformName) ?></span>
        </a>
        <p class="auth-kicker">Platform owner</p>
        <h1 class="auth-title">Sign in</h1>
        <?php if ($success): ?><div class="flash flash-ok"><?= e($success) ?></div><?php endif; ?>
        <?php if ($error): ?><div class="flash flash-err"><?= e($error) ?></div><?php endif; ?>
        <?php require ROOT_PATH . '/app/views/' . $content_template . '.php'; ?>
    </div>
</body>
</html>
