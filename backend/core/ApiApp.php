<?php

declare(strict_types=1);

namespace EmlakCore;

use PDO;

class ApiApp
{
    private PDO $pdo;
    private string $storagePublicPath;

    public function __construct()
    {
        $this->pdo = Database::getConnection();
        $dataDir = getenv('DATA_DIR');
        $this->storagePublicPath = ($dataDir && trim($dataDir) !== '')
            ? rtrim($dataDir, '/\\') . DIRECTORY_SEPARATOR . 'uploads'
            : dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'public';
        if (!is_dir($this->storagePublicPath . DIRECTORY_SEPARATOR . 'ilanlar')) {
            mkdir($this->storagePublicPath . DIRECTORY_SEPARATOR . 'ilanlar', 0775, true);
        }
        if (!is_dir($this->storagePublicPath . DIRECTORY_SEPARATOR . 'emlakci')) {
            mkdir($this->storagePublicPath . DIRECTORY_SEPARATOR . 'emlakci', 0775, true);
        }
    }

    public function handle(string $method, string $path): void
    {
        $this->setCorsHeaders();

        if ($method === 'OPTIONS') {
            http_response_code(204);
            return;
        }

        // Laravel tarzı _method desteği (multipart ve JSON PUT/PATCH)
        if ($method === 'POST') {
            $override = $_POST['_method'] ?? null;
            if ($override === null && str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')) {
                $jsonBody = $this->getInput();
                $override = $jsonBody['_method'] ?? null;
            }
            if ($override !== null) {
                $upper = strtoupper((string) $override);
                if (in_array($upper, ['PUT', 'PATCH', 'DELETE'], true)) {
                    $method = $upper;
                }
            }
        }

        // /api prefix'ini temizle
        $route = preg_replace('#^/api#', '', $path);
        $route = '/' . trim((string) $route, '/');

        try {
            // Health & Public Settings
            if ($method === 'GET' && $route === '/health') {
                $this->json([
                    'basarili' => true,
                    'durum' => 'calisiyor',
                    'veritabani' => Database::getDriver(),
                    'kalici' => Database::isPersistent(),
                    'uyari' => Database::getFallbackReason(),
                ]);
                return;
            }
            if ($method === 'GET' && $route === '/ayarlar') {
                $this->getAyarlar();
                return;
            }
            if ($method === 'GET' && $route === '/anasayfa-ozet') {
                $this->anasayfaOzet();
                return;
            }

            // Auth Public (rate-limited)
            if ($method === 'POST' && $route === '/giris') {
                if (!$this->checkRateLimit('giris', 20, 600)) return;
                $this->giris();
                return;
            }
            if ($method === 'POST' && $route === '/kayit') {
                if (!$this->checkRateLimit('kayit', 10, 1800)) return;
                $this->kayit();
                return;
            }
            if ($method === 'POST' && $route === '/sifremi-unuttum') {
                if (!$this->checkRateLimit('reset_req', 6, 900)) return;
                $this->sifremiUnuttum();
                return;
            }
            if ($method === 'POST' && $route === '/sifre-sifirla') {
                if (!$this->checkRateLimit('reset_conf', 10, 900)) return;
                $this->sifreSifirla();
                return;
            }

            // İlanlar Public
            if ($method === 'GET' && $route === '/ilanlar') {
                $this->ilanlarIndex();
                return;
            }
            if ($method === 'GET' && $route === '/ilanlar/one-cikanlar') {
                $this->oneCikanlar();
                return;
            }
            if ($method === 'GET' && preg_match('#^/ilanlar/(\d+)/benzer$#', $route, $m)) {
                $this->benzerIlanlar((int) $m[1]);
                return;
            }
            if ($method === 'GET' && preg_match('#^/ilanlar/(\d+)$#', $route, $m)) {
                $this->ilanShow((int) $m[1]);
                return;
            }

            // Müşteri Talebi Public (rate-limited)
            if ($method === 'POST' && $route === '/talepler') {
                if (!$this->checkRateLimit('talep', 15, 600)) return;
                $this->talepOlustur();
                return;
            }

            // ─── KORUMALI ROTLAR (AUTH GEREKLİ) ────────────────────────────────
            $user = $this->authenticate();
            if (!$user) {
                $this->json(['basarili' => false, 'mesaj' => 'Oturum açmanız gerekmektedir.'], 401);
                return;
            }

            if ($method === 'POST' && $route === '/cikis') {
                $this->cikis();
                return;
            }
            if ($method === 'GET' && $route === '/profil') {
                $this->profil($user);
                return;
            }
            if ($method === 'POST' && $route === '/profil/guncelle') {
                $this->profilGuncelle($user);
                return;
            }

            // Panel
            if ($method === 'GET' && $route === '/panel/istatistikler') {
                $this->panelIstatistikler($user);
                return;
            }
            if ($method === 'GET' && $route === '/panel/ilanlar') {
                $this->benimIlanlarim($user);
                return;
            }
            if ($method === 'GET' && $route === '/panel/talepler') {
                $this->panelTalepler($user);
                return;
            }
            if ($method === 'PATCH' && preg_match('#^/panel/talepler/(\d+)$#', $route, $m)) {
                $this->talepDurumGuncelle($user, (int) $m[1]);
                return;
            }
            if ($method === 'DELETE' && preg_match('#^/panel/talepler/(\d+)$#', $route, $m)) {
                $this->talepSil($user, (int) $m[1]);
                return;
            }
            if ($method === 'PUT' && $route === '/panel/ayarlar') {
                $this->ayarlarGuncelle($user);
                return;
            }

            // ─── YÖNETİCİ (ADMIN) ROTLARI ──────────────────────────────────────
            if (str_starts_with($route, '/admin/')) {
                if (!$this->isAdmin($user)) {
                    $this->json(['basarili' => false, 'mesaj' => 'Bu işlem için yönetici (admin) yetkisi gereklidir.'], 403);
                    return;
                }
                if ($method === 'GET' && $route === '/admin/ozet') {
                    $this->adminOzet();
                    return;
                }
                if ($method === 'GET' && $route === '/admin/kullanicilar') {
                    $this->adminKullanicilar();
                    return;
                }
                if ($method === 'PATCH' && preg_match('#^/admin/kullanicilar/(\d+)/durum$#', $route, $m)) {
                    $this->adminKullaniciDurum($user, (int) $m[1]);
                    return;
                }
                if ($method === 'PATCH' && preg_match('#^/admin/kullanicilar/(\d+)/rol$#', $route, $m)) {
                    $this->adminKullaniciRol($user, (int) $m[1]);
                    return;
                }
                if ($method === 'DELETE' && preg_match('#^/admin/kullanicilar/(\d+)$#', $route, $m)) {
                    $this->adminKullaniciSil($user, (int) $m[1]);
                    return;
                }
                if ($method === 'GET' && preg_match('#^/admin/kullanicilar/(\d+)/ilanlar$#', $route, $m)) {
                    $this->adminKullaniciIlanlari((int) $m[1]);
                    return;
                }
                if ($method === 'GET' && $route === '/admin/ilanlar') {
                    $this->adminIlanlar();
                    return;
                }
                if ($method === 'DELETE' && $route === '/admin/demo-temizle') {
                    $this->adminDemoTemizle();
                    return;
                }
            }

            // İlan CRUD
            if ($method === 'POST' && $route === '/ilanlar') {
                $this->ilanStore($user);
                return;
            }
            if ($method === 'PUT' && preg_match('#^/ilanlar/(\d+)$#', $route, $m)) {
                $this->ilanUpdate($user, (int) $m[1]);
                return;
            }
            if ($method === 'DELETE' && preg_match('#^/ilanlar/(\d+)$#', $route, $m)) {
                $this->ilanDestroy($user, (int) $m[1]);
                return;
            }
            if ($method === 'PATCH' && preg_match('#^/ilanlar/(\d+)/durum$#', $route, $m)) {
                $this->ilanDurumDegistir($user, (int) $m[1]);
                return;
            }
            if ($method === 'PATCH' && preg_match('#^/ilanlar/(\d+)/one-cikan$#', $route, $m)) {
                $this->ilanOneCikanDegistir($user, (int) $m[1]);
                return;
            }

            // Fotoğraflar
            if ($method === 'POST' && preg_match('#^/ilanlar/(\d+)/fotolar$#', $route, $m)) {
                $this->fotoStore($user, (int) $m[1]);
                return;
            }
            if ($method === 'DELETE' && preg_match('#^/fotolar/(\d+)$#', $route, $m)) {
                $this->fotoDestroy($user, (int) $m[1]);
                return;
            }
            if ($method === 'PUT' && preg_match('#^/ilanlar/(\d+)/fotolar/sira$#', $route, $m)) {
                $this->fotoSiraGuncelle($user, (int) $m[1]);
                return;
            }

            $this->json(['basarili' => false, 'mesaj' => 'Endpoint bulunamadı: ' . $method . ' ' . $route], 404);
        } catch (\Throwable $e) {
            error_log('[EmlakPort API] ' . $method . ' ' . $route . ' -> ' . $e->getMessage());
            $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
            $isLocal = str_starts_with($host, '127.0.0.1') || str_starts_with($host, 'localhost');
            $payload = [
                'basarili' => false,
                'mesaj' => 'Sunucu hatası oluştu. Lütfen biraz sonra tekrar deneyin.',
            ];
            if ($isLocal) {
                $payload['detay'] = $e->getMessage();
            }
            $this->json($payload, 500);
        }
    }

    // ─── AUTH HANDLERS ──────────────────────────────────────────────────────────

    private function giris(): void
    {
        $input = $this->getInput();
        $email = trim((string) ($input['email'] ?? ''));
        $password = (string) ($input['password'] ?? '');

        $errors = [];
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = ['Geçerli bir e-posta adresi giriniz.'];
        }
        if (strlen($password) < 6) {
            $errors['password'] = ['Şifre en az 6 karakter olmalıdır.'];
        }
        if ($errors) {
            $this->json(['basarili' => false, 'mesaj' => 'Doğrulama hatası.', 'hatalar' => $errors], 422);
            return;
        }

        $stmt = $this->pdo->prepare('SELECT * FROM emlakciler WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $emlakci = $stmt->fetch();

        if (!$emlakci || !password_verify($password, $emlakci['password'])) {
            $this->json(['basarili' => false, 'mesaj' => 'E-posta veya şifre hatalı.'], 401);
            return;
        }
        if (!(int) $emlakci['aktif']) {
            $this->json(['basarili' => false, 'mesaj' => 'Hesabınız aktif değil.'], 403);
            return;
        }

        $token = $this->createToken((int) $emlakci['id']);

        $this->json([
            'basarili' => true,
            'mesaj' => 'Giriş başarılı.',
            'token' => $token,
            'emlakci' => $this->formatEmlakci($emlakci),
        ]);
    }

    private function kayit(): void
    {
        $input = $this->getInput();
        $ad = trim((string) ($input['ad'] ?? ''));
        $soyad = trim((string) ($input['soyad'] ?? ''));
        $email = trim((string) ($input['email'] ?? ''));
        $telefon = trim((string) ($input['telefon'] ?? ''));
        $password = (string) ($input['password'] ?? '');

        $errors = [];
        if ($ad === '') $errors['ad'] = ['Ad zorunludur.'];
        if ($soyad === '') $errors['soyad'] = ['Soyad zorunludur.'];
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = ['Geçerli bir e-posta adresi giriniz.'];
        }
        if (strlen($password) < 6) {
            $errors['password'] = ['Şifre en az 6 karakter olmalıdır.'];
        }
        if ($errors) {
            $this->json(['basarili' => false, 'mesaj' => 'Doğrulama hatası.', 'hatalar' => $errors], 422);
            return;
        }

        $exists = $this->pdo->prepare('SELECT id FROM emlakciler WHERE email = ?');
        $exists->execute([$email]);
        if ($exists->fetch()) {
            $this->json([
                'basarili' => false,
                'mesaj' => 'Bu e-posta adresi zaten kayıtlı.',
                'hatalar' => ['email' => ['Bu e-posta adresi zaten kullanılıyor.']],
            ], 422);
            return;
        }

