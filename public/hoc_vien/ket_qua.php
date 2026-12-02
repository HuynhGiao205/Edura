
<?php
// Chặn trình duyệt lưu cache
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../src/Auth.php';

Auth::require();
$user = Auth::user();
$csrfToken = Auth::csrfToken();
$submissionId = (int)($_GET['id'] ?? 0);

if ($submissionId <= 0) {
    exit('ID bài làm không hợp lệ.');
}

$db = getDB();

$stmt = $db->prepare("
    SELECT
        s.*,
        q.content AS question_content,
        q.topic,
        e.id AS eval_id,
        e.score,
        e.feedback,
        e.competency_level,
        e.evaluated_at,
        e.ai_model,
        e.is_published,
        e.published_at
    FROM submissions s
    JOIN questions q ON q.id = s.question_id
    LEFT JOIN evaluations e ON e.submission_id = s.id
    WHERE s.id = ?
    LIMIT 1
");

$stmt->execute([$submissionId]);
$data = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$data) {
    exit('Không tìm thấy bài làm.');
}

// Học viên chỉ được xem bài làm của chính mình
if (
    $user['role'] === 'student' &&
    (int)$data['user_id'] !== (int)$user['id']
) {
    exit('Bạn không có quyền xem bài làm này.');
}

$hasEvaluation = ($data['score'] !== null);

$isPublished = (
    $hasEvaluation &&
    (int)($data['is_published'] ?? 0) === 1
);

