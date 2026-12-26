<template>
  <div class="auth-sayfa">
    <div class="auth-kart">
      <!-- Sol Bilgi Paneli -->
      <div class="auth-tanitim">
        <RouterLink to="/" class="auth-logo">
          <span class="auth-logo__ikon">🏠</span>
          <span>{{ siteStore.ayarlar.site_adi || 'EmlakPort' }}</span>
        </RouterLink>

        <h1 class="auth-tanitim__baslik">
          İlanlarını Dakikalar İçinde Yayınla
        </h1>
        <p class="auth-tanitim__metin">
          Ücretsiz üye olarak kendi satılık ve kiralık gayrimenkul ilanlarını ekleyebilir,
          haritada konumlandırabilir ve müşteri taleplerini tek panelden yönetebilirsin.
        </p>

        <ul class="auth-avantajlar">
          <li><span>✓</span> Sınırsız ilan ekleme ve fotoğraf yükleme</li>
          <li><span>✓</span> Harita üzerinden nokta atışı konum seçimi</li>
          <li><span>✓</span> Gelen müşteri taleplerini (CRM) anında takip</li>
          <li><span>✓</span> Mobil uyumlu, hızlı yönetim paneli</li>
        </ul>

        <RouterLink to="/" class="auth-geri-link">← Anasayfaya Dön</RouterLink>
      </div>

      <!-- Sağ Form Paneli -->
      <div class="auth-form-alani">
        <!-- Sekmeler -->
        <div class="auth-sekmeler">
          <button
            type="button"
            :class="['auth-sekme', { aktif: mod === 'giris' }]"
            @click="modDegistir('giris')"
          >
            Giriş Yap
          </button>
          <button
            type="button"
            :class="['auth-sekme', { aktif: mod === 'kayit' }]"
            @click="modDegistir('kayit')"
          >
            Üye Ol
          </button>
        </div>

        <h2 class="auth-baslik">
          {{ mod === 'giris' ? 'Tekrar Hoş Geldiniz' : mod === 'unuttum' ? 'Şifre Sıfırlama' : 'Ücretsiz Hesap Oluştur' }}
        </h2>
        <p class="auth-alt-baslik">
          {{ mod === 'giris'
            ? 'İlanlarını yönetmek için e-posta ve şifrenle giriş yap.'
            : mod === 'unuttum'
              ? 'E-posta adresini gir, 6 haneli doğrulama koduyla şifreni yenile.'
              : 'Hemen üye ol ve ilk ilanını birkaç saniyede yayınla.' }}
        </p>

        <!-- Genel Hata -->
        <div v-if="authStore.hata" class="hata-alert">
          ⚠️ {{ authStore.hata }}
        </div>

        <!-- GİRİŞ FORMU -->
        <form v-if="mod === 'giris'" @submit.prevent="girisYap" novalidate>
          <div class="form-grup">
            <label for="giris-email">E-posta Adresi</label>
            <input
              id="giris-email"
              type="email"
              :class="['form-input', { hata: hatalar.email }]"
              v-model="form.email"
              placeholder="ornek@email.com"
              autocomplete="email"
              @input="hatalar.email = ''"
            />
            <span v-if="hatalar.email" class="form-hata-mesaj">{{ hatalar.email }}</span>
          </div>

          <div class="form-grup">
            <div style="display:flex; justify-content:space-between; align-items:center;">
              <label for="giris-password" style="margin-bottom:0;">Şifre</label>
              <button type="button" class="link-btn" style="font-size:0.8rem;" @click="modDegistir('unuttum')">
                Şifremi Unuttum?
              </button>
            </div>
            <div class="sifre-alani" style="margin-top:6px;">
              <input
                id="giris-password"
                :type="sifreGoster ? 'text' : 'password'"
                :class="['form-input', { hata: hatalar.password }]"
                v-model="form.password"
                placeholder="••••••••"
                autocomplete="current-password"
                @input="hatalar.password = ''"
              />
              <button
                type="button"
                class="sifre-goz-btn"
                @click="sifreGoster = !sifreGoster"
                :aria-label="sifreGoster ? 'Şifreyi gizle' : 'Şifreyi göster'"
              >{{ sifreGoster ? '🙈' : '👁️' }}</button>
            </div>
            <span v-if="hatalar.password" class="form-hata-mesaj">{{ hatalar.password }}</span>
          </div>

          <button
            type="submit"
            class="btn btn--birincil btn--blok btn--buyuk"
            :disabled="authStore.loading"
          >
            <span v-if="authStore.loading" class="yukleniyor-kucuk"></span>
            {{ authStore.loading ? 'Giriş yapılıyor...' : 'Giriş Yap' }}
          </button>

          <p class="auth-alt-gecis">
            Hesabın yok mu?
            <button type="button" class="link-btn" @click="modDegistir('kayit')">
              Hemen üye ol
            </button>
          </p>

          <!-- Demo Hesap -->
          <div class="demo-kutu">
            <div style="font-size:0.8rem; color:var(--metin-acik); margin-bottom:6px;">
              <strong>Hızlı Deneme (Yönetici):</strong> admin@emlak.com / 123456
            </div>
            <button type="button" class="btn btn--ikincil btn--kucuk btn--blok" @click="demoDoldur">
              ⚡ Demo Bilgilerini Doldur
            </button>
          </div>
        </form>

        <!-- ŞİFREMİ UNUTTUM (2 ADIMLI) -->
        <form v-if="mod === 'unuttum'" @submit.prevent="unuttumAdim === 1 ? kodGonder() : sifreYenile()" novalidate>
          <div v-if="unuttumBilgi" style="background:#e8f5e9; border:1px solid #a5d6a7; color:#1b5e20; padding:12px 14px; border-radius:8px; font-size:0.88rem; margin-bottom:16px;">
            ✓ {{ unuttumBilgi }}
            <div v-if="testKodu" style="margin-top:6px; font-weight:800; font-size:1rem;">
              Test Doğrulama Kodu: {{ testKodu }}
            </div>
          </div>

          <div class="form-grup">
            <label for="reset-email">Kayıtlı E-posta Adresi</label>
            <input
              id="reset-email"
              type="email"
              class="form-input"
              v-model="resetForm.email"
              :disabled="unuttumAdim === 2"
              placeholder="ornek@email.com"
              required
            />
          </div>

          <template v-if="unuttumAdim === 2">
            <div class="form-grup">
              <label for="reset-kod">6 Haneli Doğrulama Kodu</label>
              <input
                id="reset-kod"
                type="text"
                class="form-input"
                v-model="resetForm.kod"
                maxlength="6"
                placeholder="123456"
                style="letter-spacing:4px; font-weight:700; text-align:center;"
              />
            </div>

            <div class="form-satir">
              <div class="form-grup">
                <label for="reset-pass">Yeni Şifre</label>
                <input
                  id="reset-pass"
                  type="password"
                  class="form-input"
                  v-model="resetForm.password"
                  placeholder="En az 6 karakter"
                />
              </div>
              <div class="form-grup">
                <label for="reset-pass2">Yeni Şifre Tekrar</label>
                <input
                  id="reset-pass2"
                  type="password"
                  class="form-input"
                  v-model="resetForm.password_tekrar"
                  placeholder="Şifreyi tekrar yazın"
                />
              </div>
            </div>
          </template>

          <button
            type="submit"
            class="btn btn--birincil btn--blok btn--buyuk"
            :disabled="resetYukleniyor"
          >
            <span v-if="resetYukleniyor" class="yukleniyor-kucuk"></span>
            {{ unuttumAdim === 1
              ? (resetYukleniyor ? 'Gönderiliyor...' : 'Doğrulama Kodu Gönder')
              : (resetYukleniyor ? 'Güncelleniyor...' : 'Şifremi Güncelle') }}
          </button>

          <p class="auth-alt-gecis">
            <button type="button" class="link-btn" @click="modDegistir('giris')">
              ← Giriş ekranına dön
            </button>
          </p>
        </form>

        <!-- KAYIT FORMU -->
        <form v-else-if="mod === 'kayit'" @submit.prevent="kayitOl" novalidate>
          <div class="form-satir">
            <div class="form-grup">
              <label for="kayit-ad">Ad *</label>
              <input
                id="kayit-ad"
                type="text"
                :class="['form-input', { hata: kayitHatalar.ad }]"
                v-model="kayitForm.ad"
                placeholder="Adınız"
                @input="kayitHatalar.ad = ''"
              />
              <span v-if="kayitHatalar.ad" class="form-hata-mesaj">{{ kayitHatalar.ad }}</span>
            </div>
            <div class="form-grup">
              <label for="kayit-soyad">Soyad *</label>
              <input
                id="kayit-soyad"
                type="text"
                :class="['form-input', { hata: kayitHatalar.soyad }]"
                v-model="kayitForm.soyad"
                placeholder="Soyadınız"
                @input="kayitHatalar.soyad = ''"
              />
              <span v-if="kayitHatalar.soyad" class="form-hata-mesaj">{{ kayitHatalar.soyad }}</span>
            </div>
          </div>

          <div class="form-grup">
            <label for="kayit-email">E-posta Adresi *</label>
            <input
              id="kayit-email"
              type="email"
              :class="['form-input', { hata: kayitHatalar.email }]"
              v-model="kayitForm.email"
              placeholder="ornek@email.com"
              autocomplete="email"
              @input="kayitHatalar.email = ''"
            />
            <span v-if="kayitHatalar.email" class="form-hata-mesaj">{{ kayitHatalar.email }}</span>
          </div>

          <div class="form-grup">
            <label for="kayit-telefon">Telefon (İlanlarında görünür)</label>
            <input
              id="kayit-telefon"
              type="tel"
              class="form-input"
              v-model="kayitForm.telefon"
              placeholder="05XX XXX XX XX"
            />
          </div>

          <div class="form-satir">
            <div class="form-grup">
              <label for="kayit-password">Şifre *</label>
              <div class="sifre-alani">
                <input
                  id="kayit-password"
                  :type="kayitSifreGoster ? 'text' : 'password'"
                  :class="['form-input', { hata: kayitHatalar.password }]"
                  v-model="kayitForm.password"
                  placeholder="En az 6 karakter"
                  autocomplete="new-password"
                  @input="kayitHatalar.password = ''"
                />
                <button
                  type="button"
                  class="sifre-goz-btn"
                  @click="kayitSifreGoster = !kayitSifreGoster"
                >{{ kayitSifreGoster ? '🙈' : '👁️' }}</button>
              </div>
              <span v-if="kayitHatalar.password" class="form-hata-mesaj">{{ kayitHatalar.password }}</span>
            </div>

            <div class="form-grup">
              <label for="kayit-password-tekrar">Şifre Tekrar *</label>
              <input
                id="kayit-password-tekrar"
                :type="kayitSifreGoster ? 'text' : 'password'"
                :class="['form-input', { hata: kayitHatalar.password_tekrar }]"
                v-model="kayitForm.password_tekrar"
                placeholder="Şifreyi tekrar yazın"
                autocomplete="new-password"
                @input="kayitHatalar.password_tekrar = ''"
              />
              <span v-if="kayitHatalar.password_tekrar" class="form-hata-mesaj">{{ kayitHatalar.password_tekrar }}</span>
            </div>
          </div>

          <button
            type="submit"
            class="btn btn--birincil btn--blok btn--buyuk"
            :disabled="authStore.loading"
          >
            <span v-if="authStore.loading" class="yukleniyor-kucuk"></span>
            {{ authStore.loading ? 'Hesap oluşturuluyor...' : 'Ücretsiz Üye Ol ve Başla' }}
          </button>

          <p class="auth-alt-gecis">
            Zaten hesabın var mı?
            <button type="button" class="link-btn" @click="modDegistir('giris')">
              Giriş yap
            </button>
          </p>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, inject, watch } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { useAuthStore, useSiteStore } from '../../store/index.js'
