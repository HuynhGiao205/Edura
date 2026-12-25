
const config = document.getElementById('bai-nop-config');
const csrfToken = config?.dataset.csrfToken ?? '';

/**
 * Gửi yêu cầu POST đến API.
 */
async function guiYeuCauAPI(url, formData = null) {
    const headers = {
        'X-CSRF-Token': csrfToken
    };

    if (formData) {
        headers['Content-Type'] = 'application/x-www-form-urlencoded';
    }

    const response = await fetch(url, {
        method: 'POST',
        headers,
        body: formData ? formData.toString() : null
    });

    const raw = await response.text();
    let result;

    try {
        result = JSON.parse(raw);
    } catch {
        throw new Error('Server trả về dữ liệu không hợp lệ.');
    }

    if (!response.ok || !result.success) {
        throw new Error(
            result.error || result.message || 'Yêu cầu không thành công.'
        );
    }

    return result;
}

/**
 * Chấm lại một bài bằng AI.
 */
window.chamLaiAI = async function (submissionId, button) {
    if (!confirm('Bạn có chắc muốn chấm lại bài nộp này bằng AI?')) {
        return;
    }

    const oldContent = button.innerHTML;

    button.disabled = true;
    button.innerHTML =
        '<span class="spinner-border spinner-border-sm me-2"></span>Đang chấm...';

    try {
        const formData = new URLSearchParams();
        formData.append('submission_id', submissionId);

        const result = await guiYeuCauAPI(
            '../api/cham_diem_ai.php',
            formData
        );

        const score = result.data?.score;

        alert(
            score !== undefined
                ? `Chấm điểm thành công! Điểm: ${Number(score).toFixed(2)}`
                : 'Chấm điểm thành công!'
        );

        window.location.reload();
    } catch (error) {
        console.error('Lỗi chấm AI:', error);
        alert('Lỗi chấm điểm: ' + error.message);

        button.disabled = false;
        button.innerHTML = oldContent;
    }
};

/**
 * Chấm tất cả bài chưa có kết quả.
 */
window.chamHangLoat = async function () {
    if (!confirm(
        'Bạn có chắc muốn chấm điểm AI tất cả bài nộp chưa được đánh giá?'
    )) {
        return;
    }

    const button = document.getElementById('btn-cham-hang-loat');
    const oldContent = button?.innerHTML;

    if (button) {
        button.disabled = true;
        button.innerHTML =
            '<span class="spinner-border spinner-border-sm me-2"></span>Đang chấm hàng loạt...';
    }

    try {
        const result = await guiYeuCauAPI(
            '../api/cham_diem_hang_loat.php'
        );

        alert(result.message || 'Đã hoàn thành chấm điểm.');
        window.location.reload();
    } catch (error) {
        console.error('Lỗi chấm hàng loạt:', error);
        alert('Lỗi chấm hàng loạt: ' + error.message);

        if (button) {
            button.disabled = false;
            button.innerHTML = oldContent;
        }
    }
};

/**
 * Công bố toàn bộ kết quả của một chủ đề.
 * Hàm được gọi trực tiếp từ onclick trong PHP:
 * congBoTheoChuDe(topic, totalUnpublished, this)
 */
window.congBoTheoChuDe = async function (topic, totalUnpublished, button) {
    if (!topic) {
        alert('Không xác định được chủ đề.');
        return;
    }

    if (Number(totalUnpublished) <= 0) {
        alert('Không có kết quả chưa công bố.');
        return;
    }

    if (!confirm(`Bạn có chắc muốn công bố kết quả chủ đề "${topic}"?`)) {
        return;
    }

    const oldText = button.innerHTML;

    try {
        button.disabled = true;
        button.textContent = 'Đang công bố...';

        const formData = new URLSearchParams();
        formData.append('topic', topic);

        const result = await guiYeuCauAPI(
            '../api/cong_bo_ket_qua.php',
            formData
        );

        alert(result.message || 'Công bố kết quả thành công!');
        location.reload();
    } catch (error) {
        console.error(error);
        alert(error.message || 'Công bố kết quả thất bại!');
        button.disabled = false;
        button.textContent = oldText;
    }
};

/**
 * Xếp loại năng lực theo điểm số.
 */
function xepLoaiNangLuc(score) {
    if (score < 4) return 'Yếu';
    if (score < 5.5) return 'Trung bình';
    if (score < 7) return 'Khá';
    if (score < 8.5) return 'Giỏi';

    return 'Xuất sắc';
}

/**
 * Mở modal và hiển thị dữ liệu đánh giá.
 */
window.moModalSuaDiem = function (button) {
    document.getElementById('edit_eval_id').value =
        button.dataset.evalId || '';

    document.getElementById('edit_score').value =
        button.dataset.score || '';

    document.getElementById('edit_feedback').value =
        button.dataset.feedback || '';

    document.getElementById('edit_competency_level').value =
        button.dataset.level || '';

    document.getElementById('edit-score-error')
        .classList.add('d-none');
};

/**
 * Tự cập nhật mức năng lực khi thay đổi điểm.
 */
document.getElementById('edit_score')?.addEventListener(
    'input',
    function () {
        const score = Number(this.value);
        const levelInput = document.getElementById(
            'edit_competency_level'
        );

        if (
            this.value !== '' &&
            Number.isFinite(score) &&
            score >= 0 &&
            score <= 10
        ) {
            levelInput.value = xepLoaiNangLuc(score);
        } else {
            levelInput.value = '';
        }
    }
);

/**
 * Lưu điểm đã chỉnh sửa.
 */
document.getElementById('edit-score-form')?.addEventListener(
    'submit',
    async function (event) {
        event.preventDefault();

        const evalId =
            document.getElementById('edit_eval_id').value;

        const score =
            document.getElementById('edit_score').value;

        const feedback =
            document.getElementById('edit_feedback').value.trim();

        const errorBox =
            document.getElementById('edit-score-error');

        const saveButton =
            document.getElementById('btn-save-score');

        errorBox.classList.add('d-none');

        if (
            !evalId ||
            score === '' ||
            !Number.isFinite(Number(score)) ||
            Number(score) < 0 ||
            Number(score) > 10 ||
            !feedback
        ) {
            errorBox.textContent =
                'Vui lòng nhập điểm từ 0 đến 10 và nhận xét.';

            errorBox.classList.remove('d-none');
            return;
        }

        const oldContent = saveButton.innerHTML;

        saveButton.disabled = true;
        saveButton.innerHTML =
            '<span class="spinner-border spinner-border-sm me-2"></span>Đang lưu...';

        try {
            const formData = new URLSearchParams();

            formData.append('eval_id', evalId);
            formData.append('score', score);
            formData.append('feedback', feedback);
            formData.append(
                'competency_level',
                xepLoaiNangLuc(Number(score))
            );

            const result = await guiYeuCauAPI(
                '../api/sua_diem.php',
                formData
            );

            alert(
                result.message ||
                'Cập nhật điểm thành công.'
            );

            window.location.reload();
        } catch (error) {
            console.error('Lỗi sửa điểm:', error);

            errorBox.textContent = error.message;
            errorBox.classList.remove('d-none');

            saveButton.disabled = false;
            saveButton.innerHTML = oldContent;
        }
    }
);
