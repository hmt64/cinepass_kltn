<?php

declare(strict_types=1);

namespace App\Services;

use Core\Database;

final class SiteService
{
    public function searchMovies(string $keyword = ''): array
    {
        $sql = 'SELECT m.*, g.name AS genre_name
                FROM movies m
                INNER JOIN genres g ON g.id = m.genre_id
                WHERE m.status = 1';
        $params = [];

        if ($keyword !== '') {
            $sql .= ' AND (m.name LIKE :q OR m.director LIKE :q OR m.actors LIKE :q OR m.country LIKE :q)';
            $params['q'] = '%' . $keyword . '%';
        }

        $sql .= ' ORDER BY m.release_date DESC, m.id DESC';
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findMovie(int $movieId): ?array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT m.*, g.name AS genre_name
             FROM movies m
             INNER JOIN genres g ON g.id = m.genre_id
             WHERE m.id = :id LIMIT 1'
        );
        $stmt->execute(['id' => $movieId]);
        $movie = $stmt->fetch();
        return $movie ?: null;
    }

    public function showtimesByMovie(int $movieId): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT st.*, c.name AS cinema_name, c.city AS cinema_city, r.name AS room_name
             FROM showtimes st
             INNER JOIN cinemas c ON c.id = st.cinema_id
             INNER JOIN rooms r ON r.id = st.room_id
             WHERE st.movie_id = :movie_id AND st.status = 1
             ORDER BY st.show_date ASC, st.show_time ASC'
        );
        $stmt->execute(['movie_id' => $movieId]);
        return $stmt->fetchAll();
    }

    public function findShowtime(int $showtimeId): ?array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT st.*, m.name AS movie_name, c.name AS cinema_name, r.name AS room_name
             FROM showtimes st
             INNER JOIN movies m ON m.id = st.movie_id
             INNER JOIN cinemas c ON c.id = st.cinema_id
             INNER JOIN rooms r ON r.id = st.room_id
             WHERE st.id = :id LIMIT 1'
        );
        $stmt->execute(['id' => $showtimeId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function seatsByShowtime(int $showtimeId): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT * FROM seats WHERE showtime_id = :showtime_id ORDER BY seat_number ASC'
        );
        $stmt->execute(['showtime_id' => $showtimeId]);
        return $stmt->fetchAll();
    }

    public function createBooking(int $userId, int $showtimeId, array $seatIds, string $paymentMethod): ?array
    {
        if ($seatIds === []) {
            return null;
        }

        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $placeholders = implode(',', array_fill(0, count($seatIds), '?'));
            $seatStmt = $pdo->prepare(
                "SELECT * FROM seats WHERE id IN ($placeholders) AND showtime_id = ? FOR UPDATE"
            );
            $seatStmt->execute(array_merge($seatIds, [$showtimeId]));
            $seats = $seatStmt->fetchAll();

            if (count($seats) !== count($seatIds)) {
                $pdo->rollBack();
                return null;
            }

            $total = 0;
            foreach ($seats as $seat) {
                if (($seat['status'] ?? 'AVAILABLE') !== 'AVAILABLE') {
                    $pdo->rollBack();
                    return null;
                }
                $total += (int) $seat['price'];
            }

            $bookingCode = 'BK' . date('YmdHis') . random_int(100, 999);
            $bookingStmt = $pdo->prepare(
                'INSERT INTO bookings (booking_code, user_id, showtime_id, total_amount, currency, status, confirmed_at)
                 VALUES (:code, :user_id, :showtime_id, :total, :currency, :status, NOW())'
            );
            $bookingStmt->execute([
                'code' => $bookingCode,
                'user_id' => $userId,
                'showtime_id' => $showtimeId,
                'total' => $total,
                'currency' => 'VND',
                'status' => 'CONFIRMED',
            ]);

            $bookingId = (int) $pdo->lastInsertId();
            $itemStmt = $pdo->prepare(
                'INSERT INTO booking_items (booking_id, seat_id, seat_number, unit_price)
                 VALUES (:booking_id, :seat_id, :seat_number, :unit_price)'
            );
            $ticketStmt = $pdo->prepare(
                'INSERT INTO tickets (booking_id, booking_item_id, ticket_code, qr_payload, status)
                 VALUES (:booking_id, :booking_item_id, :ticket_code, :qr_payload, :status)'
            );
            $seatUpdateStmt = $pdo->prepare(
                "UPDATE seats
                 SET status = 'BOOKED', booked_by_user_id = :user_id, booked_at = NOW(), version = version + 1
                 WHERE id = :id"
            );

            foreach ($seats as $seat) {
                $itemStmt->execute([
                    'booking_id' => $bookingId,
                    'seat_id' => $seat['id'],
                    'seat_number' => $seat['seat_number'],
                    'unit_price' => $seat['price'],
                ]);
                $bookingItemId = (int) $pdo->lastInsertId();

                $ticketCode = 'TK' . date('YmdHis') . random_int(1000, 9999) . '-' . (int) $seat['id'];
                $ticketPayload = json_encode([
                    'booking_code' => $bookingCode,
                    'seat' => (string) $seat['seat_number'],
                    'showtime_id' => $showtimeId,
                ], JSON_UNESCAPED_UNICODE);
                $ticketStmt->execute([
                    'booking_id' => $bookingId,
                    'booking_item_id' => $bookingItemId,
                    'ticket_code' => $ticketCode,
                    'qr_payload' => $ticketPayload ?: null,
                    'status' => 'ISSUED',
                ]);

                $seatUpdateStmt->execute(['id' => $seat['id'], 'user_id' => $userId]);
            }

            $pdo->commit();
            return [
                'id' => $bookingId,
                'code' => $bookingCode,
                'total' => $total,
                'payment_method' => $paymentMethod,
            ];
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return null;
        }
    }

    public function bookingSummary(int $bookingId): ?array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT b.id, b.booking_code, b.total_amount, b.currency,
                    st.show_date, st.show_time,
                    m.name AS movie_name,
                    c.name AS cinema_name,
                    r.name AS room_name
             FROM bookings b
             INNER JOIN showtimes st ON st.id = b.showtime_id
             INNER JOIN movies m ON m.id = st.movie_id
             INNER JOIN cinemas c ON c.id = st.cinema_id
             INNER JOIN rooms r ON r.id = st.room_id
             WHERE b.id = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => $bookingId]);
        $booking = $stmt->fetch();
        if (!$booking) {
            return null;
        }

        $itemStmt = Database::pdo()->prepare(
            'SELECT bi.id, bi.seat_number, t.ticket_code
             FROM booking_items bi
             LEFT JOIN tickets t ON t.booking_item_id = bi.id
             WHERE bi.booking_id = :booking_id
             ORDER BY bi.seat_number ASC'
        );
        $itemStmt->execute(['booking_id' => $bookingId]);
        $items = $itemStmt->fetchAll();

        return [
            'booking' => $booking,
            'items' => $items,
        ];
    }
}
