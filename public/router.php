<?php
declare(strict_types=1);

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
if ($path === '/' || $path === '/index.html') {
    echo str_replace('</body>', '<script src="assets/js/labels.js"></script></body>', file_get_contents(__DIR__ . '/index.html'));
    return true;
}
if (is_file(__DIR__ . $path)) {
    return false;
}
require __DIR__ . '/index.php';
