<?php

require __DIR__ . '/../../config/database.php';
require __DIR__ . '/../../src/Auth.php';
require_once __DIR__ . '/../../src/Modules/CauHoi/Controller/CauHoiController.php';

Auth::require();

$user = Auth::user();
$csrfToken = Auth::csrfToken();

if (!in_array($user['role'], ['teacher', 'admin'], true)) {
    http_response_code(403);
    die('Bạn không có quyền truy cập trang này.');
}

$service = new CauHoiController();

// ==========================================
// XỬ LÝ ẨN CÂU HỎI
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {

    if (!Auth::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        exit('Yêu cầu không hợp lệ. Vui lòng tải lại trang.');
    }

    $questionId = (int) $_POST['delete_id'];
    $question = $service->timTheoId($questionId);

    if (!$question) {
        http_response_code(404);
        exit('Không tìm thấy câu hỏi.');
    }

    // Giảng viên chỉ được ẩn câu hỏi thuộc chuyên môn của mình.
    if ($user['role'] === 'teacher') {
        $topics = $service->layChuyenMonNguoiDung((int) $user['id']);

        if (!in_array(trim((string) $question['topic']), $topics, true)) {
            http_response_code(403);
            exit('Bạn không có quyền ẩn câu hỏi này.');
        }
    }

    $service->anCauHoi($questionId, $user);

    header('Location: danh_sach_cau_hoi.php?status=deleted');
    exit;
}

// ==========================================
// LẤY DANH SÁCH CÂU HỎI THEO QUYỀN
// ==========================================
$message = '';

if ($user['role'] === 'admin') {
    $questions = $service->layTatCa();
} else {
    $topics = $service->layChuyenMonNguoiDung((int) $user['id']);

    if (empty($topics)) {
        $questions = [];
        $message = 'Tài khoản của bạn chưa được cập nhật chuyên môn. Vui lòng liên hệ Admin!';
    } else {
        $questions = $service->layTheoChuDe($topics);
    }
}

// ==========================================
// GOM NHÓM CÂU HỎI THEO CHỦ ĐỀ
// ==========================================
$groupedQuestions = [];

foreach ($questions as $q) {
    $topic = !empty($q['topic']) ? trim($q['topic']) : 'Chưa phân loại';
    $groupedQuestions[$topic][] = $q;
}

$totalQuestions = count($questions);
$totalTopics = count($groupedQuestions);

?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Quản lý câu hỏi - Edura AI</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

    <link rel="stylesheet" href="../assets/css/danh_sach_cau_hoi.css?v=2">
</head>

