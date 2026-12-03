<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$host = getenv('DB_HOST') ?: getenv('MYSQLHOST') ?: '127.0.0.1';
$port = getenv('DB_PORT') ?: getenv('MYSQLPORT') ?: '3306';
$database = getenv('DB_NAME') ?: getenv('MYSQLDATABASE') ?: 'grand_luxury_hotel';
$username = getenv('DB_USER') ?: getenv('MYSQLUSER') ?: 'root';
$password = getenv('DB_PASS') ?: getenv('MYSQLPASSWORD') ?: '';

try {
    $pdo = new PDO(
        "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4",
        $username,
        $password,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );

    $action = $_GET['action'] ?? '';

    if ($action === 'booking_options') {
        echo json_encode([
            'rooms' => $pdo->query(
                "SELECT id, room_number, room_type, price_per_night, capacity
                 FROM rooms
                 WHERE status IN ('available','reserved')
                 ORDER BY room_number"
            )->fetchAll()
        ]);
        exit;
    }

    if ($action === 'create_booking') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['error' => 'Use POST to create a booking']);
            exit;
        }

        $input = json_decode(file_get_contents('php://input'), true);
        if (!is_array($input)) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid booking data']);
            exit;
        }

        $guestName = is_string($input['guest_name'] ?? null) ? trim($input['guest_name']) : '';
        $phone = is_string($input['phone'] ?? null) ? trim($input['phone']) : '';
        $email = is_string($input['email'] ?? null) ? trim($input['email']) : '';
        $roomId = filter_var($input['room_id'] ?? null, FILTER_VALIDATE_INT);
        $guestCount = filter_var($input['number_of_guests'] ?? null, FILTER_VALIDATE_INT);
        $checkInRaw = is_string($input['check_in'] ?? null) ? $input['check_in'] : '';
        $checkOutRaw = is_string($input['check_out'] ?? null) ? $input['check_out'] : '';
        $guestNameLength = preg_match_all('/./us', $guestName);
        $checkIn = DateTimeImmutable::createFromFormat('!Y-m-d', $checkInRaw);
        $checkOut = DateTimeImmutable::createFromFormat('!Y-m-d', $checkOutRaw);

        if ($guestName === '' || $guestNameLength === false || $guestNameLength > 160 ||
            $phone === '' || strlen($phone) > 40 || strlen($email) > 190 || !$roomId ||
            !$guestCount || $guestCount < 1 ||
            !$checkIn || !$checkOut || $checkIn->format('Y-m-d') !== $checkInRaw ||
            $checkOut->format('Y-m-d') !== $checkOutRaw || $checkOut <= $checkIn) {
            http_response_code(422);
            echo json_encode(['error' => 'Enter valid guest, room, and stay details']);
            exit;
        }

        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            http_response_code(422);
            echo json_encode(['error' => 'Enter a valid email address']);
            exit;
        }

        if ($checkIn < new DateTimeImmutable('today', new DateTimeZone('Africa/Mogadishu'))) {
            http_response_code(422);
            echo json_encode(['error' => 'Check-in cannot be in the past']);
            exit;
        }

        $pdo->beginTransaction();
        try {
            $roomQuery = $pdo->prepare(
                "SELECT room_number, price_per_night, capacity, status
                 FROM rooms WHERE id=? FOR UPDATE"
            );
            $roomQuery->execute([$roomId]);
            $room = $roomQuery->fetch();
            if (!$room || !in_array($room['status'], ['available', 'reserved'], true)) {
                throw new DomainException('Selected room is unavailable');
            }
            if ($guestCount > (int) $room['capacity']) {
                throw new DomainException('Guest count exceeds room capacity');
            }

            $overlapQuery = $pdo->prepare(
                "SELECT COUNT(*) FROM bookings
                 WHERE room_id=? AND status IN ('confirmed','checked_in')
                   AND check_in < ? AND check_out > ?"
            );
            $overlapQuery->execute([$roomId, $checkOutRaw, $checkInRaw]);
            if ((int) $overlapQuery->fetchColumn() > 0) {
                throw new DomainException('This room is already booked for those dates');
            }

            $guestQuery = $pdo->prepare(
                'INSERT INTO guests (full_name, phone, email) VALUES (?, ?, ?)'
            );
            $guestQuery->execute([$guestName, $phone, $email !== '' ? $email : null]);
            $guestId = (int) $pdo->lastInsertId();

            $nights = (int) $checkIn->diff($checkOut)->days;
            $total = $nights * (float) $room['price_per_night'];
            $bookingQuery = $pdo->prepare(
                "INSERT INTO bookings
                    (guest_id, room_id, check_in, check_out, number_of_guests, total_amount, status)
                 VALUES (?, ?, ?, ?, ?, ?, 'confirmed')"
            );
            $bookingQuery->execute([$guestId, $roomId, $checkInRaw, $checkOutRaw, $guestCount, $total]);
            $bookingId = (int) $pdo->lastInsertId();

            $pdo->prepare(
                "UPDATE rooms SET status='reserved' WHERE id=? AND status='available'"
            )->execute([$roomId]);
            $pdo->commit();

            http_response_code(201);
            echo json_encode(['success' => true, 'bookingId' => $bookingId, 'totalAmount' => $total]);
            exit;
        } catch (DomainException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            http_response_code(409);
            echo json_encode(['error' => $exception->getMessage()]);
            exit;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
    }

    if ($action === 'overview') {
        echo json_encode([
            'hotel' => 'Bakka Hotel',
            'totalRooms' => (int) $pdo->query('SELECT COUNT(*) FROM rooms')->fetchColumn(),
            'availableRooms' => (int) $pdo->query("SELECT COUNT(*) FROM rooms WHERE status='available'")->fetchColumn(),
            'occupiedRooms' => (int) $pdo->query("SELECT COUNT(*) FROM rooms WHERE status='occupied'")->fetchColumn(),
            'revenue' => (float) $pdo->query('SELECT COALESCE(SUM(amount),0) FROM payments')->fetchColumn(),
            'recentBookings' => $pdo->query(
                'SELECT b.id, g.full_name AS guest, r.room_number AS room, b.check_in, b.check_out,
                        b.total_amount AS amount, b.status
                 FROM bookings b
                 JOIN guests g ON g.id=b.guest_id
                 JOIN rooms r ON r.id=b.room_id
                 ORDER BY b.created_at DESC LIMIT 7'
            )->fetchAll()
        ]);
        exit;
    }

    if ($action === 'rooms') {
        echo json_encode($pdo->query('SELECT * FROM rooms ORDER BY room_number')->fetchAll());
        exit;
    }

    if ($action === 'guests') {
        echo json_encode($pdo->query(
            'SELECT id, full_name, phone, email, nationality, created_at
             FROM guests ORDER BY id DESC LIMIT 100'
        )->fetchAll());
        exit;
    }

    if ($action === 'bookings') {
        echo json_encode($pdo->query(
            'SELECT b.id, g.full_name AS guest, r.room_number AS room,
                    b.check_in, b.check_out, b.number_of_guests,
                    b.total_amount AS amount, b.status
             FROM bookings b
             JOIN guests g ON g.id=b.guest_id
             JOIN rooms r ON r.id=b.room_id
             ORDER BY b.created_at DESC LIMIT 100'
        )->fetchAll());
        exit;
    }

    if ($action === 'payments') {
        echo json_encode($pdo->query(
            'SELECT p.id, p.booking_id, g.full_name AS guest, r.room_number AS room,
                    p.amount, p.method, p.created_at
             FROM payments p
             JOIN bookings b ON b.id=p.booking_id
             JOIN guests g ON g.id=b.guest_id
             JOIN rooms r ON r.id=b.room_id
             ORDER BY p.created_at DESC LIMIT 100'
        )->fetchAll());
        exit;
    }

    if ($action === 'payment_options') {
        echo json_encode($pdo->query(
            "SELECT b.id, g.full_name AS guest, r.room_number AS room,
                    b.total_amount, COALESCE(SUM(p.amount), 0) AS paid,
                    b.total_amount - COALESCE(SUM(p.amount), 0) AS balance
             FROM bookings b
             JOIN guests g ON g.id=b.guest_id
             JOIN rooms r ON r.id=b.room_id
             LEFT JOIN payments p ON p.booking_id=b.id
             WHERE b.status <> 'cancelled'
             GROUP BY b.id, g.full_name, r.room_number, b.total_amount
             HAVING b.total_amount - COALESCE(SUM(p.amount), 0) > 0
             ORDER BY b.id DESC"
        )->fetchAll());
        exit;
    }

    if ($action === 'create_payment') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['error' => 'Use POST to record a payment']);
            exit;
        }

        $input = json_decode(file_get_contents('php://input'), true);
        if (!is_array($input)) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid payment data']);
            exit;
        }

        $bookingId = filter_var($input['booking_id'] ?? null, FILTER_VALIDATE_INT);
        $method = is_string($input['method'] ?? null) ? $input['method'] : '';
        $amountInput = $input['amount'] ?? null;
        $validMethods = ['Cash', 'Mobile Money', 'Bank Transfer', 'Card', 'Other'];

        if (!$bookingId || !is_numeric($amountInput) || !in_array($method, $validMethods, true)) {
            http_response_code(422);
            echo json_encode(['error' => 'Enter a valid booking, amount, and payment method']);
            exit;
        }

        $amount = (float) $amountInput;
        $amountCents = (int) round($amount * 100);
        if (!is_finite($amount) || $amountCents <= 0 ||
            abs(($amount * 100) - $amountCents) > 0.00001) {
            http_response_code(422);
            echo json_encode(['error' => 'Payment amount must be greater than zero with at most two decimals']);
            exit;
        }

        $pdo->beginTransaction();
        try {
            $bookingQuery = $pdo->prepare(
                'SELECT total_amount, status FROM bookings WHERE id=? FOR UPDATE'
            );
            $bookingQuery->execute([$bookingId]);
            $booking = $bookingQuery->fetch();
            if (!$booking || $booking['status'] === 'cancelled') {
                throw new DomainException('Booking is unavailable for payment');
            }

            $paidQuery = $pdo->prepare(
                'SELECT COALESCE(SUM(amount), 0) FROM payments WHERE booking_id=?'
            );
            $paidQuery->execute([$bookingId]);
            $balanceCents = (int) round(((float) $booking['total_amount'] - (float) $paidQuery->fetchColumn()) * 100);
            if ($amountCents > $balanceCents) {
                throw new DomainException('Payment exceeds the remaining balance');
            }

            $paymentQuery = $pdo->prepare(
                'INSERT INTO payments (booking_id, amount, method) VALUES (?, ?, ?)'
            );
            $paymentQuery->execute([$bookingId, number_format($amountCents / 100, 2, '.', ''), $method]);
            $paymentId = (int) $pdo->lastInsertId();
            $pdo->commit();

            http_response_code(201);
            echo json_encode([
                'success' => true,
                'paymentId' => $paymentId,
                'remainingBalance' => max(0, $balanceCents - $amountCents) / 100
            ]);
            exit;
        } catch (DomainException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            http_response_code(409);
            echo json_encode(['error' => $exception->getMessage()]);
            exit;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
    }

    http_response_code(404);
    echo json_encode(['error' => 'Unknown API action']);
} catch (Throwable $exception) {
    http_response_code(500);
    echo json_encode(['error' => $exception->getMessage()]);
}
