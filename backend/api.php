<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type');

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

    http_response_code(404);
    echo json_encode(['error' => 'Unknown API action']);
} catch (Throwable $exception) {
    http_response_code(500);
    echo json_encode(['error' => $exception->getMessage()]);
}
