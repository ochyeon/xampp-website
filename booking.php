<?php
require_once 'config/database.php';

// 로그인 체크
if (!isLoggedIn()) {
    header('Location: login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    exit;
}

$page_title = '영화 예매';
$movie_id = isset($_GET['movie_id']) ? intval($_GET['movie_id']) : 0;

if (!$movie_id) {
    header('Location: movies.php');
    exit;
}

// 영화 정보 가져오기
$movie_stmt = $conn->prepare("SELECT * FROM movies WHERE id = ?");
$movie_stmt->bind_param("i", $movie_id);
$movie_stmt->execute();
$movie_result = $movie_stmt->get_result();

if ($movie_result->num_rows == 0) {
    header('Location: movies.php');
    exit;
}

$movie = $movie_result->fetch_assoc();

include 'includes/header.php';
?>

<div class="row">
    <!-- 왼쪽: 영화 정보 및 좌석 선택 -->
    <div class="col-lg-8">
        <div class="card mb-4">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4">
                        <img src="<?php echo escape($movie['poster_url']); ?>" 
                             class="img-fluid rounded" 
                             alt="<?php echo escape($movie['title']); ?>">
                    </div>
                    <div class="col-md-8">
                        <h2 class="fw-bold"><?php echo escape($movie['title']); ?></h2>
                        <p class="text-muted mb-2">
                            <span class="badge bg-secondary"><?php echo escape($movie['genre']); ?></span>
                            <span class="badge bg-warning text-dark"><?php echo escape($movie['rating']); ?></span>
                        </p>
                        <p class="mb-1"><i class="far fa-clock"></i> 상영시간: <?php echo $movie['duration']; ?>분</p>
                        <p class="mb-1"><i class="fas fa-calendar"></i> 개봉일: <?php echo $movie['release_date']; ?></p>
                        <p class="mb-3"><i class="fas fa-won-sign"></i> 가격: <?php echo number_format($movie['price']); ?>원</p>
                        <p class="text-muted"><?php echo nl2br(escape($movie['description'])); ?></p>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- 날짜 선택 -->
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="fas fa-calendar-alt"></i> 날짜 선택</h5>
            </div>
            <div class="card-body">
                <input type="date" class="form-control" id="select-date" 
                       min="<?php echo $movie['release_date']; ?>"
                       onchange="selectDate(this.value)">
            </div>
        </div>

        <!-- 좌석 선택 -->
        <div class="card" id="seat-selection" style="display: none;">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0"><i class="fas fa-couch"></i> 좌석 선택</h5>
            </div>
            <div class="card-body">
                <div class="screen mb-4">
                    <i class="fas fa-tv"></i> SCREEN
                </div>
                
                <div class="seat-grid" id="seat-grid">
                </div>
                
                <div class="mt-3 d-flex justify-content-center gap-4">
                    <span><i class="fas fa-square text-white border"></i> 선택가능</span>
                    <span><i class="fas fa-square text-primary"></i> 선택됨</span>
                    <span><i class="fas fa-square text-secondary"></i> 예매완료</span>
                </div>
            </div>
        </div>
    </div>
    
    <!-- 오른쪽: 예매 정보 -->
    <div class="col-lg-4">
        <div class="booking-info">
            <h4 class="fw-bold mb-3"><i class="fas fa-ticket-alt"></i> 예매 정보</h4>
            
            <div class="mb-3">
                <label class="text-muted small">영화</label>
                <p class="fw-bold"><?php echo escape($movie['title']); ?></p>
            </div>
            
            <div class="mb-3" id="selected-date-info" style="display: none;">
                <label class="text-muted small">관람 날짜</label>
                <p class="fw-bold" id="date-display"></p>
            </div>
            
            <div class="mb-3" id="selected-seats-info" style="display: none;">
                <label class="text-muted small">선택 좌석</label>
                <p class="fw-bold" id="seats-display"></p>
            </div>
            
            <hr>
            
            <div class="d-flex justify-content-between mb-2">
                <span>좌석 수:</span>
                <span class="fw-bold" id="seat-count">0석</span>
            </div>
            
            <div class="d-flex justify-content-between mb-3">
                <span>1인 가격:</span>
                <span class="fw-bold"><?php echo number_format($movie['price']); ?>원</span>
            </div>
            
            <hr>
            
            <div class="d-flex justify-content-between mb-4">
                <span class="h5 fw-bold">총 결제금액:</span>
                <span class="h5 fw-bold text-primary" id="total-price">0원</span>
            </div>
            
            <button class="btn btn-primary btn-lg w-100 btn-custom" 
                    id="booking-btn" 
                    onclick="confirmBooking()" 
                    disabled>
                <i class="fas fa-check"></i> 예매하기
            </button>
            
            <div class="alert alert-info mt-3 small">
                <i class="fas fa-info-circle"></i> 
                좌석을 선택하시면 예매가 가능합니다.
            </div>
        </div>
    </div>
</div>

<script>
const moviePrice = <?php echo $movie['price']; ?>;
const movieId = <?php echo $movie_id; ?>;
let selectedDate = null;
let selectedSeats = [];
let reservedSeats = [];

function selectDate(date) {
    selectedDate = date;
    selectedSeats = [];

    if (!date) return;

    document.getElementById('seat-selection').style.display = 'block';
    document.getElementById('selected-date-info').style.display = 'block';
    document.getElementById('date-display').textContent = date;

    // 좌석 초기화
    document.getElementById('seat-grid').innerHTML = '<div class="text-center py-3">좌석 정보를 불러오는 중...</div>';

    // 예약된 좌석 정보 가져오기
    fetch(`api/get_reserved_seats.php?movie_id=${movieId}&date=${encodeURIComponent(date)}`)
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.text();
        })
        .then(text => {
            try {
                const data = JSON.parse(text);
                reservedSeats = data.reserved_seats || [];
                generateSeats();
                updateBookingInfo();
            } catch (e) {
                console.error('JSON 파싱 오류:', e);
                console.error('응답 텍스트:', text);
                alert('좌석 정보를 불러오는데 실패했습니다.');
                reservedSeats = [];
                generateSeats();
            }
        })
        .catch(error => {
            console.error('좌석 정보 로드 실패:', error);
            alert('좌석 정보를 불러오는데 실패했습니다.');
            reservedSeats = [];
            generateSeats();
        });
}