function e($val) {
    return htmlspecialchars(
        (string)($val ?? ''),
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Kết quả bài làm - AI Assessment</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"
        rel="stylesheet"
    >

    <style>
        body {
            background: #f4f7fb;
            font-family: 'Segoe UI', sans-serif;
        }

        .main-container {
            max-width: 900px;
        }

        .question-box {
            background: #f8fafc;
            border-left: 5px solid #64748b;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .answer-box {
            background: #f0fdf4;
            border-left: 5px solid #22c55e;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .answer-content {
            white-space: pre-wrap;
            overflow-wrap: anywhere;
        }

        .result-box {
            background: #eff6ff;
            border-left: 5px solid #3b82f6;
            padding: 24px;
            border-radius: 8px;
            margin-top: 24px;
        }

        .score-number {
            font-size: 48px;
            font-weight: 800;
            color: #2563eb;
        }

        .btn-ai {
            background: #6d28d9;
            color: white;
            font-weight: bold;
            padding: 16px;
            border-radius: 9px;
            width: 100%;
            font-size: 17px;
            border: none;
            margin-top: 15px;
            transition: 0.3s;
        }

        .btn-ai:hover {
            background: #5b21b6;
            color: white;
        }

        .btn-ai:disabled {
            opacity: 0.7;
            cursor: not-allowed;
        }

        .chat-box {
            height: 280px;
            overflow-y: auto;
            background: #f8fafc;
            border-radius: 8px;
            padding: 15px;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .chat-message {
            max-width: 85%;
            padding: 11px 15px;
            border-radius: 12px;
            white-space: pre-wrap;
            overflow-wrap: anywhere;
        }

        .chat-user {
            align-self: flex-end;
            background: #2563eb;
            color: white;
        }

        .chat-ai {
            align-self: flex-start;
            background: #e2e8f0;
            color: #1e293b;
        }

        .chat-error {
            align-self: flex-start;
            background: #fee2e2;
            color: #991b1b;
        }
    </style>
</head>

<body>

<div class="container main-container mt-5 mb-5">

    <?php if ($user['role'] === 'student'): ?>

        <a href="lich_su.php"
           class="text-decoration-none mb-3 d-inline-block">
            ← Về Lịch sử làm bài
        </a>

    <?php else: ?>

        <a href="../giao_vien/quan_ly_bai_nop.php"
           class="text-decoration-none mb-3 d-inline-block">
            ← Về Danh sách bài nộp
        </a>

    <?php endif; ?>


    <!-- CHI TIẾT BÀI LÀM -->
    <div class="card shadow-sm border-0 mb-4">

        <div class="card-body p-4">

            <h2 class="fw-bold mb-4">Chi tiết bài làm</h2>

            <div class="question-box">

                <h5 class="fw-bold">📘 Đề bài</h5>

                <div class="mb-2">
                    <strong>Chủ đề:</strong>
                    <?= e($data['topic']) ?>
                </div>

                <div>
                    <?= nl2br(e($data['question_content'])) ?>
                </div>

            </div>


            <div class="answer-box">

                <h5 class="fw-bold">
                    📝 Bài làm của
                    <?= $user['role'] === 'student' ? 'bạn' : 'học viên' ?>
                </h5>

                <div class="answer-content">
                    <?= e($data['answer_text']) ?>
                </div>

            </div>


            <!-- KẾT QUẢ ĐÁNH GIÁ -->
            <?php if ($hasEvaluation): ?>

                <?php if (in_array($user['role'], ['teacher', 'admin'])): ?>

                    <!-- GIÁO VIÊN/ADMIN ĐƯỢC XEM KẾT QUẢ -->
                    <div class="result-box">

                        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">

                            <h4 class="fw-bold text-primary mb-0">
                                🤖 Kết quả đánh giá
                            </h4>

                            <div class="d-flex gap-2">

                                <button
                                    class="btn btn-sm btn-warning fw-bold"
                                    data-bs-toggle="modal"
                                    data-bs-target="#editScoreModal"
                                >
                                    ✏️ Sửa điểm
                                </button>

                                <?php if (!$isPublished): ?>

    <span class="badge bg-warning text-dark p-2">
        ⏳ Chờ công bố theo đợt
    </span>

<?php else: ?>

    <span class="badge bg-success p-2">
        ✓ Đã công bố
    </span>

<?php endif; ?>

                            </div>

                        </div>

                        <hr>

                        <div class="d-flex flex-wrap align-items-center gap-3 mb-3">

                            <div class="score-number">
                                <?= e($data['score']) ?>/10
                            </div>

                            <span class="badge bg-primary fs-6 p-2">
                                Xếp loại:
                                <?= e($data['competency_level']) ?>
                            </span>

                        </div>

                        <h6 class="fw-bold">Nhận xét:</h6>

                        <div style="white-space: pre-wrap;">
                            <?= e($data['feedback']) ?>
                        </div>

                        <?php if (!empty($data['evaluated_at'])): ?>

                            <hr>

                            <small class="text-muted">
                                Thời gian:
                                <?= e($data['evaluated_at']) ?>

                                | Mô hình:
                                <?= e($data['ai_model']) ?>
                            </small>

                        <?php endif; ?>

                        <?php if ($isPublished && !empty($data['published_at'])): ?>

                            <hr>

                            <small class="text-success fw-bold">
                                Đã công bố lúc:
                                <?= e($data['published_at']) ?>
                            </small>

                        <?php endif; ?>

                    </div>


                <?php elseif ($isPublished): ?>

                    <!-- HỌC VIÊN ĐƯỢC XEM KẾT QUẢ ĐÃ CÔNG BỐ -->
                    <div class="result-box">

                        <h4 class="fw-bold text-primary mb-3">
                            📢 Kết quả đánh giá đã được công bố
                        </h4>

                        <hr>

                        <div class="d-flex flex-wrap align-items-center gap-3 mb-3">

                            <div class="score-number">
                                <?= e($data['score']) ?>/10
                            </div>

                            <span class="badge bg-primary fs-6 p-2">
                                Xếp loại:
                                <?= e($data['competency_level']) ?>
                            </span>

                        </div>

                        <h6 class="fw-bold">Nhận xét:</h6>

                        <div style="white-space: pre-wrap;">
                            <?= e($data['feedback']) ?>
                        </div>

                        <?php if (!empty($data['published_at'])): ?>

                            <hr>

                            <small class="text-success">
                                Công bố lúc:
                                <?= e($data['published_at']) ?>
                            </small>

                        <?php endif; ?>

                    </div>


                <?php else: ?>

                    <!-- HỌC VIÊN CHƯA ĐƯỢC XEM ĐIỂM -->
                    <div class="alert alert-warning mt-4 p-4">

                        <h5 class="fw-bold">
                            <i class="fas fa-clock"></i>
                            Kết quả đang chờ công bố
                        </h5>

                        Giáo viên đã đánh giá bài làm.
                        Bạn sẽ xem được điểm số, mức năng lực và nhận xét
                        sau khi giáo viên công bố kết quả.

                    </div>

                <?php endif; ?>


            <?php else: ?>

                <?php if (in_array($user['role'], ['teacher', 'admin'])): ?>

                    <div class="alert alert-info mt-4">
                        Bài làm này chưa được đánh giá.
                        Giáo viên có thể sử dụng AI để hỗ trợ chấm điểm.
                    </div>

                    <button
                        type="button"
                        class="btn-ai"
                        id="btn-cham-diem"
                        onclick="chamDiemAI(<?= (int)$data['id'] ?>)"
                    >
                        🤖 Chấm điểm bằng AI (Agentic RAG)
                    </button>

                <?php else: ?>

                    <div class="alert alert-warning mt-4">

                        <i class="fas fa-clock"></i>

                        Bài làm đã được nộp thành công
                        và đang chờ giáo viên đánh giá.

                    </div>

                <?php endif; ?>

            <?php endif; ?>

        </div>

    </div>


    <!-- CHATBOT AI -->
    <?php
    if (
        $hasEvaluation &&
        (
            in_array($user['role'], ['teacher', 'admin']) ||
            $isPublished
        )
    ):
    ?>

        <div class="card shadow-sm border-0">

            <div class="card-header bg-dark text-white fw-bold p-3">
                💬 Trợ lý ảo AI - Hỏi đáp về bài làm
            </div>

            <div class="card-body p-4">

                <div id="chat-box" class="chat-box mb-3">
                    <!-- Lịch sử chat sẽ được tải tự động vào đây -->
                </div>

                <form id="chat-form" class="d-flex gap-2">

                    <input
                        type="hidden"
                        id="submission_id"
                        value="<?= (int)$data['id'] ?>"
                    >

                    <input
                        type="text"
                        id="chat-input"
                        class="form-control"
                        placeholder="Nhập câu hỏi..."
                        required
                        autocomplete="off"
                    >

                    <button
                        type="submit"
                        class="btn btn-primary px-4"
                        id="btn-send"
                    >
                        Gửi
                    </button>

                </form>

            </div>

        </div>

    <?php endif; ?>

</div>


<!-- MODAL SỬA ĐIỂM -->
<?php if ($hasEvaluation && in_array($user['role'], ['teacher', 'admin'])): ?>

    <div class="modal fade" id="editScoreModal" tabindex="-1">

        <div class="modal-dialog">

            <div class="modal-content">

                <form id="edit-score-form">

                    <div class="modal-header">

                        <h5 class="modal-title">
                            Giáo viên duyệt & Sửa điểm
                        </h5>

                        <button
                            type="button"
                            class="btn-close"
                            data-bs-dismiss="modal"
                        ></button>

                    </div>


                    <div class="modal-body">

                        <input
                            type="hidden"
                            id="eval_id"
                            value="<?= (int)$data['eval_id'] ?>"
                        >


                        <div class="mb-3">

                            <label class="form-label fw-bold">
                                Điểm số (0-10)
                            </label>

                            <input
                                type="number"
                                step="0.1"
                                min="0"
                                max="10"
                                id="edit_score"
                                class="form-control"
                                value="<?= e($data['score']) ?>"
                                required
                            >

                        </div>


                        <div class="mb-3">

                            <label class="form-label fw-bold">
                                Mức năng lực
                            </label>

                            <select
                                id="edit_competency_level"
                                class="form-select"
                                required
                            >

                                <?php
                                $levels = [
                                    'Yếu',
                                    'Trung bình',
                                    'Khá',
                                    'Giỏi',
                                    'Xuất sắc'
                                ];

                                foreach ($levels as $level):
                                ?>

                                    <option
                                        value="<?= e($level) ?>"
                                        <?= ($data['competency_level'] === $level)
                                            ? 'selected'
                                            : '' ?>
                                    >
                                        <?= e($level) ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>


                        <div class="mb-3">

                            <label class="form-label fw-bold">
                                Nhận xét của Giáo viên
                            </label>

                            <textarea
                                id="edit_feedback"
                                class="form-control"
                                rows="4"
                                required
                            ><?= e($data['feedback']) ?></textarea>

                        </div>

                    </div>


                    <div class="modal-footer">

                        <button
                            type="button"
                            class="btn btn-secondary"
                            data-bs-dismiss="modal"
                        >
                            Hủy
                        </button>

                        <button
                            type="submit"
                            class="btn btn-primary"
                        >
                            Lưu thay đổi
                        </button>

                    </div>

                </form>

            </div>

        </div>

    </div>

<?php endif; ?>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>

// CSRF token được tạo từ PHP
const csrfToken = <?= json_encode($csrfToken) ?>;


// Hàm gọi API chung
async function callAPI(url, formData) {

    const response = await fetch(url, {
        method: 'POST',

        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-CSRF-Token': csrfToken
        },

        body: formData.toString()
    });

    const raw = await response.text();

    let result;

    try {
        result = JSON.parse(raw);
    } catch (e) {
        throw new Error('Lỗi định dạng JSON từ Server.');
    }

    if (!response.ok) {
        throw new Error(result.error || 'Lỗi HTTP');
    }

    return result;
}


// Chấm điểm AI
async function chamDiemAI(id) {

    const btn = document.getElementById('btn-cham-diem');

    if (btn) {
        btn.disabled = true;

        btn.innerHTML = `
            <span class="spinner-border spinner-border-sm me-2"></span>
            AI đang chấm điểm...
        `;
    }

    const formData = new URLSearchParams();

    formData.append('submission_id', id);

    try {

        const res = await callAPI(
            '../api/cham_diem_ai.php',
            formData
        );

        if (res.success) {

            window.location.href =
                window.location.pathname +
                '?id=' + id +
                '&t=' + new Date().getTime();

        } else {

            throw new Error(res.error || 'Không thể chấm điểm.');

        }

    } catch (error) {

        alert('Lỗi chấm điểm: ' + error.message);

        if (btn) {
            btn.disabled = false;
            btn.innerHTML = '🔄 Thử chấm lại';
        }

    }

}


// Chatbot AI và tải lịch sử chat
const chatForm = document.getElementById('chat-form');

if (chatForm) {

    const chatBox = document.getElementById('chat-box');
    const chatInput = document.getElementById('chat-input');
    const btnSend = document.getElementById('btn-send');

    const submissionId =
        document.getElementById('submission_id').value;


    function addMessage(text, className) {

        const div = document.createElement('div');

        div.className = `chat-message ${className}`;
        div.textContent = text;

        chatBox.appendChild(div);

        chatBox.scrollTop = chatBox.scrollHeight;

        return div;
    }


    // Tải lịch sử chat
    async function loadChatHistory() {

        try {

            const res = await fetch(
                `../api/lay_lich_su_chat.php?submission_id=${submissionId}`
            );

            const data = await res.json();

            if (data.success && data.history.length > 0) {

                chatBox.innerHTML = '';

                data.history.forEach(msg => {

                    addMessage(
                        msg.message,
                        msg.sender === 'user'
                            ? 'chat-user'
                            : 'chat-ai'
                    );

                });

            } else {

                addMessage(
                    'Xin chào! Bạn có thể hỏi tôi về kết quả đánh giá.',
                    'chat-ai'
                );

            }

        } catch (e) {

            console.log('Lỗi tải lịch sử chat', e);

        }

    }

    loadChatHistory();


    // Gửi tin nhắn
    chatForm.addEventListener('submit', async (e) => {

        e.preventDefault();

        const question = chatInput.value.trim();

        if (!question) return;

        addMessage(question, 'chat-user');

        chatInput.value = '';

        btnSend.disabled = true;

        const loadingMsg = addMessage(
            'AI đang suy nghĩ...',
            'chat-ai'
        );

        const formData = new URLSearchParams();

        formData.append('submission_id', submissionId);
        formData.append('question', question);

        try {

            const res = await callAPI(
                '../api/hoi_dap_ai.php',
                formData
            );

            loadingMsg.remove();

            if (res.success) {

                addMessage(res.answer, 'chat-ai');

            } else {

                addMessage(res.error, 'chat-error');

            }

        } catch (error) {

            loadingMsg.remove();

            addMessage(error.message, 'chat-error');

        } finally {

            btnSend.disabled = false;
            chatInput.focus();

        }

    });

}

// Sửa điểm
const editScoreForm = document.getElementById('edit-score-form');

if (editScoreForm) {

    editScoreForm.addEventListener('submit', async (e) => {

        e.preventDefault();

        const evalId =
            document.getElementById('eval_id').value;

        const score =
            document.getElementById('edit_score').value;

        const feedback =
            document.getElementById('edit_feedback').value;

        const competencyLevel =
            document.getElementById('edit_competency_level').value;


        const formData = new URLSearchParams();

        formData.append('eval_id', evalId);
        formData.append('score', score);
        formData.append('feedback', feedback);
        formData.append('competency_level', competencyLevel);


        try {

            const res = await callAPI(
                '../api/sua_diem.php',
                formData
            );

            if (res.success) {

                window.location.href =
                    window.location.pathname +
                    '?id=<?= $submissionId ?>' +
                    '&t=' + new Date().getTime();

            } else {

                alert('Lỗi: ' + res.error);

            }

        } catch (error) {

            alert('Lỗi kết nối: ' + error.message);

        }

    });

}

</script>

</body>
</html>
