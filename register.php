<?php
require_once 'config/database.php';

$page_title = '회원가입';
$error = '';
$success = '';

// 이미 로그인된 경우 홈으로 리다이렉트
if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $password_confirm = $_POST['password_confirm'];
    $phone = trim($_POST['phone']);
    
    // 유효성 검사
    if (empty($username) || empty($email) || empty($password)) {
        $error = '모든 필수 항목을 입력해주세요.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = '올바른 이메일 형식이 아닙니다.';
    } elseif (strlen($password) < 6) {
        $error = '비밀번호는 최소 6자 이상이어야 합니다.';
    } elseif ($password !== $password_confirm) {
        $error = '비밀번호가 일치하지 않습니다.';
    } else {
        // 중복 체크
        $check_stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $check_stmt->bind_param("ss", $username, $email);
        $check_stmt->execute();
        $result = $check_stmt->get_result();
        
        if ($result->num_rows > 0) {
            $error = '이미 사용 중인 아이디 또는 이메일입니다.';
        } else {
            // 회원가입 처리
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            $stmt = $conn->prepare("INSERT INTO users (username, email, password, phone) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $username, $email, $hashed_password, $phone);
            
            if ($stmt->execute()) {
                $success = '회원가입이 완료되었습니다! 로그인해주세요.';
            } else {
                $error = '회원가입 중 오류가 발생했습니다.';
            }
        }
    }
}

include 'includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card shadow">
            <div class="card-body p-5">
                <h2 class="text-center mb-4 fw-bold">
                    <i class="fas fa-user-plus"></i> 회원가입
                </h2>
                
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
                <div class="text-center mt-3">
                    <a href="login.php" class="btn btn-primary">로그인하기</a>
                </div>
                <?php else: ?>
                
                <form method="POST" action="">
                    <div class="mb-3">
                        <label class="form-label">아이디 <span class="text-danger">*</span></label>
                        <input type="text" name="username" class="form-control" 
                               value="<?php echo isset($_POST['username']) ? escape($_POST['username']) : ''; ?>"
                               required>
                        <small class="text-muted">영문, 숫자 조합 4-20자</small>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">이메일 <span class="text-danger">*</span></label>
                        <input type="email" name="email" class="form-control" 
                               value="<?php echo isset($_POST['email']) ? escape($_POST['email']) : ''; ?>"
                               required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">비밀번호 <span class="text-danger">*</span></label>
                        <input type="password" name="password" class="form-control" required>
                        <small class="text-muted">최소 6자 이상</small>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">비밀번호 확인 <span class="text-danger">*</span></label>
                        <input type="password" name="password_confirm" class="form-control" required>
                    </div>
                    
                    <div class="mb-4">
                        <label class="form-label">전화번호</label>
                        <input type="tel" name="phone" class="form-control" 
                               placeholder="010-1234-5678"
                               value="<?php echo isset($_POST['phone']) ? escape($_POST['phone']) : ''; ?>">
                    </div>
                    
                    <button type="submit" class="btn btn-primary w-100 btn-lg btn-custom">
                        <i class="fas fa-user-plus"></i> 회원가입
                    </button>
                </form>
                
                <div class="text-center mt-4">
                    <p class="text-muted">
                        이미 계정이 있으신가요? 
                        <a href="login.php" class="text-decoration-none">로그인</a>
                    </p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>