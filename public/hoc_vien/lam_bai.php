<?php
require __DIR__ . '/../../config/database.php';
require __DIR__ . '/../../src/Auth.php';
require __DIR__ . '/../../src/Repository/CauHoiRepository.php';
require __DIR__ . '/../../src/Repository/BaiNopRepository.php';

Auth::require('student');

$questionId = (int)($_GET['id'] ?? 0);
$qRepo = new CauHoiRepository();
$nopRepo = new BaiNopRepository();

// Lấy thông tin câu hỏi từ DB
$stmt = getDB()->prepare("SELECT * FROM questions WHERE id = ?");
$stmt->execute([$questionId]);
$question = $stmt->fetch();

if (!$question) {
    die("Không tìm thấy câu hỏi này.");
}

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $answer = trim($_POST['answer'] ?? '');
    
    // Kiểm tra hạn chót
    if (!empty($question['deadline']) && strtotime($question['deadline']) < time()) {
        $message = 'Đã quá hạn nộp bài! Bạn không thể nộp bài này nữa.';
    } else if ($answer === '') {
        $message = 'Vui lòng nhập câu trả lời!';
    } else {
        $submissionId = $nopRepo->taoMoi(Auth::user()['id'], $questionId, $answer);

header("Location: danh_sach_bai_kiem_tra.php?submitted=1");
exit;
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Làm bài thi - Edura AI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        .no-select { -webkit-user-select: none; user-select: none; }
        #timer-box { font-size: 24px; font-weight: 800; padding: 10px 20px; border-radius: 50px; background: #fff; box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
        .timer-warning { color: #dc3545; animation: blink 1s infinite; }
        @keyframes blink { 50% { opacity: 0.5; } }
    </style>
</head>
<body class="bg-light">

    <!-- THANH CẢNH BÁO CHẾ ĐỘ THI -->
    <div class="bg-danger text-white text-center py-2 fw-bold shadow-sm sticky-top d-flex justify-content-center align-items-center gap-4">
        <span><i class="fas fa-exclamation-triangle"></i> CHẾ ĐỘ THI ĐANG BẬT</span>
        <?php if (!empty($question['duration'])): ?>
            <span id="timer-box" class="text-dark">
                <i class="far fa-clock"></i> <span id="timer-display">--:--</span>
            </span>
        <?php endif; ?>
    </div>

    <div class="container mt-4 mb-5">
        <div class="row justify-content-center">
            <div class="col-md-10">
                <a href="danh_sach_bai_kiem_tra.php" class="text-decoration-none mb-3 d-inline-block text-secondary" onclick="return confirm('Bạn có chắc muốn hủy bài thi? Mọi thao tác sẽ không được lưu.');">← Hủy làm bài và quay lại</a>
                
                <div class="card shadow-lg border-0">
                    <div class="card-body p-4">
                        <h3 class="mb-4 text-primary fw-bold">Phòng thi trực tuyến</h3>
                        
                        <div class="alert alert-primary bg-opacity-10 border-primary border-start border-4 no-select" oncopy="return false;" oncut="return false;" oncontextmenu="return false;">
                            <strong>Đề bài (Chủ đề: <?= htmlspecialchars($question['topic']) ?>):</strong><br><br>
                            <div class="fs-5"><?= nl2br(htmlspecialchars($question['content'])) ?></div>
                            
                            <?php if (!empty($question['attachment'])): ?>
                                <hr>
                                <div class="mt-2">
                                    <strong><i class="fas fa-paperclip"></i> Tệp đính kèm:</strong> 
                                    <a href="../uploads/<?= htmlspecialchars($question['attachment']) ?>" target="_blank" class="btn btn-sm btn-outline-primary ms-2">
                                        <i class="fas fa-download"></i> Tải xuống
                                    </a>
                                </div>
                            <?php endif; ?>

                            <?php if (!empty($question['deadline'])): ?>
                                <hr>
                                <div class="text-danger fw-bold">
                                    ⏰ Hạn chót nộp bài: <?= date('d/m/Y H:i', strtotime($question['deadline'])) ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <?php if ($message): ?>
                            <div class="alert alert-danger fw-bold"><?= $message ?></div>
                        <?php endif; ?>

                        <?php if (!empty($question['deadline']) && strtotime($question['deadline']) < time()): ?>
                            <div class="alert alert-danger text-center fw-bold py-4">
                                ⛔ Đã quá hạn nộp bài. Hệ thống đã đóng bài kiểm tra này.
                            </div>
                        <?php else: ?>
                            <form method="POST" id="quizForm">
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Câu trả lời của bạn:</label>
                                    <textarea name="answer" id="answer-input" class="form-control" rows="12" placeholder="Nhập nội dung bài làm tại đây..." required><?= htmlspecialchars($_POST['answer'] ?? '') ?></textarea>
                                    <small class="text-muted mt-1 d-block">
    Sau khi nộp bài, giảng viên sẽ xem xét và đánh giá kết quả. Bạn có thể xem điểm sau khi kết quả được công bố.
</small>
                                </div>
                                <button type="submit" class="btn btn-success w-100 fw-bold py-3 fs-5" onclick="return confirm('Bạn có chắc chắn muốn nộp bài?');">
                                    <i class="fas fa-paper-plane"></i> Nộp bài
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- SCRIPT CHỐNG GIAN LẬN & ĐẾM NGƯỢC THỜI GIAN -->
    <script>
        let isSubmitting = false;

        // 1. Ngăn chặn phím tắt Copy / In / Lưu
        document.addEventListener('keydown', function(e) {
            if ((e.ctrlKey || e.metaKey) && (e.key === 'c' || e.key === 'p' || e.key === 's')) {
                e.preventDefault();
                alert('Chức năng sao chép/in bị vô hiệu hóa trong phòng thi!');
            }
        });

        // 2. Bắt sự kiện nộp bài
        const quizForm = document.getElementById('quizForm');
        if (quizForm) {
            quizForm.addEventListener('submit', function() {
                isSubmitting = true; 
            });
        }

        // 3. Phát hiện chuyển tab
        document.addEventListener("visibilitychange", function() {
            if (document.visibilityState === "hidden" && !isSubmitting) {
                isSubmitting = true;
                alert("CẢNH BÁO: Bạn đã rời khỏi màn hình thi! Bài thi của bạn sẽ bị HỦY NGAY LẬP TỨC VÀ NHẬN 0 ĐIỂM.");
                autoSubmitViolation();
            }
        });

        function autoSubmitViolation() {
            let form = document.createElement("form");
            form.method = "POST";
            let input = document.createElement("input");
            input.type = "hidden";
            input.name = "answer";
            input.value = "[BÀI THI BỊ HỦY DO HỌC VIÊN RỜI KHỎI MÀN HÌNH THI]";
            form.appendChild(input);
            document.body.appendChild(form);
            form.submit();
        }

        // 4. ĐẾM NGƯỢC THỜI GIAN LÀM BÀI
        <?php if (!empty($question['duration'])): ?>
            let timeLeft = <?= (int)$question['duration'] * 60 ?>; // Đổi phút sang giây
            const timerDisplay = document.getElementById('timer-display');
            const timerBox = document.getElementById('timer-box');

            const countdown = setInterval(function() {
                if (isSubmitting) {
                    clearInterval(countdown);
                    return;
                }

                let minutes = Math.floor(timeLeft / 60);
                let seconds = timeLeft % 60;
                
                timerDisplay.textContent = 
                    (minutes < 10 ? "0" : "") + minutes + ":" + 
                    (seconds < 10 ? "0" : "") + seconds;

                // Đổi màu đỏ khi còn dưới 1 phút
                if (timeLeft <= 60) {
                    timerBox.classList.add('timer-warning');
                }

                // HẾT GIỜ TỰ ĐỘNG THU BÀI
                if (timeLeft <= 0) {
                    clearInterval(countdown);
                    isSubmitting = true;
                    alert("ĐÃ HẾT THỜI GIAN LÀM BÀI! Hệ thống sẽ tự động thu bài của bạn.");
                    
                    // Tự động nộp bài với nội dung hiện tại
                    document.getElementById('quizForm').submit();
                }
                
                timeLeft--;
            }, 1000);
        <?php endif; ?>
    </script>
</body>
</html>