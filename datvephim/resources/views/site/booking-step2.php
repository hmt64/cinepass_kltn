<?php declare(strict_types=1); ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Booking Step 2</title>
    <link href="<?= htmlspecialchars(url('/resources/views/site/css/style.css?v=1'), ENT_QUOTES, 'UTF-8') ?>" rel="stylesheet">
</head>
<body>
<section class="container">
    <div class="order-step-area">
        <div class="order-step first--step order-step--disable">1. What &amp; Where &amp; When</div>
        <div class="order-step second--step">2. Choose a sit</div>
    </div>
    <h2 class="page-heading">Choose seats - <?= htmlspecialchars((string) $showtime['movie_name'], ENT_QUOTES, 'UTF-8') ?></h2>
    <form method="post" action="<?= htmlspecialchars(url('/booking/step-3'), ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="showtime_id" value="<?= (int) $showtime['id'] ?>">
        <div class="choose-sits">
            <div class="sits-area">
                <?php foreach ($seats as $seat): ?>
                    <?php $disabled = ($seat['status'] ?? 'AVAILABLE') !== 'AVAILABLE'; ?>
                    <label class="sits__place <?= $disabled ? 'sits-state--not' : '' ?>" style="display:inline-block;margin:4px;padding:6px;">
                        <input type="checkbox" name="seat_ids[]" value="<?= (int) $seat['id'] ?>" <?= $disabled ? 'disabled' : '' ?>>
                        <?= htmlspecialchars((string) $seat['seat_number'], ENT_QUOTES, 'UTF-8') ?> (<?= (int) $seat['price'] ?>)
                    </label>
                <?php endforeach; ?>
            </div>
        </div>
        <br>
        <button class="btn btn-md btn--warning" type="submit">next step</button>
    </form>
</section>
</body>
</html>
