<?php
require_once 'config/database.php';

if (!isLoggedIn()) {
    header('Location: login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    exit;
}

$page_title = '예매 내역';
$user_id = $_SESSION['user_id'];

// 예매 내역 가져오기 (showtimes 없이)
$query = "SELECT r.*, m.title, m.poster_url, m.duration, m.rating
          FROM reservations r
          JOIN movies m ON r.movie_id = m.id
          WHERE r.user_id = ?
          ORDER BY r.created_at DESC";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$bookings = $stmt->get_result();

include 'includes/header.php';
?>

<h1 class="mb-4 fw-bold">
    <i class="fas fa-ticket-alt"></i> 내 예매 내역
</h1>

<?php if ($bookings->num_rows > 0): ?>
<div class="row g-4">
    <?php while ($booking = $bookings->fetch_assoc()): ?>
    <div class="col-md-6 col-lg-4">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-primary text-white">
                <div class="d-flex justify-content-between align-items-center">
                    <span class="fw-bold">예매번호: <?php echo escape($booking['booking_number']); ?></span>
                    <?php if ($booking['status'] == 'confirmed'): ?>
                    <span class="badge bg-success">예매완료</span>
                    <?php else: ?>
                    <span class="badge bg-secondary">취소됨</span>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="card-body">
                <div class="row">
                    <div class="col-5">
                        <img src="<?php echo escape($booking['poster_url']); ?>" 
                             class="img-fluid rounded" 
                             alt="<?php echo escape($booking['title']); ?>">
                    </div>
                    <div class="col-7">
                        <h5 class="fw-bold mb-2"><?php echo escape($booking['title']); ?></h5>
                        <p class="small mb-1">
                            <i class="fas fa-calendar text-primary"></i> 
                            <?php 
                            $date = strtotime($booking['booking_date']);
                            echo date('Y-m-d', $date) . ' (' . ['일','월','화','수','목','금','토'][date('w', $date)] . ')'; 
                            ?>
                        </p>
                        <p class="small mb-1">
                            <i class="fas fa-clock text-primary"></i> 
                            상영시간: <?php echo $booking['duration']; ?>분
                        </p>
                        <p class="small mb-2">
                            <i class="fas fa-couch text-primary"></i> 
                            좌석: <?php echo escape($booking['seats']); ?>
                        </p>
                    </div>
                </div>
                
                <hr>
                
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted">결제 금액</span>
                    <span class="fw-bold text-primary h5 mb-0">
                        <?php echo number_format($booking['total_price']); ?>원
                    </span>
                </div>
                
                <p class="text-muted small mb-3">
                    예매일: <?php echo date('Y-m-d H:i', strtotime($booking['created_at'])); ?>
                </p>
                
                <?php if ($booking['status'] == 'confirmed'): ?>
                <button class="btn btn-danger w-100" 
                        onclick="cancelBooking('<?php echo $booking['booking_number']; ?>')">
                    <i class="fas fa-times"></i> 예매 취소
                </button>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endwhile; ?>
</div>

<script>
function cancelBooking(bookingNumber) {
    if (confirm('정말 예매를 취소하시겠습니까?')) {
        fetch('api/cancel_booking.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ booking_number: bookingNumber })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('예매가 취소되었습니다.');
                location.reload();
            } else {
                alert('취소 실패: ' + data.message);
            }
        })
        .catch(error => {
            console.error('취소 오류:', error);
            alert('취소 처리 중 오류가 발생했습니다.');
        });
    }
}
</script>

<?php else: ?>
<div class="text-center py-5">
    <i class="fas fa-ticket-alt fa-5x text-muted mb-4"></i>
    <h3 class="text-muted">예매 내역이 없습니다</h3>
    <p class="text-muted mb-4">지금 바로 영화를 예매해보세요!</p>
    <a href="movies.php" class="btn btn-primary btn-lg">
        <i class="fas fa-film"></i> 영화 예매하러 가기
    </a>
</div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>