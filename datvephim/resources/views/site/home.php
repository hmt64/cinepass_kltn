<?php declare(strict_types=1); ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>A.Movie - Home</title>
    <link href="<?= htmlspecialchars(url('/resources/views/site/css/style.css?v=1'), ENT_QUOTES, 'UTF-8') ?>" rel="stylesheet">
</head>
<body>
<div class="wrapper">
    <header class="header-wrapper">
        <div class="container">
            <a href="<?= htmlspecialchars(url('/'), ENT_QUOTES, 'UTF-8') ?>" class="logo">A.Movie</a>
            <div class="control-panel">
                <?php if ($user): ?>
                    <span class="btn btn--sign"><?= htmlspecialchars((string) ($user['name'] ?? $user['email']), ENT_QUOTES, 'UTF-8') ?></span>
                    <form method="post" action="<?= htmlspecialchars(url('/logout'), ENT_QUOTES, 'UTF-8') ?>" style="display:inline;">
                        <button class="btn btn-md btn--warning">Logout</button>
                    </form>
                <?php else: ?>
                    <a href="<?= htmlspecialchars(url('/login'), ENT_QUOTES, 'UTF-8') ?>" class="btn btn--sign">Sign in</a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <section class="container">
        <h2 class="page-heading">Now in the cinema</h2>
        <form method="get" action="<?= htmlspecialchars(url('/'), ENT_QUOTES, 'UTF-8') ?>" class="search">
            <input type="text" class="search__field" name="q" value="<?= htmlspecialchars($q, ENT_QUOTES, 'UTF-8') ?>" placeholder="Search movie">
            <button type="submit" class="btn btn-md btn--danger search__button">search a movie</button>
        </form>

        <?php foreach ($movies as $movie): ?>
            <div class="movie movie--test movie--test--light movie--test--left">
                <div class="movie__info">
                    <a href="<?= htmlspecialchars(url('/movie/' . (int) $movie['id']), ENT_QUOTES, 'UTF-8') ?>" class="movie__title">
                        <?= htmlspecialchars((string) $movie['name'], ENT_QUOTES, 'UTF-8') ?>
                    </a>
                    <p class="movie__time"><?= (int) ($movie['duration'] ?? 0) ?> min</p>
                    <p class="movie__option"><?= htmlspecialchars((string) ($movie['genre_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?> | <?= htmlspecialchars((string) ($movie['country'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                    <a href="<?= htmlspecialchars(url('/booking/step-1?movie_id=' . (int) $movie['id']), ENT_QUOTES, 'UTF-8') ?>" class="btn btn-md btn--warning">book a ticket</a>
                </div>
            </div>
        <?php endforeach; ?>
    </section>
</div>
</body>
</html>
