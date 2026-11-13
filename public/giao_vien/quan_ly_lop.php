<?php
require __DIR__ . '/../../config/database.php';
require __DIR__ . '/../../src/Auth.php';

Auth::require();
if (Auth::user()['role'] !== 'teacher' && Auth::user()['role'] !== 'admin') die("Không có quyền.");

$message = '';

// Xử lý thêm lớp
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['class_name'])) {
    $className = trim($_POST['class_name']);
    if (!empty($className)) {
        $stmt = getDB()->prepare("INSERT INTO classes (class_name, teacher_id) VALUES (?, ?)");
        $stmt->execute([$className, Auth::user()['id']]);
        $message = "Đã tạo lớp $className thành công!";
    }
}

// Lấy danh sách lớp
$classes = getDB()->query("
    SELECT c.*, u.full_name AS teacher_name,
    (SELECT COUNT(*) FROM users WHERE class_id = c.id) AS student_count
    FROM classes c
    LEFT JOIN users u ON u.id = c.teacher_id
    ORDER BY c.id DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý Lớp học - Edura AI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background-color: #f3f6f9; font-family: 'Segoe UI', sans-serif; overflow-x: hidden; margin: 0; padding: 0; }
        .wrapper { display: flex; width: 100%; min-height: calc(100vh - 64px); }
        .main-content { width: 100%; padding: 40px; overflow-x: auto; }
    </style>
</head>
<body>

    <?php require __DIR__ . '/../../src/Navbar.php'; ?>

    <div class="wrapper">
        <?php require __DIR__ . '/../../src/Sidebar.php'; ?>
        
        <div class="main-content">
            <?php if ($message): ?><div class="alert alert-success"><?= $message ?></div><?php endif; ?>

            <div class="row">
                <div class="col-md-4">
                    <div class="card shadow-sm border-0 p-4">
                        <h4 class="mb-3">Tạo Lớp học mới</h4>
                        <form method="POST">
                            <div class="mb-3">
                                <input type="text" name="class_name" class="form-control" placeholder="Tên lớp (VD: CNTT-K20A)" required>
                            </div>
                            <button type="submit" class="btn btn-primary w-100 fw-bold">Tạo lớp</button>
                        </form>
                    </div>
                </div>
                
                <div class="col-md-8">
                    <div class="card shadow-sm border-0 p-4">
                        <h4 class="mb-3">Danh sách Lớp học</h4>
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Tên Lớp</th>
                                    <th>Giáo viên phụ trách</th>
                                    <th>Sĩ số</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($classes as $c): ?>
                                    <tr>
                                        <td class="fw-bold text-primary"><?= htmlspecialchars($c['class_name']) ?></td>
                                        <td><?= htmlspecialchars($c['teacher_name']) ?></td>
                                        <td><span class="badge bg-info text-dark"><?= $c['student_count'] ?> học viên</span></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>