<?php
spl_autoload_register(function ($class) {
    $prefix = 'Smalot\\PdfParser\\';
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }
    
    $relative_class = substr($class, $len);
    
    // Các đường dẫn có thể có tùy thuộc vào cách bạn giải nén
    $possible_paths = [
        __DIR__ . '/pdfparser/src/' . str_replace('\\', '/', $relative_class) . '.php',
        __DIR__ . '/pdfparser/src/Smalot/PdfParser/' . str_replace('\\', '/', $relative_class) . '.php',
        __DIR__ . '/pdfparser/' . str_replace('\\', '/', $relative_class) . '.php'
    ];
    
    foreach ($possible_paths as $file) {
        if (file_exists($file)) {
            require $file;
            return;
        }
    }
});