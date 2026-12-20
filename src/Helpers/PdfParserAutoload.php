
<?php

/**
 * Đăng ký autoload cho thư viện Smalot PdfParser.
 */

$vendorAutoload = dirname(__DIR__, 2) . '/vendor/autoload.php';

if (!file_exists($vendorAutoload)) {
    throw new RuntimeException('Không tìm thấy vendor/autoload.php.');
}

require_once $vendorAutoload;

spl_autoload_register(static function (string $class): void {
    $prefix = 'Smalot\\PdfParser\\';

    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }

    $relativeClass = substr($class, strlen($prefix));
    $file = dirname(__DIR__, 2)
        . '/vendor/pdfparser/src/Smalot/PdfParser/'
        . str_replace('\\', DIRECTORY_SEPARATOR, $relativeClass)
        . '.php';

    if (is_file($file)) {
        require_once $file;
    }
});
