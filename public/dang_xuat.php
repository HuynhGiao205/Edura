<?php
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../src/Auth.php';

Auth::logout();

header('Location: dang_nhap.php');
exit;