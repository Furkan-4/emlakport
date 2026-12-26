<?php

declare(strict_types=1);

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'core' . DIRECTORY_SEPARATOR . 'Database.php';
require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'core' . DIRECTORY_SEPARATOR . 'ApiApp.php';

use EmlakCore\ApiApp;
use EmlakCore\Database;

$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

function emlakBaseUrl(): string
{
    $forwardedProto = $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '';
    $isHttps = ($forwardedProto === 'https') || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    $scheme = $isHttps ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost:8000';
    return $scheme . '://' . $host;
}

// 1) REST API istekleri
if ($uri === '/api' || str_starts_with($uri, '/api/')) {
    $app = new ApiApp();
    $app->handle($method, $uri);
    exit;
}

// 2) robots.txt
if ($uri === '/robots.txt') {
    header('Content-Type: text/plain; charset=utf-8');
    $base = emlakBaseUrl();
    echo "User-agent: *\nAllow: /\nDisallow: /panel\nDisallow: /api/\nSitemap: {$base}/sitemap.xml\n";
    exit;
}

// 3) Dinamik sitemap.xml (SEO)
if ($uri === '/sitemap.xml') {
    header('Content-Type: application/xml; charset=utf-8');
    $base = emlakBaseUrl();
    $urls = [
        ['loc' => $base . '/', 'priority' => '1.0', 'changefreq' => 'daily', 'lastmod' => date('Y-m-d')],
        ['loc' => $base . '/ilanlar', 'priority' => '0.9', 'changefreq' => 'daily', 'lastmod' => date('Y-m-d')],
    ];
    try {
        $pdo = Database::getConnection();
        $rows = $pdo->query('SELECT id, updated_at, created_at FROM ilanlar WHERE deleted_at IS NULL AND aktif = 1 ORDER BY id DESC')->fetchAll();
        foreach ($rows as $r) {
            $rawDate = (string) ($r['updated_at'] ?: $r['created_at'] ?: '');
            $lastmod = $rawDate ? date('Y-m-d', strtotime($rawDate)) : date('Y-m-d');
            $urls[] = [
                'loc' => $base . '/ilanlar/' . (int) $r['id'],
                'priority' => '0.8',
                'changefreq' => 'weekly',
                'lastmod' => $lastmod,
            ];
        }
    } catch (\Throwable $e) {
        // DB erişilemezse sadece temel sayfaları döndür
    }

    echo "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
    echo "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
    foreach ($urls as $u) {
        echo "  <url>\n";
        echo '    <loc>' . htmlspecialchars($u['loc'], ENT_XML1, 'UTF-8') . "</loc>\n";
        echo '    <lastmod>' . $u['lastmod'] . "</lastmod>\n";
        echo '    <changefreq>' . $u['changefreq'] . "</changefreq>\n";
        echo '    <priority>' . $u['priority'] . "</priority>\n";
        echo "  </url>\n";
    }
    echo "</urlset>\n";
    exit;
}

// 4) Yüklenen medya dosyaları (/storage/...)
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

