# EmlakPort — Kalıcı Veritabanı (Supabase / MySQL) ve Güncelleme Rehberi

Siteniz şu an **https://emlakport.onrender.com** adresinde yayında.
Aşağıdaki adımlarla **gerçek ilanların ve yüklenen fotoğrafların hiç silinmemesini** sağlayabilirsiniz.

---

## A) Güncellenen Yeni Özellikleri Canlı Siteye Aktarma

1. [emlakport-deploy.zip](emlakport-deploy.zip) dosyasını sağ tıklayıp **Tümünü Ayıkla** deyin.
2. GitHub'daki `emlakport` reponuzu açın → **Add file → Upload files** tıklayın.
3. Çıkan dosya ve klasörleri (`Dockerfile`, `backend`, `frontend`, vb.) sürükleyip bırakın → **Commit changes** basın.
4. Render bunu otomatik algılayıp **2–3 dakika** içinde `https://emlakport.onrender.com` sitenizi yeni özelliklerle günceller.

---

## B) Ücretsiz Kalıcı Veritabanı Bağlama (Supabase — Önerilen)

Render'ın ücretsiz planında sunucu yeniden başladığında SQLite sıfırlanır. **Supabase (ücretsiz PostgreSQL)** bağladığınızda tüm üyelikler, ilanlar, müşteri talepleri ve yüklenen fotoğraflar **kalıcı olarak** saklanır:

1. [supabase.com](https://supabase.com) adresine gidip ücretsiz hesap açın → **New project** oluşturun.
2. Bir veritabanı şifresi belirleyip projeyi oluşturun (~1 dakika).
3. Proje açılınca üstteki **Connect** butonuna basın → **Connection string (URI)** sekmesinde **Session pooler** adresini kopyalayın.
   - Şuna benzer: `postgresql://postgres.xxxxx:SIFRENIZ@aws-0-eu-central-1.pooler.supabase.com:5432/postgres`
4. **Render Paneli** → `emlakport` servisi → **Environment** → **Add Environment Variable** tıklayın ve şunu ekleyin:
   - **Key:** `DATABASE_URL`
   - **Value:** *(kopyaladığınız Supabase adresi)*
   - *(İsteğe bağlı)* **Key:** `STORE_PHOTOS_IN_DB`, **Value:** `true` *(otomatik olarak zaten aktif olur)*
5. **Save, rebuild, and deploy** butonuna basın.
6. `https://emlakport.onrender.com/api/health` adresine girdiğinizde şunu görmelisiniz:
   ```json
   { "basarili": true, "durum": "calisiyor", "veritabani": "pgsql", "kalici": true }
   ```

> **Alternatif (MySQL):** Aiven / TiDB / cPanel MySQL kullanıyorsanız Render → Environment kısmına `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` değişkenlerini girmeniz yeterlidir. Tablolar ilk açılışta otomatik oluşturulur.
