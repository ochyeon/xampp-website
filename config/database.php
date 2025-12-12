<?php
// 데이터베이스 연결 설정
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'sample');

// 데이터베이스 연결
try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    // 연결 확인
    if ($conn->connect_error) {
        die("연결 실패: " . $conn->connect_error);
    }
    
    // UTF-8 설정
    $conn->set_charset("utf8mb4");
    
} catch (Exception $e) {
    die("데이터베이스 연결 오류: " . $e->getMessage());
}

// 세션 시작
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// 로그인 체크 함수
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// 사용자 정보 가져오기
function getUser($conn) {
    if (!isLoggedIn()) {
        return null;
    }
    
    $user_id = $_SESSION['user_id'];
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

// XSS 방지 함수
function escape($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}
?>