// 5) Derlenmiş Vue.js Frontend (frontend/dist)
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
        if (str_starts_with($requested, 'assets/')) {
            header('Cache-Control: public, max-age=31536000, immutable');
        } elseif ($requested === 'index.html') {
            header('Cache-Control: no-cache, must-revalidate');
        } else {
            header('Cache-Control: public, max-age=3600');
        }
        readfile($staticFile);
        exit;
    }

    // Vue Router SPA history fallback + WhatsApp/SEO dinamik Open Graph meta etiketleri
    $indexHtml = $distDir . DIRECTORY_SEPARATOR . 'index.html';
    if (is_file($indexHtml)) {
        $html = file_get_contents($indexHtml);
        $base = emlakBaseUrl();

        if ($html !== false && preg_match('#^/ilanlar/(\d+)/?$#', $uri, $m)) {
            $ilanId = (int) $m[1];
            try {
                $pdo = Database::getConnection();
                $stmt = $pdo->prepare('SELECT id, baslik, aciklama, fiyat, tur, sehir, ilce, oda_sayisi, m2_net, m2_brut FROM ilanlar WHERE id = ? AND deleted_at IS NULL AND aktif = 1 LIMIT 1');
                $stmt->execute([$ilanId]);
                $ilan = $stmt->fetch();

                if ($ilan) {
                    $pStmt = $pdo->prepare('SELECT dosya_adi, harici_url FROM ilan_fotolar WHERE ilan_id = ? ORDER BY sira ASC, id ASC LIMIT 1');
                    $pStmt->execute([$ilanId]);
                    $foto = $pStmt->fetch();

                    $siteAdiRow = $pdo->query("SELECT ayar_deger FROM site_ayarlari WHERE ayar_anahtar = 'site_adi' LIMIT 1")->fetchColumn();
                    $siteAdi = $siteAdiRow ? (string) $siteAdiRow : 'EmlakPort';

                    $turEtiket = $ilan['tur'] === 'kiralik' ? 'Kiralık' : 'Satılık';
                    $fiyatStr = number_format((float) $ilan['fiyat'], 0, ',', '.') . ' ₺';
                    $konum = trim(implode(', ', array_filter([$ilan['ilce'], $ilan['sehir']])));
                    $title = "{$turEtiket} - {$ilan['baslik']} ({$fiyatStr}) | {$siteAdi}";

                    $detayParcalar = array_filter([
                        $konum,
                        $fiyatStr,
                        $ilan['oda_sayisi'] ? (string) $ilan['oda_sayisi'] : null,
                        ($ilan['m2_net'] ?: $ilan['m2_brut']) ? (($ilan['m2_net'] ?: $ilan['m2_brut']) . ' m²') : null,
                    ]);
                    $descText = implode(' · ', $detayParcalar) . ' — ' . trim((string) preg_replace('/\s+/', ' ', strip_tags((string) $ilan['aciklama'])));
                    if (function_exists('mb_substr')) {
                        $desc = mb_substr($descText, 0, 160, 'UTF-8');
                    } else {
                        $desc = substr($descText, 0, 160);
                    }

                    $imageUrl = '';
                    if ($foto) {
                        if (!empty($foto['harici_url']) && str_starts_with((string) $foto['harici_url'], 'http')) {
                            $imageUrl = (string) $foto['harici_url'];
                        } elseif (!empty($foto['dosya_adi'])) {
                            $imageUrl = $base . '/storage/ilanlar/' . $foto['dosya_adi'];
                        }
                    }

                    $pageUrl = $base . '/ilanlar/' . $ilanId;
                    $eTitle = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
                    $eDesc = htmlspecialchars($desc, ENT_QUOTES, 'UTF-8');
                    $eUrl = htmlspecialchars($pageUrl, ENT_QUOTES, 'UTF-8');
                    $eSite = htmlspecialchars($siteAdi, ENT_QUOTES, 'UTF-8');

                    $ogTags = "\n    <meta property=\"og:type\" content=\"article\" />"
                        . "\n    <meta property=\"og:site_name\" content=\"{$eSite}\" />"
                        . "\n    <meta property=\"og:title\" content=\"{$eTitle}\" />"
                        . "\n    <meta property=\"og:description\" content=\"{$eDesc}\" />"
                        . "\n    <meta property=\"og:url\" content=\"{$eUrl}\" />"
                        . "\n    <meta name=\"twitter:card\" content=\"summary_large_image\" />"
                        . "\n    <meta name=\"twitter:title\" content=\"{$eTitle}\" />"
                        . "\n    <meta name=\"twitter:description\" content=\"{$eDesc}\" />";

                    if ($imageUrl !== '') {
                        $eImg = htmlspecialchars($imageUrl, ENT_QUOTES, 'UTF-8');
                        $ogTags .= "\n    <meta property=\"og:image\" content=\"{$eImg}\" />"
                            . "\n    <meta name=\"twitter:image\" content=\"{$eImg}\" />";
                    }

                    $html = preg_replace('#<title>.*?</title>#is', "<title>{$eTitle}</title>", $html, 1) ?: $html;
                    $html = preg_replace('#<meta\s+name="description"\s+content="[^"]*"\s*/?>#is', "<meta name=\"description\" content=\"{$eDesc}\" />", $html, 1) ?: $html;
                    $html = str_replace('</head>', $ogTags . "\n  </head>", $html);
                }
            } catch (\Throwable $e) {
                // Hata olursa varsayılan HTML'i gönder
            }
        }

        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-cache, must-revalidate');
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        echo $html;
        exit;
    }
}

http_response_code(200);
header('Content-Type: application/json; charset=utf-8');
echo json_encode([
    'basarili' => true,
    'mesaj' => 'Emlak Sitesi API çalışıyor. Frontend henüz derlenmediyse http://localhost:5173 üzerinden açabilirsiniz.',
], JSON_UNESCAPED_UNICODE);
