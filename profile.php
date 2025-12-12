<?php
require_once 'config/database.php';

// 로그인 체크
if (!isLoggedIn()) {
    header('Location: login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    exit;
}

$page_title = '내 정보';
$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// 현재 사용자 정보 가져오기
$user = getUser($conn);

// 통계 정보 가져오기
$stats_query = "SELECT 
    (SELECT COUNT(*) FROM reservations WHERE user_id = ? AND status = 'confirmed') as total_bookings,
    (SELECT COUNT(*) FROM likes WHERE user_id = ?) as total_likes,
    (SELECT SUM(total_price) FROM reservations WHERE user_id = ? AND status = 'confirmed') as total_spent
";
$stats_stmt = $conn->prepare($stats_query);
$stats_stmt->bind_param("iii", $user_id, $user_id, $user_id);
$stats_stmt->execute();
$stats = $stats_stmt->get_result()->fetch_assoc();

// 정보 수정 처리
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $new_password_confirm = $_POST['new_password_confirm'];
    
    // 이메일 유효성 검사
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = '올바른 이메일 형식이 아닙니다.';
    } else {
        // 비밀번호 변경이 요청된 경우
        if (!empty($new_password)) {
            // 현재 비밀번호 확인
            if (!password_verify($current_password, $user['password'])) {
                $error = '현재 비밀번호가 일치하지 않습니다.';
            } elseif (strlen($new_password) < 6) {
                $error = '새 비밀번호는 최소 6자 이상이어야 합니다.';
            } elseif ($new_password !== $new_password_confirm) {
                $error = '새 비밀번호가 일치하지 않습니다.';
            } else {
                // 비밀번호 변경
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $update_stmt = $conn->prepare("UPDATE users SET email = ?, phone = ?, password = ? WHERE id = ?");
                $update_stmt->bind_param("sssi", $email, $phone, $hashed_password, $user_id);
                
                if ($update_stmt->execute()) {
                    $success = '정보가 성공적으로 수정되었습니다.';
                    $user = getUser($conn); // 정보 새로고침
                } else {
                    $error = '정보 수정 중 오류가 발생했습니다.';
                }
            }
        } else {
            // 비밀번호 변경 없이 정보만 수정
            $update_stmt = $conn->prepare("UPDATE users SET email = ?, phone = ? WHERE id = ?");
            $update_stmt->bind_param("ssi", $email, $phone, $user_id);
            
            if ($update_stmt->execute()) {
                $success = '정보가 성공적으로 수정되었습니다.';
                $user = getUser($conn); // 정보 새로고침
            } else {
                $error = '정보 수정 중 오류가 발생했습니다.';
            }
        }
    }
}

include 'includes/header.php';
?>