        $now = date('Y-m-d H:i:s');
        $cleanWa = preg_replace('/\D+/', '', $telefon);
        if ($cleanWa && !str_starts_with($cleanWa, '90')) {
            $cleanWa = '90' . ltrim($cleanWa, '0');
        }

        $stmt = $this->pdo->prepare("
            INSERT INTO emlakciler (ad, soyad, unvan, email, password, telefon, whatsapp, rol, aktif, created_at, updated_at)
            VALUES (?, ?, 'Gayrimenkul Danışmanı', ?, ?, ?, ?, 'danisman', 1, ?, ?)
        ");
        $stmt->execute([$ad, $soyad, $email, password_hash($password, PASSWORD_BCRYPT), $telefon ?: null, $cleanWa ?: null, $now, $now]);
        $id = (int) $this->pdo->lastInsertId();

        $emlakci = $this->pdo->query("SELECT * FROM emlakciler WHERE id = {$id}")->fetch();
        $token = $this->createToken($id);

        $this->json([
            'basarili' => true,
            'mesaj' => 'Kayıt başarılı. Hoş geldiniz!',
            'token' => $token,
            'emlakci' => $this->formatEmlakci($emlakci),
        ], 201);
    }

    private function sifremiUnuttum(): void
    {
        $input = $this->getInput();
        $email = trim((string) ($input['email'] ?? ''));

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->json(['basarili' => false, 'mesaj' => 'Lütfen geçerli bir e-posta adresi giriniz.'], 422);
            return;
        }

        $stmt = $this->pdo->prepare('SELECT id, ad, email FROM emlakciler WHERE email = ? AND aktif = 1 LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        // Kullanıcı var mı bilgisini dışarı sızdırmadan güvenli mesaj ver
        if (!$user) {
            $this->json([
                'basarili' => true,
                'eposta_gonderildi' => true,
                'mesaj' => 'Bu e-posta adresi sistemimizde kayıtlıysa 6 haneli sıfırlama kodu gönderildi.',
            ]);
            return;
        }

        // Eski kullanılmamış kodları iptal et
        $this->pdo->prepare('UPDATE password_resets SET used = 1 WHERE email = ?')->execute([$email]);

        $code = (string) random_int(100000, 999999);
        $codeHash = password_hash($code, PASSWORD_BCRYPT);
        $expiresAt = time() + 1800; // 30 dakika

        $this->pdo->prepare('INSERT INTO password_resets (email, code_hash, expires_at, used, created_at) VALUES (?, ?, ?, 0, ?)')
            ->execute([$email, $codeHash, $expiresAt, date('Y-m-d H:i:s')]);

        $sent = $this->sendResetEmail($email, (string) $user['ad'], $code);

        $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
        $isLocal = str_starts_with($host, '127.0.0.1') || str_starts_with($host, 'localhost');
        $showCode = $isLocal || in_array(strtolower((string) (getenv('SHOW_RESET_CODE') ?: '')), ['1', 'true', 'yes'], true);

        $payload = [
            'basarili' => true,
            'eposta_gonderildi' => $sent,
            'mesaj' => $sent
                ? '6 haneli doğrulama kodu e-posta adresinize gönderildi. 30 dakika içinde kullanabilirsiniz.'
                : ($showCode
                    ? 'Yerel test ortamında e-posta servisi yapılandırılmadığı için doğrulama kodu aşağıda gösterilmiştir.'
                    : 'Sıfırlama kodu oluşturuldu ancak canlı e-posta servisi (RESEND_API_KEY) henüz yapılandırılmadı. Lütfen site yöneticisiyle iletişime geçin.'),
        ];

        if (!$sent && $showCode) {
            $payload['test_kodu'] = $code;
        }

        $this->json($payload);
    }

    private function sifreSifirla(): void
    {
        $input = $this->getInput();
        $email = trim((string) ($input['email'] ?? ''));
        $kod = trim((string) ($input['kod'] ?? ''));
        $password = (string) ($input['password'] ?? '');

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->json(['basarili' => false, 'mesaj' => 'Geçerli bir e-posta adresi giriniz.'], 422);
            return;
        }
        if (!preg_match('/^\d{6}$/', $kod)) {
            $this->json(['basarili' => false, 'mesaj' => 'Lütfen 6 haneli doğrulama kodunu giriniz.'], 422);
            return;
        }
        if (strlen($password) < 6) {
            $this->json(['basarili' => false, 'mesaj' => 'Yeni şifre en az 6 karakter olmalıdır.'], 422);
            return;
        }

        $stmt = $this->pdo->prepare('
            SELECT * FROM password_resets
            WHERE email = ? AND used = 0 AND expires_at >= ?
            ORDER BY id DESC LIMIT 1
        ');
        $stmt->execute([$email, time()]);
        $reset = $stmt->fetch();

        if (!$reset || !password_verify($kod, (string) $reset['code_hash'])) {
            $this->json(['basarili' => false, 'mesaj' => 'Doğrulama kodu geçersiz veya süresi dolmuş.'], 422);
            return;
        }

        $userStmt = $this->pdo->prepare('SELECT id FROM emlakciler WHERE email = ? LIMIT 1');
        $userStmt->execute([$email]);
        $userId = $userStmt->fetchColumn();
        if (!$userId) {
            $this->json(['basarili' => false, 'mesaj' => 'Hesap bulunamadı.'], 404);
            return;
        }

        // Şifreyi güncelle, kodu kullanıldı işaretle, eski oturum tokenlarını iptal et
        $this->pdo->prepare('UPDATE emlakciler SET password = ?, updated_at = ? WHERE id = ?')
            ->execute([password_hash($password, PASSWORD_BCRYPT), date('Y-m-d H:i:s'), (int) $userId]);
        $this->pdo->prepare('UPDATE password_resets SET used = 1 WHERE email = ?')->execute([$email]);
        $this->pdo->prepare('DELETE FROM personal_access_tokens WHERE emlakci_id = ?')->execute([(int) $userId]);

        $this->json([
            'basarili' => true,
            'mesaj' => 'Şifreniz başarıyla güncellendi! Yeni şifrenizle giriş yapabilirsiniz.',
        ]);
    }

