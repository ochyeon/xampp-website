<?php
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => '로그인이 필요합니다.']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$booking_number = isset($data['booking_number']) ? $data['booking_number'] : '';
$user_id = $_SESSION['user_id'];

if (!$booking_number) {
    echo json_encode(['success' => false, 'message' => '잘못된 요청입니다.']);
    exit;
}

// 예매 정보 확인
$stmt = $conn->prepare("SELECT id, showtime_id, seats, status FROM reservations WHERE booking_number = ? AND user_id = ?");
$stmt->bind_param("si", $booking_number, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    echo json_encode(['success' => false, 'message' => '예매 정보를 찾을 수 없습니다.']);
    exit;
}

$booking = $result->fetch_assoc();

if ($booking['status'] != 'confirmed') {
    echo json_encode(['success' => false, 'message' => '이미 취소된 예매입니다.']);
    exit;
}

// 트랜잭션 시작
$conn->begin_transaction();

try {
    // 예매 상태 변경
    $update_stmt = $conn->prepare("UPDATE reservations SET status = 'cancelled' WHERE id = ?");
    $update_stmt->bind_param("i", $booking['id']);
    $update_stmt->execute();
    
    // 좌석 복구
    $seats = explode(',', $booking['seats']);
    $seat_count = count($seats);
    
    $restore_stmt = $conn->prepare("UPDATE showtimes SET available_seats = available_seats + ? WHERE id = ?");
    $restore_stmt->bind_param("ii", $seat_count, $booking['showtime_id']);
    $restore_stmt->execute();
    
    $conn->commit();
    
    echo json_encode(['success' => true, 'message' => '예매가 취소되었습니다.']);
    
} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => '취소 처리 중 오류가 발생했습니다.']);
}
?>