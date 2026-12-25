<?php
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../src/Auth.php';
require_once __DIR__ . '/../../src/Modules/KetQua/Service/KetQuaService.php';

Auth::require();
$user = Auth::user();
$csrfToken = Auth::csrfToken();
$submissionId = (int)($_GET['id'] ?? 0);

$service = new KetQuaService();
$result = $service->layKetQua($submissionId, $user);

if (isset($result['error'])) {
    exit($result['error']);
}

$data = $result['data'];
$hasEvaluation = $result['hasEvaluation'];
$isPublished = $result['isPublished'];
$isCancelled = $result['isCancelled'] ?? false;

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

    <link rel="stylesheet" href="../assets/css/ket_qua.css?v=20261226">
</head>

<body>

<?php require __DIR__ . '/../../src/Navbar.php'; ?>

<div class="wrapper ket-qua-layout">

    <?php require __DIR__ . '/../../src/Sidebar.php'; ?>

    <main class="ket-qua-main">

        <div
            class="container main-container mt-4 mb-5"
    id="ket-qua-config"
    data-csrf-token="<?= e($csrfToken) ?>"
    data-submission-id="<?= (int)$submissionId ?>"
>

    <?php if ($user['role'] === 'student'): ?>

        <a href="lich_su.php"
           class="text-decoration-none mb-3 d-inline-block">
            ← Về Lịch sử làm bài
        </a>

    <?php else: ?>

        <a href="../giang_vien/quan_ly_bai_nop.php"
           class="text-decoration-none mb-3 d-inline-block">
            ← Về Danh sách bài nộp
        </a>

    <?php endif; ?>


    <!-- CHI TIẾT BÀI LÀM -->
    <div class="card shadow-sm border-0 mb-4">

        <div class="card-body p-4">

            <h2 class="fw-bold mb-4">Chi tiết bài làm</h2>

<?php if ($isCancelled): ?>
    <div class="alert alert-danger d-flex align-items-center gap-2 mb-4">
        <i class="fas fa-exclamation-triangle"></i>
        <div>
            <strong>Bài làm đã bị hủy.</strong>
            Bài thi bị đánh dấu hủy do sinh viên rời khỏi màn hình thi.
            Dữ liệu bài làm và kết quả chấm vẫn được giữ lại để giảng viên xem xét.
        </div>
    </div>
<?php endif; ?>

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
                    <?= $user['role'] === 'student' ? 'bạn' : 'sinh viên' ?>
                </h5>

                <div class="answer-content">
                    <?= e($data['answer_text']) ?>
                </div>

            </div>


            <!-- KẾT QUẢ ĐÁNH GIÁ -->
            <?php if ($hasEvaluation): ?>

                <?php if (in_array($user['role'], ['teacher', 'admin'])): ?>

                    <!-- GIẢNG VIÊN/ADMIN ĐƯỢC XEM KẾT QUẢ -->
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

                    <!-- SINH VIÊN ĐƯỢC XEM KẾT QUẢ ĐÃ CÔNG BỐ -->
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

                    <!-- SINH VIÊN CHƯA ĐƯỢC XEM ĐIỂM -->
                    <div class="alert alert-warning mt-4 p-4">

                        <h5 class="fw-bold">
                            <i class="fas fa-clock"></i>
                            Kết quả đang chờ công bố
                        </h5>

                        Giảng viên đã đánh giá bài làm.
                        Bạn sẽ xem được điểm số, mức năng lực và nhận xét
                        sau khi giảng viên công bố kết quả.

                    </div>

                <?php endif; ?>


            <?php else: ?>

                <?php if (in_array($user['role'], ['teacher', 'admin'])): ?>

                    <div class="alert alert-info mt-4">
                        Bài làm này chưa được đánh giá.
                        Giảng viên có thể sử dụng AI để hỗ trợ chấm điểm.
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
                        và đang chờ giảng viên đánh giá.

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
    </main>
</div>


<?php include __DIR__ . '/../../src/View/components/modal/ChinhSuaDiem.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script src="../assets/js/ket_qua.js"></script>

</body>
</html>
