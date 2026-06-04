<?php declare(strict_types=1); ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Booking Step 1</title>
    <link href="<?= htmlspecialchars(url('/resources/views/site/css/style.css?v=1'), ENT_QUOTES, 'UTF-8') ?>" rel="stylesheet">
</head>
<body>
<section class="container">
    <div class="order-step-area"><div class="order-step first--step">1. What &amp; Where &amp; When</div></div>
    <h2 class="page-heading">Pick time - <?= htmlspecialchars((string) $movie['name'], ENT_QUOTES, 'UTF-8') ?></h2>
    <form method="post" action="<?= htmlspecialchars(url('/booking/step-2'), ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="movie_id" value="<?= (int) $movie['id'] ?>">
        <div class="time-select time-select--wide">
            <?php foreach ($showtimes as $st): ?>
                <div class="time-select__group">
                    <label class="time-select__item" style="display:block;">
                        <input type="radio" name="showtime_id" value="<?= (int) $st['id'] ?>" required>
                        <?= htmlspecialchars((string) $st['show_date'], ENT_QUOTES, 'UTF-8') ?> <?= htmlspecialchars((string) $st['show_time'], ENT_QUOTES, 'UTF-8') ?>
                        - <?= htmlspecialchars((string) $st['cinema_name'], ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars((string) $st['room_name'], ENT_QUOTES, 'UTF-8') ?>)
                    </label>
                </div>
            <?php endforeach; ?>
        </div>
        <button class="btn btn-md btn--warning" type="submit">next step</button>
    </form>
</section>
</body>
</html>
