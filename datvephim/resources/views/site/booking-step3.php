<?php declare(strict_types=1); ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Booking Step 3</title>
    <link href="<?= htmlspecialchars(url('/resources/views/site/css/style.css?v=1'), ENT_QUOTES, 'UTF-8') ?>" rel="stylesheet">
</head>
<body>
<section class="container">
    <div class="order-step-area">
        <div class="order-step first--step order-step--disable">1. What &amp; Where &amp; When</div>
        <div class="order-step second--step order-step--disable">2. Choose a sit</div>
        <div class="order-step third--step">3. Check out</div>
    </div>
    <div class="checkout-wrapper">
        <h2 class="page-heading">Price</h2>
        <ul class="book-result">
            <li class="book-result__item">Tickets: <span class="book-result__count"><?= count($selectedSeats) ?></span></li>
            <li class="book-result__item">Total: <span class="book-result__count"><?= (int) $total ?> VND</span></li>
        </ul>
        <h2 class="page-heading">Choose payment method</h2>
        <form method="post" action="<?= htmlspecialchars(url('/booking/confirm'), ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="showtime_id" value="<?= (int) $showtime['id'] ?>">
            <?php foreach ($selectedSeats as $seat): ?>
                <input type="hidden" name="seat_ids[]" value="<?= (int) $seat['id'] ?>">
            <?php endforeach; ?>
            <div class="payment">
                <label class="payment__item"><input type="radio" name="payment_method" value="cash" checked> Cash</label>
                <label class="payment__item"><input type="radio" name="payment_method" value="momo"> MoMo</label>
                <label class="payment__item"><input type="radio" name="payment_method" value="banking"> Banking</label>
            </div>
            <button class="btn btn-md btn--warning btn--wide" type="submit">purchase</button>
        </form>
    </div>
</section>
</body>
</html>