<div class="row">
    <!-- 왼쪽: 프로필 정보 -->
    <div class="col-lg-4 mb-4">
        <div class="card shadow-sm">
            <div class="card-body text-center">
                <div class="mb-3">
                    <i class="fas fa-user-circle fa-5x text-primary"></i>
                </div>
                <h4 class="fw-bold mb-1"><?php echo escape($user['username']); ?></h4>
                <p class="text-muted mb-3"><?php echo escape($user['email']); ?></p>
                <p class="text-muted small">
                    <i class="fas fa-calendar-alt"></i> 
                    가입일: <?php echo date('Y-m-d', strtotime($user['created_at'])); ?>
                </p>
            </div>
        </div>
        
        <!-- 통계 정보 -->
        <div class="card shadow-sm mt-4">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="fas fa-chart-bar"></i> 내 활동</h5>
            </div>
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3 pb-3 border-bottom">
                    <div>
                        <i class="fas fa-ticket-alt text-primary"></i>
                        <span class="ms-2">총 예매</span>
                    </div>
                    <span class="fw-bold"><?php echo $stats['total_bookings']; ?>건</span>
                </div>
                
                <div class="d-flex justify-content-between align-items-center mb-3 pb-3 border-bottom">
                    <div>
                        <i class="fas fa-heart text-danger"></i>
                        <span class="ms-2">찜한 영화</span>
                    </div>
                    <span class="fw-bold"><?php echo $stats['total_likes']; ?>개</span>
                </div>
                
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <i class="fas fa-won-sign text-success"></i>
                        <span class="ms-2">총 결제액</span>
                    </div>
                    <span class="fw-bold"><?php echo number_format($stats['total_spent']); ?>원</span>
                </div>
            </div>
        </div>
        
        <!-- 빠른 메뉴 -->
        <div class="card shadow-sm mt-4">
            <div class="card-body">
                <h6 class="fw-bold mb-3">빠른 메뉴</h6>
                <div class="d-grid gap-2">
                    <a href="my_bookings.php" class="btn btn-outline-primary">
                        <i class="fas fa-ticket-alt"></i> 예매 내역
                    </a>
                    <a href="my_likes.php" class="btn btn-outline-danger">
                        <i class="fas fa-heart"></i> 찜한 영화
                    </a>
                    <a href="movies.php" class="btn btn-outline-success">
                        <i class="fas fa-film"></i> 영화 둘러보기
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- 오른쪽: 정보 수정 폼 -->
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <h4 class="mb-0 fw-bold">
                    <i class="fas fa-user-edit"></i> 내 정보 수정
                </h4>
            </div>
            <div class="card-body p-4">
                <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <div class="mb-4">
                        <label class="form-label fw-bold">아이디</label>
                        <input type="text" class="form-control" 
                               value="<?php echo escape($user['username']); ?>" 
                               disabled>
                        <small class="text-muted">아이디는 변경할 수 없습니다.</small>
                    </div>
                    
                    <div class="mb-4">
                        <label class="form-label fw-bold">이메일 <span class="text-danger">*</span></label>
                        <input type="email" name="email" class="form-control" 
                               value="<?php echo escape($user['email']); ?>" 
                               required>
                    </div>
                    
                    <div class="mb-4">
                        <label class="form-label fw-bold">전화번호</label>
                        <input type="tel" name="phone" class="form-control" 
                               placeholder="010-1234-5678"
                               value="<?php echo escape($user['phone']); ?>">
                    </div>
                    
                    <hr class="my-4">
                    
                    <h5 class="fw-bold mb-3">
                        <i class="fas fa-lock"></i> 비밀번호 변경
                    </h5>
                    <p class="text-muted small mb-3">
                        비밀번호를 변경하지 않으려면 아래 필드를 비워두세요.
                    </p>
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold">현재 비밀번호</label>
                        <input type="password" name="current_password" class="form-control" 
                               placeholder="비밀번호 변경 시 입력하세요">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold">새 비밀번호</label>
                        <input type="password" name="new_password" class="form-control" 
                               placeholder="최소 6자 이상">
                    </div>
                    
                    <div class="mb-4">
                        <label class="form-label fw-bold">새 비밀번호 확인</label>
                        <input type="password" name="new_password_confirm" class="form-control" 
                               placeholder="새 비밀번호를 다시 입력하세요">
                    </div>
                    
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary btn-lg px-5">
                            <i class="fas fa-save"></i> 저장
                        </button>
                        <a href="index.php" class="btn btn-outline-secondary btn-lg px-4">
                            <i class="fas fa-times"></i> 취소
                        </a>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- 회원 탈퇴 -->
        <div class="card shadow-sm mt-4 border-danger">
            <div class="card-body">
                <h5 class="fw-bold text-danger mb-2">
                    <i class="fas fa-exclamation-triangle"></i> 회원 탈퇴
                </h5>
                <p class="text-muted mb-3">
                    회원 탈퇴 시 모든 예매 내역과 정보가 삭제되며 복구할 수 없습니다.
                </p>
                <button class="btn btn-outline-danger" onclick="confirmDelete()">
                    <i class="fas fa-user-times"></i> 회원 탈퇴
                </button>
            </div>
        </div>
    </div>
</div>

<script>
function confirmDelete() {
    if (confirm('정말로 회원 탈퇴하시겠습니까?\n\n모든 예매 내역과 정보가 삭제되며 복구할 수 없습니다.')) {
        if (confirm('최종 확인: 정말로 탈퇴하시겠습니까?')) {
            // 회원 탈퇴 처리 (추후 구현)
            alert('회원 탈퇴 기능은 관리자에게 문의해주세요.');
        }
    }
}
</script>

<?php include 'includes/footer.php'; ?>