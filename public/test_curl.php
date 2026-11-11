<?php
echo "<h2>Kiểm tra cURL</h2>";
if (function_exists('curl_init')) {
    echo "<p style='color:green;font-weight:bold'>✅ Thành công: Hàm curl_init() đã tồn tại. Bạn có thể chạy AI được rồi!</p>";
} else {
    echo "<p style='color:red;font-weight:bold'>❌ Thất bại: Hàm curl_init() vẫn chưa có.</p>";
}

echo "<h3>Thông tin cấu hình:</h3>";
echo "File php.ini đang dùng: <b>" . php_ini_loaded_file() . "</b><br>";
echo "Thư mục extension: <b>" . ini_get('extension_dir') . "</b><br>";
echo "Các extension đã load: <br><pre>";
print_r(get_loaded_extensions());
echo "</pre>";
?>