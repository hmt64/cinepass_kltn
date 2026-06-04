<?php declare(strict_types=1); ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Sign in</title>
    <link href="<?= htmlspecialchars(url('/resources/views/site/css/style.css?v=1'), ENT_QUOTES, 'UTF-8') ?>" rel="stylesheet">
</head>
<body class="wrapper" style="padding:24px">
    <h2>Sign in</h2>
    <?php if (!empty($_SESSION['site_error'])): ?>
        <p style="color:#b00"><?= htmlspecialchars((string) $_SESSION['site_error'], ENT_QUOTES, 'UTF-8') ?></p>
        <?php unset($_SESSION['site_error']); ?>
    <?php endif; ?>
    <form method="post" action="<?= htmlspecialchars(url('/login'), ENT_QUOTES, 'UTF-8') ?>">
        <input type="text" name="identity" placeholder="Email / phone / username" required>
        <input type="password" name="password" placeholder="Password" required>
        <button type="submit">Sign in</button>
    </form>
    <p><a href="<?= htmlspecialchars(url('/'), ENT_QUOTES, 'UTF-8') ?>">Back home</a></p>
</body>
</html>
