
<?php
$materialId = (int)$m['id'];
$materialTopic = (string)($m['topic'] ?? '');
$validFiles = getStoredFiles($m['file_path'] ?? null);
$fileCount = count($validFiles);
$materialTitle = (string)($m['title'] ?? $materialTopic);

$searchText = mb_strtolower(
    $materialTitle . ' ' . $materialTopic . ' ' . $materialId,
    'UTF-8'
);
?>

<article class="material-card"
         data-topic="<?= e($materialTopic) ?>"
         data-search="<?= e($searchText) ?>">

    <div class="d-flex justify-content-between align-items-start gap-3">
        <div class="d-flex align-items-center gap-3">
            <div class="material-icon">
                <i class="fas fa-file-lines"></i>
            </div>

            <div>
                <h6 class="fw-bold mb-2"><?= e($materialTitle) ?></h6>

                <span class="material-topic">
                    <i class="fas fa-book me-1"></i><?= e($materialTopic) ?>
                </span>

                <div class="material-id mt-2">
                    Mã tài liệu: #<?= $materialId ?>
                </div>
            </div>
        </div>

        <span class="badge bg-light text-dark border">
            <?= $fileCount ?> tệp
        </span>
    </div>

    <div class="material-actions">
        <?php if ($fileCount > 0): ?>
            <div class="dropdown">
                <button class="btn btn-sm btn-outline-success dropdown-toggle"
                        type="button"
                        data-bs-toggle="dropdown"
                        aria-expanded="false">
                    <i class="fas fa-paperclip me-1"></i>
                    Tệp đính kèm (<?= $fileCount ?>)
                </button>

                <ul class="dropdown-menu file-dropdown-menu shadow p-2">
                    <?php foreach ($validFiles as $file): ?>
                        <?php
                        $safeFile = basename($file);
                        $originalName = getOriginalFileName($safeFile);
                        $fullTitle = e($originalName);
                        ?>

                        <li>
                            <div class="attachment-row">
                                <a class="dropdown-item file-dropdown-item flex-grow-1"
                                   href="../uploads/<?= rawurlencode($safeFile) ?>"
                                   target="_blank"
                                   rel="noopener"
                                   title="<?= $fullTitle ?>">
                                    <i class="fas fa-file-download text-success me-2"></i>
                                    <?= displayFileName($safeFile, 40) ?>
                                </a>

                                <form method="POST"
                                      onsubmit="return confirm('Bạn có chắc chắn muốn xóa tệp này không?');">
                                    <input type="hidden" name="action" value="delete_attachment">
                                    <input type="hidden" name="id" value="<?= $materialId ?>">
                                    <input type="hidden" name="file_name" value="<?= e($safeFile) ?>">

                                    <button type="submit"
                                            class="btn btn-sm btn-outline-danger"
                                            title="Xóa tệp">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </form>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <button type="button"
                class="btn btn-sm btn-outline-info"
                data-bs-toggle="modal"
                data-bs-target="#viewModal<?= $materialId ?>">
            <i class="fas fa-eye me-1"></i>Xem nội dung
        </button>

        <button type="button"
                class="btn btn-sm btn-outline-warning"
                data-bs-toggle="modal"
                data-bs-target="#editModal<?= $materialId ?>">
            <i class="fas fa-edit me-1"></i>Chỉnh sửa
        </button>
                <form method="POST"
              onsubmit="return confirm('Bạn có chắc chắn muốn xóa tài liệu <?= e($materialTitle) ?> không? Thao tác này không thể hoàn tác.');">

            <input type="hidden" name="action" value="delete_material">
            <input type="hidden" name="id" value="<?= $materialId ?>">
            <input type="hidden" name="csrf_token"
                   value="<?= e(Auth::csrfToken()) ?>">

            <button type="submit" class="btn btn-sm btn-outline-danger">
                <i class="fas fa-trash-alt me-1"></i>Xóa tài liệu
            </button>
        </form>
    </div>
</article>
