
<?php
require __DIR__ . '/../../config/database.php';
require __DIR__ . '/../../src/Auth.php';

Auth::require('admin');

$user = Auth::user();
$db = getDB();

// Thống kê dữ liệu toàn hệ thống
$sql = "
    SELECT
        (SELECT COUNT(*)
         FROM users
         WHERE role = 'teacher') AS total_teachers,

        (SELECT COUNT(*)
         FROM users
         WHERE role = 'student') AS total_students,

        (SELECT COUNT(*)
         FROM users
         WHERE status = 'locked') AS locked_accounts,

        (SELECT COUNT(*)
         FROM courses) AS total_courses,

        (SELECT COUNT(*)
         FROM submissions
         WHERE COALESCE(answer_text, '') NOT LIKE '%BÀI THI BỊ HỦY%') AS total_submissions,

        (SELECT COUNT(*)
         FROM evaluations e
         INNER JOIN submissions s ON s.id = e.submission_id
         WHERE COALESCE(s.answer_text, '') NOT LIKE '%BÀI THI BỊ HỦY%') AS total_evaluations,

        (SELECT COUNT(*)
         FROM evaluations e
         INNER JOIN submissions s ON s.id = e.submission_id
         WHERE e.is_published = 1
         AND COALESCE(s.answer_text, '') NOT LIKE '%BÀI THI BỊ HỦY%') AS published_evaluations
";

$stats = $db->query($sql)->fetch(PDO::FETCH_ASSOC);

