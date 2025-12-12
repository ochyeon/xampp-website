<?php
require_once 'config/database.php';

$page_title = '홈';

// 현재 상영중인 영화 가져오기
$movies_query = "SELECT m.*, 
    (SELECT COUNT(*) FROM likes WHERE movie_id = m.id) as like_count,
    (SELECT AVG(rating) FROM reviews WHERE movie_id = m.id) as avg_rating
    FROM movies m 
    ORDER BY m.id DESC 
    LIMIT 6";
$movies_result = $conn->query($movies_query);

// 인기 영화 (좋아요 많은 순)
$popular_query = "SELECT m.*, 
    (SELECT COUNT(*) FROM likes WHERE movie_id = m.id) as like_count,
    (SELECT AVG(rating) FROM reviews WHERE movie_id = m.id) as avg_rating
    FROM movies m 
    ORDER BY like_count DESC 
    LIMIT 3";
$popular_result = $conn->query($popular_query);

include 'includes/header.php';
?>

<!-- 히어로 섹션 -->
<div class="hero-section bg-dark text-white py-5 mb-4" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
    <div class="container text-center">
        <h1 class="display-4 fw-bold mb-3">
            <i class="fas fa-film"></i> 나만의 CGV에 오신 것을 환영합니다
        </h1>
        <p class="lead mb-4">최신 영화를 빠르고 편리하게 예매하세요</p>
        <a href="movies.php" class="btn btn-light btn-lg btn-custom">
            <i class="fas fa-ticket-alt"></i> 영화 예매하기
        </a>
    </div>
</div>

<!-- 현재 상영작 -->
<section class="mb-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold">
            <i class="fas fa-fire text-danger"></i> 현재 상영작
        </h2>
        <a href="movies.php" class="btn btn-outline-primary">전체보기</a>
    </div>
    
    <div class="row g-4">
        <?php while ($movie = $movies_result->fetch_assoc()): ?>
        <div class="col-md-4">
            <div class="card movie-card shadow-sm">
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
                
                <div class="card-body">
                    <h5 class="card-title fw-bold"><?php echo escape($movie['title']); ?></h5>
                    
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="badge bg-secondary"><?php echo escape($movie['genre']); ?></span>
                        <span class="badge badge-rating bg-warning text-dark">
                            <?php echo escape($movie['rating']); ?>
                        </span>
                    </div>
                    
                    <div class="mb-2">
                        <?php if ($movie['avg_rating']): ?>
                        <span class="rating">
                            <?php 
                            $rating = round($movie['avg_rating']);
                            for ($i = 0; $i < 5; $i++) {
                                echo $i < $rating ? '<i class="fas fa-star"></i>' : '<i class="far fa-star"></i>';
                            }
                            ?>
                        </span>
                        <span class="text-muted small">(<?php echo number_format($movie['avg_rating'], 1); ?>)</span>
                        <?php endif; ?>
                    </div>
                    
                    <p class="card-text text-muted small">
                        <i class="far fa-clock"></i> <?php echo $movie['duration']; ?>분 | 
                        <i class="fas fa-heart text-danger"></i> <?php echo $movie['like_count']; ?>
                    </p>

                    <p class="fw-bold text-primary mb-2">
                        <?php echo escape($movie['description']); ?>
                    </p>
                    
                    <a href="booking.php?movie_id=<?php echo $movie['id']; ?>" 
                           class="btn btn-primary btn-sm">
                            예매하기
                        </a>
                </div>
            </div>
        </div>
        <?php endwhile; ?>
    </div>
</section>

<!-- 인기 영화 -->
<section class="mb-5">
    <h2 class="fw-bold mb-4">
        <i class="fas fa-crown text-warning"></i> 인기 영화 TOP 3
    </h2>
    
    <div class="row g-4">
        <?php 
        $rank = 1;
        while ($movie = $popular_result->fetch_assoc()): 
        ?>
        <div class="col-md-4">
            <div class="card movie-card shadow">
                <div class="position-relative">
                    <div class="position-absolute top-0 start-0 bg-warning text-dark fw-bold px-3 py-2" 
                         style="font-size: 1.5rem; border-radius: 0 0 10px 0;">
                        #<?php echo $rank++; ?>
                    </div>
                    <img src="<?php echo escape($movie['poster_url']); ?>" 
                         class="card-img-top movie-poster" 
                         alt="<?php echo escape($movie['title']); ?>">
                </div>
                
                <div class="card-body">
                    <h5 class="card-title fw-bold"><?php echo escape($movie['title']); ?></h5>
                    <p class="text-muted mb-2">
                        <i class="fas fa-heart text-danger"></i> <?php echo $movie['like_count']; ?>명이 좋아합니다
                    </p>
                    <a href="booking.php?movie_id=<?php echo $movie['id']; ?>" 
                       class="btn btn-outline-primary w-100">
                        예매하기
                    </a>
                </div>
            </div>
        </div>
        <?php endwhile; ?>
    </div>
</section>

<!-- 공지사항/이벤트 섹션 -->
<section class="mb-5">
    <div class="card bg-light">
        <div class="card-body">
            <h3 class="fw-bold mb-3"><i class="fas fa-bullhorn"></i> 공지사항</h3>
            <ul class="list-unstyled">
                <li class="mb-2">
                    <i class="fas fa-check-circle text-success"></i> 
                    <strong>신규 오픈!</strong> 나만의 CGV가 오픈했습니다!
                </li>
                <li class="mb-2">
                    <i class="fas fa-gift text-danger"></i> 
                    <strong>이벤트:</strong> 회원가입 시 첫 예매 10% 할인!
                </li>
                <li>
                    <i class="fas fa-info-circle text-primary"></i> 
                    영화 리뷰를 남기고 포인트를 받아보세요
                </li>
            </ul>
        </div>
    </div>
</section>

<script>
// 좋아요 토글 함수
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
            const btn = document.querySelector(`[data-movie-id="${movieId}"]`);
            btn.classList.toggle('liked');
            
            // 페이지 새로고침으로 좋아요 수 업데이트
            location.reload();
        } else {
            alert(data.message || '로그인이 필요합니다.');
        }
    });
}

// 페이지 로드 시 좋아요 상태 확인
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