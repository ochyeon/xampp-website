<?php
require_once 'config/database.php';

$page_title = '로그인';
$error = '';

// 이미 로그인된 경우
if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    
    if (empty($username) || empty($password)) {
        $error = '아이디와 비밀번호를 입력해주세요.';
    } else {
        $stmt = $conn->prepare("SELECT id, username, password FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows == 1) {
            $user = $result->fetch_assoc();
            
            if (password_verify($password, $user['password'])) {
                // 로그인 성공
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                
                // 리다이렉트
                $redirect = isset($_GET['redirect']) ? $_GET['redirect'] : 'index.php';
                header('Location: ' . $redirect);
                exit;
            } else {
                $error = '비밀번호가 일치하지 않습니다.';
            }
        } else {
            $error = '존재하지 않는 아이디입니다.';
        }
    }
}

include 'includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-5 col-lg-4">
        <div class="card shadow">
            <div class="card-body p-5">
                <h2 class="text-center mb-4 fw-bold">
                    <i class="fas fa-sign-in-alt"></i> 로그인
                </h2>
                
                <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <div class="mb-3">
                        <label class="form-label">아이디</label>
                        <input type="text" name="username" class="form-control form-control-lg" 
                               value="<?php echo isset($_POST['username']) ? escape($_POST['username']) : ''; ?>"
                               required autofocus>
                    </div>
                    
                    <div class="mb-4">
                        <label class="form-label">비밀번호</label>
                        <input type="password" name="password" class="form-control form-control-lg" required>
                    </div>
                    
                    <button type="submit" class="btn btn-primary w-100 btn-lg btn-custom">
                        <i class="fas fa-sign-in-alt"></i> 로그인
                    </button>
                </form>
                
                <div class="text-center mt-4">
                    <p class="text-muted mb-2">테스트 계정</p>
                    <p class="small text-muted">
                        ID: admin / PW: admin123
                    </p>
                </div>
                
                <hr class="my-4">
                
                <div class="text-center">
                    <p class="text-muted">
                        아직 회원이 아니신가요?
                    </p>
                    <a href="register.php" class="btn btn-outline-primary w-100">
                        <i class="fas fa-user-plus"></i> 회원가입
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>