<?php
// 에러 출력 억제 (JSON 응답 방해 방지)
error_reporting(0);
ini_set('display_errors', 0);

require_once '../config/database.php';

header('Content-Type: application/json');

try {
    $movie_id = isset($_GET['movie_id']) ? intval($_GET['movie_id']) : 0;
    $date = isset($_GET['date']) ? trim($_GET['date']) : '';

    if (!$movie_id || !$date) {
        echo json_encode(['reserved_seats' => []]);
        exit;
    }

    // 해당 영화와 날짜에 예약된 좌석 가져오기
    $stmt = $conn->prepare("
        SELECT seats 
        FROM reservations 
        WHERE movie_id = ? 
        AND booking_date = ? 
        AND status = 'confirmed'
    ");
    
    if (!$stmt) {
        echo json_encode(['reserved_seats' => [], 'error' => 'Database prepare failed']);
        exit;
    }
    
    $stmt->bind_param("is", $movie_id, $date);
    $stmt->execute();
    $result = $stmt->get_result();

    $reserved_seats = [];
    while ($row = $result->fetch_assoc()) {
        if (!empty($row['seats'])) {
            $seats = explode(',', $row['seats']);
            foreach ($seats as $seat) {
                $seat = trim($seat);
                if (!empty($seat)) {
                    $reserved_seats[] = $seat;
                }
            }
        }
    }

    echo json_encode([
        'success' => true,
        'reserved_seats' => array_unique($reserved_seats)
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'reserved_seats' => [],
        'error' => 'Server error'
    ]);
}
?>