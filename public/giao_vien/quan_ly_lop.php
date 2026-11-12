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
    <title>Quản lý Lớp học</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container mt-5 mb-5">
        <a href="../trang_chu.php" class="text-decoration-none mb-3 d-inline-block">← Về Trang chủ</a>
        
        <?php if ($message): ?><div class="alert alert-success"><?= $message ?></div><?php endif; ?>

        <div class="row">
            <div class="col-md-4">
                <div class="card shadow-sm border-0 p-4">
                    <h4 class="mb-3">Tạo Lớp học mới</h4>
                    <form method="POST">
                        <div class="mb-3">
                            <input type="text" name="class_name" class="form-control" placeholder="Tên lớp (VD: CNTT-K20A)" required>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Tạo lớp</button>
                    </form>
                </div>
            </div>
            
            <div class="col-md-8">
                <div class="card shadow-sm border-0 p-4">
                    <h4 class="mb-3">Danh sách Lớp học</h4>
                    <table class="table table-hover">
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
</body>
</html>