<body>

    <?php require __DIR__ . '/../../src/Navbar.php'; ?>

    <div class="wrapper">

        <?php require __DIR__ . '/../../src/Sidebar.php'; ?>

        <main class="main-content question-page">

            <!-- TIÊU ĐỀ TRANG -->
            <section class="question-heading">

                <div class="question-heading-info">
                    <div class="question-heading-icon">
                        <i class="fas fa-layer-group"></i>
                    </div>

                    <div>
                        <div class="question-eyebrow">NGÂN HÀNG CÂU HỎI</div>
                        <h1>Quản lý câu hỏi</h1>
                        <p>Quản lý, tìm kiếm và tổ chức câu hỏi theo từng chủ đề.</p>
                    </div>
                </div>

                <div class="question-heading-actions">

                    <a href="nhap_cau_hoi_tu_file.php" class="question-btn question-btn-outline">
                        <i class="fas fa-file-import"></i>
                        <span>Nhập từ tệp</span>
                    </a>

                    <a href="them_cau_hoi.php" class="question-btn question-btn-primary">
                        <i class="fas fa-plus"></i>
                        <span>Thêm câu hỏi</span>
                    </a>

                </div>

            </section>

            <!-- THÔNG BÁO -->
            <?php if ($message !== ''): ?>
                <div class="question-alert question-alert-warning">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></span>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['status']) && $_GET['status'] === 'deleted'): ?>

                <div class="question-alert question-alert-success" role="alert">
                    <i class="fas fa-check-circle"></i>
                    <span>Đã ẩn câu hỏi thành công.</span>
                    <button type="button" class="question-alert-close" data-bs-dismiss="alert" aria-label="Đóng">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

            <?php elseif (isset($_GET['status']) && $_GET['status'] === 'imported'): ?>

                <div class="question-alert question-alert-success" role="alert">
                    <i class="fas fa-check-circle"></i>

                    <span>
                        Đã nhập thành công
                        <strong><?= max(0, (int) ($_GET['count'] ?? 0)) ?></strong>
                        câu hỏi.

                        <?php if ((int) ($_GET['rejected'] ?? 0) > 0): ?>
                            <span class="question-alert-rejected">
                                Đã từ chối
                                <strong><?= max(0, (int) $_GET['rejected']) ?></strong>
                                câu hỏi không hợp lệ hoặc không thuộc chuyên môn.
                            </span>
                        <?php endif; ?>
                    </span>

                    <button type="button" class="question-alert-close" data-bs-dismiss="alert" aria-label="Đóng">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

            <?php endif; ?>

            <!-- THỐNG KÊ -->
            <section class="question-stats">

                <div class="question-stat-card">
                    <div class="question-stat-icon question-stat-purple">
                        <i class="fas fa-list-ol"></i>
                    </div>

                    <div class="question-stat-info">
                        <span>Tổng số câu hỏi</span>
                        <strong><?= $totalQuestions ?></strong>
                    </div>
                </div>

                <div class="question-stat-card">
                    <div class="question-stat-icon question-stat-blue">
                        <i class="fas fa-folder-open"></i>
                    </div>

                    <div class="question-stat-info">
                        <span>Số chủ đề</span>
                        <strong><?= $totalTopics ?></strong>
                    </div>
                </div>

            </section>

            <!-- KHU VỰC DANH SÁCH -->
            <section class="question-content-card">

                <div class="question-content-header">

                    <div>
                        <h2>Danh sách câu hỏi</h2>
                        <p>Các câu hỏi được sắp xếp theo chủ đề chuyên môn.</p>
                    </div>

                    <div class="question-search">
                        <i class="fas fa-search"></i>
                        <input
                            type="text"
                            id="questionSearch"
                            placeholder="Tìm câu hỏi hoặc chủ đề..."
                            autocomplete="off"
                        >
                        <button type="button" id="clearQuestionSearch" title="Xóa tìm kiếm" hidden>
                            <i class="fas fa-times"></i>
                        </button>
                    </div>

                </div>

                <?php if (empty($questions)): ?>

                    <div class="question-empty">
                        <div class="question-empty-icon">
                            <i class="fas fa-folder-open"></i>
                        </div>

                        <h3>Chưa có câu hỏi</h3>

                        <p>
                            <?= $message !== ''
                                ? 'Hiện chưa có câu hỏi để hiển thị.'
                                : 'Chưa có câu hỏi nào thuộc chuyên môn của bạn.' ?>
                        </p>

                        <?php if ($message === ''): ?>
                            <a href="them_cau_hoi.php" class="question-btn question-btn-primary">
                                <i class="fas fa-plus"></i>
                                Thêm câu hỏi đầu tiên
                            </a>
                        <?php endif; ?>
                    </div>

                <?php else: ?>

                    <div class="accordion question-accordion" id="accordionQuestions">

                        <?php
                        $index = 0;

                        foreach ($groupedQuestions as $topic => $qs):
                            $index++;
                            $collapseId = 'collapseTopic' . $index;
                            $topicId = 'topicHeader' . $index;
                        ?>

                            <div
                                class="accordion-item question-topic-item"
                                data-topic-item
                            >

                                <h2 class="accordion-header" id="<?= $topicId ?>">

                                    <button
                                        class="accordion-button collapsed question-topic-button"
                                        type="button"
                                        data-bs-toggle="collapse"
                                        data-bs-target="#<?= $collapseId ?>"
                                        aria-expanded="false"
                                        aria-controls="<?= $collapseId ?>"
                                    >

                                        <span class="question-topic-icon">
                                            <i class="fas fa-folder"></i>
                                        </span>

                                        <span class="question-topic-name">
                                            <?= htmlspecialchars($topic, ENT_QUOTES, 'UTF-8') ?>
                                        </span>

                                        <span class="question-topic-count">
                                            <?= count($qs) ?> câu hỏi
                                        </span>

                                    </button>

                                </h2>

                                <div
                                    id="<?= $collapseId ?>"
                                    class="accordion-collapse collapse"
                                    aria-labelledby="<?= $topicId ?>"
                                    data-bs-parent="#accordionQuestions"
                                >

                                    <div class="accordion-body question-topic-body">

                                        <div class="table-responsive">

                                            <table class="table question-table align-middle">

                                                <thead>
                                                    <tr>
                                                        <th class="question-col-id">Mã câu hỏi</th>
                                                        <th>Nội dung câu hỏi</th>
                                                        <th class="question-col-deadline">Hạn chót</th>
                                                        <th class="question-col-actions">Hành động</th>
                                                    </tr>
                                                </thead>

                                                <tbody>

                                                    <?php foreach ($qs as $q): ?>

                                                        <?php
                                                        $questionContent = (string) ($q['content'] ?? '');
                                                        $questionDeadline = $q['deadline'] ?? null;
                                                        $hasAttachment = !empty($q['attachment']);

                                                        $searchValue = mb_strtolower(
                                                            $topic . ' ' . $questionContent . ' ' . (int) $q['id'],
                                                            'UTF-8'
                                                        );
                                                        ?>

                                                        <tr
                                                            data-question-row
                                                            data-search="<?= htmlspecialchars($searchValue, ENT_QUOTES, 'UTF-8') ?>"
                                                        >

                                                            <td>
                                                                <span class="question-id">
                                                                    #<?= (int) $q['id'] ?>
                                                                </span>
                                                            </td>

                                                            <td>
                                                                <div class="question-content">
                                                                    <?= htmlspecialchars(
                                                                        $questionContent,
                                                                        ENT_QUOTES,
                                                                        'UTF-8'
                                                                    ) ?>
                                                                </div>

                                                                <?php if ($hasAttachment): ?>
                                                                    <span class="question-attachment">
                                                                        <i class="fas fa-paperclip"></i>
                                                                        Có tệp đính kèm
                                                                    </span>
                                                                <?php endif; ?>
                                                            </td>

                                                            <td>
                                                                <?php if (!empty($questionDeadline)): ?>

                                                                    <span class="question-deadline">
                                                                        <i class="far fa-clock"></i>
                                                                        <?= date(
                                                                            'd/m/Y H:i',
                                                                            strtotime($questionDeadline)
                                                                        ) ?>
                                                                    </span>

                                                                <?php else: ?>

                                                                    <span class="question-no-deadline">
                                                                        Không có
                                                                    </span>

                                                                <?php endif; ?>
                                                            </td>

                                                            <td>
                                                                <div class="question-actions">

                                                                    <!-- XEM TRƯỚC -->
                                                                    <button
                                                                        type="button"
                                                                        class="question-action-btn question-action-view"
                                                                        data-bs-toggle="modal"
                                                                        data-bs-target="#previewModal<?= (int) $q['id'] ?>"
                                                                        title="Xem trước"
                                                                        aria-label="Xem trước câu hỏi"
                                                                    >
                                                                        <i class="fas fa-eye"></i>
                                                                    </button>

                                                                    <!-- SỬA -->
                                                                    <a
                                                                        href="sua_cau_hoi.php?id=<?= (int) $q['id'] ?>"
                                                                        class="question-action-btn question-action-edit"
                                                                        title="Sửa câu hỏi"
                                                                        aria-label="Sửa câu hỏi"
                                                                    >
                                                                        <i class="fas fa-pen"></i>
                                                                    </a>

                                                                    <!-- ẨN CÂU HỎI -->
                                                                    <form
                                                                        method="POST"
                                                                        class="question-delete-form"
                                                                        onsubmit="return confirm('Bạn có chắc muốn ẩn câu hỏi này?');"
                                                                    >

                                                                        <input
                                                                            type="hidden"
                                                                            name="delete_id"
                                                                            value="<?= (int) $q['id'] ?>"
                                                                        >

                                                                        <input
                                                                            type="hidden"
                                                                            name="csrf_token"
                                                                            value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
                                                                        >

                                                                        <button
                                                                            type="submit"
                                                                            class="question-action-btn question-action-delete"
                                                                            title="Ẩn câu hỏi"
                                                                            aria-label="Ẩn câu hỏi"
                                                                        >
                                                                            <i class="fas fa-eye-slash"></i>
                                                                        </button>

                                                                    </form>

                                                                </div>
                                                            </td>

                                                        </tr>

                                                        <?php
                                                        $question = $q;
                                                        require __DIR__ . '/../../src/View/components/modal/XemTruocCauHoi.php';
                                                        ?>

                                                    <?php endforeach; ?>

                                                </tbody>

                                            </table>

                                        </div>

                                        <div class="question-topic-footer">
                                            Hiển thị <?= count($qs) ?> câu hỏi trong chủ đề này
                                        </div>

                                    </div>

                                </div>

                            </div>

                        <?php endforeach; ?>

                    </div>

                    <div class="question-no-result" id="questionNoResult" hidden>
                        <i class="fas fa-search"></i>
                        <p>Không tìm thấy câu hỏi phù hợp.</p>
                    </div>

                <?php endif; ?>

            </section>

        </main>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const searchInput = document.getElementById('questionSearch');
            const clearButton = document.getElementById('clearQuestionSearch');
            const noResult = document.getElementById('questionNoResult');
            const topicItems = document.querySelectorAll('[data-topic-item]');

            if (!searchInput) return;

            function filterQuestions() {
                const keyword = searchInput.value
                    .trim()
                    .toLocaleLowerCase('vi');

                let visibleTopics = 0;

                topicItems.forEach(function (topicItem) {
                    const rows = topicItem.querySelectorAll('[data-question-row]');
                    let visibleRows = 0;

                    rows.forEach(function (row) {
                        const searchText = (
                            row.dataset.search || ''
                        ).toLocaleLowerCase('vi');

                        const matched = searchText.includes(keyword);

                        row.hidden = !matched;

                        if (matched) {
                            visibleRows++;
                        }
                    });

                    const topicVisible = visibleRows > 0;

                    topicItem.hidden = !topicVisible;

                    if (topicVisible) {
                        visibleTopics++;
                    }

                    if (keyword !== '' && topicVisible) {
                        const collapse = topicItem.querySelector('.accordion-collapse');
                        const instance = bootstrap.Collapse.getOrCreateInstance(
                            collapse,
                            { toggle: false }
                        );

                        instance.show();
                    }
                });

                if (noResult) {
                    noResult.hidden = visibleTopics > 0;
                }

                if (clearButton) {
                    clearButton.hidden = keyword === '';
                }
            }

            searchInput.addEventListener('input', filterQuestions);

            if (clearButton) {
                clearButton.addEventListener('click', function () {
                    searchInput.value = '';
                    filterQuestions();
                    searchInput.focus();
                });
            }
        });
    </script>

    <?php require __DIR__ . '/../../src/View/layout/Footer.php'; ?>

</body>
</html>
