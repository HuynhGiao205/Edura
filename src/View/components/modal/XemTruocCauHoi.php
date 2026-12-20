<?php
$question = $question ?? [];
$questionId = (int)($question['id'] ?? 0);
?>

<div class="modal fade" id="previewModal<?= $questionId ?>" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">
                    Xem trước câu hỏi #<?= $questionId ?>
                </h5>
                <button
                    type="button"
                    class="btn-close btn-close-white"
                    data-bs-dismiss="modal">
                </button>
            </div>

            <div class="modal-body">
                <h6>
                    <strong>Chủ đề:</strong>
                    <?= htmlspecialchars($question['topic'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                    |
                    <strong>Độ khó:</strong>
                    <?= (int)($question['difficulty'] ?? 0) ?>/5
                </h6>

                <hr>

                <div class="mb-3 p-3 bg-light rounded border question-content">
                    <?= htmlspecialchars($question['content'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                </div>

                <?php if (!empty($question['attachment'])): ?>
                    <p>
                        <strong>
                            <i class="fas fa-paperclip"></i>
                            Tệp đính kèm:
                        </strong>

                        <a
                            href="../uploads/<?= rawurlencode(basename($question['attachment'])) ?>"
                            target="_blank"
                            rel="noopener"
                            class="btn btn-sm btn-outline-primary">
                            Tải xuống
                        </a>
                    </p>
                <?php endif; ?>

                <?php if (!empty($question['rubric'])): ?>
                    <p>
                        <strong>Tiêu chí chấm điểm (Rubric):</strong>
                    </p>

                    <div class="p-3 bg-success bg-opacity-10 rounded question-content">
                        <?= htmlspecialchars($question['rubric'], ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="modal-footer">
                <button
                    type="button"
                    class="btn btn-secondary"
                    data-bs-dismiss="modal">
                    Đóng
                </button>
            </div>
        </div>
    </div>
</div>
