<?php
require_once 'config/database.php';

$page_title = '영화 검색';
$search_query = isset($_GET['q']) ? trim($_GET['q']) : '';
$movies_result = null;

if ($search_query) {
    // 검색 쿼리
    $sql = "SELECT m.*, 
            (SELECT COUNT(*) FROM likes WHERE movie_id = m.id) as like_count,
            (SELECT AVG(rating) FROM reviews WHERE movie_id = m.id) as avg_rating
            FROM movies m 
            WHERE m.title LIKE ? OR m.description LIKE ? OR m.genre LIKE ?
            ORDER BY m.title ASC";
    
    $search_param = '%' . $search_query . '%';
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sss", $search_param, $search_param, $search_param);
    $stmt->execute();
    $movies_result = $stmt->get_result();
}

include 'includes/header.php';
?>

<div class="row mb-4">
    <div class="col-lg-8 mx-auto">
        <h1 class="text-center mb-4 fw-bold">
            <i class="fas fa-search"></i> 영화 검색
        </h1>
        
        <form method="GET" action="search.php" class="mb-4">
            <div class="input-group input-group-lg">
                <input type="text" 
                       name="q" 
                       class="form-control" 
                       placeholder="영화 제목, 장르를 검색하세요..." 
                       value="<?php echo escape($search_query); ?>"
                       autofocus>
                <button class="btn btn-primary" type="submit">
                    <i class="fas fa-search"></i> 검색
                </button>
            </div>
        </form>
        
        <?php if ($search_query): ?>
        <p class="text-muted text-center">
            "<strong><?php echo escape($search_query); ?></strong>" 검색 결과 
            <?php echo $movies_result ? $movies_result->num_rows : 0; ?>건
        </p>
        <?php endif; ?>
    </div>
</div>

<?php if ($search_query && $movies_result): ?>
    <?php if ($movies_result->num_rows > 0): ?>
    <div class="row g-4">
        <?php while ($movie = $movies_result->fetch_assoc()): ?>
        <div class="col-md-6 col-lg-4 col-xl-3">
            <div class="card movie-card shadow-sm h-100">
                <div class="position-relative">
                    <img src="<?php echo escape($movie['poster_url']); ?>" 
                         class="card-img-top movie-poster" 
                         alt="<?php echo escape($movie['title']); ?>">
                    
                    <?php if (isLoggedIn()): ?>
                    <button class="like-btn" 
                            data-movie-id="<?php echo $movie['id']; ?>"
                            onclick="toggleLike(<?php echo $movie['id']; ?>)">
                        <i class="fas fa-heart"></i>
                    </button>
                    <?php endif; ?>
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
                    
                    <p class="card-text text-muted small flex-grow-1">
                        <?php echo mb_substr(escape($movie['description']), 0, 50) . '...'; ?>
                    </p>
                    
                    <p class="card-text text-muted small mb-3">
                        <i class="far fa-clock"></i> <?php echo $movie['duration']; ?>분 | 
                        <i class="fas fa-heart text-danger"></i> <?php echo $movie['like_count']; ?>
                    </p>
                    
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
        <?php endwhile; ?>
    </div>
    <?php else: ?>
    <div class="text-center py-5">
        <i class="fas fa-search fa-5x text-muted mb-4"></i>
        <h3 class="text-muted">검색 결과가 없습니다</h3>
        <p class="text-muted">다른 키워드로 검색해보세요</p>
        <a href="movies.php" class="btn btn-primary mt-3">
            <i class="fas fa-film"></i> 전체 영화 보기
        </a>
    </div>
    <?php endif; ?>
<?php else: ?>
<div class="text-center py-5">
    <i class="fas fa-film fa-5x text-muted mb-4"></i>
    <h3 class="text-muted">검색어를 입력해주세요</h3>
    <p class="text-muted">영화 제목, 장르로 검색할 수 있습니다</p>
    
    <div class="mt-4">
        <h5 class="mb-3">인기 검색어</h5>
        <div class="d-flex flex-wrap justify-content-center gap-2">
            <a href="search.php?q=액션" class="btn btn-outline-primary">액션</a>
            <a href="search.php?q=드라마" class="btn btn-outline-primary">드라마</a>
            <a href="search.php?q=코미디" class="btn btn-outline-primary">코미디</a>
            <a href="search.php?q=애니메이션" class="btn btn-outline-primary">애니메이션</a>
            <a href="search.php?q=스릴러" class="btn btn-outline-primary">스릴러</a>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
function toggleLike(movieId) {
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
        } else {
            alert(data.message || '로그인이 필요합니다.');
            if (!data.logged_in) {
                location.href = 'login.php?redirect=' + encodeURIComponent(location.href);
            }
        }
    });
}

document.addEventListener('DOMContentLoaded', function() {
    <?php if (isLoggedIn()): ?>
    fetch('api/get_my_likes.php')
        .then(response => response.json())
        .then(data => {
            data.likes.forEach(movieId => {
                const btn = document.querySelector(`[data-movie-id="${movieId}"]`);
                if (btn) btn.classList.add('liked');
            });
        });
    <?php endif; ?>
});
</script>

<?php include 'includes/footer.php'; ?>