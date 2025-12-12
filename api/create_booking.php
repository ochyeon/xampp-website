<?php
// 에러 출력 억제 (JSON 응답 방해 방지)
error_reporting(0);
ini_set('display_errors', 0);

require_once '../config/database.php';

header('Content-Type: application/json');

try {
    // 로그인 체크
    if (!isLoggedIn()) {
        echo json_encode(['success' => false, 'message' => '로그인이 필요합니다.']);
        exit;
    }

    // POST 데이터 받기
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);

    if (!$data) {
        echo json_encode(['success' => false, 'message' => '잘못된 요청 데이터입니다.']);
        exit;
    }

    $user_id = $_SESSION['user_id'];
    $movie_id = isset($data['movie_id']) ? intval($data['movie_id']) : 0;
    $date = isset($data['date']) ? trim($data['date']) : '';
    $seats = isset($data['seats']) && is_array($data['seats']) ? $data['seats'] : [];
    $total_price = isset($data['total_price']) ? floatval($data['total_price']) : 0;

    // 유효성 검사
    if (!$movie_id) {
        echo json_encode(['success' => false, 'message' => '영화 ID가 없습니다.']);
        exit;
    }
    if (!$date) {
        echo json_encode(['success' => false, 'message' => '날짜가 선택되지 않았습니다.']);
        exit;
    }
    if (empty($seats)) {
        echo json_encode(['success' => false, 'message' => '좌석이 선택되지 않았습니다.']);
        exit;
    }
    if (!$total_price || $total_price <= 0) {
        echo json_encode(['success' => false, 'message' => '가격 정보가 올바르지 않습니다.']);
        exit;
    }

    // 영화 정보 확인
    $movie_stmt = $conn->prepare("SELECT id, title FROM movies WHERE id = ?");
    $movie_stmt->bind_param("i", $movie_id);
    $movie_stmt->execute();
    $movie_result = $movie_stmt->get_result();

    if ($movie_result->num_rows == 0) {
        echo json_encode(['success' => false, 'message' => '존재하지 않는 영화입니다.']);
        exit;
    }

    // 중복 좌석 확인
    $check_stmt = $conn->prepare("
        SELECT seats 
        FROM reservations 
        WHERE movie_id = ? 
        AND booking_date = ? 
        AND status = 'confirmed'
    ");
    $check_stmt->bind_param("is", $movie_id, $date);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();

    $reserved_seats = [];
    while ($row = $check_result->fetch_assoc()) {
        if (!empty($row['seats'])) {
            $existing_seats = explode(',', $row['seats']);
            foreach ($existing_seats as $seat) {
                $reserved_seats[] = trim($seat);
            }
        }
    }

    // 선택한 좌석 중 이미 예약된 좌석이 있는지 확인
    foreach ($seats as $seat) {
        if (in_array($seat, $reserved_seats)) {
            echo json_encode(['success' => false, 'message' => '좌석 ' . $seat . '은(는) 이미 예약되었습니다.']);
            exit;
        }
    }

    // 예매번호 생성 (중복 방지)
    do {
        $booking_number = 'BK' . date('Ymd') . str_pad(rand(0, 9999), 4, '0', STR_PAD_LEFT);
        $check_booking = $conn->prepare("SELECT id FROM reservations WHERE booking_number = ?");
        $check_booking->bind_param("s", $booking_number);
        $check_booking->execute();
        $exists = $check_booking->get_result()->num_rows > 0;
    } while ($exists);

    // 트랜잭션 시작
    $conn->begin_transaction();

    try {
        // 예매 정보 저장
        $insert_stmt = $conn->prepare("
            INSERT INTO reservations 
            (user_id, movie_id, booking_date, seats, total_price, booking_number, status) 
            VALUES (?, ?, ?, ?, ?, ?, 'confirmed')
        ");
        
        $seats_string = implode(',', $seats);
        $insert_stmt->bind_param("iissds", $user_id, $movie_id, $date, $seats_string, $total_price, $booking_number);
        
        if (!$insert_stmt->execute()) {
            throw new Exception('예매 저장 실패');
        }
        
        $conn->commit();
        
        echo json_encode([
            'success' => true, 
            'booking_number' => $booking_number,
            'message' => '예매가 완료되었습니다.'
        ]);
        
    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => '예매 처리 중 오류가 발생했습니다: ' . $e->getMessage()]);
    }
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => '서버 오류가 발생했습니다.']);
}
?>