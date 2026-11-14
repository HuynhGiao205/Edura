<?php
require __DIR__ . '/../../config/database.php';
require __DIR__ . '/../../src/Auth.php';

Auth::require();

// CHẶN ADMIN: Chỉ duy nhất Giáo viên mới được vào trang Chấm điểm
if (Auth::user()['role'] !== 'teacher') {
    die("<div style='text-align:center; padding: 50px; font-family: sans-serif;'>
            <h2 style='color: #dc2626;'>Lỗi 403: Không có quyền truy cập</h2>
            <p>Trang Chấm điểm chỉ dành riêng cho Giảng viên.</p>
            <a href='/Edura/public/trang_chu.php' class='btn btn-primary'>Quay lại Trang chủ</a>
         </div>");
}

$user = Auth::user();
$message = $_GET['msg'] ?? '';

// ==========================================
// 1. LẤY BỘ MÔN CỦA GIẢNG VIÊN
// ==========================================
$stmtUser = getDB()->prepare("SELECT department FROM users WHERE id = ?");
$stmtUser->execute([$user['id']]);
$teacherDept = trim((string)$stmtUser->fetchColumn());
$topics = array_filter(array_map('trim', preg_split('/[,;]/', $teacherDept)));

// ==========================================
// 2. LẤY DANH SÁCH BÀI NỘP (LỌC THEO CHUYÊN MÔN)
// ==========================================
if (!empty($topics)) {
    $inQuery = implode(',', array_fill(0, count($topics), '?'));
    $sql = "
        SELECT s.*, q.content AS question_content, q.topic, u.full_name AS student_name, 
               (SELECT score FROM evaluations WHERE submission_id = s.id ORDER BY id DESC LIMIT 1) AS score
        FROM submissions s
        JOIN questions q ON q.id = s.question_id
        JOIN users u ON u.id = s.user_id
        WHERE q.topic IN ($inQuery)
        ORDER BY s.id DESC
    ";
    $stmt = getDB()->prepare($sql);
    $stmt->execute($topics);
    $submissions = $stmt->fetchAll();
} else {
    $submissions = [];
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Chấm điểm - Edura AI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background-color: #f4f7f6; }
        
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }
        
        .page-title {
            font-weight: 800;
            color: #1e293b;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* Bảng dữ liệu hiện đại */
        .table-custom {
            background: #ffffff;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0,0,0,0.03);
            margin-bottom: 0;
        }
        
        .table-custom thead { background-color: #f8fafc; }
        
        .table-custom th {
            font-weight: 700;
            color: #64748b;
            text-transform: uppercase;
            font-size: 0.8rem;
            letter-spacing: 0.5px;
            padding: 15px 20px;
            border-bottom: 2px solid #e2e8f0;
        }
        
        .table-custom td {
            padding: 15px 20px;
            vertical-align: middle;
            border-bottom: 1px solid #f1f5f9;
        }
        
        .table-custom tbody tr { transition: all 0.2s ease; }
        .table-custom tbody tr:hover { background-color: #f8fafc; transform: scale(1.001); }

        /* Trạng thái Điểm */
        .status-badge {
            padding: 6px 12px;
            border-radius: 8px;
            font-weight: 700;
            font-size: 0.8rem;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        
        .status-graded { background-color: #dcfce7; color: #166534; } /* Xanh lá cho điểm >= 5 */
        .status-danger { background-color: #fee2e2; color: #dc2626; } /* Đỏ cho điểm < 5 */
        .status-pending { background-color: #fef3c7; color: #d97706; } /* Vàng cho chưa chấm */

        /* Nút Chấm AI */
        .btn-ai {
            background: linear-gradient(135deg, #f59e0b, #f97316);
            color: white;
            font-weight: 700;
            border: none;
            border-radius: 10px;
            padding: 10px 20px;
            box-shadow: 0 4px 15px rgba(249, 115, 22, 0.3);
            transition: all 0.3s;
        }
        
        .btn-ai:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(249, 115, 22, 0.4);
            color: white;
        }
        
        .btn-ai:disabled { background: #cbd5e1; box-shadow: none; transform: none; color: #64748b; }
        
        /* Nút Xem */
        .btn-view {
            border: 1px solid #cbd5e1;
            color: #475569;
            font-weight: 600;
            border-radius: 8px;
            padding: 6px 15px;
            transition: 0.2s;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-view:hover { background: #f1f5f9; color: #1e293b; border-color: #94a3b8; }
    </style>
</head>
<body>

    <?php require __DIR__ . '/../../src/Navbar.php'; ?>

    <div class="wrapper">
        <?php require __DIR__ . '/../../src/Sidebar.php'; ?>
        
        <div class="main-content">
            
            <div class="page-header">
                <h3 class="page-title"><i class="fas fa-clipboard-check text-primary"></i> Danh sách bài nộp</h3>
                <button id="btn-cham-hang-loat" class="btn btn-ai" onclick="chamHangLoat()" <?= empty($topics) ? 'disabled' : '' ?>>
                    <i class="fas fa-bolt me-2"></i> Chấm tất cả bài chưa có điểm
                </button>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success fw-bold rounded-3 border-0 shadow-sm"><i class="fas fa-check-circle me-2"></i><?= htmlspecialchars($message) ?></div>
            <?php endif; ?>

            <?php if (empty($topics)): ?>
                <div class="alert alert-danger fw-bold rounded-3 border-0 shadow-sm">
                    <i class="fas fa-exclamation-triangle me-2"></i> Tài khoản của bạn chưa được cấu hình Bộ môn / Chuyên môn. Vui lòng liên hệ Admin.
                </div>
            <?php endif; ?>
            
            <div class="table-responsive">
                <table class="table table-custom">
                    <thead>
                        <tr>
                            <th style="width: 10%;">Mã bài</th>
                            <th style="width: 25%;">Học viên</th>
                            <th style="width: 25%;">Chủ đề</th>
                            <th style="width: 15%;">Điểm AI</th>
                            <th style="width: 25%;">Hành động</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($submissions)): ?>
                            <tr>
                                <td colspan="5" class="text-center py-5 text-muted">
                                    <i class="fas fa-inbox fa-3x mb-3 text-secondary opacity-50"></i>
                                    <h5 class="fw-bold">Chưa có bài nộp nào</h5>
                                    <p class="mb-0">Chưa có học viên nào nộp bài thuộc chuyên môn của bạn.</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($submissions as $s): ?>
                                <tr>
                                    <td><span class="fw-bold text-secondary">#<?= $s['id'] ?></span></td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="bg-primary text-white rounded-circle d-flex justify-content-center align-items-center" style="width: 35px; height: 35px; font-weight: bold;">
                                                <?= mb_substr($s['student_name'] ?? 'H', 0, 1) ?>
                                            </div>
                                            <span class="fw-bold text-dark"><?= htmlspecialchars($s['student_name'] ?? 'N/A') ?></span>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border px-2 py-1" style="font-size: 0.85rem;">
                                            <?= htmlspecialchars($s['topic'] ?? 'N/A') ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($s['score'] !== null): ?>
                                            <?php 
                                                // Điểm >= 5: Xanh lá, Điểm < 5: Đỏ
                                                $scoreVal = floatval($s['score']);
                                                $badgeClass = ($scoreVal >= 5.0) ? 'status-graded' : 'status-danger'; 
                                            ?>
                                            <span class="status-badge <?= $badgeClass ?>">
                                                <?= number_format($scoreVal, 1) ?>/10
                                            </span>
                                        <?php else: ?>
                                            <span class="status-badge status-pending">
                                                <i class="fas fa-clock"></i> Chưa chấm
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="../hoc_vien/ket_qua.php?id=<?= $s['id'] ?>" class="btn btn-view">
                                            <i class="fas fa-eye me-1"></i> Xem chi tiết
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        </div>
    </div>

    <script>
        async function chamHangLoat() {
            if (!confirm("Hệ thống sẽ dùng AI để chấm tất cả bài nộp chưa có điểm thuộc chuyên môn của bạn. Bạn có chắc chắn muốn tiếp tục?")) return;
            
            const btn = document.getElementById('btn-cham-hang-loat');
            btn.disabled = true;
            btn.innerHTML = `<span class="spinner-border spinner-border-sm me-2"></span> AI đang chấm, vui lòng đợi...`;

            try {
                const response = await fetch('../api/cham_diem_hang_loat.php', { method: 'POST' });
                const result = await response.json();
                
                if (result.success) {
                    alert(result.message);
                    window.location.href = window.location.pathname + '?msg=' + encodeURIComponent(result.message);
                } else {
                    alert("Lỗi: " + result.error);
                    btn.disabled = false;
                    btn.innerHTML = `<i class="fas fa-bolt me-2"></i> Chấm tất cả bài chưa có điểm`;
                }
            } catch (error) {
                alert("Lỗi kết nối đến server!");
                btn.disabled = false;
                btn.innerHTML = `<i class="fas fa-bolt me-2"></i> Chấm tất cả bài chưa có điểm`;
            }
        }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>