import api from '../../services/api.js'

const router    = useRouter()
const route     = useRoute()
const authStore = useAuthStore()
const siteStore = useSiteStore()
const toast     = inject('toast', null)

const mod              = ref(route.query.tab === 'kayit' ? 'kayit' : 'giris')
const sifreGoster      = ref(false)
const kayitSifreGoster = ref(false)
const unuttumAdim      = ref(1)
const resetYukleniyor  = ref(false)
const unuttumBilgi     = ref('')
const testKodu         = ref('')

const resetForm = reactive({
  email: '',
  kod: '',
  password: '',
  password_tekrar: '',
})

const form = reactive({ email: '', password: '' })
const hatalar = reactive({ email: '', password: '' })

const kayitForm = reactive({
  ad: '',
  soyad: '',
  email: '',
  telefon: '',
  password: '',
  password_tekrar: '',
})
const kayitHatalar = reactive({
  ad: '',
  soyad: '',
  email: '',
  password: '',
  password_tekrar: '',
})

watch(() => route.query.tab, (val) => {
  if (val === 'kayit') mod.value = 'kayit'
  else if (val === 'giris') mod.value = 'giris'
})

function modDegistir(yeniMod) {
  mod.value = yeniMod
  authStore.hata = null
  unuttumAdim.value = 1
  unuttumBilgi.value = ''
  testKodu.value = ''
  Object.keys(hatalar).forEach(k => { hatalar[k] = '' })
  Object.keys(kayitHatalar).forEach(k => { kayitHatalar[k] = '' })
}

