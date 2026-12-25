-- Emlak Sitesi Tam MySQL Veritabanı Şeması ve Örnek Veriler
-- Karakter Seti: UTF-8 Unicode (utf8mb4)

CREATE DATABASE IF NOT EXISTS `emlak_sitesi` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `emlak_sitesi`;

-- 1. Emlakçılar / Danışmanlar Tablosu
DROP TABLE IF EXISTS `emlakciler`;
CREATE TABLE `emlakciler` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ad` VARCHAR(100) NOT NULL,
  `soyad` VARCHAR(100) NOT NULL,
  `unvan` VARCHAR(100) DEFAULT 'Gayrimenkul Danışmanı',
  `email` VARCHAR(191) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `telefon` VARCHAR(30) NOT NULL,
  `whatsapp` VARCHAR(30) DEFAULT NULL,
  `foto` VARCHAR(255) DEFAULT NULL,
  `rol` ENUM('admin', 'broker', 'danisman') DEFAULT 'danisman',
  `aktif` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. İlanlar Tablosu
DROP TABLE IF EXISTS `ilanlar`;
CREATE TABLE `ilanlar` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `emlakci_id` BIGINT UNSIGNED NOT NULL,
  `baslik` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(255) DEFAULT NULL,
  `aciklama` TEXT NOT NULL,
  `fiyat` DECIMAL(15,2) NOT NULL,
  `para_birimi` VARCHAR(10) DEFAULT 'TRY',
  `tur` ENUM('satilik', 'kiralik', 'devren') NOT NULL,
  `mulk_tipi` ENUM('daire', 'villa', 'arsa', 'isyeri', 'mustakil', 'residence') NOT NULL,
  `sehir` VARCHAR(100) NOT NULL,
  `ilce` VARCHAR(100) NOT NULL,
  `mahalle` VARCHAR(100) DEFAULT NULL,
  `adres` VARCHAR(255) DEFAULT NULL,
  `oda_sayisi` VARCHAR(20) DEFAULT '3+1',
  `banyo_sayisi` INT DEFAULT 1,
  `m2_brut` INT DEFAULT NULL,
  `m2_net` INT DEFAULT NULL,
  `kat` VARCHAR(50) DEFAULT NULL,
  `bina_kat_sayisi` INT DEFAULT NULL,
  `bina_yasi` VARCHAR(50) DEFAULT NULL,
  `isitma_tipi` VARCHAR(100) DEFAULT NULL,
  `balkon` TINYINT(1) DEFAULT 1,
  `esyalari` TINYINT(1) DEFAULT 0,
  `kullanim_durumu` VARCHAR(50) DEFAULT 'Boş',
  `aidat` DECIMAL(10,2) DEFAULT 0.00,
  `krediye_uygun` TINYINT(1) DEFAULT 1,
  `enlem` DECIMAL(10,8) DEFAULT 41.0082,
  `boylam` DECIMAL(11,8) DEFAULT 28.9784,
  `one_cikan` TINYINT(1) DEFAULT 0,
  `goruntulenme` INT DEFAULT 0,
  `durum` ENUM('yayinda', 'satildi', 'kiralandi', 'pasif') DEFAULT 'yayinda',
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_ilanlar_emlakci` (`emlakci_id`),
  CONSTRAINT `fk_ilanlar_emlakci` FOREIGN KEY (`emlakci_id`) REFERENCES `emlakciler` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. İlan Fotoğrafları Tablosu
DROP TABLE IF EXISTS `ilan_fotolar`;
CREATE TABLE `ilan_fotolar` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ilan_id` BIGINT UNSIGNED NOT NULL,
  `dosya_yolu` VARCHAR(255) NOT NULL,
  `kapak_mi` TINYINT(1) DEFAULT 0,
  `sira` INT DEFAULT 0,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_fotolar_ilan` (`ilan_id`),
  CONSTRAINT `fk_fotolar_ilan` FOREIGN KEY (`ilan_id`) REFERENCES `ilanlar` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Müşteri Talepleri & Mesajlar (CRM Leads)
