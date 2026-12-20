
<?php

function renderBangLichSuBaiNop(array $history): void
{
    ?>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Mã bài</th>
                    <th>Chủ đề</th>
                    <th>Lớp</th>
                    <th>Ngày nộp</th>
                    <th>Trạng thái</th>
                    <th>Hành động</th>
                </tr>
            </thead>

            <tbody>
                <?php foreach ($history as $h): ?>
                    <tr>
                        <td>
                            <strong>#<?= (int)$h['id'] ?></strong>
                        </td>

                        <td>
                            <?= htmlspecialchars($h['topic'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                        </td>

                        <td>
                            <?php if (!empty($h['class_name'])): ?>
                                <span class="badge bg-secondary">
                                    <?= htmlspecialchars($h['class_name'], ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            <?php else: ?>
                                <span class="text-muted fst-italic">
                                    Chưa xếp lớp
                                </span>
                            <?php endif; ?>
                        </td>

                        <td>
                            <?= !empty($h['submitted_at'])
                                ? date('d/m/Y H:i', strtotime($h['submitted_at']))
                                : '—' ?>
                        </td>

                        <td>
                            <?php if (
                                !empty($h['answer_text']) &&
                                strpos($h['answer_text'], 'BÀI THI BỊ HỦY') !== false
                            ): ?>
                                <span class="badge bg-danger">
                                    <i class="fas fa-ban me-1"></i>
                                    Đã hủy
                                </span>

                            <?php elseif (
                                isset($h['score']) &&
                                $h['score'] !== null &&
                                (int)($h['is_published'] ?? 0) === 1
                            ): ?>
                                <span class="badge bg-success">
                                    Đã công bố:
                                    <?= htmlspecialchars((string)$h['score'], ENT_QUOTES, 'UTF-8') ?>/10
                                </span>

                            <?php elseif (
                                isset($h['score']) &&
                                $h['score'] !== null
                            ): ?>
                                <span class="badge bg-info text-dark">
                                    Đang chờ công bố
                                </span>

                            <?php else: ?>
                                <span class="badge bg-warning text-dark">
                                    Chờ chấm điểm
                                </span>
                            <?php endif; ?>
                        </td>

                        <td>
    <?php if (
        !empty($h['answer_text']) &&
        strpos($h['answer_text'], 'BÀI THI BỊ HỦY') !== false
    ): ?>
        <span class="text-muted">Không khả dụng</span>
    <?php else: ?>
        <a
            href="ket_qua.php?id=<?= (int)$h['id'] ?>"
            class="btn btn-sm btn-outline-primary"
        >
            <i class="fas fa-eye me-1"></i>
            Xem chi tiết
        </a>
    <?php endif; ?>
</td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php
}
