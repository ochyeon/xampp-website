<?php
require_once 'config/database.php';

$page_title = '영화 목록';

// 장르 필터
$genre_filter = isset($_GET['genre']) ? $_GET['genre'] : '';

// 정렬 옵션
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'recent';

// 쿼리 작성
$query = "SELECT m.*, 
    (SELECT COUNT(*) FROM likes WHERE movie_id = m.id) as like_count,
    (SELECT AVG(rating) FROM reviews WHERE movie_id = m.id) as avg_rating
    FROM movies m WHERE 1=1";

if ($genre_filter) {
    $query .= " AND m.genre LIKE '%" . $conn->real_escape_string($genre_filter) . "%'";
}

// 정렬
switch ($sort) {
    case 'popular':
        $query .= " ORDER BY like_count DESC";
        break;
    case 'rating':
        $query .= " ORDER BY avg_rating DESC";
        break;
    default:
        $query .= " ORDER BY id DESC";
}

$movies_result = $conn->query($query);

// 장르 목록
$genres = ['액션', '드라마', '코미디', '로맨스', '스릴러', '공포', '애니메이션', '판타지', 'SF'];

include 'includes/header.php';
?>

<h1 class="mb-4 fw-bold">
    <i class="fas fa-film"></i> 영화 목록
</h1>

<!-- 필터 및 정렬 -->
<div class="card mb-4">
    <div class="card-body">
        <div class="row align-items-center">
            <div class="col-md-6 mb-3 mb-md-0">
                <label class="form-label fw-bold">장르 필터</label>
                <div class="btn-group flex-wrap" role="group">
                    <a href="movies.php" class="btn btn-sm <?php echo !$genre_filter ? 'btn-primary' : 'btn-outline-primary'; ?>">
                        전체
                    </a>
                    <?php foreach ($genres as $genre): ?>
                    <a href="movies.php?genre=<?php echo urlencode($genre); ?>&sort=<?php echo $sort; ?>" 
                       class="btn btn-sm <?php echo $genre_filter == $genre ? 'btn-primary' : 'btn-outline-primary'; ?>">
                        <?php echo $genre; ?>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <div class="col-md-6">
                <label class="form-label fw-bold">정렬</label>
                <select class="form-select" onchange="location.href=this.value">
                    <option value="movies.php?genre=<?php echo $genre_filter; ?>&sort=recent" <?php echo $sort == 'recent' ? 'selected' : ''; ?>>
                        최신순
                    </option>
                    <option value="movies.php?genre=<?php echo $genre_filter; ?>&sort=popular" <?php echo $sort == 'popular' ? 'selected' : ''; ?>>
                        인기순
                    </option>
                    <option value="movies.php?genre=<?php echo $genre_filter; ?>&sort=rating" <?php echo $sort == 'rating' ? 'selected' : ''; ?>>
                        평점순
                    </option>
                </select>
            </div>
        </div>
    </div>
</div>

<!-- 영화 그리드 -->
<div class="row g-4">
    <?php if ($movies_result->num_rows > 0): ?>
        <?php while ($movie = $movies_result->fetch_assoc()): ?>
        <div class="col-md-4 col-lg-3">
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
                    
                    <p class="card-text text-muted small mb-3">
                        <i class="far fa-clock"></i> <?php echo $movie['duration']; ?>분 | 
                        <i class="fas fa-heart text-danger"></i> <?php echo $movie['like_count']; ?>
                    </p>
                    
                    <div class="mt-auto">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="fw-bold text-primary"><?php echo escape($movie['description']); ?></span>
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
    <?php else: ?>
        <div class="col-12">
            <div class="alert alert-info text-center">
                <i class="fas fa-info-circle"></i> 해당 조건의 영화가 없습니다.
            </div>
        </div>
    <?php endif; ?>
</div>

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