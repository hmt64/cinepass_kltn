<?php declare(strict_types=1); ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>A.Movie - <?= htmlspecialchars((string) $movie['name'], ENT_QUOTES, 'UTF-8') ?></title>
    <link href="<?= htmlspecialchars(url('/resources/views/site/css/style.css?v=1'), ENT_QUOTES, 'UTF-8') ?>" rel="stylesheet">
</head>
<body>
<div class="wrapper">
    <section class="container">
        <div class="movie">
            <h2 class="page-heading"><?= htmlspecialchars((string) $movie['name'], ENT_QUOTES, 'UTF-8') ?></h2>
            <div class="movie__info">
                <p class="movie__time"><?= (int) ($movie['duration'] ?? 0) ?> min</p>
                <p class="movie__option"><strong>Category:</strong> <?= htmlspecialchars((string) ($movie['genre_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                <p class="movie__option"><strong>Director:</strong> <?= htmlspecialchars((string) ($movie['director'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                <p class="movie__option"><strong>Country:</strong> <?= htmlspecialchars((string) ($movie['country'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                <p class="movie__describe"><?= htmlspecialchars((string) ($movie['description'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                <a href="<?= htmlspecialchars(url('/booking/step-1?movie_id=' . (int) $movie['id']), ENT_QUOTES, 'UTF-8') ?>" class="btn btn-md btn--warning">book a ticket for this movie</a>
            </div>
        </div>

        <h2 class="page-heading">showtime &amp; tickets</h2>
        <div class="time-select">
            <?php foreach ($showtimes as $st): ?>
                <div class="time-select__group">
                    <div class="col-sm-4"><p class="time-select__place"><?= htmlspecialchars((string) $st['cinema_name'], ENT_QUOTES, 'UTF-8') ?></p></div>
                    <ul class="col-sm-8 items-wrap">
                        <li class="time-select__item">
                            <?= htmlspecialchars((string) $st['show_date'], ENT_QUOTES, 'UTF-8') ?>
                            <?= htmlspecialchars((string) $st['show_time'], ENT_QUOTES, 'UTF-8') ?>
                            (<?= htmlspecialchars((string) $st['room_name'], ENT_QUOTES, 'UTF-8') ?>)
                        </li>
                    </ul>
                </div>
            <?php endforeach; ?>
        </div>
        <p><a href="<?= htmlspecialchars(url('/'), ENT_QUOTES, 'UTF-8') ?>">Back to home</a></p>
    </section>
</div>
</body>
</html>
