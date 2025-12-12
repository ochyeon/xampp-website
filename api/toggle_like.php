<?php
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => '로그인이 필요합니다.', 'logged_in' => false]);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$movie_id = isset($data['movie_id']) ? intval($data['movie_id']) : 0;
$user_id = $_SESSION['user_id'];

if (!$movie_id) {
    echo json_encode(['success' => false, 'message' => '잘못된 요청입니다.']);
    exit;
}

// 이미 좋아요 했는지 확인
$check_stmt = $conn->prepare("SELECT id FROM likes WHERE user_id = ? AND movie_id = ?");
$check_stmt->bind_param("ii", $user_id, $movie_id);
$check_stmt->execute();
$result = $check_stmt->get_result();

if ($result->num_rows > 0) {
    // 좋아요 취소
    $delete_stmt = $conn->prepare("DELETE FROM likes WHERE user_id = ? AND movie_id = ?");
    $delete_stmt->bind_param("ii", $user_id, $movie_id);
    $delete_stmt->execute();
    echo json_encode(['success' => true, 'action' => 'unliked']);
} else {
    // 좋아요 추가
    $insert_stmt = $conn->prepare("INSERT INTO likes (user_id, movie_id) VALUES (?, ?)");
    $insert_stmt->bind_param("ii", $user_id, $movie_id);
    $insert_stmt->execute();
    echo json_encode(['success' => true, 'action' => 'liked']);
}
?>