async function kodGonder() {
  authStore.hata = null
  unuttumBilgi.value = ''
  testKodu.value = ''
  if (!resetForm.email.trim() || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(resetForm.email.trim())) {
    authStore.hata = 'Lütfen geçerli bir e-posta adresi giriniz.'
    return
  }
  resetYukleniyor.value = true
  try {
    const res = await api.post('/sifremi-unuttum', { email: resetForm.email.trim() })
    unuttumBilgi.value = res.data?.mesaj || 'Doğrulama kodu oluşturuldu.'
    testKodu.value = res.data?.test_kodu || ''
    unuttumAdim.value = 2
  } catch (err) {
    authStore.hata = err.response?.data?.mesaj || 'Doğrulama kodu gönderilemedi.'
  } finally {
    resetYukleniyor.value = false
  }
}

async function sifreYenile() {
  authStore.hata = null
  if (!/^\d{6}$/.test(resetForm.kod.trim())) {
    authStore.hata = 'Lütfen 6 haneli doğrulama kodunu giriniz.'
    return
  }
  if (!resetForm.password || resetForm.password.length < 6) {
    authStore.hata = 'Yeni şifre en az 6 karakter olmalıdır.'
    return
  }
  if (resetForm.password !== resetForm.password_tekrar) {
    authStore.hata = 'Şifreler birbiriyle eşleşmiyor.'
    return
  }
  resetYukleniyor.value = true
  try {
    const res = await api.post('/sifre-sifirla', {
      email: resetForm.email.trim(),
      kod: resetForm.kod.trim(),
      password: resetForm.password,
    })
    toast?.(res.data?.mesaj || 'Şifreniz güncellendi!', 'basarili')
    form.email = resetForm.email.trim()
    form.password = ''
    resetForm.kod = ''
    resetForm.password = ''
    resetForm.password_tekrar = ''
    modDegistir('giris')
  } catch (err) {
    authStore.hata = err.response?.data?.mesaj || 'Şifre sıfırlanamadı.'
  } finally {
    resetYukleniyor.value = false
  }
}

