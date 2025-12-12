<?php
require_once 'config/database.php';

if (!isLoggedIn()) {
    header('Location: login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    exit;
}

$page_title = '찜한 영화';
$user_id = $_SESSION['user_id'];

// 찜한 영화 가져오기
$query = "SELECT m.*, l.created_at as liked_at,
          (SELECT COUNT(*) FROM likes WHERE movie_id = m.id) as like_count,
          (SELECT AVG(rating) FROM reviews WHERE movie_id = m.id) as avg_rating
          FROM movies m
          JOIN likes l ON m.id = l.movie_id
          WHERE l.user_id = ?
          ORDER BY l.created_at DESC";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$liked_movies = $stmt->get_result();

include 'includes/header.php';
?>

<h1 class="mb-4 fw-bold">
    <i class="fas fa-heart text-danger"></i> 찜한 영화
</h1>

<?php if ($liked_movies->num_rows > 0): ?>
<div class="row g-4">
    <?php while ($movie = $liked_movies->fetch_assoc()): ?>
    <div class="col-md-4 col-lg-3">
        <div class="card movie-card shadow-sm h-100">
            <div class="position-relative">
                <img src="<?php echo escape($movie['poster_url']); ?>" 
                     class="card-img-top movie-poster" 
                     alt="<?php echo escape($movie['title']); ?>">
                
                <button class="like-btn liked" 
                        data-movie-id="<?php echo $movie['id']; ?>"
                        onclick="toggleLike(<?php echo $movie['id']; ?>)">
                    <i class="fas fa-heart"></i>
                </button>
            </div>
            
            <div class="card-body d-flex flex-column">
                <h5 class="card-title fw-bold"><?php echo escape($movie['title']); ?></h5>
                
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="badge bg-secondary"><?php echo escape($movie['genre']); ?></span>
                    <span class="badge badge-rating bg-warning text-dark">
                        <?php echo escape($movie['rating']); ?>
                    </span>
                </div>
                
                <?php if ($movie['avg_rating']): ?>
                <div class="mb-2">
                    <span class="rating">
                        <?php 
                        $rating = round($movie['avg_rating']);
                        for ($i = 0; $i < 5; $i++) {
                            echo $i < $rating ? '<i class="fas fa-star"></i>' : '<i class="far fa-star"></i>';
                        }
                        ?>
                    </span>
                    <span class="text-muted small">(<?php echo number_format($movie['avg_rating'], 1); ?>)</span>
                </div>
                <?php endif; ?>
                
                <p class="card-text text-muted small mb-3">
                    <i class="far fa-clock"></i> <?php echo $movie['duration']; ?>분 | 
                    <i class="fas fa-heart text-danger"></i> <?php echo $movie['like_count']; ?>
                </p>
                
                <p class="text-muted small mb-3">
                    찜한 날짜: <?php echo date('Y-m-d', strtotime($movie['liked_at'])); ?>
                </p>
                
                <div class="mt-auto">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="fw-bold text-primary"><?php echo number_format($movie['price']); ?>원</span>
                        <a href="booking.php?movie_id=<?php echo $movie['id']; ?>" 
                           class="btn btn-primary btn-sm">
                            예매
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endwhile; ?>
</div>

<script>
function toggleLike(movieId) {
    if (confirm('찜 목록에서 제거하시겠습니까?')) {
        fetch('api/toggle_like.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ movie_id: movieId })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            }
        });
    }
}
</script>

<?php else: ?>
<div class="text-center py-5">
    <i class="fas fa-heart-broken fa-5x text-muted mb-4"></i>
    <h3 class="text-muted">찜한 영화가 없습니다</h3>
    <p class="text-muted mb-4">마음에 드는 영화에 ♥를 눌러보세요!</p>
    <a href="movies.php" class="btn btn-primary btn-lg">
        <i class="fas fa-film"></i> 영화 둘러보기
    </a>
</div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>