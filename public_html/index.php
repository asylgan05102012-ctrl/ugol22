<?php
// Единая точка входа
if (PHP_SAPI === 'cli-server') {
    $f = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (is_file($f)) return false;
}
require dirname(__DIR__) . '/app/core.php';
require APP . '/site.php';
$path = rawurldecode((string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
$host = $_SERVER['HTTP_HOST'] ?? '';
if (stripos($host, 'www.') === 0) { header('Location: ' . base() . $path, true, 301); exit; }
if ($path === '/admin' || strpos($path, '/admin/') === 0) { require APP . '/admin.php'; admin_run($path); exit; }
site_run($path);
