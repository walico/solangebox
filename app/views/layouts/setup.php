<?php
$platformName = $platform_name ?? (string) config('platform.name', 'Solange');
$success = flash('success');
$error = flash('error');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(($title ?? 'Setup') . ' · ' . $platformName) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Libre+Baskerville:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
    <link rel="icon" href="<?= e(asset('images/favicon.svg')) ?>">
</head>
<body class="setup-body">
    <?php if ($success): ?><div class="flash flash-ok setup-flash"><?= e($success) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="flash flash-err setup-flash"><?= e($error) ?></div><?php endif; ?>
    <?php require ROOT_PATH . '/app/views/' . $content_template . '.php'; ?>
</body>
</html>
