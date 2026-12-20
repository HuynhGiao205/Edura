
<?php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../src/Auth.php';

Auth::require('admin');

$db = getDB();
$message = '';
$messageType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Auth::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $message = 'Phiên làm việc không hợp lệ. Vui lòng tải lại trang.';
        $messageType = 'danger';
    } else {
        $value = ($_POST['maintenance_mode'] ?? '') === '1' ? '1' : '0';

        try {
            $stmt = $db->prepare("
                INSERT INTO system_settings (setting_key, setting_value)
                VALUES ('maintenance_mode', ?)
                ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)
            ");

            $stmt->execute([$value]);

            $message = $value === '1'
                ? 'Đã bật chế độ bảo trì.'
                : 'Đã tắt chế độ bảo trì.';

        } catch (Throwable $e) {
            error_log('[cau_hinh] ' . $e->getMessage());
            $message = 'Không thể cập nhật cấu hình hệ thống.';
            $messageType = 'danger';
        }
    }
}

$stmt = $db->prepare("
    SELECT setting_value
    FROM system_settings
    WHERE setting_key = 'maintenance_mode'
");

$stmt->execute();
$maintenanceMode = $stmt->fetchColumn() === '1';

$csrfToken = Auth::csrfToken();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cấu hình hệ thống - Edura AI</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
</head>
<body>

<?php require __DIR__ . '/../../src/Navbar.php'; ?>

<div class="wrapper" style="display: flex; width: 100%; min-height: calc(100vh - 72px);">
    <?php require __DIR__ . '/../../src/Sidebar.php'; ?>

    <main style="flex: 1; min-width: 0; padding: 30px;">
        <h3 class="mb-4">
            <i class="fas fa-cog me-2"></i>
            Cấu hình hệ thống
        </h3>

        <?php if ($message !== ''): ?>
            <div class="alert alert-<?= htmlspecialchars($messageType) ?>">
                <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <div class="card shadow-sm" style="max-width: 650px;">
            <div class="card-body p-4">
                <h5 class="mb-3">Chế độ bảo trì</h5>

                <p class="text-muted">
                    Khi bật bảo trì, sinh viên và giảng viên sẽ không thể
                    truy cập các chức năng được bảo vệ bởi Auth.
                    Quản trị viên vẫn được phép truy cập.
                </p>

                <div class="mb-4">
                    Trạng thái hiện tại:

                    <?php if ($maintenanceMode): ?>
                        <span class="badge bg-danger">Đang bảo trì</span>
                    <?php else: ?>
                        <span class="badge bg-success">Đang hoạt động</span>
                    <?php endif; ?>
                </div>

                <form method="POST">
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
                    >

                    <input
                        type="hidden"
                        name="maintenance_mode"
                        value="<?= $maintenanceMode ? '0' : '1' ?>"
                    >

                    <?php if ($maintenanceMode): ?>
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-power-off me-1"></i>
                            Tắt bảo trì
                        </button>
                    <?php else: ?>
                        <button type="submit" class="btn btn-danger"
                                onclick="return confirm('Bạn có chắc muốn bật chế độ bảo trì?')">
                            <i class="fas fa-tools me-1"></i>
                            Bật bảo trì
                        </button>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </main>
</div>

<?php require __DIR__ . '/../../src/View/layout/Footer.php'; ?>

</body>
</html>
