<?php
$currentUser = Auth::user();
?>
<nav class="navbar navbar-expand-lg navbar-dark shadow-sm sticky-top" style="background: linear-gradient(135deg, #4e54c8, #8f94fb); height: 60px;">
    <div class="container-fluid px-4">
        <span class="navbar-brand mb-0 h1"></span> <!-- Để trống cho cân đối -->
        
        <div class="d-flex align-items-center ms-auto">
            <div class="text-white me-4 d-none d-md-block text-end">
                <div class="fw-bold lh-1" style="font-size: 15px;"><?= htmlspecialchars($currentUser['full_name']) ?></div>
                <small class="text-white-50" style="font-size: 12px;"><?= strtoupper($currentUser['role']) ?></small>
            </div>
            
            <div class="avatar me-3"><?= strtoupper(substr($currentUser['full_name'], 0, 1)) ?></div>
            
            <a href="/Edura/public/dang_xuat.php" class="btn btn-outline-light btn-sm rounded-pill px-3">
                <i class="fas fa-sign-out-alt me-1"></i> Đăng xuất
            </a>
        </div>
    </div>
</nav>