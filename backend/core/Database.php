<?php

declare(strict_types=1);

namespace EmlakCore;

use PDO;
use PDOException;

class Database
{
    private static ?PDO $pdo = null;
    private static string $driver = 'sqlite';
    private static ?string $fallbackReason = null;

    public static function getConnection(): PDO
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }

        $env = self::loadEnv();
        $databaseUrl = trim((string) (getenv('DATABASE_URL') ?: ($env['DATABASE_URL'] ?? '')));
        $connection = strtolower(trim((string) (getenv('DB_CONNECTION') ?: ($env['DB_CONNECTION'] ?? ''))));

        // DATABASE_URL tanımlıysa her zaman öncelik ver (yanlışlıkla sqlite kalsa bile)
        if ($databaseUrl !== '') {
            if (str_starts_with($databaseUrl, 'postgres://') || str_starts_with($databaseUrl, 'postgresql://')) {
                $connection = 'pgsql';
            } elseif (str_starts_with($databaseUrl, 'mysql://')) {
                $connection = 'mysql';
            }
        }
        if ($connection === '') {
            $connection = 'sqlite';
        }

        // 1) PostgreSQL (Supabase / Render Postgres / Neon)
        if ($connection === 'pgsql' || $connection === 'postgres' || $connection === 'postgresql') {
            try {
                if ($databaseUrl !== '') {
                    $parts = parse_url($databaseUrl);
                    $host = $parts['host'] ?? '127.0.0.1';
                    $port = (string) ($parts['port'] ?? '5432');
                    $db   = ltrim((string) ($parts['path'] ?? 'postgres'), '/');
                    $user = isset($parts['user']) ? urldecode($parts['user']) : 'postgres';
                    $pass = isset($parts['pass']) ? urldecode($parts['pass']) : '';
                    parse_str((string) ($parts['query'] ?? ''), $queryParams);
                    $sslmode = $queryParams['sslmode'] ?? (getenv('DB_SSLMODE') ?: 'require');
                } else {
                    $host = getenv('DB_HOST') ?: ($env['DB_HOST'] ?? '127.0.0.1');
                    $port = getenv('DB_PORT') ?: ($env['DB_PORT'] ?? '5432');
                    $db   = getenv('DB_DATABASE') ?: ($env['DB_DATABASE'] ?? 'postgres');
                    $user = getenv('DB_USERNAME') ?: ($env['DB_USERNAME'] ?? 'postgres');
                    $pass = getenv('DB_PASSWORD') !== false ? (string) getenv('DB_PASSWORD') : ($env['DB_PASSWORD'] ?? '');
                    $sslmode = getenv('DB_SSLMODE') ?: ($env['DB_SSLMODE'] ?? 'require');
                }

                $dsn = "pgsql:host={$host};port={$port};dbname={$db};sslmode={$sslmode}";
                self::$pdo = new PDO($dsn, $user, $pass, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                    PDO::ATTR_TIMEOUT => 5,
                ]);
                self::$driver = 'pgsql';
                self::initializePgsqlSchema(self::$pdo);
                self::ensureDemoColumns(self::$pdo);
                self::ensureIndexes(self::$pdo);
                self::seedIfEmpty(self::$pdo);
                return self::$pdo;
            } catch (PDOException $e) {
                self::$fallbackReason = 'PostgreSQL bağlantısı kurulamadı, SQLite kullanılıyor.';
                error_log('[EmlakPort DB] ' . $e->getMessage());
            }
        }

        // 2) MySQL (Aiven / TiDB / Clever Cloud / cPanel)
        if ($connection === 'mysql') {
            try {
                if ($databaseUrl !== '') {
                    $parts = parse_url($databaseUrl);
                    $host = $parts['host'] ?? '127.0.0.1';
                    $port = (string) ($parts['port'] ?? '3306');
                    $db   = ltrim((string) ($parts['path'] ?? 'emlak_sitesi'), '/');
                    $user = isset($parts['user']) ? urldecode($parts['user']) : 'root';
                    $pass = isset($parts['pass']) ? urldecode($parts['pass']) : '';
                } else {
                    $host = getenv('DB_HOST') ?: ($env['DB_HOST'] ?? '127.0.0.1');
                    $port = getenv('DB_PORT') ?: ($env['DB_PORT'] ?? '3306');
                    $db   = getenv('DB_DATABASE') ?: ($env['DB_DATABASE'] ?? 'emlak_sitesi');
                    $user = getenv('DB_USERNAME') ?: ($env['DB_USERNAME'] ?? 'root');
                    $pass = getenv('DB_PASSWORD') !== false ? (string) getenv('DB_PASSWORD') : ($env['DB_PASSWORD'] ?? '');
                }

                $dsn = "mysql:host={$host};port={$port};dbname={$db};charset=utf8mb4";
                self::$pdo = new PDO($dsn, $user, $pass, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                    PDO::ATTR_TIMEOUT => 5,
                ]);
                self::$driver = 'mysql';
                self::initializeMysqlSchema(self::$pdo);
                self::ensureDemoColumns(self::$pdo);
                self::ensureIndexes(self::$pdo);
                self::seedIfEmpty(self::$pdo);
                return self::$pdo;
            } catch (PDOException $e) {
                self::$fallbackReason = 'MySQL bağlantısı kurulamadı, SQLite kullanılıyor.';
                error_log('[EmlakPort DB] ' . $e->getMessage());
            }
        }

        // 3) SQLite (yerel geliştirme veya Render kalıcı disk)
        $dataDir = getenv('DATA_DIR');
        $dbDir = ($dataDir && trim($dataDir) !== '')
            ? rtrim($dataDir, '/\\')
            : dirname(__DIR__) . DIRECTORY_SEPARATOR . 'database';
        if (!is_dir($dbDir)) {
            mkdir($dbDir, 0775, true);
        }

        $dbPath = $dbDir . DIRECTORY_SEPARATOR . 'emlak.sqlite';
        self::$pdo = new PDO('sqlite:' . $dbPath, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        self::$driver = 'sqlite';
        self::$pdo->exec('PRAGMA foreign_keys = ON;');
        self::$pdo->exec('PRAGMA journal_mode = WAL;');

        self::initializeSqliteSchema(self::$pdo);
        self::ensureDemoColumns(self::$pdo);
        self::ensureIndexes(self::$pdo);
        self::seedIfEmpty(self::$pdo);

        return self::$pdo;
    }

    public static function getDriver(): string
    {
        return self::$driver;
    }

    public static function getFallbackReason(): ?string
    {
        return self::$fallbackReason;
    }

    public static function isPersistent(): bool
    {
        $dataDir = getenv('DATA_DIR');
        if ($dataDir && trim($dataDir) !== '') {
            return true;
        }
        return in_array(self::$driver, ['pgsql', 'mysql'], true);
    }

    public static function upsertSetting(PDO $pdo, string $key, string $value): void
    {
        if (self::$driver === 'pgsql') {
            $stmt = $pdo->prepare('
                INSERT INTO site_ayarlari (ayar_anahtar, ayar_deger)
                VALUES (?, ?)
                ON CONFLICT (ayar_anahtar) DO UPDATE SET ayar_deger = EXCLUDED.ayar_deger
            ');
            $stmt->execute([$key, $value]);
            return;
        }

        if (self::$driver === 'mysql') {
            $stmt = $pdo->prepare('
                INSERT INTO site_ayarlari (ayar_anahtar, ayar_deger)
                VALUES (?, ?)
                ON DUPLICATE KEY UPDATE ayar_deger = VALUES(ayar_deger)
            ');
            $stmt->execute([$key, $value]);
            return;
        }

        $stmt = $pdo->prepare('INSERT OR REPLACE INTO site_ayarlari (ayar_anahtar, ayar_deger) VALUES (?, ?)');
        $stmt->execute([$key, $value]);
    }

    private static function loadEnv(): array
    {
        $envFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env';
        if (!is_file($envFile)) {
            return [];
        }

        $result = [];
        $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (!$lines) {
            return [];
        }

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#') || !str_contains($trimmed, '=')) {
                continue;
            }
            [$key, $val] = explode('=', $trimmed, 2);
            $key = trim($key);
            $val = trim($val);
            $val = trim($val, "\"'");
            $result[$key] = $val;
        }

        return $result;
    }

    private static function initializeSqliteSchema(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS emlakciler (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                ad TEXT NOT NULL,
                soyad TEXT NOT NULL,
                unvan TEXT DEFAULT 'Gayrimenkul Danışmanı',
                email TEXT NOT NULL UNIQUE,
                password TEXT NOT NULL,
                telefon TEXT,
                whatsapp TEXT,
                foto TEXT,
                rol TEXT DEFAULT 'danisman',
                aktif INTEGER NOT NULL DEFAULT 1,
                created_at TEXT DEFAULT CURRENT_TIMESTAMP,
                updated_at TEXT DEFAULT CURRENT_TIMESTAMP
            );
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS personal_access_tokens (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                emlakci_id INTEGER NOT NULL,
                name TEXT DEFAULT 'emlakci-token',
                token_hash TEXT NOT NULL UNIQUE,
                last_used_at TEXT,
                created_at TEXT DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (emlakci_id) REFERENCES emlakciler(id) ON DELETE CASCADE
            );
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS ilanlar (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                emlakci_id INTEGER NOT NULL,
                baslik TEXT NOT NULL,
                aciklama TEXT NOT NULL,
                fiyat REAL NOT NULL,
                tur TEXT NOT NULL DEFAULT 'satilik',
                mulk_tipi TEXT NOT NULL DEFAULT 'daire',
                sehir TEXT NOT NULL,
                ilce TEXT,
                mahalle TEXT,
                adres TEXT,
                koordinat_lat REAL,
                koordinat_lng REAL,
                oda_sayisi TEXT,
                banyo_sayisi INTEGER,
                m2_brut INTEGER,
                m2_net INTEGER,
                kat INTEGER,
                bina_kat INTEGER,
                bina_yasi INTEGER,
                isitma_tipi TEXT,
                aidat REAL,
                tapu_durumu TEXT,
                aktif INTEGER NOT NULL DEFAULT 1,
                one_cikan INTEGER NOT NULL DEFAULT 0,
                goruntulenme INTEGER NOT NULL DEFAULT 0,
                created_at TEXT DEFAULT CURRENT_TIMESTAMP,
                updated_at TEXT DEFAULT CURRENT_TIMESTAMP,
                deleted_at TEXT DEFAULT NULL,
                FOREIGN KEY (emlakci_id) REFERENCES emlakciler(id) ON DELETE CASCADE
            );
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS ilan_fotolar (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                ilan_id INTEGER NOT NULL,
                dosya_adi TEXT,
                harici_url TEXT,
                sira INTEGER NOT NULL DEFAULT 0,
                created_at TEXT DEFAULT CURRENT_TIMESTAMP,
                updated_at TEXT DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (ilan_id) REFERENCES ilanlar(id) ON DELETE CASCADE
            );
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS musteri_talepleri (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                ilan_id INTEGER DEFAULT NULL,
                emlakci_id INTEGER DEFAULT NULL,
                ad_soyad TEXT NOT NULL,
                telefon TEXT NOT NULL,
                email TEXT,
                mesaj TEXT NOT NULL,
                durum TEXT NOT NULL DEFAULT 'yeni',
                created_at TEXT DEFAULT CURRENT_TIMESTAMP,
                updated_at TEXT DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (ilan_id) REFERENCES ilanlar(id) ON DELETE SET NULL,
                FOREIGN KEY (emlakci_id) REFERENCES emlakciler(id) ON DELETE SET NULL
            );
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS site_ayarlari (
                ayar_anahtar TEXT PRIMARY KEY,
                ayar_deger TEXT
            );
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS password_resets (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                email TEXT NOT NULL,
                code_hash TEXT NOT NULL,
                expires_at INTEGER NOT NULL,
                used INTEGER NOT NULL DEFAULT 0,
                created_at TEXT DEFAULT CURRENT_TIMESTAMP
            );
        ");

        $pdo->exec("CREATE INDEX IF NOT EXISTS idx_ilanlar_filtre ON ilanlar(aktif, deleted_at, tur, mulk_tipi, sehir);");
        $pdo->exec("CREATE INDEX IF NOT EXISTS idx_ilanlar_emlakci ON ilanlar(emlakci_id, deleted_at);");
        $pdo->exec("CREATE INDEX IF NOT EXISTS idx_fotolar_ilan ON ilan_fotolar(ilan_id, sira);");
        $pdo->exec("CREATE INDEX IF NOT EXISTS idx_talepler_emlakci ON musteri_talepleri(emlakci_id, durum);");
        $pdo->exec("CREATE INDEX IF NOT EXISTS idx_resets_email ON password_resets(email);");
    }

    private static function initializePgsqlSchema(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS emlakciler (
                id SERIAL PRIMARY KEY,
                ad VARCHAR(120) NOT NULL,
                soyad VARCHAR(120) NOT NULL,
                unvan VARCHAR(150) DEFAULT 'Gayrimenkul Danışmanı',
                email VARCHAR(191) NOT NULL UNIQUE,
                password VARCHAR(255) NOT NULL,
                telefon VARCHAR(40),
                whatsapp VARCHAR(40),
                foto TEXT,
                rol VARCHAR(30) DEFAULT 'danisman',
                aktif SMALLINT NOT NULL DEFAULT 1,
                created_at VARCHAR(40),
                updated_at VARCHAR(40)
            );
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS personal_access_tokens (
                id SERIAL PRIMARY KEY,
                emlakci_id INTEGER NOT NULL REFERENCES emlakciler(id) ON DELETE CASCADE,
                name VARCHAR(100) DEFAULT 'emlakci-token',
                token_hash VARCHAR(128) NOT NULL UNIQUE,
                last_used_at VARCHAR(40),
                created_at VARCHAR(40)
            );
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS ilanlar (
                id SERIAL PRIMARY KEY,
                emlakci_id INTEGER NOT NULL REFERENCES emlakciler(id) ON DELETE CASCADE,
                baslik VARCHAR(255) NOT NULL,
                aciklama TEXT NOT NULL,
                fiyat DOUBLE PRECISION NOT NULL,
                tur VARCHAR(20) NOT NULL DEFAULT 'satilik',
                mulk_tipi VARCHAR(30) NOT NULL DEFAULT 'daire',
                sehir VARCHAR(100) NOT NULL,
                ilce VARCHAR(100),
                mahalle VARCHAR(120),
                adres TEXT,
                koordinat_lat DOUBLE PRECISION,
                koordinat_lng DOUBLE PRECISION,
                oda_sayisi VARCHAR(20),
                banyo_sayisi INTEGER,
                m2_brut INTEGER,
                m2_net INTEGER,
                kat INTEGER,
                bina_kat INTEGER,
                bina_yasi INTEGER,
                isitma_tipi VARCHAR(100),
                aidat DOUBLE PRECISION,
                tapu_durumu VARCHAR(100),
                aktif SMALLINT NOT NULL DEFAULT 1,
                one_cikan SMALLINT NOT NULL DEFAULT 0,
                goruntulenme INTEGER NOT NULL DEFAULT 0,
                created_at VARCHAR(40),
                updated_at VARCHAR(40),
                deleted_at VARCHAR(40) DEFAULT NULL
            );
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS ilan_fotolar (
                id SERIAL PRIMARY KEY,
                ilan_id INTEGER NOT NULL REFERENCES ilanlar(id) ON DELETE CASCADE,
                dosya_adi VARCHAR(255),
                harici_url TEXT,
                sira INTEGER NOT NULL DEFAULT 0,
                created_at VARCHAR(40),
                updated_at VARCHAR(40)
            );
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS musteri_talepleri (
                id SERIAL PRIMARY KEY,
                ilan_id INTEGER REFERENCES ilanlar(id) ON DELETE SET NULL,
                emlakci_id INTEGER REFERENCES emlakciler(id) ON DELETE SET NULL,
                ad_soyad VARCHAR(150) NOT NULL,
                telefon VARCHAR(40) NOT NULL,
                email VARCHAR(191),
                mesaj TEXT NOT NULL,
                durum VARCHAR(30) NOT NULL DEFAULT 'yeni',
                created_at VARCHAR(40),
                updated_at VARCHAR(40)
            );
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS site_ayarlari (
                ayar_anahtar VARCHAR(100) PRIMARY KEY,
                ayar_deger TEXT
            );
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS password_resets (
                id SERIAL PRIMARY KEY,
                email VARCHAR(191) NOT NULL,
                code_hash VARCHAR(255) NOT NULL,
                expires_at BIGINT NOT NULL,
                used SMALLINT NOT NULL DEFAULT 0,
                created_at VARCHAR(40)
            );
        ");
    }

    private static function initializeMysqlSchema(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS emlakciler (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                ad VARCHAR(120) NOT NULL,
                soyad VARCHAR(120) NOT NULL,
                unvan VARCHAR(150) DEFAULT 'Gayrimenkul Danışmanı',
                email VARCHAR(191) NOT NULL UNIQUE,
                password VARCHAR(255) NOT NULL,
                telefon VARCHAR(40) DEFAULT NULL,
                whatsapp VARCHAR(40) DEFAULT NULL,
                foto LONGTEXT DEFAULT NULL,
                rol VARCHAR(30) DEFAULT 'danisman',
                aktif TINYINT(1) NOT NULL DEFAULT 1,
                created_at VARCHAR(40) DEFAULT NULL,
                updated_at VARCHAR(40) DEFAULT NULL,
                PRIMARY KEY (id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS personal_access_tokens (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                emlakci_id BIGINT UNSIGNED NOT NULL,
                name VARCHAR(100) DEFAULT 'emlakci-token',
                token_hash VARCHAR(128) NOT NULL UNIQUE,
                last_used_at VARCHAR(40) DEFAULT NULL,
                created_at VARCHAR(40) DEFAULT NULL,
                PRIMARY KEY (id),
                FOREIGN KEY (emlakci_id) REFERENCES emlakciler(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS ilanlar (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                emlakci_id BIGINT UNSIGNED NOT NULL,
                baslik VARCHAR(255) NOT NULL,
                aciklama TEXT NOT NULL,
                fiyat DECIMAL(15,2) NOT NULL,
                tur VARCHAR(20) NOT NULL DEFAULT 'satilik',
                mulk_tipi VARCHAR(30) NOT NULL DEFAULT 'daire',
                sehir VARCHAR(100) NOT NULL,
                ilce VARCHAR(100) DEFAULT NULL,
                mahalle VARCHAR(120) DEFAULT NULL,
                adres TEXT DEFAULT NULL,
                koordinat_lat DOUBLE DEFAULT NULL,
                koordinat_lng DOUBLE DEFAULT NULL,
                oda_sayisi VARCHAR(20) DEFAULT NULL,
                banyo_sayisi INT DEFAULT NULL,
                m2_brut INT DEFAULT NULL,
                m2_net INT DEFAULT NULL,
                kat INT DEFAULT NULL,
                bina_kat INT DEFAULT NULL,
                bina_yasi INT DEFAULT NULL,
                isitma_tipi VARCHAR(100) DEFAULT NULL,
                aidat DECIMAL(12,2) DEFAULT NULL,
                tapu_durumu VARCHAR(100) DEFAULT NULL,
                aktif TINYINT(1) NOT NULL DEFAULT 1,
                one_cikan TINYINT(1) NOT NULL DEFAULT 0,
                goruntulenme INT NOT NULL DEFAULT 0,
                created_at VARCHAR(40) DEFAULT NULL,
                updated_at VARCHAR(40) DEFAULT NULL,
                deleted_at VARCHAR(40) DEFAULT NULL,
                PRIMARY KEY (id),
                FOREIGN KEY (emlakci_id) REFERENCES emlakciler(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS ilan_fotolar (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                ilan_id BIGINT UNSIGNED NOT NULL,
                dosya_adi VARCHAR(255) DEFAULT NULL,
                harici_url LONGTEXT DEFAULT NULL,
                sira INT NOT NULL DEFAULT 0,
                created_at VARCHAR(40) DEFAULT NULL,
                updated_at VARCHAR(40) DEFAULT NULL,
                PRIMARY KEY (id),
                FOREIGN KEY (ilan_id) REFERENCES ilanlar(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS musteri_talepleri (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                ilan_id BIGINT UNSIGNED DEFAULT NULL,
                emlakci_id BIGINT UNSIGNED DEFAULT NULL,
                ad_soyad VARCHAR(150) NOT NULL,
                telefon VARCHAR(40) NOT NULL,
                email VARCHAR(191) DEFAULT NULL,
                mesaj TEXT NOT NULL,
                durum VARCHAR(30) NOT NULL DEFAULT 'yeni',
                created_at VARCHAR(40) DEFAULT NULL,
                updated_at VARCHAR(40) DEFAULT NULL,
                PRIMARY KEY (id),
                FOREIGN KEY (ilan_id) REFERENCES ilanlar(id) ON DELETE SET NULL,
                FOREIGN KEY (emlakci_id) REFERENCES emlakciler(id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS site_ayarlari (
                ayar_anahtar VARCHAR(100) NOT NULL,
                ayar_deger TEXT,
                PRIMARY KEY (ayar_anahtar)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS password_resets (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                email VARCHAR(191) NOT NULL,
                code_hash VARCHAR(255) NOT NULL,
                expires_at BIGINT NOT NULL,
                used TINYINT(1) NOT NULL DEFAULT 0,
                created_at VARCHAR(40) DEFAULT NULL,
                PRIMARY KEY (id),
                KEY idx_resets_email (email)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");
    }

    private static function ensureDemoColumns(PDO $pdo): void
    {
        $tables = ['ilanlar', 'emlakciler', 'musteri_talepleri'];
        foreach ($tables as $table) {
            if (self::$driver === 'sqlite') {
                $cols = $pdo->query("PRAGMA table_info({$table})")->fetchAll();
                $exists = false;
                foreach ($cols as $c) {
                    if (($c['name'] ?? '') === 'is_demo') {
                        $exists = true;
                        break;
                    }
                }
                if (!$exists) {
                    $pdo->exec("ALTER TABLE {$table} ADD COLUMN is_demo INTEGER NOT NULL DEFAULT 0");
                }
            } elseif (self::$driver === 'pgsql') {
                $pdo->exec("ALTER TABLE {$table} ADD COLUMN IF NOT EXISTS is_demo SMALLINT NOT NULL DEFAULT 0");
            } elseif (self::$driver === 'mysql') {
                $stmt = $pdo->prepare("
                    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
                    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = 'is_demo'
                ");
                $stmt->execute([$table]);
                if ((int) $stmt->fetchColumn() === 0) {
                    $pdo->exec("ALTER TABLE {$table} ADD COLUMN is_demo TINYINT(1) NOT NULL DEFAULT 0");
                }
            }
        }

        // Mevcut veritabanlarındaki başlangıç örnek kayıtlarını bir kez işaretle
        $demoTitles = [
            "Bodrum Yalıkavak'ta Deniz Manzaralı Müstakil Havuzlu Villa",
            "Kadıköy Moda'da Tarihi Dokulu 3+1 Yenilenmiş Daire",
            "Çeşme Alaçatı Taş Ev Konseptinde Havuzlu Butik Villa",
            "Beşiktaş Levent'te Prestijli Plazada Kiralık Ofis Katı",
            "Ankara Çankaya Gaziosmanpaşa'da Panoramik Şehir Manzaralı 4+1 Daire",
            "Antalya Lara'da Denize Sıfır Site İçi Bahçe Dubleksi",
            "İzmir Urla'da Zeytinlik Manzaralı İmarlı Yatırımlık Arsa",
            "Sarıyer Zekeriyaköy'de Orman Kenarı Müstakil Bahçeli Ev",
        ];
        $ph = implode(',', array_fill(0, count($demoTitles), '?'));
        $stmtI = $pdo->prepare("UPDATE ilanlar SET is_demo = 1 WHERE baslik IN ({$ph})");
        $stmtI->execute($demoTitles);

        $pdo->exec("UPDATE emlakciler SET is_demo = 1 WHERE email = 'elif@emlak.com'");
        $pdo->exec("UPDATE musteri_talepleri SET is_demo = 1 WHERE email IN ('murat.kaya@example.com', 'selin.aydin@example.com', 'kerem@example.com')");
    }

    private static function ensureIndexes(PDO $pdo): void
    {
        $indexes = [
            ['idx_ilanlar_vitrin', 'ilanlar', 'aktif, deleted_at, one_cikan'],
            ['idx_ilanlar_fiyat', 'ilanlar', 'fiyat'],
            ['idx_ilanlar_demo', 'ilanlar', 'deleted_at, is_demo'],
            ['idx_ilanlar_emlakci_demo', 'ilanlar', 'emlakci_id, deleted_at, is_demo'],
            ['idx_tokens_emlakci', 'personal_access_tokens', 'emlakci_id'],
            ['idx_talepler_ilan', 'musteri_talepleri', 'ilan_id'],
            ['idx_resets_lookup', 'password_resets', 'email, used'],
        ];

        foreach ($indexes as [$name, $table, $cols]) {
            try {
                if (self::$driver === 'mysql') {
                    $stmt = $pdo->prepare("
                        SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS
                        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?
                    ");
                    $stmt->execute([$table, $name]);
                    if ((int) $stmt->fetchColumn() === 0) {
                        $pdo->exec("CREATE INDEX {$name} ON {$table} ({$cols})");
                    }
                } else {
                    $pdo->exec("CREATE INDEX IF NOT EXISTS {$name} ON {$table} ({$cols})");
                }
            } catch (\Throwable $e) {
                // İndeks zaten varsa sessizce geç
            }
        }
    }

    private static function seedIfEmpty(PDO $pdo): void
    {
        $count = (int) $pdo->query("SELECT COUNT(*) FROM emlakciler")->fetchColumn();
        if ($count > 0) {
            return;
        }

        $now = date('Y-m-d H:i:s');
        $passwordHash = password_hash('123456', PASSWORD_BCRYPT);

        // Emlakçılar
        $stmtAgent = $pdo->prepare("
            INSERT INTO emlakciler (ad, soyad, unvan, email, password, telefon, whatsapp, rol, aktif, is_demo, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?, ?)
        ");
        $stmtAgent->execute(['Ahmet', 'Yılmaz', 'Broker / Ofis Yöneticisi', 'admin@emlak.com', $passwordHash, '+90 532 555 12 34', '905325551234', 'admin', 0, $now, $now]);
        $ahmetId = (int) $pdo->lastInsertId();

        $stmtAgent->execute(['Elif', 'Demir', 'Kıdemli Gayrimenkul Danışmanı', 'elif@emlak.com', $passwordHash, '+90 533 444 56 78', '905334445678', 'danisman', 1, $now, $now]);
        $elifId = (int) $pdo->lastInsertId();

        // Site Ayarları
        $settings = [
            'site_adi'      => 'EmlakPort',
            'site_slogan'   => 'Güvenilir & Modern Gayrimenkul Portalı',
            'ofis_telefon'  => '+90 (212) 444 0 123',
            'ofis_whatsapp' => '905325551234',
            'ofis_email'    => 'info@emlakport.com',
            'ofis_adres'    => 'Büyükdere Cad. No:142 Levent / Beşiktaş / İstanbul',
        ];
        foreach ($settings as $k => $v) {
            self::upsertSetting($pdo, $k, $v);
        }

        // Örnek İlanlar
        $listings = [
            [
                'emlakci_id' => $ahmetId,
                'baslik' => "Bodrum Yalıkavak'ta Deniz Manzaralı Müstakil Havuzlu Villa",
                'aciklama' => "Yalıkavak Marina'ya sadece 5 dakika mesafede, 1.200 m² arsa içinde özel sonsuzluk havuzlu, akıllı ev sistemli ve kesintisiz gün batımı manzaralı eşsiz bir yaşam alanı.\n\nÖne çıkan özellikler:\n• Yerden ısıtma ve merkezi VRF klima sistemi\n• 3 araçlık kapalı otopark ve elektrikli araç şarj istasyonu\n• Müstakil müştemilat ve peyzajlı geniş bahçe",
                'fiyat' => 24500000,
                'tur' => 'satilik',
                'mulk_tipi' => 'villa',
                'sehir' => 'Muğla',
                'ilce' => 'Bodrum',
                'mahalle' => 'Yalıkavak',
                'adres' => 'Yalıkavak Marina Yolu Üzeri, Bodrum / Muğla',
                'koordinat_lat' => 37.1062,
                'koordinat_lng' => 27.2917,
                'oda_sayisi' => '5+2',
                'banyo_sayisi' => 5,
                'm2_brut' => 420,
                'm2_net' => 360,
                'kat' => 0,
                'bina_kat' => 2,
                'bina_yasi' => 0,
                'isitma_tipi' => 'Yerden Isıtma',
                'aidat' => 4500,
                'tapu_durumu' => 'Müstakil Tapulu',
                'aktif' => 1,
                'one_cikan' => 1,
                'goruntulenme' => 248,
                'fotolar' => [
                    'https://images.unsplash.com/photo-1512917774080-9991f1c4c750?w=1200',
                    'https://images.unsplash.com/photo-1613490493576-7fde63acd811?w=1200',
                    'https://images.unsplash.com/photo-1600585154340-be6161a56a0c?w=1200',
                ],
            ],
            [
                'emlakci_id' => $ahmetId,
                'baslik' => "Kadıköy Moda'da Tarihi Dokulu 3+1 Yenilenmiş Daire",
                'aciklama' => "Moda Caddesi'ne ve sahile birkaç adım mesafede, yüksek tavanlı, mimar tarafından baştan aşağı yenilenmiş, geniş balkonlu ve gün boyu ışık alan köşe daire.\n\n• Ankastre mutfak ve özel tasarım dolaplar\n• Toplu taşımaya, tramvaya ve vapur iskelesine yürüme mesafesi\n• Boş ve hemen taşınmaya hazır",
                'fiyat' => 65000,
                'tur' => 'kiralik',
                'mulk_tipi' => 'daire',
                'sehir' => 'İstanbul',
                'ilce' => 'Kadıköy',
                'mahalle' => 'Caferağa / Moda',
                'adres' => 'Moda Caddesi, Kadıköy / İstanbul',
                'koordinat_lat' => 40.9855,
                'koordinat_lng' => 29.0270,
                'oda_sayisi' => '3+1',
                'banyo_sayisi' => 2,
                'm2_brut' => 155,
                'm2_net' => 135,
                'kat' => 3,
                'bina_kat' => 5,
                'bina_yasi' => 15,
                'isitma_tipi' => 'Kombi',
                'aidat' => 1800,
                'tapu_durumu' => 'Kat Mülkiyeti',
                'aktif' => 1,
                'one_cikan' => 1,
                'goruntulenme' => 192,
                'fotolar' => [
                    'https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?w=1200',
                    'https://images.unsplash.com/photo-1600607687939-ce8a6c25118c?w=1200',
                    'https://images.unsplash.com/photo-1600566753376-12c8ab7fb75b?w=1200',
                ],
            ],
            [
                'emlakci_id' => $ahmetId,
                'baslik' => 'Çeşme Alaçatı Taş Ev Konseptinde Havuzlu Butik Villa',
                'aciklama' => "Alaçatı Köy içine yürüme mesafesinde, geleneksel Alaçatı taş işçiliği ile inşa edilmiş, peyzajlı özel bahçe ve yüzme havuzlu lüks konut.\n\n• Geniş veranda ve barbekü alanı\n• 4 mevsim oturuma uygun ısı pompası altyapısı\n• Yüksek sezon kira getirisi potansiyeli",
                'fiyat' => 18750000,
                'tur' => 'satilik',
                'mulk_tipi' => 'villa',
                'sehir' => 'İzmir',
                'ilce' => 'Çeşme',
                'mahalle' => 'Alaçatı',
                'adres' => 'Alaçatı Hacımemiş Bölgesi, Çeşme / İzmir',
                'koordinat_lat' => 38.2825,
                'koordinat_lng' => 26.3768,
                'oda_sayisi' => '4+1',
                'banyo_sayisi' => 4,
                'm2_brut' => 280,
                'm2_net' => 240,
                'kat' => 0,
                'bina_kat' => 2,
                'bina_yasi' => 1,
                'isitma_tipi' => 'Yerden Isıtma',
                'aidat' => 0,
                'tapu_durumu' => 'Müstakil Tapulu',
                'aktif' => 1,
                'one_cikan' => 1,
                'goruntulenme' => 165,
                'fotolar' => [
                    'https://images.unsplash.com/photo-1600585154526-990dced4db0d?w=1200',
                    'https://images.unsplash.com/photo-1600607687920-4e2a09cf159d?w=1200',
                ],
            ],
            [
                'emlakci_id' => $ahmetId,
                'baslik' => "Beşiktaş Levent'te Prestijli Plazada Kiralık Ofis Katı",
                'aciklama' => "Metro durağına direkt bağlantılı, A+ sınıfı plazada, resepsiyon ve 7/24 güvenlik hizmetli, kurumsal firmalara uygun tam kat ofis.\n\n• 2 adet toplantı odası + açık çalışma alanı\n• Fiber internet ve yedek jeneratör\n• 4 araçlık tahsisli kapalı otopark",
                'fiyat' => 110000,
                'tur' => 'kiralik',
                'mulk_tipi' => 'isyeri',
                'sehir' => 'İstanbul',
                'ilce' => 'Beşiktaş',
                'mahalle' => 'Levent',
                'adres' => 'Büyükdere Caddesi, Levent / Beşiktaş',
                'koordinat_lat' => 41.0822,
                'koordinat_lng' => 29.0125,
                'oda_sayisi' => '4+1',
                'banyo_sayisi' => 2,
                'm2_brut' => 210,
                'm2_net' => 185,
                'kat' => 12,
                'bina_kat' => 24,
                'bina_yasi' => 5,
                'isitma_tipi' => 'Merkezi',
                'aidat' => 8500,
                'tapu_durumu' => 'Kat Mülkiyeti',
                'aktif' => 1,
                'one_cikan' => 0,
                'goruntulenme' => 114,
                'fotolar' => [
                    'https://images.unsplash.com/photo-1497366216548-37526070297c?w=1200',
                    'https://images.unsplash.com/photo-1497215728101-856f4ea42174?w=1200',
                ],
            ],
            [
                'emlakci_id' => $ahmetId,
                'baslik' => "Ankara Çankaya Gaziosmanpaşa'da Panoramik Şehir Manzaralı 4+1 Daire",
                'aciklama' => "Büyükelçilikler bölgesinde, kapalı otoparklı, tam beslemeli jeneratörlü, 24 saat güvenlikli prestijli sitede ferah 4+1 daire.\n\n• Ebeveyn banyosu ve giyinme odası\n• Geniş cam balkonlu mutfak\n• Krediye tamamen uygun",
                'fiyat' => 11500000,
                'tur' => 'satilik',
                'mulk_tipi' => 'daire',
                'sehir' => 'Ankara',
                'ilce' => 'Çankaya',
                'mahalle' => 'Gaziosmanpaşa',
                'adres' => 'Arjantin Caddesi Yakını, Çankaya / Ankara',
                'koordinat_lat' => 39.8970,
                'koordinat_lng' => 32.8655,
                'oda_sayisi' => '4+1',
                'banyo_sayisi' => 3,
                'm2_brut' => 220,
                'm2_net' => 190,
                'kat' => 8,
                'bina_kat' => 12,
                'bina_yasi' => 4,
                'isitma_tipi' => 'Kombi',
                'aidat' => 2900,
                'tapu_durumu' => 'Kat Mülkiyeti',
                'aktif' => 1,
                'one_cikan' => 1,
                'goruntulenme' => 143,
                'fotolar' => [
                    'https://images.unsplash.com/photo-1502672260266-1c1ef2d93688?w=1200',
                    'https://images.unsplash.com/photo-1560448204-e02f11c3d0e2?w=1200',
                ],
            ],
            [
                'emlakci_id' => $ahmetId,
                'baslik' => "Antalya Lara'da Denize Sıfır Site İçi Bahçe Dubleksi",
                'aciklama' => "Özel plaj erişimli sitede, olimpik yüzme havuzu, fitness salonu, sauna ve 24 saat güvenlikli tatil tadında 4 mevsim yaşam.\n\n• 65 m² özel kullanım bahçe alanı\n• Akıllı panjur ve klima sistemi\n• Havalimanına 15 dakika mesafede",
                'fiyat' => 14200000,
                'tur' => 'satilik',
                'mulk_tipi' => 'yazlik',
                'sehir' => 'Antalya',
                'ilce' => 'Muratpaşa',
                'mahalle' => 'Lara',
                'adres' => 'Lara Sahil Bandı, Muratpaşa / Antalya',
                'koordinat_lat' => 36.8520,
                'koordinat_lng' => 30.7710,
                'oda_sayisi' => '3+1',
                'banyo_sayisi' => 2,
                'm2_brut' => 180,
                'm2_net' => 155,
                'kat' => 0,
                'bina_kat' => 4,
                'bina_yasi' => 2,
                'isitma_tipi' => 'Klima',
                'aidat' => 3200,
                'tapu_durumu' => 'Kat Mülkiyeti',
                'aktif' => 1,
                'one_cikan' => 1,
                'goruntulenme' => 209,
                'fotolar' => [
                    'https://images.unsplash.com/photo-1545324418-cc1a3fa10c00?w=1200',
                    'https://images.unsplash.com/photo-1574362848149-11496d93a7c7?w=1200',
                ],
            ],
            [
                'emlakci_id' => $elifId,
                'baslik' => "İzmir Urla'da Zeytinlik Manzaralı İmarlı Yatırımlık Arsa",
                'aciklama' => "Urla Kekliktepe bölgesinde, villa imarlı, yolu açılmış, elektrik ve su altyapısı hazır, yüksek prim potansiyeline sahip müstakil tapulu arsa.\n\n• %15/30 konut imarlı\n• Denize 8 dakika, Urla merkeze 6 dakika mesafede",
                'fiyat' => 7950000,
                'tur' => 'satilik',
                'mulk_tipi' => 'arsa',
                'sehir' => 'İzmir',
                'ilce' => 'Urla',
                'mahalle' => 'Kekliktepe',
                'adres' => 'Kekliktepe Mevkii, Urla / İzmir',
                'koordinat_lat' => 38.3340,
                'koordinat_lng' => 26.7680,
                'oda_sayisi' => null,
                'banyo_sayisi' => null,
                'm2_brut' => 650,
                'm2_net' => 650,
                'kat' => null,
                'bina_kat' => null,
                'bina_yasi' => null,
                'isitma_tipi' => null,
                'aidat' => 0,
                'tapu_durumu' => 'Arsa Tapulu',
                'aktif' => 1,
                'one_cikan' => 0,
                'goruntulenme' => 97,
                'fotolar' => [
                    'https://images.unsplash.com/photo-1500382017468-9049fed747ef?w=1200',
                ],
            ],
            [
                'emlakci_id' => $elifId,
                'baslik' => "Sarıyer Zekeriyaköy'de Orman Kenarı Müstakil Bahçeli Ev",
                'aciklama' => "Belgrad Ormanı'na komşu, kuş sesleri içinde, şömineli geniş salonu ve kış bahçesiyle huzurlu aile yaşamına uygun müstakil ev.\n\n• Krediye uygun kat mülkiyetli\n• 24 saat güvenlikli butik site içinde",
                'fiyat' => 95000,
                'tur' => 'kiralik',
                'mulk_tipi' => 'mustakil',
                'sehir' => 'İstanbul',
                'ilce' => 'Sarıyer',
                'mahalle' => 'Zekeriyaköy',
                'adres' => 'Zekeriyaköy Orman Yolu, Sarıyer / İstanbul',
                'koordinat_lat' => 41.2015,
                'koordinat_lng' => 29.0265,
                'oda_sayisi' => '4+2',
                'banyo_sayisi' => 3,
                'm2_brut' => 310,
                'm2_net' => 270,
                'kat' => 0,
                'bina_kat' => 3,
                'bina_yasi' => 6,
                'isitma_tipi' => 'Doğalgaz',
                'aidat' => 4000,
                'tapu_durumu' => 'Kat Mülkiyeti',
                'aktif' => 1,
                'one_cikan' => 1,
                'goruntulenme' => 131,
                'fotolar' => [
                    'https://images.unsplash.com/photo-1600047509807-ba8f99d2cdde?w=1200',
                    'https://images.unsplash.com/photo-1600585154340-be6161a56a0c?w=1200',
                ],
            ],
        ];

        $stmtIlan = $pdo->prepare("
            INSERT INTO ilanlar (
                emlakci_id, baslik, aciklama, fiyat, tur, mulk_tipi,
                sehir, ilce, mahalle, adres, koordinat_lat, koordinat_lng,
                oda_sayisi, banyo_sayisi, m2_brut, m2_net, kat, bina_kat, bina_yasi,
                isitma_tipi, aidat, tapu_durumu, aktif, one_cikan, goruntulenme, is_demo,
                created_at, updated_at
            ) VALUES (
                ?, ?, ?, ?, ?, ?,
                ?, ?, ?, ?, ?, ?,
                ?, ?, ?, ?, ?, ?, ?,
                ?, ?, ?, ?, ?, ?, 1,
                ?, ?
            )
        ");

        $stmtFoto = $pdo->prepare("
            INSERT INTO ilan_fotolar (ilan_id, dosya_adi, harici_url, sira, created_at, updated_at)
            VALUES (?, NULL, ?, ?, ?, ?)
        ");

        $firstIlanId = null;
        $secondIlanId = null;

        foreach ($listings as $idx => $item) {
            $createdAt = date('Y-m-d H:i:s', strtotime("-" . (count($listings) - $idx) . " days"));
            $stmtIlan->execute([
                $item['emlakci_id'], $item['baslik'], $item['aciklama'], $item['fiyat'],
                $item['tur'], $item['mulk_tipi'], $item['sehir'], $item['ilce'],
                $item['mahalle'], $item['adres'], $item['koordinat_lat'], $item['koordinat_lng'],
                $item['oda_sayisi'], $item['banyo_sayisi'], $item['m2_brut'], $item['m2_net'],
                $item['kat'], $item['bina_kat'], $item['bina_yasi'], $item['isitma_tipi'],
                $item['aidat'], $item['tapu_durumu'], $item['aktif'], $item['one_cikan'],
                $item['goruntulenme'], $createdAt, $createdAt,
            ]);
            $ilanId = (int) $pdo->lastInsertId();
            if ($idx === 0) $firstIlanId = $ilanId;
            if ($idx === 1) $secondIlanId = $ilanId;

            foreach ($item['fotolar'] as $sira => $url) {
                $stmtFoto->execute([$ilanId, $url, $sira, $createdAt, $createdAt]);
            }
        }

        // Örnek Müşteri Talepleri
        $stmtLead = $pdo->prepare("
            INSERT INTO musteri_talepleri (ilan_id, emlakci_id, ad_soyad, telefon, email, mesaj, durum, is_demo, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, 1, ?, ?)
        ");
        $stmtLead->execute([
            $firstIlanId, $ahmetId, 'Murat Kaya', '+90 533 111 22 33', 'murat.kaya@example.com',
            'Yalıkavak villasını bu hafta sonu yerinde görmek istiyoruz. Müsait saatlerinizi paylaşabilir misiniz?',
            'yeni', date('Y-m-d H:i:s', strtotime('-3 hours')), $now,
        ]);
        $stmtLead->execute([
            $secondIlanId, $ahmetId, 'Selin Aydın', '+90 544 222 33 44', 'selin.aydin@example.com',
            'Moda 3+1 kiralık daire için depozito ve minimum kira süresi koşullarını öğrenebilir miyim?',
            'arandi', date('Y-m-d H:i:s', strtotime('-1 day')), $now,
        ]);
        $stmtLead->execute([
            null, $ahmetId, 'Kerem Özkan', '+90 532 777 88 99', 'kerem@example.com',
            'Kadıköy veya Beşiktaş bölgesinde 15M TL bütçeyle yatırımlık 3+1 daire arıyorum.',
            'yeni', date('Y-m-d H:i:s', strtotime('-6 hours')), $now,
        ]);
    }
}
