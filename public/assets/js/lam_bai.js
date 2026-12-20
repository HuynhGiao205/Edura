
let isSubmitting = false;

// 1. Ngăn chặn phím tắt Copy / In / Lưu
document.addEventListener('keydown', function(e) {
    if ((e.ctrlKey || e.metaKey) && ['c', 'p', 's'].includes(e.key)) {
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
document.addEventListener('visibilitychange', function() {
    if (document.visibilityState === 'hidden' && !isSubmitting) {
        isSubmitting = true;
        alert('CẢNH BÁO: Bạn đã rời khỏi màn hình thi! Bài thi của bạn sẽ bị HỦY NGAY LẬP TỨC VÀ NHẬN 0 ĐIỂM.');
        autoSubmitViolation();
    }
});

function autoSubmitViolation() {
    const form = document.createElement('form');
    form.method = 'POST';

    const input = document.createElement('input');
    input.type = 'hidden';
    input.name = 'answer';
    input.value = '[BÀI THI BỊ HỦY DO SINH VIÊN RỜI KHỎI MÀN HÌNH THI]';

    form.appendChild(input);
    document.body.appendChild(form);
    form.submit();
}

// 4. Đếm ngược thời gian làm bài
let timeLeft = parseInt(document.body.dataset.durationSeconds || '0', 10);

if (timeLeft > 0) {
    const timerDisplay = document.getElementById('timer-display');
    const timerBox = document.getElementById('timer-box');

    const countdown = setInterval(function() {
        if (isSubmitting) {
            clearInterval(countdown);
            return;
        }

        const minutes = Math.floor(timeLeft / 60);
        const seconds = timeLeft % 60;

        timerDisplay.textContent =
            (minutes < 10 ? '0' : '') + minutes + ':' +
            (seconds < 10 ? '0' : '') + seconds;

        if (timeLeft <= 60) {
            timerBox.classList.add('timer-warning');
        }

        if (timeLeft <= 0) {
            clearInterval(countdown);
            isSubmitting = true;
            alert('ĐÃ HẾT THỜI GIAN LÀM BÀI! Hệ thống sẽ tự động thu bài của bạn.');

            document.getElementById('quizForm').submit();
        }

        timeLeft--;
    }, 1000);
}