function demoDoldur() {
  form.email = 'admin@emlak.com'
  form.password = '123456'
  hatalar.email = ''
  hatalar.password = ''
  authStore.hata = null
}

function girisDogrula() {
  let ok = true
  hatalar.email = ''
  hatalar.password = ''

  if (!form.email.trim()) {
    hatalar.email = 'E-posta adresi zorunludur.'
    ok = false
  } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.email.trim())) {
    hatalar.email = 'Geçerli bir e-posta adresi giriniz.'
    ok = false
  }

  if (!form.password) {
    hatalar.password = 'Şifre zorunludur.'
    ok = false
  } else if (form.password.length < 6) {
    hatalar.password = 'Şifre en az 6 karakter olmalıdır.'
    ok = false
  }
  return ok
}

function kayitDogrula() {
  let ok = true
  Object.keys(kayitHatalar).forEach(k => { kayitHatalar[k] = '' })

  if (!kayitForm.ad.trim()) {
    kayitHatalar.ad = 'Ad zorunludur.'
    ok = false
  }
  if (!kayitForm.soyad.trim()) {
    kayitHatalar.soyad = 'Soyad zorunludur.'
    ok = false
  }
  if (!kayitForm.email.trim()) {
    kayitHatalar.email = 'E-posta zorunludur.'
    ok = false
  } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(kayitForm.email.trim())) {
    kayitHatalar.email = 'Geçerli bir e-posta adresi giriniz.'
    ok = false
  }
  if (!kayitForm.password || kayitForm.password.length < 6) {
    kayitHatalar.password = 'Şifre en az 6 karakter olmalıdır.'
    ok = false
  }
  if (kayitForm.password_tekrar !== kayitForm.password) {
    kayitHatalar.password_tekrar = 'Şifreler birbiriyle eşleşmiyor.'
    ok = false
  }
  return ok
}

async function girisYap() {
  if (!girisDogrula()) return
  const basarili = await authStore.giris(form.email.trim(), form.password)
  if (basarili) {
    toast?.('Giriş yapıldı. Hoş geldiniz!', 'basarili')
    router.push(String(route.query.redirect || '/panel'))
  }
}

async function kayitOl() {
  if (!kayitDogrula()) return
  const basarili = await authStore.kayit({
    ad: kayitForm.ad.trim(),
    soyad: kayitForm.soyad.trim(),
    email: kayitForm.email.trim(),
    telefon: kayitForm.telefon.trim(),
    password: kayitForm.password,
  })
  if (basarili) {
    toast?.('Üyeliğiniz oluşturuldu! Artık ilan yükleyebilirsiniz.', 'basarili')
    router.push(String(route.query.redirect || '/panel/ilan-ekle'))
  } else if (authStore.hata?.toLowerCase().includes('e-posta')) {
    kayitHatalar.email = authStore.hata
  }
}
</script>

