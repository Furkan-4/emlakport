# EmlakPort — İnternete Yayınlama ve Özel Domain Rehberi

Bu proje **Dockerfile** ve **render.yaml** ile doğrudan bulutta çalışmaya hazır hale getirildi.
Aşağıdaki adımlarla **2-3 dakika içinde** ücretsiz HTTPS canlı adresinize (`https://emlakport.onrender.com` veya seçeceğiniz benzersiz isim) kavuşabilirsiniz.

---

## 1. Adım: Projeyi GitHub'a Yükleyin

1. [github.com](https://github.com) hesabınıza giriş yapın ve sağ üstten **+ → New repository** tıklayın.
2. Repository adı olarak örneğin `emlakport` yazın ve **Create repository** deyin.
3. Bilgisayarınızda Git yüklü değilse doğrudan tarayıcıdan **uploading an existing file** linkine tıklayın:
   - `emlakport-deploy.zip` dosyasını bir klasöre çıkartıp içindeki klasör ve dosyaları (`Dockerfile`, `render.yaml`, `backend/`, `frontend/` vb.) sürükleyip bırakın.
   - Alttan **Commit changes** butonuna basın.

---

## 2. Adım: Render.com'da Ücretsiz Canlı Adres Alın

1. [render.com](https://render.com) adresine gidip **GitHub hesabınızla** ücretsiz giriş yapın.
2. Sağ üstten **New + → Blueprint** (veya **Web Service**) seçin.
3. GitHub'daki `emlakport` reponuzu seçin.
   - **Blueprint** seçerseniz `render.yaml` dosyasını otomatik tanır; sadece servis adını (ör. `emlakport` veya firma adınız) onaylayıp **Apply** demeniz yeterlidir.
   - **Web Service** seçerseniz Runtime olarak **Docker**, Plan olarak **Free** seçip **Create Web Service** deyin.
4. Yaklaşık 2 dakika sonra siteniz şu adreste canlıya alınır:
   - `https://<servis-adiniz>.onrender.com`
   - **Demo Yönetici Girişi:** `admin@emlak.com` / `123456` (yayınladıktan sonra Panel → Profil & Ayarlar'dan şifrenizi değiştirin!)

> **Not (Kalıcı Veri):** Render'ın ücretsiz (`Free`) planında disk geçicidir (uygulama yeniden başlatıldığında SQLite varsayılan verilere döner). Gerçek ilanlarınızı kalıcı tutmak için:
> - Render'da **Disk** ekleyip `DATA_DIR=/var/data` ortam değişkenini tanımlayabilir, **veya**
> - Ücretsiz bir harici MySQL veritabanı (örn. Aiven / TiDB Cloud / Clever Cloud) bağlayıp Render Environment Variables kısmına `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` ekleyebilirsiniz.

---

## 3. Adım: Kendi Özel Domain'inizi Bağlama (`.com` / `.com.tr`)

İstediğiniz bir domain firması üzerinden (Turhost, Natro, İsimtescil, Namecheap, Cloudflare vb.) bir alan adı aldığınızda:

1. Render Paneli → Servisiniz → **Settings → Custom Domains → Add Custom Domain** tıklayın.
2. Alan adınızı yazın (ör. `www.emlakofisim.com` ve `emlakofisim.com`).
3. Render'ın verdiği DNS kayıtlarını domain firmanızın DNS paneline ekleyin:
   - `www` için **CNAME** → `<servis-adiniz>.onrender.com`
   - Kök alan adı (`@`) için **A** kaydı → Render'ın gösterdiği IP adresi
4. Render ücretsiz **SSL/HTTPS sertifikasını** birkaç dakika içinde otomatik aktif eder.