DROP TABLE IF EXISTS `musteri_talepleri`;
CREATE TABLE `musteri_talepleri` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ilan_id` BIGINT UNSIGNED DEFAULT NULL,
  `ad_soyad` VARCHAR(150) NOT NULL,
  `telefon` VARCHAR(30) NOT NULL,
  `email` VARCHAR(191) DEFAULT NULL,
  `mesaj` TEXT NOT NULL,
  `durum` ENUM('yeni', 'arandi', 'olumlu', 'olumsuz') DEFAULT 'yeni',
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Site / Ofis Kurumsal Ayarları
DROP TABLE IF EXISTS `site_ayarlari`;
CREATE TABLE `site_ayarlari` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `ayar_anahtar` VARCHAR(100) NOT NULL UNIQUE,
  `ayar_deger` TEXT,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Varsayılan Emlakçı Hesabı (Şifre: 123456)
INSERT INTO `emlakciler` (`id`, `ad`, `soyad`, `unvan`, `email`, `password`, `telefon`, `whatsapp`, `rol`, `aktif`) VALUES
(1, 'Ahmet', 'Yılmaz', 'Broker / Ofis Yöneticisi', 'admin@emlak.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+905325551234', '905325551234', 'admin', 1);

-- Örnek Site Ayarları
INSERT INTO `site_ayarlari` (`ayar_anahtar`, `ayar_deger`) VALUES
('site_adi', 'EmlakPort'),
('site_slogan', 'Lüks & Güvenilir Gayrimenkul Portalı'),
('ofis_telefon', '+90 (212) 444 0 123'),
('ofis_whatsapp', '905325551234'),
('ofis_email', 'info@emlakport.com'),
('ofis_adres', 'Büyükdere Cad. No:142 Levent / Beşiktaş / İstanbul'),
('tema_renk', '#1e3a8a');

-- Örnek İlanlar
INSERT INTO `ilanlar` (`id`, `emlakci_id`, `baslik`, `aciklama`, `fiyat`, `tur`, `mulk_tipi`, `sehir`, `ilce`, `mahalle`, `oda_sayisi`, `banyo_sayisi`, `m2_brut`, `kat`, `bina_yasi`, `isitma_tipi`, `one_cikan`, `durum`) VALUES
(1, 1, 'Bodrum Yalıkavak\'ta Deniz Manzaralı Müstakil Havuzlu Villa', 'Yalıkavak Marina\'ya sadece 5 dakika mesafede, 1.200 m² arsa içinde özel sonsuzluk havuzlu, akıllı ev sistemli ve full deniz manzaralı eşsiz bir yaşam alanı.', 24500000.00, 'satilik', 'villa', 'Muğla', 'Bodrum', 'Yalıkavak', '5+2', 5, 420, 'Müstakil', '0 (Sıfır)', 'Yerden Isıtma', 1, 'yayinda'),
(2, 1, 'Kadıköy Moda\'da Tarihi Dokulu 3+1 Yenilenmiş Daire', 'Moda Caddesi\'ne ve sahile birkaç adım mesafede, yüksek tavanlı, mimar tarafından baştan aşağı yenilenmiş, geniş balkonlu ve aydınlık daire.', 65000.00, 'kiralik', 'daire', 'İstanbul', 'Kadıköy', 'Caferağa / Moda', '3+1', 2, 155, '3. Kat', '15', 'Kombi (Doğalgaz)', 1, 'yayinda'),
(3, 1, 'Çeşme Alaçatı Taş Ev Konseptinde Havuzlu Butik Villa', 'Alaçatı Köy içine yürüme mesafesinde, geleneksel Alaçatı taş işçiliği ile inşa edilmiş, peyzajlı özel bahçe ve yüzme havuzlu lüks konut.', 18750000.00, 'satilik', 'villa', 'İzmir', 'Çeşme', 'Alaçatı', '4+1', 4, 280, 'Müstakil', '1', 'Isı Pompası', 1, 'yayinda'),
(4, 1, 'Beşiktaş Levent\'te Prestijli Plazada Kiralık Ofis Katı', 'Metro durağına direkt bağlantılı, resepsiyon ve güvenlik hizmetli, 7/24 erişimli kurumsal ofis alanı.', 110000.00, 'kiralik', 'isyeri', 'İstanbul', 'Beşiktaş', 'Levent', 'Açık Ofis', 2, 210, '12. Kat', '5', 'Merkezi (Pay Ölçer)', 0, 'yayinda'),
(5, 1, 'Ankara Çankaya Gaziosmanpaşa\'da Panoramik Şehir Manzaralı Daire', 'Büyükelçilikler bölgesinde, kapalı otoparklı, jeneratörlü, güvenlikli sitede lüks yapılı 4+1 daire.', 11500000.00, 'satilik', 'daire', 'Ankara', 'Çankaya', 'Gaziosmanpaşa', '4+1', 3, 220, '8. Kat', '4', 'Kombi', 0, 'yayinda'),
(6, 1, 'Antalya Lara\'da Denize Sıfır Site İçi Bahçe Dubleksi', 'Özel plaj erişimli sitede, olimpik yüzme havuzu, fitness salonu ve 24 saat güvenlikli tatil tadında yaşam.', 14200000.00, 'satilik', 'daire', 'Antalya', 'Muratpaşa', 'Lara', '3+1', 2, 180, 'Bahçe Dubleks', '2', 'Klima & Yerden Isıtma', 1, 'yayinda');

-- Fotoğraflar
INSERT INTO `ilan_fotolar` (`ilan_id`, `dosya_yolu`, `kapak_mi`, `sira`) VALUES
(1, 'https://images.unsplash.com/photo-1512917774080-9991f1c4c750?w=1200', 1, 1),
(1, 'https://images.unsplash.com/photo-1613490493576-7fde63acd811?w=1200', 0, 2),
(2, 'https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?w=1200', 1, 1),
(2, 'https://images.unsplash.com/photo-1600607687939-ce8a6c25118c?w=1200', 0, 2),
(3, 'https://images.unsplash.com/photo-1600585154526-990dced4db0d?w=1200', 1, 1),
(4, 'https://images.unsplash.com/photo-1497366216548-37526070297c?w=1200', 1, 1),
(5, 'https://images.unsplash.com/photo-1502672260266-1c1ef2d93688?w=1200', 1, 1),
(6, 'https://images.unsplash.com/photo-1545324418-cc1a3fa10c00?w=1200', 1, 1);