<style scoped>
.auth-sayfa {
  min-height: 100vh;
  background: linear-gradient(135deg, #0d1b5e 0%, #1a237e 50%, #283593 100%);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 24px 16px;
}

.auth-kart {
  width: 100%;
  max-width: 940px;
  display: grid;
  grid-template-columns: 1fr 1.15fr;
  background: var(--beyaz);
  border-radius: 20px;
  overflow: hidden;
  box-shadow: 0 24px 60px rgba(0, 0, 0, 0.32);
}

.auth-tanitim {
  background: linear-gradient(160deg, #111b54 0%, #1e3a8a 100%);
  color: #ffffff;
  padding: 42px 34px;
  display: flex;
  flex-direction: column;
  justify-content: center;
}

.auth-logo {
  display: inline-flex;
  align-items: center;
  gap: 10px;
  font-size: 1.35rem;
  font-weight: 800;
  color: #ffffff;
  margin-bottom: 28px;
}

.auth-logo__ikon {
  width: 40px;
  height: 40px;
  background: rgba(255, 255, 255, 0.16);
  border-radius: 10px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 1.25rem;
}

.auth-tanitim__baslik {
  font-size: 1.65rem;
  font-weight: 800;
  line-height: 1.25;
  margin-bottom: 14px;
}

.auth-tanitim__metin {
  font-size: 0.92rem;
  line-height: 1.65;
  color: rgba(255, 255, 255, 0.82);
  margin-bottom: 24px;
}

.auth-avantajlar {
  display: flex;
  flex-direction: column;
  gap: 11px;
  font-size: 0.9rem;
  color: rgba(255, 255, 255, 0.94);
  margin-bottom: 32px;
}

.auth-avantajlar span {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 22px;
  height: 22px;
  border-radius: 50%;
  background: #10b981;
  color: #fff;
  font-weight: 800;
  font-size: 0.78rem;
  margin-right: 8px;
}

.auth-geri-link {
  color: rgba(255, 255, 255, 0.78);
  font-size: 0.88rem;
  font-weight: 600;
}

.auth-geri-link:hover {
  color: #ffffff;
}

.auth-form-alani {
  padding: 40px 36px;
}

.auth-sekmeler {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 6px;
  background: var(--gri-cok-acik);
  padding: 4px;
  border-radius: 11px;
  margin-bottom: 22px;
}

.auth-sekme {
  border: none;
  background: transparent;
  padding: 10px 12px;
  border-radius: 8px;
  font-weight: 700;
  font-size: 0.92rem;
  color: var(--gri-koyu);
  cursor: pointer;
  transition: all 0.2s ease;
}

.auth-sekme.aktif {
  background: var(--beyaz);
  color: var(--mavi);
  box-shadow: var(--golge-kucuk);
}

.auth-baslik {
  font-size: 1.35rem;
  font-weight: 800;
  color: var(--metin);
  margin-bottom: 4px;
}

.auth-alt-baslik {
  font-size: 0.88rem;
  color: var(--gri-koyu);
  margin-bottom: 20px;
}

.sifre-alani {
  position: relative;
}

.sifre-goz-btn {
  position: absolute;
  right: 10px;
  top: 50%;
  transform: translateY(-50%);
  background: none;
  border: none;
  cursor: pointer;
  color: var(--gri-koyu);
  font-size: 1rem;
  padding: 4px;
}

.auth-alt-gecis {
  text-align: center;
  margin-top: 16px;
  font-size: 0.88rem;
  color: var(--gri-koyu);
}

.link-btn {
  background: none;
  border: none;
  color: var(--mavi);
  font-weight: 700;
  cursor: pointer;
  padding: 0;
  text-decoration: underline;
}

.demo-kutu {
  margin-top: 18px;
  padding: 12px;
  border-radius: 10px;
  background: var(--mavi-cok-acik);
  text-align: center;
}

.yukleniyor-kucuk {
  display: inline-block;
  width: 16px;
  height: 16px;
  border: 2px solid rgba(255, 255, 255, 0.4);
  border-top-color: white;
  border-radius: 50%;
  animation: donel 0.7s linear infinite;
}

@keyframes donel {
  to { transform: rotate(360deg); }
}

@media (max-width: 820px) {
  .auth-kart {
    grid-template-columns: 1fr;
  }
  .auth-tanitim {
    padding: 26px 22px;
  }
  .auth-avantajlar {
    display: none;
  }
  .auth-form-alani {
    padding: 26px 20px;
  }
}
</style>