function toggleSeat(seatNumber) {
    const seatElement = document.querySelector(`[data-seat="${seatNumber}"]`);
    
    if (selectedSeats.includes(seatNumber)) {
        selectedSeats = selectedSeats.filter(s => s !== seatNumber);
        seatElement.classList.remove('selected');
    } else {
        if (selectedSeats.length >= 4) {
            alert('최대 4석까지 선택 가능합니다.');
            return;
        }
        selectedSeats.push(seatNumber);
        seatElement.classList.add('selected');
    }
    
    updateBookingInfo();
}

function generateSeats() {
    const seatGrid = document.getElementById('seat-grid');
    seatGrid.innerHTML = '';

    const rows = 6;
    const cols = 10;

    for (let i = 0; i < rows; i++) {
        for (let j = 0; j < cols; j++) {
            const seatNumber = String.fromCharCode(65 + i) + (j + 1);
            const seat = document.createElement('div');
            seat.className = 'seat';
            seat.textContent = seatNumber;
            seat.dataset.seat = seatNumber;

            if (reservedSeats.includes(seatNumber)) {
                seat.classList.add('reserved');
            } else {
                seat.onclick = () => toggleSeat(seatNumber);
            }

            seatGrid.appendChild(seat);
        }
    }
}

function updateBookingInfo() {
    const seatCount = selectedSeats.length;
    const totalPrice = seatCount * moviePrice;
    
    document.getElementById('seat-count').textContent = seatCount + '석';
    document.getElementById('total-price').textContent = totalPrice.toLocaleString() + '원';
    
    if (seatCount > 0) {
        document.getElementById('seats-display').textContent = selectedSeats.sort().join(', ');
        document.getElementById('selected-seats-info').style.display = 'block';
        document.getElementById('booking-btn').disabled = false;
    } else {
        document.getElementById('selected-seats-info').style.display = 'none';
        document.getElementById('booking-btn').disabled = true;
    }
}

function confirmBooking() {
    if (!selectedDate) {
        alert("날짜를 선택해주세요.");
        return;
    }
    if (selectedSeats.length == 0) {
        alert("좌석을 선택해주세요.");
        return;
    }

    const bookingData = {
        movie_id: movieId,
        date: selectedDate,
        seats: selectedSeats,
        total_price: selectedSeats.length * moviePrice
    };

    console.log('전송 데이터:', bookingData);

    if (confirm(`${selectedSeats.length}석을 ${(selectedSeats.length * moviePrice).toLocaleString()}원에 예매하시겠습니까?`)) {
        // 버튼 비활성화
        const bookingBtn = document.getElementById('booking-btn');
        bookingBtn.disabled = true;
        bookingBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> 처리중...';

        fetch("api/create_booking.php", {
            method: "POST",
            headers: { 
                "Content-Type": "application/json"
            },
            body: JSON.stringify(bookingData)
        })
        .then(response => {
            console.log('응답 상태:', response.status);
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.text();
        })
        .then(text => {
            console.log('응답 텍스트:', text);
            try {
                const data = JSON.parse(text);
                console.log('응답 데이터:', data);
                
                if (data.success) {
                    alert("예매 완료!\n예매번호: " + data.booking_number);
                    location.href = "my_bookings.php";
                } else {
                    alert(data.message || '예매 처리 중 오류가 발생했습니다.');
                    // 버튼 다시 활성화
                    bookingBtn.disabled = false;
                    bookingBtn.innerHTML = '<i class="fas fa-check"></i> 예매하기';
                }
            } catch (e) {
                console.error('JSON 파싱 오류:', e);
                console.error('응답 내용:', text);
                alert('서버 응답 처리 중 오류가 발생했습니다.');
                // 버튼 다시 활성화
                bookingBtn.disabled = false;
                bookingBtn.innerHTML = '<i class="fas fa-check"></i> 예매하기';
            }
        })
        .catch(error => {
            console.error('예매 오류:', error);
            alert('예매 처리 중 오류가 발생했습니다.');
            // 버튼 다시 활성화
            bookingBtn.disabled = false;
            bookingBtn.innerHTML = '<i class="fas fa-check"></i> 예매하기';
        });
    }
}
</script>

<?php include 'includes/footer.php'; ?>