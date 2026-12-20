<?php

function renderTheBaiKiemTra(
    array $q,
    string $topic,
    int $usedAttempts = 0
): void {
    $maxAttempts = max(1, (int)($q['max_attempts'] ?? 1));
    $remainingAttempts = max(0, $maxAttempts - $usedAttempts);
    $isExhausted = $remainingAttempts <= 0;

    $isExpired = (
        !empty($q['deadline']) &&
        strtotime($q['deadline']) < time()
    );

    $isNearDeadline = false;

    if (!$isExpired && !empty($q['deadline'])) {
        $timeLeft = strtotime($q['deadline']) - time();
        $isNearDeadline = $timeLeft < 86400;
    }

    $isClosed = $isExpired || $isExhausted;

    $cardClass = $isClosed
        ? 'bg-soft-danger'
        : ($isNearDeadline ? 'bg-soft-warning' : 'bg-soft-primary');

    $icon = $isClosed
        ? 'fa-lock'
        : ($isNearDeadline ? 'fa-hourglass-half' : 'fa-file-alt');

    $typeName = 'Tự luận';
    $typeBadge = 'bg-info text-dark';

    if (($q['type'] ?? '') === 'code') {
        $typeName = 'Viết Code';
        $typeBadge = 'bg-dark';
    } elseif (($q['type'] ?? '') === 'multiple_choice') {
        $typeName = 'Trắc nghiệm';
        $typeBadge = 'bg-warning text-dark';
    }
    ?>

    <div class="col-md-6 col-xl-4">
        <div class="exam-item">

            <div class="d-flex align-items-center gap-3 mb-3">
                <div class="exam-icon <?= $cardClass ?>">
                    <i class="fas <?= $icon ?>"></i>
                </div>

                <div class="d-flex flex-column gap-1">
                    <?php if ($isExpired): ?>
                        <span class="badge bg-danger">Đã đóng</span>
                    <?php elseif ($isExhausted): ?>
                        <span class="badge bg-danger">Đã hết lượt</span>
                    <?php elseif ($isNearDeadline): ?>
                        <span class="badge bg-warning text-dark">Sắp hết hạn</span>
                    <?php else: ?>
                        <span class="badge bg-success">Đang mở</span>
                    <?php endif; ?>

                    <span class="badge <?= $typeBadge ?>">
                        <?= $typeName ?>
                    </span>
                </div>
            </div>

            <div class="exam-title mb-3">
                <?= htmlspecialchars($topic, ENT_QUOTES, 'UTF-8') ?>
            </div>

            <div class="small fw-bold bg-primary bg-opacity-10 p-2 rounded mb-3">
                <i class="fas fa-redo me-1"></i>
                Số lần đã nộp: <?= $usedAttempts ?>/<?= $maxAttempts ?>
                <br>
                Còn lại: <?= $remainingAttempts ?> lượt
            </div>

            <?php if (!empty($q['deadline'])): ?>
                <div class="text-danger small fw-bold bg-danger bg-opacity-10 p-2 rounded mb-3">
                    <i class="far fa-clock me-1"></i>
                    Hạn chót:
                    <?= date('d/m/Y H:i', strtotime($q['deadline'])) ?>
                </div>
            <?php else: ?>
                <div class="text-success small fw-bold bg-success bg-opacity-10 p-2 rounded mb-3">
                    <i class="fas fa-infinity me-1"></i>
                    Không giới hạn thời gian
                </div>
            <?php endif; ?>

            <?php if ($isExpired): ?>
                <button class="btn btn-secondary w-100 fw-bold" disabled>
                    Đã hết hạn
                </button>
            <?php elseif ($isExhausted): ?>
                <button class="btn btn-secondary w-100 fw-bold" disabled>
                    Đã hết lượt nộp
                </button>
            <?php else: ?>
                <a
                    href="lam_bai.php?id=<?= (int)$q['id'] ?>"
                    class="btn btn-primary w-100 fw-bold"
                    onclick="return confirm('Lưu ý: Khi bấm vào làm bài, bạn không được phép chuyển tab. Bạn đã sẵn sàng?');"
                >
                    Vào thi ngay
                    <i class="fas fa-arrow-right ms-1"></i>
                </a>
            <?php endif; ?>

        </div>
    </div>

    <?php
}