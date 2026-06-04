<?php declare(strict_types=1); ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Admin Dashboard</title>
</head>
<body>
    <h2>Admin Dashboard</h2>
    <p>Xin chao, <?= htmlspecialchars((string) (\Core\Auth::user()['name'] ?? \Core\Auth::user()['email'] ?? 'Admin'), ENT_QUOTES, 'UTF-8') ?></p>
    <form method="post" action="<?= htmlspecialchars(url('/admin/logout'), ENT_QUOTES, 'UTF-8') ?>">
        <button type="submit">Logout</button>
    </form>
    <hr>
    <h3>Resources</h3>
    <ul>
        <?php foreach ($resources as $resource): ?>
            <li><a href="<?= htmlspecialchars(url('/admin/' . $resource), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($resource, ENT_QUOTES, 'UTF-8') ?></a></li>
        <?php endforeach; ?>
    </ul>
</body>
</html>
