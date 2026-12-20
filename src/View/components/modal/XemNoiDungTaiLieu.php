<?php
$material = $material ?? [];
$materialId = (int)($material['id'] ?? 0);
$materialTitle = (string)($material['title'] ?? $material['topic'] ?? '');
$materialTopic = (string)($material['topic'] ?? '');
?>

<div class="modal fade" id="viewModal<?= $materialId ?>" tabindex="-1"
     aria-labelledby="viewModalLabel<?= $materialId ?>" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <div>
                    <h5 class="modal-title" id="viewModalLabel<?= $materialId ?>">
                        <i class="fas fa-file-lines me-2"></i><?= e($materialTitle) ?>
                    </h5>
                    <small><?= e($materialTopic) ?> · Mã #<?= $materialId ?></small>
                </div>
                <button type="button" class="btn-close btn-close-white"
                        data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>

            <div class="modal-body">
                <div class="p-3 bg-light rounded border"
                     style="white-space:pre-wrap;line-height:1.7;max-height:500px;overflow-y:auto;"><?= e($material['content'] ?? '') ?></div>
            </div>
        </div>
    </div>
</div>
