<?php
$success = flash('success');
$error = flash('error');
$authMode = $auth_mode ?? 'login';
$platformName = $platform_name ?? (string) config('platform.name', 'Solange');
$brand = $authMode === 'signup'
    ? strtolower($platformName)
    : strtolower((string) setting('shop_name', config('app_name', 'Kaleki')));
$homeHref = $authMode === 'signup' ? url('signup') : url('admin/login');
$kicker = $authMode === 'signup' ? 'Create a shop' : 'Admin';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(($title ?? 'Sign in') . ' · ' . ($authMode === 'signup' ? $platformName : setting('shop_name', 'Kaleki'))) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
    <link rel="icon" href="<?= e(asset('images/favicon.svg')) ?>">
</head>
<body class="auth-body">
    <div class="auth-card">
        <a class="admin-logo" href="<?= e($homeHref) ?>"><?= e($brand) ?>.</a>
        <p class="detail-kicker"><?= e($kicker) ?></p>
        <?php if ($success): ?><div class="flash flash-ok"><?= e($success) ?></div><?php endif; ?>
        <?php if ($error): ?><div class="flash flash-err"><?= e($error) ?></div><?php endif; ?>
        <?php require ROOT_PATH . '/app/views/' . $content_template . '.php'; ?>
    </div>
</body>
</html>