    private function sendResetEmail(string $toEmail, string $name, string $code): bool
    {
        $resendKey = trim((string) (getenv('RESEND_API_KEY') ?: ''));
        if ($resendKey === '') {
            return false;
        }

        $fromEmail = trim((string) (getenv('MAIL_FROM') ?: 'EmlakPort <onboarding@resend.dev>'));
        $subject = 'EmlakPort — Şifre Sıfırlama Kodunuz';
        $html = "<div style=\"font-family:sans-serif;max-width:480px;margin:0 auto;padding:24px;border:1px solid #e5e7eb;border-radius:12px;\">"
            . "<h2 style=\"color:#1a237e;margin-top:0;\">Şifre Sıfırlama Talebi</h2>"
            . "<p>Merhaba " . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . ",</p>"
            . "<p>Şifrenizi yenilemek için aşağıdaki 6 haneli kodu kullanın (30 dakika geçerlidir):</p>"
            . "<div style=\"font-size:28px;font-weight:800;letter-spacing:6px;background:#e8eaf6;color:#1a237e;padding:14px 20px;border-radius:8px;text-align:center;margin:20px 0;\">{$code}</div>"
            . "<p style=\"color:#6b7280;font-size:13px;\">Bu işlemi siz yapmadıysanız bu e-postayı görmezden gelebilirsiniz.</p>"
            . "</div>";

        $payload = json_encode([
            'from' => $fromEmail,
            'to' => [$toEmail],
            'subject' => $subject,
            'html' => $html,
        ]);

        $ctx = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Authorization: Bearer {$resendKey}\r\nContent-Type: application/json\r\n",
                'content' => $payload,
                'timeout' => 8,
                'ignore_errors' => true,
            ],
        ]);

        $resp = @file_get_contents('https://api.resend.com/emails', false, $ctx);
        if ($resp === false) {
            return false;
        }
        $decoded = json_decode($resp, true);
        return is_array($decoded) && !empty($decoded['id']);
    }

    private function cikis(): void
    {
        $bearer = $this->getBearerToken();
        if ($bearer) {
            $stmt = $this->pdo->prepare('DELETE FROM personal_access_tokens WHERE token_hash = ?');
            $stmt->execute([hash('sha256', $bearer)]);
        }
        $this->json(['basarili' => true, 'mesaj' => 'Çıkış başarılı.']);
    }

    private function profil(array $user): void
    {
        $stmtTotal = $this->pdo->prepare('SELECT COUNT(*) FROM ilanlar WHERE emlakci_id = ? AND deleted_at IS NULL');
        $stmtTotal->execute([$user['id']]);
        $stmtAktif = $this->pdo->prepare('SELECT COUNT(*) FROM ilanlar WHERE emlakci_id = ? AND aktif = 1 AND deleted_at IS NULL');
        $stmtAktif->execute([$user['id']]);

        $data = $this->formatEmlakci($user);
        $data['ilan_sayisi'] = (int) $stmtTotal->fetchColumn();
        $data['aktif_ilan'] = (int) $stmtAktif->fetchColumn();

        $this->json(['basarili' => true, 'emlakci' => $data]);
    }

    private function profilGuncelle(array $user): void
    {
        $input = $this->getInput();
        $ad = isset($input['ad']) ? trim((string) $input['ad']) : $user['ad'];
        $soyad = isset($input['soyad']) ? trim((string) $input['soyad']) : $user['soyad'];
        $unvan = isset($input['unvan']) ? trim((string) $input['unvan']) : ($user['unvan'] ?? 'Gayrimenkul Danışmanı');
        $telefon = array_key_exists('telefon', $input) ? trim((string) $input['telefon']) : $user['telefon'];
        $password = (string) ($input['password'] ?? '');

        if ($ad === '' || $soyad === '') {
            $this->json(['basarili' => false, 'mesaj' => 'Ad ve soyad boş olamaz.'], 422);
            return;
        }
        if ($password !== '' && strlen($password) < 6) {
            $this->json(['basarili' => false, 'mesaj' => 'Şifre en az 6 karakter olmalıdır.'], 422);
            return;
        }

        $fotoAdi = $user['foto'];
        if (!empty($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
            $uploaded = $this->saveUploadedFile($_FILES['foto'], 'emlakci', 'agent_' . $user['id']);
            if ($uploaded === null) {
                $this->json(['basarili' => false, 'mesaj' => 'Geçersiz fotoğraf dosyası (JPG, PNG, WebP, maks 5MB).'], 422);
                return;
            }
            $fotoAdi = $uploaded;
        }

        $cleanWa = preg_replace('/\D+/', '', (string) $telefon);
        if ($cleanWa && !str_starts_with($cleanWa, '90')) {
            $cleanWa = '90' . ltrim($cleanWa, '0');
        }

        $sql = 'UPDATE emlakciler SET ad = ?, soyad = ?, unvan = ?, telefon = ?, whatsapp = ?, foto = ?, updated_at = ?';
        $params = [$ad, $soyad, $unvan, $telefon, $cleanWa ?: null, $fotoAdi, date('Y-m-d H:i:s')];

        if ($password !== '') {
            $sql .= ', password = ?';
            $params[] = password_hash($password, PASSWORD_BCRYPT);
        }

        $sql .= ' WHERE id = ?';
        $params[] = $user['id'];

        $this->pdo->prepare($sql)->execute($params);
        $updated = $this->pdo->query('SELECT * FROM emlakciler WHERE id = ' . (int) $user['id'])->fetch();

        $this->json([
            'basarili' => true,
            'mesaj' => 'Profil güncellendi.',
            'emlakci' => $this->formatEmlakci($updated),
        ]);
    }

    // ─── PUBLIC İLAN HANDLERS ───────────────────────────────────────────────────

    private function ilanlarIndex(): void
    {
        $where = ['i.deleted_at IS NULL', 'i.aktif = 1'];
        $params = [];

        if (!empty($_GET['tur'])) {
            $where[] = 'i.tur = ?';
            $params[] = $_GET['tur'];
        }
        if (!empty($_GET['mulk_tipi'])) {
            $where[] = 'i.mulk_tipi = ?';
            $params[] = $_GET['mulk_tipi'];
        }
        if (!empty($_GET['sehir'])) {
            $where[] = 'LOWER(i.sehir) LIKE LOWER(?)';
            $params[] = '%' . trim((string) $_GET['sehir']) . '%';
        }
        if (!empty($_GET['ilce'])) {
            $where[] = 'LOWER(i.ilce) LIKE LOWER(?)';
            $params[] = '%' . trim((string) $_GET['ilce']) . '%';
        }
        if (isset($_GET['fiyat_min']) && $_GET['fiyat_min'] !== '') {
            $where[] = 'i.fiyat >= ?';
            $params[] = (float) $_GET['fiyat_min'];
        }
        if (isset($_GET['fiyat_max']) && $_GET['fiyat_max'] !== '') {
            $where[] = 'i.fiyat <= ?';
            $params[] = (float) $_GET['fiyat_max'];
        }
        if (isset($_GET['m2_min']) && $_GET['m2_min'] !== '') {
            $where[] = 'COALESCE(i.m2_net, i.m2_brut, 0) >= ?';
            $params[] = (int) $_GET['m2_min'];
        }
        if (isset($_GET['m2_max']) && $_GET['m2_max'] !== '') {
            $where[] = 'COALESCE(i.m2_net, i.m2_brut, 0) <= ?';
            $params[] = (int) $_GET['m2_max'];
        }
        if (!empty($_GET['oda_sayisi'])) {
            $where[] = 'i.oda_sayisi = ?';
            $params[] = $_GET['oda_sayisi'];
        }
        if (!empty($_GET['ids'])) {
            $ids = array_values(array_filter(array_map('intval', explode(',', (string) $_GET['ids']))));
            if ($ids) {
                $placeholders = implode(',', array_fill(0, count($ids), '?'));
                $where[] = "i.id IN ({$placeholders})";
                $params = array_merge($params, $ids);
            } else {
                $where[] = '1 = 0';
            }
        }
        if (!empty($_GET['q'])) {
            $q = '%' . trim((string) $_GET['q']) . '%';
            $where[] = "(LOWER(i.baslik) LIKE LOWER(?) OR LOWER(i.aciklama) LIKE LOWER(?) OR LOWER(i.sehir) LIKE LOWER(?) OR LOWER(COALESCE(i.ilce, '')) LIKE LOWER(?) OR LOWER(COALESCE(i.mahalle, '')) LIKE LOWER(?))";
            array_push($params, $q, $q, $q, $q, $q);
        }

        $whereSql = implode(' AND ', $where);

        $siralaMap = [
            'created_at' => 'i.created_at',
            'fiyat' => 'i.fiyat',
            'one_cikan' => 'i.one_cikan',
            'goruntulenme' => 'i.goruntulenme',
        ];
        $sirala = $siralaMap[$_GET['sirala'] ?? 'created_at'] ?? 'i.created_at';
        $yon = strtolower((string) ($_GET['yon'] ?? 'desc')) === 'asc' ? 'ASC' : 'DESC';

        $perPage = max(1, min(50, (int) ($_GET['per_page'] ?? 12)));
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $offset = ($page - 1) * $perPage;

        $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM ilanlar i WHERE {$whereSql}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();
        $lastPage = max(1, (int) ceil($total / $perPage));

        $sql = "
            SELECT i.*, e.ad AS e_ad, e.soyad AS e_soyad, e.unvan AS e_unvan, e.telefon AS e_telefon, e.whatsapp AS e_whatsapp, e.foto AS e_foto
            FROM ilanlar i
            LEFT JOIN emlakciler e ON e.id = i.emlakci_id
            WHERE {$whereSql}
            ORDER BY {$sirala} {$yon}, i.id DESC
            LIMIT {$perPage} OFFSET {$offset}
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        $data = $this->hydrateListings($rows, false);

        $this->json([
            'basarili' => true,
            'data' => $data,
            'meta' => [
                'toplam' => $total,
                'sayfa' => $page,
                'son_sayfa' => $lastPage,
                'per_page' => $perPage,
            ],
        ]);
    }

    private function oneCikanlar(): void
    {
        $sql = "
            SELECT i.*, e.ad AS e_ad, e.soyad AS e_soyad, e.unvan AS e_unvan, e.telefon AS e_telefon, e.whatsapp AS e_whatsapp, e.foto AS e_foto
            FROM ilanlar i
            LEFT JOIN emlakciler e ON e.id = i.emlakci_id
            WHERE i.deleted_at IS NULL AND i.aktif = 1 AND i.one_cikan = 1
            ORDER BY i.created_at DESC, i.id DESC
            LIMIT 6
        ";
        $rows = $this->pdo->query($sql)->fetchAll();

        $this->json([
            'basarili' => true,
            'data' => $this->hydrateListings($rows, false),
        ]);
    }

    private function anasayfaOzet(): void
    {
        $statsRow = $this->pdo->query("
            SELECT
                COUNT(*) AS toplam_ilan,
                SUM(CASE WHEN tur = 'satilik' THEN 1 ELSE 0 END) AS satilik_ilan,
                SUM(CASE WHEN tur = 'kiralik' THEN 1 ELSE 0 END) AS kiralik_ilan,
                COUNT(DISTINCT LOWER(sehir)) AS sehir_sayisi
            FROM ilanlar
            WHERE deleted_at IS NULL AND aktif = 1
        ")->fetch() ?: [];

        $danismanSayisi = (int) $this->pdo->query("SELECT COUNT(*) FROM emlakciler WHERE aktif = 1")->fetchColumn();

        $sehirTanimi = [
            ['anahtar' => 'istanbul', 'ad' => 'İstanbul', 'filtre_tip' => 'sehir', 'filtre_deger' => 'İstanbul'],
            ['anahtar' => 'bodrum',   'ad' => 'Bodrum',   'filtre_tip' => 'ilce',  'filtre_deger' => 'Bodrum'],
            ['anahtar' => 'izmir',    'ad' => 'İzmir',    'filtre_tip' => 'sehir', 'filtre_deger' => 'İzmir'],
            ['anahtar' => 'ankara',   'ad' => 'Ankara',   'filtre_tip' => 'sehir', 'filtre_deger' => 'Ankara'],
            ['anahtar' => 'antalya',  'ad' => 'Antalya',  'filtre_tip' => 'sehir', 'filtre_deger' => 'Antalya'],
        ];

        $sehirCounts = [];
        foreach ($sehirTanimi as $s) {
            if ($s['filtre_tip'] === 'ilce') {
                $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM ilanlar WHERE deleted_at IS NULL AND aktif = 1 AND LOWER(COALESCE(ilce, '')) LIKE LOWER(?)");
            } else {
                $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM ilanlar WHERE deleted_at IS NULL AND aktif = 1 AND LOWER(sehir) LIKE LOWER(?)");
            }
            $stmt->execute(['%' . $s['filtre_deger'] . '%']);
            $sehirCounts[$s['anahtar']] = (int) $stmt->fetchColumn();
        }

        $sonSql = "
            SELECT i.*, e.ad AS e_ad, e.soyad AS e_soyad, e.unvan AS e_unvan, e.telefon AS e_telefon, e.whatsapp AS e_whatsapp, e.foto AS e_foto
            FROM ilanlar i
            LEFT JOIN emlakciler e ON e.id = i.emlakci_id
            WHERE i.deleted_at IS NULL AND i.aktif = 1
            ORDER BY i.created_at DESC, i.id DESC
            LIMIT 6
        ";
        $sonRows = $this->pdo->query($sonSql)->fetchAll();

        $this->json([
            'basarili' => true,
            'data' => [
                'istatistikler' => [
                    'toplam_ilan' => (int) ($statsRow['toplam_ilan'] ?? 0),
                    'satilik_ilan' => (int) ($statsRow['satilik_ilan'] ?? 0),
                    'kiralik_ilan' => (int) ($statsRow['kiralik_ilan'] ?? 0),
                    'sehir_sayisi' => (int) ($statsRow['sehir_sayisi'] ?? 0),
                    'danisman_sayisi' => $danismanSayisi,
                ],
                'sehir_sayilari' => $sehirCounts,
                'son_ilanlar' => $this->hydrateListings($sonRows, false),
            ],
        ]);
    }

    private function benzerIlanlar(int $id): void
    {
        $stmt = $this->pdo->prepare('SELECT id, sehir, tur, mulk_tipi FROM ilanlar WHERE id = ? AND deleted_at IS NULL LIMIT 1');
        $stmt->execute([$id]);
        $current = $stmt->fetch();

        if (!$current) {
            $this->json(['basarili' => true, 'data' => []]);
            return;
        }

        // Önce aynı şehir + aynı tür, sonra aynı tür, en son güncel ilanlar (maks. 3 adet)
        $sql = "
            SELECT i.*, e.ad AS e_ad, e.soyad AS e_soyad, e.unvan AS e_unvan, e.telefon AS e_telefon, e.whatsapp AS e_whatsapp, e.foto AS e_foto,
                CASE
                    WHEN LOWER(i.sehir) = LOWER(?) AND i.tur = ? AND i.mulk_tipi = ? THEN 1
                    WHEN LOWER(i.sehir) = LOWER(?) AND i.tur = ? THEN 2
                    WHEN LOWER(i.sehir) = LOWER(?) THEN 3
                    WHEN i.tur = ? THEN 4
                    ELSE 5
                END AS oncelik
            FROM ilanlar i
            LEFT JOIN emlakciler e ON e.id = i.emlakci_id
            WHERE i.deleted_at IS NULL AND i.aktif = 1 AND i.id <> ?
            ORDER BY oncelik ASC, i.created_at DESC, i.id DESC
            LIMIT 3
        ";
        $s = $this->pdo->prepare($sql);
        $s->execute([
            $current['sehir'], $current['tur'], $current['mulk_tipi'],
            $current['sehir'], $current['tur'],
            $current['sehir'],
            $current['tur'],
            $id,
        ]);
        $rows = $s->fetchAll();

        $this->json([
            'basarili' => true,
            'data' => $this->hydrateListings($rows, false),
        ]);
    }

    private function ilanShow(int $id): void
    {
        $user = $this->authenticate();

        $sql = "
            SELECT i.*, e.ad AS e_ad, e.soyad AS e_soyad, e.unvan AS e_unvan, e.telefon AS e_telefon, e.whatsapp AS e_whatsapp, e.foto AS e_foto
            FROM ilanlar i
            LEFT JOIN emlakciler e ON e.id = i.emlakci_id
            WHERE i.id = ? AND i.deleted_at IS NULL
            LIMIT 1
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        if (!$row) {
            $this->json(['basarili' => false, 'mesaj' => 'İlan bulunamadı.'], 404);
            return;
        }

        // Pasif ilanları sahibi veya admin görebilir
        $isOwner = $user && (((int) $user['id'] === (int) $row['emlakci_id']) || $this->isAdmin($user));
        if (!(int) $row['aktif'] && !$isOwner) {
            $this->json(['basarili' => false, 'mesaj' => 'İlan bulunamadı veya yayında değil.'], 404);
            return;
        }

        // Görüntülenme sayacını artır (panel düzenleme çağrıları hariç)
        if (empty($_GET['skip_view'])) {
            $this->pdo->prepare('UPDATE ilanlar SET goruntulenme = goruntulenme + 1 WHERE id = ?')->execute([$id]);
            $row['goruntulenme'] = (int) $row['goruntulenme'] + 1;
        }

        $hydrated = $this->hydrateListings([$row], true);

        $this->json([
            'basarili' => true,
            'data' => $hydrated[0],
        ]);
    }

    // ─── PANEL & CRUD HANDLERS ──────────────────────────────────────────────────

    private function panelIstatistikler(array $user): void
    {
        $uid = (int) $user['id'];
        $isAdmin = $this->isAdmin($user);

        // Kendi gerçek (örnek/demo hariç) ilan istatistikleri
        $counts = $this->pdo->prepare("
            SELECT
                COUNT(*) AS toplam_ilan,
                SUM(CASE WHEN aktif = 1 THEN 1 ELSE 0 END) AS aktif_ilan,
                SUM(CASE WHEN aktif = 0 THEN 1 ELSE 0 END) AS pasif_ilan,
                SUM(CASE WHEN one_cikan = 1 THEN 1 ELSE 0 END) AS one_cikan_ilan,
                SUM(CASE WHEN tur = 'satilik' THEN 1 ELSE 0 END) AS satilik_ilan,
                SUM(CASE WHEN tur = 'kiralik' THEN 1 ELSE 0 END) AS kiralik_ilan,
                COALESCE(SUM(goruntulenme), 0) AS toplam_goruntulenme,
                COALESCE(SUM(CASE WHEN tur = 'satilik' AND aktif = 1 THEN fiyat ELSE 0 END), 0) AS portfoy_degeri
            FROM ilanlar
            WHERE emlakci_id = ? AND deleted_at IS NULL AND is_demo = 0
        ");
        $counts->execute([$uid]);
        $stats = $counts->fetch() ?: [];

        $demoCountStmt = $this->pdo->prepare("SELECT COUNT(*) FROM ilanlar WHERE emlakci_id = ? AND deleted_at IS NULL AND is_demo = 1");
        $demoCountStmt->execute([$uid]);
        $kendiDemoSayisi = (int) $demoCountStmt->fetchColumn();

        $leadStmt = $this->pdo->prepare("
            SELECT
                COUNT(*) AS toplam_talep,
                SUM(CASE WHEN durum = 'yeni' THEN 1 ELSE 0 END) AS yeni_talep
            FROM musteri_talepleri
            WHERE (emlakci_id = ? OR emlakci_id IS NULL) AND is_demo = 0
        ");
        $leadStmt->execute([$uid]);
        $leadStats = $leadStmt->fetch() ?: [];

        // Son gerçek ilanlar (admin ise tüm üyelerin gerçek ilanları, değilse kendi gerçek ilanları)
        if ($isAdmin) {
            $recentRows = $this->pdo->query("
                SELECT i.*, e.ad AS e_ad, e.soyad AS e_soyad, e.unvan AS e_unvan, e.telefon AS e_telefon, e.whatsapp AS e_whatsapp, e.foto AS e_foto
                FROM ilanlar i
                LEFT JOIN emlakciler e ON e.id = i.emlakci_id
                WHERE i.deleted_at IS NULL AND i.is_demo = 0
                ORDER BY i.created_at DESC, i.id DESC
                LIMIT 10
            ")->fetchAll();
        } else {
            $recentStmt = $this->pdo->prepare("
                SELECT i.*, e.ad AS e_ad, e.soyad AS e_soyad, e.unvan AS e_unvan, e.telefon AS e_telefon, e.whatsapp AS e_whatsapp, e.foto AS e_foto
                FROM ilanlar i
                LEFT JOIN emlakciler e ON e.id = i.emlakci_id
                WHERE i.emlakci_id = ? AND i.deleted_at IS NULL AND i.is_demo = 0
                ORDER BY i.created_at DESC, i.id DESC
                LIMIT 10
            ");
            $recentStmt->execute([$uid]);
            $recentRows = $recentStmt->fetchAll();
        }

        $payload = [
            'is_admin' => $isAdmin,
            'toplam_ilan' => (int) ($stats['toplam_ilan'] ?? 0),
            'aktif_ilan' => (int) ($stats['aktif_ilan'] ?? 0),
            'pasif_ilan' => (int) ($stats['pasif_ilan'] ?? 0),
            'one_cikan_ilan' => (int) ($stats['one_cikan_ilan'] ?? 0),
            'satilik_ilan' => (int) ($stats['satilik_ilan'] ?? 0),
            'kiralik_ilan' => (int) ($stats['kiralik_ilan'] ?? 0),
            'toplam_goruntulenme' => (int) ($stats['toplam_goruntulenme'] ?? 0),
            'portfoy_degeri' => (float) ($stats['portfoy_degeri'] ?? 0),
            'toplam_talep' => (int) ($leadStats['toplam_talep'] ?? 0),
            'yeni_talep' => (int) ($leadStats['yeni_talep'] ?? 0),
            'demo_ilan_sayisi' => $kendiDemoSayisi,
            'son_ilanlar' => $this->hydrateListings($recentRows, false),
            'veritabani' => [
                'driver' => Database::getDriver(),
                'kalici' => Database::isPersistent(),
                'uyari' => Database::getFallbackReason(),
            ],
        ];

        // Admin için sistem genelinde (örnekler hariç) gerçek üye ve ilan istatistikleri
        if ($isAdmin) {
            $sysIlan = $this->pdo->query("
                SELECT
                    COUNT(*) AS toplam,
                    SUM(CASE WHEN aktif = 1 THEN 1 ELSE 0 END) AS aktif,
                    SUM(CASE WHEN tur = 'satilik' THEN 1 ELSE 0 END) AS satilik,
                    SUM(CASE WHEN tur = 'kiralik' THEN 1 ELSE 0 END) AS kiralik,
                    SUM(CASE WHEN one_cikan = 1 THEN 1 ELSE 0 END) AS one_cikan,
                    COALESCE(SUM(goruntulenme), 0) AS goruntulenme,
                    COALESCE(SUM(CASE WHEN tur = 'satilik' AND aktif = 1 THEN fiyat ELSE 0 END), 0) AS portfoy_degeri
                FROM ilanlar
                WHERE deleted_at IS NULL AND is_demo = 0
            ")->fetch() ?: [];

            $sysDemoIlan = (int) $this->pdo->query("SELECT COUNT(*) FROM ilanlar WHERE deleted_at IS NULL AND is_demo = 1")->fetchColumn();
            $aktifMusteriSayisi = (int) $this->pdo->query("SELECT COUNT(*) FROM emlakciler WHERE aktif = 1 AND is_demo = 0")->fetchColumn();

            $sysTalep = $this->pdo->query("
                SELECT
                    COUNT(*) AS toplam,
                    SUM(CASE WHEN durum = 'yeni' THEN 1 ELSE 0 END) AS yeni
                FROM musteri_talepleri
                WHERE is_demo = 0
            ")->fetch() ?: [];

            $sonMusteriler = $this->pdo->query("
                SELECT
                    e.id, e.ad, e.soyad, e.email, e.telefon, e.rol, e.aktif, e.created_at,
                    (SELECT COUNT(*) FROM ilanlar i WHERE i.emlakci_id = e.id AND i.deleted_at IS NULL AND i.is_demo = 0) AS ilan_sayisi
                FROM emlakciler e
                WHERE e.aktif = 1 AND e.is_demo = 0
                ORDER BY e.id DESC
                LIMIT 6
            ")->fetchAll();

            $payload['sistem'] = [
                'gercek_ilan' => (int) ($sysIlan['toplam'] ?? 0),
                'gercek_aktif_ilan' => (int) ($sysIlan['aktif'] ?? 0),
                'gercek_satilik' => (int) ($sysIlan['satilik'] ?? 0),
                'gercek_kiralik' => (int) ($sysIlan['kiralik'] ?? 0),
                'gercek_one_cikan' => (int) ($sysIlan['one_cikan'] ?? 0),
                'gercek_goruntulenme' => (int) ($sysIlan['goruntulenme'] ?? 0),
                'gercek_portfoy_degeri' => (float) ($sysIlan['portfoy_degeri'] ?? 0),
                'demo_ilan_sayisi' => $sysDemoIlan,
                'aktif_musteri_sayisi' => $aktifMusteriSayisi,
                'gercek_toplam_talep' => (int) ($sysTalep['toplam'] ?? 0),
                'gercek_yeni_talep' => (int) ($sysTalep['yeni'] ?? 0),
                'aktif_musteriler' => array_map(fn($r) => [
                    'id' => (int) $r['id'],
                    'ad' => $r['ad'],
                    'soyad' => $r['soyad'],
                    'email' => $r['email'],
                    'telefon' => $r['telefon'],
                    'rol' => $r['rol'] ?? 'danisman',
                    'ilan_sayisi' => (int) ($r['ilan_sayisi'] ?? 0),
                    'created_at' => $r['created_at'],
                ], $sonMusteriler),
            ];
        }

        $this->json([
            'basarili' => true,
            'data' => $payload,
        ]);
    }

    private function benimIlanlarim(array $user): void
    {
        $where = ['i.emlakci_id = ?', 'i.deleted_at IS NULL'];
        $params = [(int) $user['id']];

        if (!empty($_GET['q'])) {
            $q = '%' . trim((string) $_GET['q']) . '%';
            $where[] = "(LOWER(i.baslik) LIKE LOWER(?) OR LOWER(i.sehir) LIKE LOWER(?) OR LOWER(COALESCE(i.ilce, '')) LIKE LOWER(?))";
            array_push($params, $q, $q, $q);
        }
        if (!empty($_GET['tur'])) {
            $where[] = 'i.tur = ?';
            $params[] = $_GET['tur'];
        }
        if (isset($_GET['aktif']) && $_GET['aktif'] !== '') {
            $where[] = 'i.aktif = ?';
            $params[] = (int) $_GET['aktif'];
        }
        $tip = strtolower(trim((string) ($_GET['tip'] ?? 'tumu')));
        if ($tip === 'gercek') {
            $where[] = 'i.is_demo = 0';
        } elseif ($tip === 'demo') {
            $where[] = 'i.is_demo = 1';
        }

        $whereSql = implode(' AND ', $where);
        $perPage = max(1, min(50, (int) ($_GET['per_page'] ?? 20)));
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $offset = ($page - 1) * $perPage;

        $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM ilanlar i WHERE {$whereSql}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $sql = "
            SELECT i.*, e.ad AS e_ad, e.soyad AS e_soyad, e.unvan AS e_unvan, e.telefon AS e_telefon, e.whatsapp AS e_whatsapp, e.foto AS e_foto
            FROM ilanlar i
            LEFT JOIN emlakciler e ON e.id = i.emlakci_id
            WHERE {$whereSql}
            ORDER BY i.created_at DESC, i.id DESC
            LIMIT {$perPage} OFFSET {$offset}
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        $this->json([
            'basarili' => true,
            'data' => $this->hydrateListings($rows, false),
            'meta' => [
                'toplam' => $total,
                'sayfa' => $page,
                'son_sayfa' => max(1, (int) ceil($total / $perPage)),
                'per_page' => $perPage,
            ],
        ]);
    }

    private function ilanStore(array $user): void
    {
        $input = $this->getInput();
        $errors = $this->validateIlan($input, true);
        if ($errors) {
            $this->json(['basarili' => false, 'mesaj' => 'Lütfen zorunlu alanları kontrol ediniz.', 'hatalar' => $errors], 422);
            return;
        }

        $now = date('Y-m-d H:i:s');
        $stmt = $this->pdo->prepare("
            INSERT INTO ilanlar (
                emlakci_id, baslik, aciklama, fiyat, tur, mulk_tipi,
                sehir, ilce, mahalle, adres, koordinat_lat, koordinat_lng,
                oda_sayisi, banyo_sayisi, m2_brut, m2_net, kat, bina_kat, bina_yasi,
                isitma_tipi, aidat, tapu_durumu, aktif, one_cikan, goruntulenme,
                created_at, updated_at
            ) VALUES (
                ?, ?, ?, ?, ?, ?,
                ?, ?, ?, ?, ?, ?,
                ?, ?, ?, ?, ?, ?, ?,
                ?, ?, ?, ?, ?, 0,
                ?, ?
            )
        ");

        $stmt->execute([
            (int) $user['id'],
            trim((string) $input['baslik']),
            trim((string) $input['aciklama']),
            (float) $input['fiyat'],
            $input['tur'],
            $input['mulk_tipi'],
            trim((string) $input['sehir']),
            $this->nullableString($input['ilce'] ?? null),
            $this->nullableString($input['mahalle'] ?? null),
            $this->nullableString($input['adres'] ?? null),
            $this->nullableFloat($input['koordinat_lat'] ?? null),
            $this->nullableFloat($input['koordinat_lng'] ?? null),
            $this->nullableString($input['oda_sayisi'] ?? null),
            $this->nullableInt($input['banyo_sayisi'] ?? null),
            $this->nullableInt($input['m2_brut'] ?? null),
            $this->nullableInt($input['m2_net'] ?? null),
            $this->nullableInt($input['kat'] ?? null),
            $this->nullableInt($input['bina_kat'] ?? null),
            $this->nullableInt($input['bina_yasi'] ?? null),
            $this->nullableString($input['isitma_tipi'] ?? null),
            $this->nullableFloat($input['aidat'] ?? null),
            $this->nullableString($input['tapu_durumu'] ?? null),
            $this->parseBool($input['aktif'] ?? true, true) ? 1 : 0,
            $this->parseBool($input['one_cikan'] ?? false, false) ? 1 : 0,
            $now,
            $now,
        ]);

        $ilanId = (int) $this->pdo->lastInsertId();
        $this->processUploadedListingPhotos($ilanId, 0);
        $this->processPhotoUrls($ilanId, $input['foto_urlleri'] ?? null);

        $created = $this->pdo->query("
            SELECT i.*, e.ad AS e_ad, e.soyad AS e_soyad, e.unvan AS e_unvan, e.telefon AS e_telefon, e.whatsapp AS e_whatsapp, e.foto AS e_foto
            FROM ilanlar i LEFT JOIN emlakciler e ON e.id = i.emlakci_id
            WHERE i.id = {$ilanId}
        ")->fetch();

        $this->json([
            'basarili' => true,
            'mesaj' => 'İlan başarıyla oluşturuldu.',
            'data' => $this->hydrateListings([$created], true)[0],
        ], 201);
    }

    private function ilanUpdate(array $user, int $id): void
    {
        if ($this->isAdmin($user)) {
            $stmt = $this->pdo->prepare('SELECT * FROM ilanlar WHERE id = ? AND deleted_at IS NULL');
            $stmt->execute([$id]);
        } else {
            $stmt = $this->pdo->prepare('SELECT * FROM ilanlar WHERE id = ? AND emlakci_id = ? AND deleted_at IS NULL');
            $stmt->execute([$id, (int) $user['id']]);
        }
        $existing = $stmt->fetch();

        if (!$existing) {
            $this->json(['basarili' => false, 'mesaj' => 'İlan bulunamadı veya yetkiniz yok.'], 404);
            return;
        }

        $input = $this->getInput();
        $errors = $this->validateIlan($input, false);
        if ($errors) {
            $this->json(['basarili' => false, 'mesaj' => 'Doğrulama hatası.', 'hatalar' => $errors], 422);
            return;
        }

        $fields = [
            'baslik' => isset($input['baslik']) ? trim((string) $input['baslik']) : $existing['baslik'],
            'aciklama' => isset($input['aciklama']) ? trim((string) $input['aciklama']) : $existing['aciklama'],
            'fiyat' => isset($input['fiyat']) ? (float) $input['fiyat'] : (float) $existing['fiyat'],
            'tur' => $input['tur'] ?? $existing['tur'],
            'mulk_tipi' => $input['mulk_tipi'] ?? $existing['mulk_tipi'],
            'sehir' => isset($input['sehir']) ? trim((string) $input['sehir']) : $existing['sehir'],
            'ilce' => array_key_exists('ilce', $input) ? $this->nullableString($input['ilce']) : $existing['ilce'],
            'mahalle' => array_key_exists('mahalle', $input) ? $this->nullableString($input['mahalle']) : $existing['mahalle'],
            'adres' => array_key_exists('adres', $input) ? $this->nullableString($input['adres']) : $existing['adres'],
            'koordinat_lat' => array_key_exists('koordinat_lat', $input) ? $this->nullableFloat($input['koordinat_lat']) : $existing['koordinat_lat'],
            'koordinat_lng' => array_key_exists('koordinat_lng', $input) ? $this->nullableFloat($input['koordinat_lng']) : $existing['koordinat_lng'],
            'oda_sayisi' => array_key_exists('oda_sayisi', $input) ? $this->nullableString($input['oda_sayisi']) : $existing['oda_sayisi'],
            'banyo_sayisi' => array_key_exists('banyo_sayisi', $input) ? $this->nullableInt($input['banyo_sayisi']) : $existing['banyo_sayisi'],
            'm2_brut' => array_key_exists('m2_brut', $input) ? $this->nullableInt($input['m2_brut']) : $existing['m2_brut'],
            'm2_net' => array_key_exists('m2_net', $input) ? $this->nullableInt($input['m2_net']) : $existing['m2_net'],
            'kat' => array_key_exists('kat', $input) ? $this->nullableInt($input['kat']) : $existing['kat'],
            'bina_kat' => array_key_exists('bina_kat', $input) ? $this->nullableInt($input['bina_kat']) : $existing['bina_kat'],
            'bina_yasi' => array_key_exists('bina_yasi', $input) ? $this->nullableInt($input['bina_yasi']) : $existing['bina_yasi'],
            'isitma_tipi' => array_key_exists('isitma_tipi', $input) ? $this->nullableString($input['isitma_tipi']) : $existing['isitma_tipi'],
            'aidat' => array_key_exists('aidat', $input) ? $this->nullableFloat($input['aidat']) : $existing['aidat'],
            'tapu_durumu' => array_key_exists('tapu_durumu', $input) ? $this->nullableString($input['tapu_durumu']) : $existing['tapu_durumu'],
            'aktif' => array_key_exists('aktif', $input) ? ($this->parseBool($input['aktif'], (bool) $existing['aktif']) ? 1 : 0) : (int) $existing['aktif'],
            'one_cikan' => array_key_exists('one_cikan', $input) ? ($this->parseBool($input['one_cikan'], (bool) $existing['one_cikan']) ? 1 : 0) : (int) $existing['one_cikan'],
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        $setSql = implode(', ', array_map(fn($k) => "{$k} = ?", array_keys($fields)));
        $params = array_values($fields);
        $params[] = $id;

        $this->pdo->prepare("UPDATE ilanlar SET {$setSql} WHERE id = ?")->execute($params);

        $maxSira = (int) $this->pdo->query("SELECT COALESCE(MAX(sira), -1) FROM ilan_fotolar WHERE ilan_id = {$id}")->fetchColumn();
        $this->processUploadedListingPhotos($id, $maxSira + 1);
        $this->processPhotoUrls($id, $input['foto_urlleri'] ?? null);

        $updated = $this->pdo->query("
            SELECT i.*, e.ad AS e_ad, e.soyad AS e_soyad, e.unvan AS e_unvan, e.telefon AS e_telefon, e.whatsapp AS e_whatsapp, e.foto AS e_foto
            FROM ilanlar i LEFT JOIN emlakciler e ON e.id = i.emlakci_id
            WHERE i.id = {$id}
        ")->fetch();

        $this->json([
            'basarili' => true,
            'mesaj' => 'İlan başarıyla güncellendi.',
            'data' => $this->hydrateListings([$updated], true)[0],
        ]);
    }

    private function ilanDestroy(array $user, int $id): void
    {
        $now = date('Y-m-d H:i:s');
        if ($this->isAdmin($user)) {
            $stmt = $this->pdo->prepare('UPDATE ilanlar SET deleted_at = ?, updated_at = ? WHERE id = ? AND deleted_at IS NULL');
            $stmt->execute([$now, $now, $id]);
        } else {
            $stmt = $this->pdo->prepare('UPDATE ilanlar SET deleted_at = ?, updated_at = ? WHERE id = ? AND emlakci_id = ? AND deleted_at IS NULL');
            $stmt->execute([$now, $now, $id, (int) $user['id']]);
        }

        if ($stmt->rowCount() === 0) {
            $this->json(['basarili' => false, 'mesaj' => 'İlan bulunamadı veya yetkiniz yok.'], 404);
            return;
        }

        $this->json(['basarili' => true, 'mesaj' => 'İlan silindi.']);
    }

    private function ilanDurumDegistir(array $user, int $id): void
    {
        if ($this->isAdmin($user)) {
            $stmt = $this->pdo->prepare('SELECT aktif FROM ilanlar WHERE id = ? AND deleted_at IS NULL');
            $stmt->execute([$id]);
        } else {
            $stmt = $this->pdo->prepare('SELECT aktif FROM ilanlar WHERE id = ? AND emlakci_id = ? AND deleted_at IS NULL');
            $stmt->execute([$id, (int) $user['id']]);
        }
        $row = $stmt->fetch();

        if (!$row) {
            $this->json(['basarili' => false, 'mesaj' => 'İlan bulunamadı.'], 404);
            return;
        }

        $yeniAktif = (int) $row['aktif'] ? 0 : 1;
        $this->pdo->prepare('UPDATE ilanlar SET aktif = ?, updated_at = ? WHERE id = ?')->execute([$yeniAktif, date('Y-m-d H:i:s'), $id]);

        $this->json([
            'basarili' => true,
            'mesaj' => $yeniAktif ? 'İlan aktif edildi.' : 'İlan pasif edildi.',
            'aktif' => (bool) $yeniAktif,
        ]);
    }

    private function ilanOneCikanDegistir(array $user, int $id): void
    {
        if ($this->isAdmin($user)) {
            $stmt = $this->pdo->prepare('SELECT one_cikan FROM ilanlar WHERE id = ? AND deleted_at IS NULL');
            $stmt->execute([$id]);
        } else {
            $stmt = $this->pdo->prepare('SELECT one_cikan FROM ilanlar WHERE id = ? AND emlakci_id = ? AND deleted_at IS NULL');
            $stmt->execute([$id, (int) $user['id']]);
        }
        $row = $stmt->fetch();

        if (!$row) {
            $this->json(['basarili' => false, 'mesaj' => 'İlan bulunamadı.'], 404);
            return;
        }

        $yeni = (int) $row['one_cikan'] ? 0 : 1;
        $this->pdo->prepare('UPDATE ilanlar SET one_cikan = ?, updated_at = ? WHERE id = ?')->execute([$yeni, date('Y-m-d H:i:s'), $id]);

        $this->json([
            'basarili' => true,
            'mesaj' => $yeni ? 'İlan öne çıkarıldı.' : 'İlan öne çıkanlardan kaldırıldı.',
            'one_cikan' => (bool) $yeni,
        ]);
    }

    // ─── FOTOĞRAF HANDLERS ──────────────────────────────────────────────────────

    private function fotoStore(array $user, int $ilanId): void
    {
        if ($this->isAdmin($user)) {
            $stmt = $this->pdo->prepare('SELECT id FROM ilanlar WHERE id = ? AND deleted_at IS NULL');
            $stmt->execute([$ilanId]);
        } else {
            $stmt = $this->pdo->prepare('SELECT id FROM ilanlar WHERE id = ? AND emlakci_id = ? AND deleted_at IS NULL');
            $stmt->execute([$ilanId, (int) $user['id']]);
        }
        if (!$stmt->fetch()) {
            $this->json(['basarili' => false, 'mesaj' => 'İlan bulunamadı veya yetkiniz yok.'], 404);
            return;
        }

        $maxSira = (int) $this->pdo->query("SELECT COALESCE(MAX(sira), -1) FROM ilan_fotolar WHERE ilan_id = {$ilanId}")->fetchColumn();
        $added = $this->processUploadedListingPhotos($ilanId, $maxSira + 1);

        if (empty($added)) {
            $this->json(['basarili' => false, 'mesaj' => 'Geçerli fotoğraf dosyası yüklenmedi.'], 422);
            return;
        }

        $this->json([
            'basarili' => true,
            'mesaj' => count($added) . ' fotoğraf yüklendi.',
            'fotolar' => $added,
        ], 201);
    }

    private function fotoDestroy(array $user, int $fotoId): void
    {
        $stmt = $this->pdo->prepare("
            SELECT f.*, i.emlakci_id
            FROM ilan_fotolar f
            INNER JOIN ilanlar i ON i.id = f.ilan_id
            WHERE f.id = ?
        ");
        $stmt->execute([$fotoId]);
        $foto = $stmt->fetch();

        if (!$foto) {
            $this->json(['basarili' => false, 'mesaj' => 'Fotoğraf bulunamadı.'], 404);
            return;
        }
        if ((int) $foto['emlakci_id'] !== (int) $user['id'] && !$this->isAdmin($user)) {
            $this->json(['basarili' => false, 'mesaj' => 'Bu fotoğrafı silme yetkiniz yok.'], 403);
            return;
        }

        if (!empty($foto['dosya_adi'])) {
            $full = $this->storagePublicPath . DIRECTORY_SEPARATOR . 'ilanlar' . DIRECTORY_SEPARATOR . basename((string) $foto['dosya_adi']);
            if (is_file($full)) {
                @unlink($full);
            }
        }

        $this->pdo->prepare('DELETE FROM ilan_fotolar WHERE id = ?')->execute([$fotoId]);
        $this->json(['basarili' => true, 'mesaj' => 'Fotoğraf silindi.']);
    }

    private function fotoSiraGuncelle(array $user, int $ilanId): void
    {
        $stmt = $this->pdo->prepare('SELECT id FROM ilanlar WHERE id = ? AND emlakci_id = ? AND deleted_at IS NULL');
        $stmt->execute([$ilanId, (int) $user['id']]);
        if (!$stmt->fetch()) {
            $this->json(['basarili' => false, 'mesaj' => 'İlan bulunamadı.'], 404);
            return;
        }

        $input = $this->getInput();
        $siralar = $input['siralar'] ?? [];
        if (!is_array($siralar)) {
            $this->json(['basarili' => false, 'mesaj' => 'Geçersiz sıralama verisi.'], 422);
            return;
        }

        $upd = $this->pdo->prepare('UPDATE ilan_fotolar SET sira = ? WHERE id = ? AND ilan_id = ?');
        foreach ($siralar as $item) {
            if (isset($item['id'], $item['sira'])) {
                $upd->execute([(int) $item['sira'], (int) $item['id'], $ilanId]);
            }
        }

        $fotolar = $this->fetchPhotosForListing($ilanId);
        $this->json(['basarili' => true, 'mesaj' => 'Sıralama güncellendi.', 'fotolar' => $fotolar]);
    }

    // ─── MÜŞTERİ TALEPLERİ (CRM LEADS) ──────────────────────────────────────────

    private function talepOlustur(): void
    {
        $input = $this->getInput();
        $adSoyad = trim((string) ($input['ad_soyad'] ?? ''));
        $telefon = trim((string) ($input['telefon'] ?? ''));
        $email = trim((string) ($input['email'] ?? ''));
        $mesaj = trim((string) ($input['mesaj'] ?? ''));
        $ilanId = $this->nullableInt($input['ilan_id'] ?? null);

        $errors = [];
        if ($adSoyad === '') $errors['ad_soyad'] = ['Ad soyad zorunludur.'];
        if ($telefon === '') $errors['telefon'] = ['Telefon numarası zorunludur.'];
        if ($mesaj === '') $mesaj = 'İlan hakkında detaylı bilgi almak istiyorum.';

        if ($errors) {
            $this->json(['basarili' => false, 'mesaj' => 'Lütfen ad soyad ve telefon alanlarını doldurunuz.', 'hatalar' => $errors], 422);
            return;
        }

        $emlakciId = null;
        if ($ilanId) {
            $s = $this->pdo->prepare('SELECT emlakci_id FROM ilanlar WHERE id = ?');
            $s->execute([$ilanId]);
            $emlakciId = $s->fetchColumn() ?: null;
        }

        $now = date('Y-m-d H:i:s');
        $stmt = $this->pdo->prepare("
            INSERT INTO musteri_talepleri (ilan_id, emlakci_id, ad_soyad, telefon, email, mesaj, durum, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, 'yeni', ?, ?)
        ");
        $stmt->execute([$ilanId, $emlakciId, $adSoyad, $telefon, $email ?: null, $mesaj, $now, $now]);

        $this->json([
            'basarili' => true,
            'mesaj' => 'Talebiniz alındı! Danışmanımız en kısa sürede sizinle iletişime geçecektir.',
            'id' => (int) $this->pdo->lastInsertId(),
        ], 201);
    }

    private function panelTalepler(array $user): void
    {
        $stmt = $this->pdo->prepare("
            SELECT t.*, i.baslik AS ilan_baslik, i.sehir AS ilan_sehir, i.fiyat AS ilan_fiyat
            FROM musteri_talepleri t
            LEFT JOIN ilanlar i ON i.id = t.ilan_id
            WHERE t.emlakci_id = ? OR t.emlakci_id IS NULL
            ORDER BY t.created_at DESC, t.id DESC
        ");
        $stmt->execute([(int) $user['id']]);
        $rows = $stmt->fetchAll();

        $this->json(['basarili' => true, 'data' => $rows]);
    }

    private function talepDurumGuncelle(array $user, int $id): void
    {
        $input = $this->getInput();
        $durum = (string) ($input['durum'] ?? '');
        if (!in_array($durum, ['yeni', 'arandi', 'olumlu', 'olumsuz'], true)) {
            $this->json(['basarili' => false, 'mesaj' => 'Geçersiz talep durumu.'], 422);
            return;
        }

        $stmt = $this->pdo->prepare('UPDATE musteri_talepleri SET durum = ?, updated_at = ? WHERE id = ? AND (emlakci_id = ? OR emlakci_id IS NULL)');
        $stmt->execute([$durum, date('Y-m-d H:i:s'), $id, (int) $user['id']]);

        if ($stmt->rowCount() === 0) {
            $this->json(['basarili' => false, 'mesaj' => 'Talep bulunamadı.'], 404);
            return;
        }

        $this->json(['basarili' => true, 'mesaj' => 'Talep durumu güncellendi.', 'durum' => $durum]);
    }

    private function talepSil(array $user, int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM musteri_talepleri WHERE id = ? AND (emlakci_id = ? OR emlakci_id IS NULL)');
        $stmt->execute([$id, (int) $user['id']]);
        if ($stmt->rowCount() === 0) {
            $this->json(['basarili' => false, 'mesaj' => 'Talep bulunamadı.'], 404);
            return;
        }
        $this->json(['basarili' => true, 'mesaj' => 'Talep silindi.']);
    }

    // ─── SİTE AYARLARI ──────────────────────────────────────────────────────────

    private function getAyarlar(): void
    {
        $rows = $this->pdo->query('SELECT ayar_anahtar, ayar_deger FROM site_ayarlari')->fetchAll();
        $ayarlar = [];
        foreach ($rows as $r) {
            $ayarlar[$r['ayar_anahtar']] = $r['ayar_deger'];
        }
        $this->json(['basarili' => true, 'data' => $ayarlar]);
    }

    private function ayarlarGuncelle(array $user): void
    {
        if (!$this->isAdmin($user)) {
            $this->json(['basarili' => false, 'mesaj' => 'Site ayarlarını sadece yönetici güncelleyebilir.'], 403);
            return;
        }

        $input = $this->getInput();
        $izinli = ['site_adi', 'site_slogan', 'ofis_telefon', 'ofis_whatsapp', 'ofis_email', 'ofis_adres'];

        foreach ($izinli as $key) {
            if (array_key_exists($key, $input)) {
                Database::upsertSetting($this->pdo, $key, trim((string) $input[$key]));
            }
        }

        $this->getAyarlar();
    }

    // ─── YÖNETİCİ (ADMIN) HANDLERS ──────────────────────────────────────────────

    private function isAdmin(array $user): bool
    {
        return strtolower((string) ($user['rol'] ?? 'danisman')) === 'admin';
    }

    private function adminOzet(): void
    {
        $uRow = $this->pdo->query("
            SELECT
                COUNT(*) AS toplam_uye,
                SUM(CASE WHEN is_demo = 0 THEN 1 ELSE 0 END) AS gercek_uye,
                SUM(CASE WHEN aktif = 1 AND is_demo = 0 THEN 1 ELSE 0 END) AS aktif_uye,
                SUM(CASE WHEN rol = 'admin' THEN 1 ELSE 0 END) AS admin_sayisi
            FROM emlakciler
        ")->fetch() ?: [];

        $iRow = $this->pdo->query("
            SELECT
                COUNT(*) AS toplam_ilan,
                SUM(CASE WHEN is_demo = 0 THEN 1 ELSE 0 END) AS gercek_ilan,
                SUM(CASE WHEN is_demo = 1 THEN 1 ELSE 0 END) AS demo_ilan,
                SUM(CASE WHEN aktif = 1 AND is_demo = 0 THEN 1 ELSE 0 END) AS aktif_ilan,
                SUM(CASE WHEN aktif = 0 AND is_demo = 0 THEN 1 ELSE 0 END) AS pasif_ilan,
                SUM(CASE WHEN one_cikan = 1 AND is_demo = 0 THEN 1 ELSE 0 END) AS one_cikan_ilan,
                COALESCE(SUM(CASE WHEN is_demo = 0 THEN goruntulenme ELSE 0 END), 0) AS toplam_goruntulenme
            FROM ilanlar
            WHERE deleted_at IS NULL
        ")->fetch() ?: [];

        $tRow = $this->pdo->query("
            SELECT
                COUNT(*) AS toplam_talep,
                SUM(CASE WHEN durum = 'yeni' THEN 1 ELSE 0 END) AS yeni_talep
            FROM musteri_talepleri
            WHERE is_demo = 0
        ")->fetch() ?: [];

        $this->json([
            'basarili' => true,
            'data' => [
                'toplam_uye' => (int) ($uRow['toplam_uye'] ?? 0),
                'gercek_uye' => (int) ($uRow['gercek_uye'] ?? 0),
                'aktif_uye' => (int) ($uRow['aktif_uye'] ?? 0),
                'admin_sayisi' => (int) ($uRow['admin_sayisi'] ?? 0),
                'toplam_ilan' => (int) ($iRow['toplam_ilan'] ?? 0),
                'gercek_ilan' => (int) ($iRow['gercek_ilan'] ?? 0),
                'demo_ilan' => (int) ($iRow['demo_ilan'] ?? 0),
                'aktif_ilan' => (int) ($iRow['aktif_ilan'] ?? 0),
                'pasif_ilan' => (int) ($iRow['pasif_ilan'] ?? 0),
                'one_cikan_ilan' => (int) ($iRow['one_cikan_ilan'] ?? 0),
                'toplam_goruntulenme' => (int) ($iRow['toplam_goruntulenme'] ?? 0),
                'toplam_talep' => (int) ($tRow['toplam_talep'] ?? 0),
                'yeni_talep' => (int) ($tRow['yeni_talep'] ?? 0),
                'veritabani' => [
                    'driver' => Database::getDriver(),
                    'kalici' => Database::isPersistent(),
                    'uyari' => Database::getFallbackReason(),
                ],
            ],
        ]);
    }

    private function adminKullanicilar(): void
    {
        $sql = "
            SELECT
                e.id, e.ad, e.soyad, e.unvan, e.email, e.telefon, e.rol, e.aktif, e.is_demo, e.created_at,
                (SELECT COUNT(*) FROM ilanlar i WHERE i.emlakci_id = e.id AND i.deleted_at IS NULL AND i.is_demo = 0) AS ilan_sayisi
            FROM emlakciler e
            ORDER BY e.is_demo ASC, e.id DESC
        ";
        $rows = $this->pdo->query($sql)->fetchAll();
        $data = array_map(fn($r) => [
            'id' => (int) $r['id'],
            'ad' => $r['ad'],
            'soyad' => $r['soyad'],
            'unvan' => $r['unvan'] ?? 'Gayrimenkul Danışmanı',
            'email' => $r['email'],
            'telefon' => $r['telefon'],
            'rol' => $r['rol'] ?? 'danisman',
            'aktif' => (bool) $r['aktif'],
            'is_demo' => (bool) ($r['is_demo'] ?? false),
            'ilan_sayisi' => (int) ($r['ilan_sayisi'] ?? 0),
            'created_at' => $r['created_at'],
        ], $rows);

        $this->json(['basarili' => true, 'data' => $data]);
    }

    private function adminKullaniciDurum(array $admin, int $id): void
    {
        if ((int) $admin['id'] === $id) {
            $this->json(['basarili' => false, 'mesaj' => 'Kendi hesabınızı pasif duruma getiremezsiniz.'], 422);
            return;
        }
        $stmt = $this->pdo->prepare('SELECT aktif FROM emlakciler WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) {
            $this->json(['basarili' => false, 'mesaj' => 'Üye bulunamadı.'], 404);
            return;
        }
        $yeni = (int) $row['aktif'] ? 0 : 1;
        $this->pdo->prepare('UPDATE emlakciler SET aktif = ?, updated_at = ? WHERE id = ?')->execute([$yeni, date('Y-m-d H:i:s'), $id]);
        if (!$yeni) {
            $this->pdo->prepare('DELETE FROM personal_access_tokens WHERE emlakci_id = ?')->execute([$id]);
        }
        $this->json([
            'basarili' => true,
            'mesaj' => $yeni ? 'Üye aktif edildi.' : 'Üye pasif edildi ve oturumu kapatıldı.',
            'aktif' => (bool) $yeni,
        ]);
    }

    private function adminKullaniciRol(array $admin, int $id): void
    {
        if ((int) $admin['id'] === $id) {
            $this->json(['basarili' => false, 'mesaj' => 'Kendi yetkinizi değiştiremezsiniz.'], 422);
            return;
        }
        $input = $this->getInput();
        $rol = strtolower(trim((string) ($input['rol'] ?? '')));
        if (!in_array($rol, ['admin', 'danisman'], true)) {
            $this->json(['basarili' => false, 'mesaj' => 'Geçersiz rol.'], 422);
            return;
        }
        $stmt = $this->pdo->prepare('UPDATE emlakciler SET rol = ?, updated_at = ? WHERE id = ?');
        $stmt->execute([$rol, date('Y-m-d H:i:s'), $id]);
        if ($stmt->rowCount() === 0) {
            $this->json(['basarili' => false, 'mesaj' => 'Üye bulunamadı.'], 404);
            return;
        }
        $this->json(['basarili' => true, 'mesaj' => 'Üye yetkisi güncellendi.', 'rol' => $rol]);
    }

    private function adminKullaniciSil(array $admin, int $id): void
    {
        if ((int) $admin['id'] === $id) {
            $this->json(['basarili' => false, 'mesaj' => 'Kendi hesabınızı silemezsiniz.'], 422);
            return;
        }
        $stmt = $this->pdo->prepare('DELETE FROM emlakciler WHERE id = ?');
        $stmt->execute([$id]);
        if ($stmt->rowCount() === 0) {
            $this->json(['basarili' => false, 'mesaj' => 'Üye bulunamadı.'], 404);
            return;
        }
        $this->json(['basarili' => true, 'mesaj' => 'Üye ve ilanları silindi.']);
    }

    private function adminKullaniciIlanlari(int $id): void
    {
        $uStmt = $this->pdo->prepare('SELECT id, ad, soyad, unvan, email, telefon, rol, aktif, created_at FROM emlakciler WHERE id = ? LIMIT 1');
        $uStmt->execute([$id]);
        $uye = $uStmt->fetch();
        if (!$uye) {
            $this->json(['basarili' => false, 'mesaj' => 'Üye bulunamadı.'], 404);
            return;
        }

        $sql = "
            SELECT i.*, e.ad AS e_ad, e.soyad AS e_soyad, e.unvan AS e_unvan, e.telefon AS e_telefon, e.whatsapp AS e_whatsapp, e.foto AS e_foto
            FROM ilanlar i
            LEFT JOIN emlakciler e ON e.id = i.emlakci_id
            WHERE i.emlakci_id = ? AND i.deleted_at IS NULL
            ORDER BY i.created_at DESC, i.id DESC
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$id]);
        $rows = $stmt->fetchAll();

        $this->json([
            'basarili' => true,
            'uye' => [
                'id' => (int) $uye['id'],
                'ad' => $uye['ad'],
                'soyad' => $uye['soyad'],
                'unvan' => $uye['unvan'] ?? 'Gayrimenkul Danışmanı',
                'email' => $uye['email'],
                'telefon' => $uye['telefon'],
                'rol' => $uye['rol'] ?? 'danisman',
                'aktif' => (bool) $uye['aktif'],
                'created_at' => $uye['created_at'],
            ],
            'data' => $this->hydrateListings($rows, false),
        ]);
    }

    private function adminIlanlar(): void
    {
        $where = ['i.deleted_at IS NULL'];
        $params = [];

        if (!empty($_GET['q'])) {
            $q = '%' . trim((string) $_GET['q']) . '%';
            $where[] = "(LOWER(i.baslik) LIKE LOWER(?) OR LOWER(i.sehir) LIKE LOWER(?) OR LOWER(COALESCE(i.ilce, '')) LIKE LOWER(?) OR LOWER(COALESCE(e.ad, '')) LIKE LOWER(?) OR LOWER(COALESCE(e.soyad, '')) LIKE LOWER(?))";
            array_push($params, $q, $q, $q, $q, $q);
        }
        if (!empty($_GET['tur'])) {
            $where[] = 'i.tur = ?';
            $params[] = $_GET['tur'];
        }
        if (isset($_GET['aktif']) && $_GET['aktif'] !== '') {
            $where[] = 'i.aktif = ?';
            $params[] = (int) $_GET['aktif'];
        }
        $tip = strtolower(trim((string) ($_GET['tip'] ?? 'tumu')));
        if ($tip === 'gercek') {
            $where[] = 'i.is_demo = 0';
        } elseif ($tip === 'demo') {
            $where[] = 'i.is_demo = 1';
        }

        $whereSql = implode(' AND ', $where);
        $perPage = max(1, min(50, (int) ($_GET['per_page'] ?? 20)));
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $offset = ($page - 1) * $perPage;

        $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM ilanlar i LEFT JOIN emlakciler e ON e.id = i.emlakci_id WHERE {$whereSql}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $sql = "
            SELECT i.*, e.ad AS e_ad, e.soyad AS e_soyad, e.unvan AS e_unvan, e.telefon AS e_telefon, e.whatsapp AS e_whatsapp, e.foto AS e_foto
            FROM ilanlar i
            LEFT JOIN emlakciler e ON e.id = i.emlakci_id
            WHERE {$whereSql}
            ORDER BY i.created_at DESC, i.id DESC
            LIMIT {$perPage} OFFSET {$offset}
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        $this->json([
            'basarili' => true,
            'data' => $this->hydrateListings($rows, false),
            'meta' => [
                'toplam' => $total,
                'sayfa' => $page,
                'son_sayfa' => max(1, (int) ceil($total / $perPage)),
                'per_page' => $perPage,
            ],
        ]);
    }

    private function adminDemoTemizle(): void
    {
        $silinenIlan = $this->pdo->exec("DELETE FROM ilanlar WHERE is_demo = 1");
        $silinenTalep = $this->pdo->exec("DELETE FROM musteri_talepleri WHERE is_demo = 1");
        $silinenUye = $this->pdo->exec("DELETE FROM emlakciler WHERE is_demo = 1 AND rol <> 'admin'");

        $this->json([
            'basarili' => true,
            'mesaj' => "Örnek veriler temizlendi ({$silinenIlan} ilan, {$silinenTalep} talep, {$silinenUye} demo danışman).",
            'silinen_ilan' => (int) $silinenIlan,
            'silinen_talep' => (int) $silinenTalep,
            'silinen_uye' => (int) $silinenUye,
        ]);
    }

    // ─── HELPERS ────────────────────────────────────────────────────────────────

    private function authenticate(): ?array
    {
        $bearer = $this->getBearerToken();
        if (!$bearer) {
            return null;
        }

        $hash = hash('sha256', $bearer);
        $stmt = $this->pdo->prepare("
            SELECT e.*
            FROM personal_access_tokens t
            INNER JOIN emlakciler e ON e.id = t.emlakci_id
            WHERE t.token_hash = ? AND e.aktif = 1
            LIMIT 1
        ");
        $stmt->execute([$hash]);
        $user = $stmt->fetch();

        if (!$user) {
            return null;
        }

        $this->pdo->prepare('UPDATE personal_access_tokens SET last_used_at = ? WHERE token_hash = ?')
            ->execute([date('Y-m-d H:i:s'), $hash]);

        return $user;
    }

    private function createToken(int $emlakciId): string
    {
        $plain = bin2hex(random_bytes(32));
        $hash = hash('sha256', $plain);
        $this->pdo->prepare('INSERT INTO personal_access_tokens (emlakci_id, token_hash, created_at) VALUES (?, ?, ?)')
            ->execute([$emlakciId, $hash, date('Y-m-d H:i:s')]);
        return $plain;
    }

    private function getBearerToken(): ?string
    {
        $header = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
        if ($header === '' && function_exists('getallheaders')) {
            $headers = getallheaders();
            $header = $headers['Authorization'] ?? $headers['authorization'] ?? '';
        }
        if (preg_match('/Bearer\s+(.+)/i', (string) $header, $m)) {
            return trim($m[1]);
        }
        return null;
    }

    private function getInput(): array
    {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        if (str_contains($contentType, 'application/json')) {
            $raw = file_get_contents('php://input');
            $decoded = json_decode($raw ?: '{}', true);
            return is_array($decoded) ? $decoded : [];
        }
        if (!empty($_POST)) {
            return $_POST;
        }
        $raw = file_get_contents('php://input');
        if ($raw) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                return $decoded;
            }
            parse_str($raw, $parsed);
            return is_array($parsed) ? $parsed : [];
        }
        return [];
    }

    private function validateIlan(array $input, bool $required): array
    {
        $errors = [];
        $check = fn(string $key) => $required || array_key_exists($key, $input);

        if ($check('baslik') && trim((string) ($input['baslik'] ?? '')) === '') {
            $errors['baslik'] = ['Başlık zorunludur.'];
        }
        if ($check('aciklama') && trim((string) ($input['aciklama'] ?? '')) === '') {
            $errors['aciklama'] = ['Açıklama zorunludur.'];
        }
        if ($check('fiyat') && (!isset($input['fiyat']) || !is_numeric($input['fiyat']) || (float) $input['fiyat'] < 0)) {
            $errors['fiyat'] = ['Geçerli bir fiyat giriniz.'];
        }
        if ($check('tur') && !in_array($input['tur'] ?? '', ['satilik', 'kiralik'], true)) {
            $errors['tur'] = ['İlan türü satılık veya kiralık olmalıdır.'];
        }
        if ($check('mulk_tipi') && !in_array($input['mulk_tipi'] ?? '', ['daire', 'villa', 'arsa', 'isyeri', 'mustakil', 'yazlik'], true)) {
            $errors['mulk_tipi'] = ['Geçerli bir mülk tipi seçiniz.'];
        }
        if ($check('sehir') && trim((string) ($input['sehir'] ?? '')) === '') {
            $errors['sehir'] = ['Şehir zorunludur.'];
        }

        return $errors;
    }

    private function hydrateListings(array $rows, bool $includeAllPhotos): array
    {
        if (empty($rows)) {
            return [];
        }

        $ids = array_map(fn($r) => (int) $r['id'], $rows);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $photoStmt = $this->pdo->prepare("SELECT * FROM ilan_fotolar WHERE ilan_id IN ({$placeholders}) ORDER BY sira ASC, id ASC");
        $photoStmt->execute($ids);

        $photosByIlan = [];
        foreach ($photoStmt->fetchAll() as $p) {
            $url = !empty($p['harici_url'])
                ? $p['harici_url']
                : '/storage/ilanlar/' . $p['dosya_adi'];

            $photosByIlan[(int) $p['ilan_id']][] = [
                'id' => (int) $p['id'],
                'ilan_id' => (int) $p['ilan_id'],
                'dosya_adi' => $p['dosya_adi'],
                'sira' => (int) $p['sira'],
                'url' => $url,
                'thumb_url' => $url,
            ];
        }

        $result = [];
        foreach ($rows as $row) {
            $id = (int) $row['id'];
            $fotolar = $photosByIlan[$id] ?? [];

            $emlakci = null;
            if (!empty($row['e_ad'])) {
                $emlakci = [
                    'id' => (int) $row['emlakci_id'],
                    'ad' => $row['e_ad'],
                    'soyad' => $row['e_soyad'],
                    'unvan' => $row['e_unvan'] ?? 'Gayrimenkul Danışmanı',
                    'telefon' => $row['e_telefon'],
                    'whatsapp' => $row['e_whatsapp'],
                    'foto_url' => !empty($row['e_foto']) ? '/storage/emlakci/' . $row['e_foto'] : null,
                ];
            }

            $item = [
                'id' => $id,
                'emlakci_id' => (int) $row['emlakci_id'],
                'baslik' => $row['baslik'],
                'aciklama' => $row['aciklama'],
                'fiyat' => (float) $row['fiyat'],
                'tur' => $row['tur'],
                'mulk_tipi' => $row['mulk_tipi'],
                'sehir' => $row['sehir'],
                'ilce' => $row['ilce'],
                'mahalle' => $row['mahalle'],
                'adres' => $row['adres'],
                'koordinat_lat' => $row['koordinat_lat'] !== null ? (float) $row['koordinat_lat'] : null,
                'koordinat_lng' => $row['koordinat_lng'] !== null ? (float) $row['koordinat_lng'] : null,
                'oda_sayisi' => $row['oda_sayisi'],
                'banyo_sayisi' => $row['banyo_sayisi'] !== null ? (int) $row['banyo_sayisi'] : null,
                'm2_brut' => $row['m2_brut'] !== null ? (int) $row['m2_brut'] : null,
                'm2_net' => $row['m2_net'] !== null ? (int) $row['m2_net'] : null,
                'kat' => $row['kat'] !== null ? (int) $row['kat'] : null,
                'bina_kat' => $row['bina_kat'] !== null ? (int) $row['bina_kat'] : null,
                'bina_yasi' => $row['bina_yasi'] !== null ? (int) $row['bina_yasi'] : null,
                'isitma_tipi' => $row['isitma_tipi'],
                'aidat' => $row['aidat'] !== null ? (float) $row['aidat'] : null,
                'tapu_durumu' => $row['tapu_durumu'],
                'aktif' => (bool) $row['aktif'],
                'one_cikan' => (bool) $row['one_cikan'],
                'is_demo' => (bool) ($row['is_demo'] ?? false),
                'goruntulenme' => (int) ($row['goruntulenme'] ?? 0),
                'created_at' => $row['created_at'],
                'updated_at' => $row['updated_at'],
                'emlakci' => $emlakci,
                'kapak_foto' => $fotolar[0] ?? null,
            ];

            if ($includeAllPhotos) {
                $item['fotolar'] = $fotolar;
            }

            $result[] = $item;
        }

        return $result;
    }

    private function fetchPhotosForListing(int $ilanId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM ilan_fotolar WHERE ilan_id = ? ORDER BY sira ASC, id ASC');
        $stmt->execute([$ilanId]);
        $out = [];
        foreach ($stmt->fetchAll() as $p) {
            $url = !empty($p['harici_url']) ? $p['harici_url'] : '/storage/ilanlar/' . $p['dosya_adi'];
            $out[] = [
                'id' => (int) $p['id'],
                'ilan_id' => $ilanId,
                'dosya_adi' => $p['dosya_adi'],
                'sira' => (int) $p['sira'],
                'url' => $url,
                'thumb_url' => $url,
            ];
        }
        return $out;
    }

    private function processUploadedListingPhotos(int $ilanId, int $startOrder): array
    {
        if (empty($_FILES['fotolar'])) {
            return [];
        }

        $files = $this->normalizeFilesArray($_FILES['fotolar']);
        $added = [];
        $now = date('Y-m-d H:i:s');
        $storeInDb = $this->shouldStorePhotosInDb();

        $stmtFile = $this->pdo->prepare('INSERT INTO ilan_fotolar (ilan_id, dosya_adi, harici_url, sira, created_at, updated_at) VALUES (?, ?, NULL, ?, ?, ?)');
        $stmtDb   = $this->pdo->prepare('INSERT INTO ilan_fotolar (ilan_id, dosya_adi, harici_url, sira, created_at, updated_at) VALUES (?, NULL, ?, ?, ?, ?)');

        foreach ($files as $idx => $file) {
            if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                continue;
            }
            $sira = $startOrder + $idx;

            if ($storeInDb) {
                $dataUri = $this->fileToDataUri($file);
                if (!$dataUri) {
                    continue;
                }
                $stmtDb->execute([$ilanId, $dataUri, $sira, $now, $now]);
                $fotoId = (int) $this->pdo->lastInsertId();
                $added[] = [
                    'id' => $fotoId,
                    'ilan_id' => $ilanId,
                    'dosya_adi' => null,
                    'sira' => $sira,
                    'url' => $dataUri,
                    'thumb_url' => $dataUri,
                ];
                continue;
            }

            $savedName = $this->saveUploadedFile($file, 'ilanlar', 'ilan_' . $ilanId . '_' . $sira);
            if (!$savedName) {
                continue;
            }
            $stmtFile->execute([$ilanId, $savedName, $sira, $now, $now]);
            $fotoId = (int) $this->pdo->lastInsertId();
            $url = '/storage/ilanlar/' . $savedName;
            $added[] = [
                'id' => $fotoId,
                'ilan_id' => $ilanId,
                'dosya_adi' => $savedName,
                'sira' => $sira,
                'url' => $url,
                'thumb_url' => $url,
            ];
        }

        return $added;
    }

    private function shouldStorePhotosInDb(): bool
    {
        $flag = strtolower((string) (getenv('STORE_PHOTOS_IN_DB') ?: ''));
        if (in_array($flag, ['1', 'true', 'yes', 'on'], true)) {
            return true;
        }
        if (in_array($flag, ['0', 'false', 'no', 'off'], true)) {
            return false;
        }
        $dataDir = trim((string) (getenv('DATA_DIR') ?: ''));
        return $dataDir === '' && in_array(Database::getDriver(), ['pgsql', 'mysql'], true);
    }

    private function fileToDataUri(array $file): ?string
    {
        if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
            return null;
        }
        $ext = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
        $mimeMap = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
        ];
        if (!isset($mimeMap[$ext])) {
            return null;
        }
        $tmpName = $file['tmp_name'] ?? '';
        if (!is_file($tmpName)) {
            return null;
        }
        $bytes = @file_get_contents($tmpName);
        if ($bytes === false || $bytes === '') {
            return null;
        }
        return 'data:' . $mimeMap[$ext] . ';base64,' . base64_encode($bytes);
    }

    private function processPhotoUrls(int $ilanId, mixed $rawUrls): void
    {
        if (empty($rawUrls)) {
            return;
        }
        $urls = is_array($rawUrls) ? $rawUrls : (json_decode((string) $rawUrls, true) ?: []);
        if (!is_array($urls) || empty($urls)) {
            return;
        }

        $maxSira = (int) $this->pdo->query("SELECT COALESCE(MAX(sira), -1) FROM ilan_fotolar WHERE ilan_id = {$ilanId}")->fetchColumn();
        $now = date('Y-m-d H:i:s');
        $stmt = $this->pdo->prepare('INSERT INTO ilan_fotolar (ilan_id, dosya_adi, harici_url, sira, created_at, updated_at) VALUES (?, NULL, ?, ?, ?, ?)');

        foreach ($urls as $u) {
            $url = trim((string) $u);
            if ($url === '') {
                continue;
            }
            $isWebUrl = filter_var($url, FILTER_VALIDATE_URL) && (str_starts_with($url, 'http://') || str_starts_with($url, 'https://'));
            $isDataImg = (bool) preg_match('#^data:image/(jpeg|jpg|png|webp);base64,#i', $url) && strlen($url) < 4 * 1024 * 1024;
            if ($isWebUrl || $isDataImg) {
                $maxSira++;
                $stmt->execute([$ilanId, $url, $maxSira, $now, $now]);
            }
        }
    }

    private function normalizeFilesArray(array $filePost): array
    {
        if (!is_array($filePost['name'])) {
            return [$filePost];
        }
        $normalized = [];
        $count = count($filePost['name']);
        for ($i = 0; $i < $count; $i++) {
            $normalized[] = [
                'name' => $filePost['name'][$i],
                'type' => $filePost['type'][$i],
                'tmp_name' => $filePost['tmp_name'][$i],
                'error' => $filePost['error'][$i],
                'size' => $filePost['size'][$i],
            ];
        }
        return $normalized;
    }

    private function saveUploadedFile(array $file, string $subDir, string $prefix): ?string
    {
        if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
            return null;
        }

        $ext = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
        $allowedExt = ['jpg', 'jpeg', 'png', 'webp'];
        if (!in_array($ext, $allowedExt, true)) {
            return null;
        }

        $tmpName = $file['tmp_name'] ?? '';
        if (!is_file($tmpName)) {
            return null;
        }

        $targetDir = $this->storagePublicPath . DIRECTORY_SEPARATOR . $subDir;
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0775, true);
        }

        $filename = $prefix . '_' . time() . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
        $destination = $targetDir . DIRECTORY_SEPARATOR . $filename;

        if (!move_uploaded_file($tmpName, $destination)) {
            if (!@rename($tmpName, $destination) && !@copy($tmpName, $destination)) {
                return null;
            }
        }

        return $filename;
    }

    private function formatEmlakci(array $emlakci): array
    {
        return [
            'id' => (int) $emlakci['id'],
            'ad' => $emlakci['ad'],
            'soyad' => $emlakci['soyad'],
            'unvan' => $emlakci['unvan'] ?? 'Gayrimenkul Danışmanı',
            'email' => $emlakci['email'],
            'telefon' => $emlakci['telefon'],
            'whatsapp' => $emlakci['whatsapp'] ?? null,
            'rol' => $emlakci['rol'] ?? 'danisman',
            'foto_url' => !empty($emlakci['foto']) ? '/storage/emlakci/' . $emlakci['foto'] : null,
        ];
    }

    private function parseBool(mixed $value, bool $default = false): bool
    {
        if (is_bool($value)) return $value;
        if (is_int($value)) return $value !== 0;
        if (is_string($value)) {
            $parsed = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($parsed !== null) return $parsed;
        }
        return $default;
    }

    private function nullableString(mixed $v): ?string
    {
        if ($v === null) return null;
        $s = trim((string) $v);
        return $s === '' ? null : $s;
    }

    private function nullableInt(mixed $v): ?int
    {
        if ($v === null || $v === '') return null;
        return is_numeric($v) ? (int) $v : null;
    }

    private function nullableFloat(mixed $v): ?float
    {
        if ($v === null || $v === '') return null;
        return is_numeric($v) ? (float) $v : null;
    }

    private function setCorsHeaders(): void
    {
        $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
        $host = $_SERVER['HTTP_HOST'] ?? '';
        if ($origin !== '' && $host !== '' && str_contains($origin, $host)) {
            header("Access-Control-Allow-Origin: {$origin}");
            header('Access-Control-Allow-Credentials: true');
        } elseif ($origin === '') {
            header('Access-Control-Allow-Origin: *');
        }
        header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, Accept');
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: geolocation=(self), camera=(), microphone=()');
    }

    private function getClientIp(): string
    {
        $forwarded = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '';
        if ($forwarded !== '') {
            $parts = explode(',', $forwarded);
            return trim($parts[0]);
        }
        return (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    }

    private function checkRateLimit(string $bucket, int $maxHits, int $windowSeconds): bool
    {
        $ip = $this->getClientIp();
        $dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'emlakport_rl';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        $file = $dir . DIRECTORY_SEPARATOR . md5($bucket . '|' . $ip) . '.json';
        $now = time();
        $hits = [];

        if (is_file($file)) {
            $raw = @file_get_contents($file);
            $decoded = json_decode($raw ?: '[]', true);
            if (is_array($decoded)) {
                $hits = array_values(array_filter($decoded, fn($ts) => is_int($ts) && ($now - $ts) < $windowSeconds));
            }
        }

        if (count($hits) >= $maxHits) {
            header('Retry-After: ' . $windowSeconds);
            $this->json([
                'basarili' => false,
                'mesaj' => 'Çok fazla deneme yaptınız. Güvenlik için lütfen birkaç dakika sonra tekrar deneyin.',
            ], 429);
            return false;
        }

        $hits[] = $now;
        @file_put_contents($file, json_encode($hits), LOCK_EX);
        return true;
    }

    private function json(array $payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