function adminNumber($value): string
{
    return number_format((int)$value, 0, ',', '.');
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thống kê hệ thống - Edura AI</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

    <style>
        body {
            background: #f3f6f9;
            font-family: 'Segoe UI', sans-serif;
            overflow-x: hidden;
            margin: 0;
        }

        .wrapper {
            display: flex;
            width: 100%;
            min-height: calc(100vh - 64px);
        }

        .main-content {
            width: 100%;
            padding: 35px;
            overflow-x: auto;
        }

        /* Khu vực chào mừng Admin riêng biệt */
        .welcome-card {
            background: linear-gradient(135deg, #4e54c8, #8f94fb);
            color: white;
            border-radius: 18px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 8px 20px rgba(78, 84, 200, 0.15);
        }

        .welcome-card h2 {
            font-size: 28px;
        }

        .stat-card {
            background: white;
            border: none;
            border-radius: 15px;
            padding: 22px;
            height: 100%;
            box-shadow: 0 3px 12px rgba(0,0,0,0.04);
            transition: transform 0.2s;
        }

        .stat-card:hover {
            transform: translateY(-4px);
        }

        .stat-icon {
            width: 48px;
            height: 48px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            font-size: 21px;
            margin-bottom: 15px;
        }

        .stat-number {
            font-size: 28px;
            font-weight: 800;
            color: #1e293b;
        }

        .stat-label {
            color: #64748b;
            font-size: 14px;
            font-weight: 500;
        }

        .quick-card {
            background: white;
            border: none;
            border-radius: 15px;
            padding: 22px;
            height: 100%;
            box-shadow: 0 3px 12px rgba(0,0,0,0.04);
        }

        .quick-link {
            display: flex;
            align-items: center;
            gap: 13px;
            padding: 15px;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            text-decoration: none;
            color: #334155;
            margin-top: 12px;
            transition: 0.2s;
        }

        .quick-link:hover {
            background: #f8fafc;
            border-color: #818cf8;
            color: #4338ca;
        }

        .quick-link i {
            font-size: 20px;
            width: 25px;
            text-align: center;
        }

        @media (max-width: 768px) {
            .main-content {
                padding: 18px;
            }

            .welcome-card {
                padding: 22px;
            }

            .welcome-card h2 {
                font-size: 23px;
            }
        }
    </style>
</head>
<body>

    <?php require __DIR__ . '/../../src/Navbar.php'; ?>

    <div class="wrapper">

        <?php require __DIR__ . '/../../src/Sidebar.php'; ?>

        <main class="main-content">

            <!-- 1. KHU VỰC CHÀO MỪNG ADMIN -->
            <div class="welcome-card">
                <h2 class="fw-bold mb-3">
                    Xin chào,
                    <?= htmlspecialchars($user['full_name'] ?? 'Quản trị viên', ENT_QUOTES, 'UTF-8') ?>! 👋
                </h2>

                <p class="mb-2 fs-5">
                    Chào mừng bạn quay trở lại với hệ thống Edura AI.
                </p>

                <p class="mb-0">
                    Chúc bạn có một ngày làm việc hiệu quả!
                </p>
            </div>

            <!-- 2. KHU VỰC THỐNG KÊ HỆ THỐNG RIÊNG BIỆT -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h4 class="fw-bold mb-1">Thống kê hệ thống</h4>
                    <p class="text-muted mb-0">
                        Dữ liệu được lấy trực tiếp từ cơ sở dữ liệu.
                    </p>
                </div>

                <span class="badge bg-primary px-3 py-2">
                    <i class="fas fa-user-shield me-1"></i> ADMIN
                </span>
            </div>

            <!-- 3. CÁC THẺ THỐNG KÊ -->
            <div class="row g-4 mb-4">

                <div class="col-xl-3 col-md-6">
                    <div class="stat-card">
                        <div class="stat-icon bg-primary bg-opacity-10 text-primary">
                            <i class="fas fa-chalkboard-teacher"></i>
                        </div>
                        <div class="stat-number">
                            <?= adminNumber($stats['total_teachers']) ?>
                        </div>
                        <div class="stat-label">Tổng số Giảng viên</div>
                    </div>
                </div>

                <div class="col-xl-3 col-md-6">
                    <div class="stat-card">
                        <div class="stat-icon bg-success bg-opacity-10 text-success">
                            <i class="fas fa-user-graduate"></i>
                        </div>
                        <div class="stat-number">
                            <?= adminNumber($stats['total_students']) ?>
                        </div>
                        <div class="stat-label">Tổng số Học viên</div>
                    </div>
                </div>

                <div class="col-xl-3 col-md-6">
                    <div class="stat-card">
                        <div class="stat-icon bg-info bg-opacity-10 text-info">
                            <i class="fas fa-book"></i>
                        </div>
                        <div class="stat-number">
                            <?= adminNumber($stats['total_courses']) ?>
                        </div>
                        <div class="stat-label">Tổng số Học phần</div>
                    </div>
                </div>

                <div class="col-xl-3 col-md-6">
                    <div class="stat-card">
                        <div class="stat-icon bg-warning bg-opacity-10 text-warning">
                            <i class="fas fa-file-alt"></i>
                        </div>
                        <div class="stat-number">
                            <?= adminNumber($stats['total_submissions']) ?>
                        </div>
                        <div class="stat-label">Tổng số Bài nộp hợp lệ</div>
                    </div>
                </div>

                <div class="col-xl-4 col-md-6">
                    <div class="stat-card">
                        <div class="stat-icon bg-secondary bg-opacity-10 text-secondary">
                            <i class="fas fa-robot"></i>
                        </div>
                        <div class="stat-number">
                            <?= adminNumber($stats['total_evaluations']) ?>
                        </div>
                        <div class="stat-label">Bài nộp đã được đánh giá</div>
                    </div>
                </div>

                <div class="col-xl-4 col-md-6">
                    <div class="stat-card">
                        <div class="stat-icon bg-success bg-opacity-10 text-success">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div class="stat-number">
                            <?= adminNumber($stats['published_evaluations']) ?>
                        </div>
                        <div class="stat-label">Kết quả đã công bố</div>
                    </div>
                </div>

                <div class="col-xl-4 col-md-6">
                    <div class="stat-card">
                        <div class="stat-icon bg-danger bg-opacity-10 text-danger">
                            <i class="fas fa-lock"></i>
                        </div>
                        <div class="stat-number">
                            <?= adminNumber($stats['locked_accounts']) ?>
                        </div>
                        <div class="stat-label">Tài khoản đang bị khóa</div>
                    </div>
                </div>

            </div>

            <!-- 4. QUẢN LÝ NGƯỜI DÙNG VÀ THÔNG TIN HỆ THỐNG -->
            <div class="row g-4">

                <div class="col-lg-6">
                    <div class="quick-card">
                        <h5 class="fw-bold mb-3">
                            <i class="fas fa-users me-2 text-primary"></i>
                            Quản lý người dùng
                        </h5>

                        <a href="quan_ly_giang_vien.php" class="quick-link">
                            <i class="fas fa-chalkboard-teacher text-primary"></i>
                            <div>
                                <div class="fw-bold">Quản lý Giảng viên</div>
                                <small class="text-muted">
                                    Quản lý chuyên môn và trạng thái tài khoản
                                </small>
                            </div>
                            <i class="fas fa-chevron-right ms-auto"></i>
                        </a>

                        <a href="quan_ly_hoc_vien_admin.php" class="quick-link">
                            <i class="fas fa-user-graduate text-success"></i>
                            <div>
                                <div class="fw-bold">Quản lý Học viên</div>
                                <small class="text-muted">
                                    Theo dõi và quản lý tài khoản học viên
                                </small>
                            </div>
                            <i class="fas fa-chevron-right ms-auto"></i>
                        </a>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="quick-card">
                        <h5 class="fw-bold mb-3">
                            <i class="fas fa-info-circle me-2 text-primary"></i>
                            Thông tin hệ thống
                        </h5>

                        <div class="d-flex justify-content-between py-3 border-bottom">
                            <span class="text-muted">Tên hệ thống</span>
                            <strong>Edura AI</strong>
                        </div>

                        <div class="d-flex justify-content-between py-3 border-bottom">
                            <span class="text-muted">Vai trò hiện tại</span>
                            <strong>Quản trị viên</strong>
                        </div>

                        <div class="d-flex justify-content-between py-3">
                            <span class="text-muted">Năm hiện tại</span>
                            <strong><?= date('Y') ?></strong>
                        </div>
                    </div>
                </div>

            </div>

        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
