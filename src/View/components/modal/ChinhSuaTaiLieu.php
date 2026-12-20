<?php
$material = $material ?? [];
$materialId = (int)($material['id'] ?? 0);
$materialTopic = (string)($material['topic'] ?? '');
?>

<div class="modal fade" id="editModal<?= $materialId ?>" tabindex="-1"
     aria-labelledby="editModalLabel<?= $materialId ?>" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" value="<?= $materialId ?>">

                <div class="modal-header bg-warning">
                    <h5 class="modal-title" id="editModalLabel<?= $materialId ?>">
                        <i class="fas fa-edit me-2"></i>Chỉnh sửa tài liệu
                    </h5>
                    <button type="button" class="btn-close"
                            data-bs-dismiss="modal" aria-label="Đóng"></button>
                </div>

                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Chủ đề / Môn học</label>

                        <?php if (!empty($topics)): ?>
                            <select name="topic" class="form-select" required>
                                <?php foreach ($topics as $topic): ?>
                                    <option value="<?= e($topic) ?>"
                                        <?= ($materialTopic === $topic) ? 'selected' : '' ?>>
                                        <?= e($topic) ?>
                                    </option>
                                <?php endforeach; ?>

                                <?php if (!in_array($materialTopic, $topics, true)): ?>
                                    <option value="<?= e($materialTopic) ?>" selected>
                                        <?= e($materialTopic) ?> (Cũ)
                                    </option>
                                <?php endif; ?>
                            </select>
                        <?php else: ?>
                            <input type="text" name="topic" class="form-control"
                                   value="<?= e($materialTopic) ?>" required>
                        <?php endif; ?>
                    </div>

                    <div class="mb-3 p-3 bg-light rounded border">
                        <label class="form-label">
                            <i class="fas fa-paperclip me-1"></i>Tải lên tệp mới (thay thế)
                        </label>

                        <input type="file" name="documents[]" class="form-control"
                               accept=".docx,.pdf,.txt" multiple>

                        <small class="text-muted d-block mt-2">
                            Nếu tải tệp mới, danh sách tệp đính kèm hiện tại sẽ được thay thế.
                            Nếu không chọn tệp mới, tài liệu và tệp hiện tại được giữ nguyên.
                        </small>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light"
                            data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-1"></i>Lưu thay đổi
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
