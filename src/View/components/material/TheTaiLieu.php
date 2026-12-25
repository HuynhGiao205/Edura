
<?php
$materialId = (int) $m['id'];
$materialTopic = (string) ($m['topic'] ?? '');
$validFiles = getStoredFiles($m['file_path'] ?? null);
$fileCount = count($validFiles);
$materialTitle = (string) ($m['title'] ?? $materialTopic);

$searchText = mb_strtolower(
    $materialTitle . ' ' . $materialTopic . ' ' . $materialId,
    'UTF-8'
);
?>

<article class="material-card"
         data-topic="<?= e($materialTopic) ?>"
         data-search="<?= e($searchText) ?>">

    <!-- Thông tin tài liệu -->
    <div class="material-card-main">

        <div class="material-card-info">
            <div class="material-icon">
                <i class="fas fa-file-lines"></i>
            </div>

            <div class="material-details">
                <h6 class="material-title">
                    <?= e($materialTitle) ?>
                </h6>

                <div class="material-meta">
                    <span class="material-topic">
                        <i class="fas fa-book"></i>
                        <?= e($materialTopic) ?>
                    </span>

                    <span class="material-id">
                        Mã tài liệu #<?= $materialId ?>
                    </span>
                </div>
            </div>
        </div>

        <span class="material-file-count">
            <i class="fas fa-paperclip"></i>
            <?= $fileCount ?> tệp
        </span>

    </div>

    <!-- Các thao tác -->
    <div class="material-actions">

        <?php if ($fileCount > 0): ?>
            <div class="dropdown">
                <button class="material-action-btn action-file dropdown-toggle"
                        type="button"
                        data-bs-toggle="dropdown"
                        aria-expanded="false">
                    <i class="fas fa-paperclip"></i>
                    <span>Tệp đính kèm</span>
                    <span class="action-count"><?= $fileCount ?></span>
                </button>

                <ul class="dropdown-menu file-dropdown-menu shadow">

                    <?php foreach ($validFiles as $file): ?>
                        <?php
                        $safeFile = basename($file);
                        $originalName = getOriginalFileName($safeFile);
                        $fullTitle = e($originalName);
                        ?>

                        <li>
                            <div class="attachment-row">

                                <a class="dropdown-item file-dropdown-item"
                                   href="../uploads/<?= rawurlencode($safeFile) ?>"
                                   target="_blank"
                                   rel="noopener"
                                   title="<?= $fullTitle ?>">

                                    <i class="fas fa-file-download"></i>

                                    <span>
                                        <?= displayFileName($safeFile, 40) ?>
                                    </span>
                                </a>

                                <form method="POST"
                                      onsubmit="return confirm('Bạn có chắc chắn muốn xóa tệp này không?');">

                                    <input type="hidden"
                                           name="action"
                                           value="delete_attachment">

                                    <input type="hidden"
                                           name="id"
                                           value="<?= $materialId ?>">

                                    <input type="hidden"
                                           name="file_name"
                                           value="<?= e($safeFile) ?>">

                                    <button type="submit"
                                            class="attachment-delete-btn"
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
                class="material-action-btn action-view"
                data-bs-toggle="modal"
                data-bs-target="#viewModal<?= $materialId ?>">
            <i class="fas fa-eye"></i>
            <span>Xem nội dung</span>
        </button>

        <button type="button"
                class="material-action-btn action-edit"
                data-bs-toggle="modal"
                data-bs-target="#editModal<?= $materialId ?>">
            <i class="fas fa-pen"></i>
            <span>Chỉnh sửa</span>
        </button>

        <form method="POST"
              onsubmit="return confirm('Bạn có chắc chắn muốn xóa tài liệu <?= e($materialTitle) ?> không? Thao tác này không thể hoàn tác.');">

            <input type="hidden"
                   name="action"
                   value="delete_material">

            <input type="hidden"
                   name="id"
                   value="<?= $materialId ?>">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= e(Auth::csrfToken()) ?>">

            <button type="submit"
                    class="material-action-btn action-delete">
                <i class="fas fa-trash-alt"></i>
                <span>Xóa tài liệu</span>
            </button>

        </form>

    </div>

</article>
