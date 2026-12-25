<?php

declare(strict_types=1);

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'core' . DIRECTORY_SEPARATOR . 'Database.php';
require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'core' . DIRECTORY_SEPARATOR . 'ApiApp.php';

use EmlakCore\ApiApp;

$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

// 1) REST API istekleri
if ($uri === '/api' || str_starts_with($uri, '/api/')) {
    $app = new ApiApp();
    $app->handle($method, $uri);
    exit;
}

// 2) Yüklenen medya dosyaları (/storage/...)
if (str_starts_with($uri, '/storage/')) {
    $rel = ltrim(substr($uri, strlen('/storage/')), '/');
    $dataDir = getenv('DATA_DIR');
    $storageRoot = ($dataDir && trim($dataDir) !== '')
        ? rtrim($dataDir, '/\\') . DIRECTORY_SEPARATOR . 'uploads'
        : dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'public';
    $baseDir = realpath($storageRoot);
    $filePath = $baseDir ? realpath($baseDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel)) : false;

    if ($baseDir && $filePath && str_starts_with($filePath, $baseDir) && is_file($filePath)) {
        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $mimeTypes = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
            'svg' => 'image/svg+xml',
        ];
        header('Content-Type: ' . ($mimeTypes[$ext] ?? 'application/octet-stream'));
        header('Cache-Control: public, max-age=86400');
        readfile($filePath);
        exit;
    }

    http_response_code(404);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['basarili' => false, 'mesaj' => 'Dosya bulunamadı.']);
    exit;
}

// 3) Derlenmiş Vue.js Frontend (frontend/dist) - tek sunucu ile tam kullanım
$distDir = realpath(dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'frontend' . DIRECTORY_SEPARATOR . 'dist');
if ($distDir) {
    $requested = $uri === '/' ? 'index.html' : ltrim($uri, '/');
    $staticFile = realpath($distDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $requested));

    if ($staticFile && str_starts_with($staticFile, $distDir) && is_file($staticFile)) {
        $ext = strtolower(pathinfo($staticFile, PATHINFO_EXTENSION));
        $mimeTypes = [
            'html' => 'text/html; charset=utf-8',
            'js' => 'application/javascript; charset=utf-8',
            'mjs' => 'application/javascript; charset=utf-8',
            'css' => 'text/css; charset=utf-8',
            'svg' => 'image/svg+xml',
            'png' => 'image/png',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            'ico' => 'image/x-icon',
            'json' => 'application/json; charset=utf-8',
            'woff2' => 'font/woff2',
            'woff' => 'font/woff',
        ];
        header('Content-Type: ' . ($mimeTypes[$ext] ?? 'application/octet-stream'));
        readfile($staticFile);
        exit;
    }

    // Vue Router SPA history fallback
    $indexHtml = $distDir . DIRECTORY_SEPARATOR . 'index.html';
    if (is_file($indexHtml)) {
        header('Content-Type: text/html; charset=utf-8');
        readfile($indexHtml);
        exit;
    }
}

http_response_code(200);
header('Content-Type: application/json; charset=utf-8');
echo json_encode([
    'basarili' => true,
    'mesaj' => 'Emlak Sitesi API çalışıyor. Frontend henüz derlenmediyse http://localhost:5173 üzerinden açabilirsiniz.',
], JSON_UNESCAPED_UNICODE);
