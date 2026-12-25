<template>
  <div class="giris-sayfa">
    <div class="giris-kutu">
      <!-- Logo -->
      <div class="giris-kutu__logo">
        <div class="giris-kutu__logo-ikon">🏠</div>
        <div class="giris-kutu__logo-metin">{{ siteStore.ayarlar.site_adi || 'EmlakPort' }}</div>
      </div>

      <!-- Sekmeler -->
      <div class="auth-tabs">
        <button
          type="button"
          :class="['auth-tab', { aktif: mod === 'giris' }]"
          @click="modDegistir('giris')"
        >Giriş Yap</button>
        <button
          type="button"
          :class="['auth-tab', { aktif: mod === 'kayit' }]"
          @click="modDegistir('kayit')"
        >Yeni Danışman Kaydı</button>
      </div>

      <!-- Hata Mesajı -->
      <div v-if="authStore.hata" class="hata-alert">
        ⚠️ {{ authStore.hata }}
      </div>

      <!-- GİRİŞ FORMU -->
      <form v-if="mod === 'giris'" @submit.prevent="girisYap" novalidate>
        <div class="form-grup">
          <label for="email">E-posta Adresi</label>
          <input
            id="email"
            type="email"
            :class="['form-input', { hata: hatalar.email }]"
            v-model="form.email"
            placeholder="admin@emlak.com"
            autocomplete="email"
            @input="hatalar.email = ''"
          />
          <span v-if="hatalar.email" class="form-hata-mesaj">{{ hatalar.email }}</span>
        </div>

        <div class="form-grup">
          <label for="password">Şifre</label>
          <div style="position:relative;">
            <input
              id="password"
              :type="sifreGoster ? 'text' : 'password'"
              :class="['form-input', { hata: hatalar.password }]"
              v-model="form.password"
              placeholder="••••••••"
              autocomplete="current-password"
              @input="hatalar.password = ''"
            />
            <button
              type="button"
              @click="sifreGoster = !sifreGoster"
              style="position:absolute; right:12px; top:50%; transform:translateY(-50%); background:none; border:none; cursor:pointer; color:var(--gri-koyu); font-size:1.1rem;"
            >{{ sifreGoster ? '🙈' : '👁️' }}</button>
          </div>
          <span v-if="hatalar.password" class="form-hata-mesaj">{{ hatalar.password }}</span>
        </div>

        <button
          type="submit"
          class="btn btn--birincil btn--blok btn--buyuk"
          :disabled="authStore.loading"
          style="margin-top:8px;"
        >
          <span v-if="authStore.loading" class="yukleniyor-kucuk"></span>
          {{ authStore.loading ? 'Giriş yapılıyor...' : 'Giriş Yap' }}
        </button>

        <!-- Demo Hesap Kutusu -->
        <div class="demo-kutu">
          <div style="font-size:0.8rem; color:var(--metin-acik); margin-bottom:6px;">
            <strong>Demo Yönetici Hesabı:</strong> admin@emlak.com / 123456
          </div>
          <button type="button" class="btn btn--ikincil btn--kucuk btn--blok" @click="demoDoldur">
            ⚡ Demo Bilgileri Doldur
          </button>
        </div>
      </form>

      <!-- KAYIT FORMU -->
      <form v-else @submit.prevent="kayitOl" novalidate>
        <div class="form-satir">
          <div class="form-grup">
            <label>Ad *</label>
            <input type="text" class="form-input" v-model="kayitForm.ad" required placeholder="Adınız" />
          </div>
          <div class="form-grup">
            <label>Soyad *</label>
            <input type="text" class="form-input" v-model="kayitForm.soyad" required placeholder="Soyadınız" />
          </div>
        </div>

        <div class="form-grup">
          <label>E-posta *</label>
          <input type="email" class="form-input" v-model="kayitForm.email" required placeholder="danisman@emlak.com" />
        </div>

        <div class="form-grup">
          <label>Telefon</label>
          <input type="tel" class="form-input" v-model="kayitForm.telefon" placeholder="+90 532 000 00 00" />
        </div>

        <div class="form-grup">
          <label>Şifre (en az 6 karakter) *</label>
          <input type="password" class="form-input" v-model="kayitForm.password" required placeholder="••••••" />
        </div>

        <button
          type="submit"
          class="btn btn--birincil btn--blok btn--buyuk"
          :disabled="authStore.loading"
        >
          <span v-if="authStore.loading" class="yukleniyor-kucuk"></span>
          {{ authStore.loading ? 'Hesap oluşturuluyor...' : 'Kayıt Ol ve Panele Gir' }}
        </button>
      </form>

      <div style="text-align:center; margin-top:20px;">
        <RouterLink to="/" style="color:var(--gri-koyu); font-size:0.88rem;">
          ← Anasayfaya Dön
        </RouterLink>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { useAuthStore, useSiteStore } from '../../store/index.js'

const router    = useRouter()
const route     = useRoute()
const authStore = useAuthStore()
const siteStore = useSiteStore()

const mod         = ref('giris')
const sifreGoster = ref(false)
const form        = reactive({ email: '', password: '' })
const hatalar     = reactive({ email: '', password: '' })
const kayitForm   = reactive({ ad: '', soyad: '', email: '', telefon: '', password: '' })

function modDegistir(yeniMod) {
  mod.value = yeniMod
  authStore.hata = null
}

function demoDoldur() {
  form.email = 'admin@emlak.com'
  form.password = '123456'
  hatalar.email = ''
  hatalar.password = ''
}

function dogrula() {
  let gecerli = true
  hatalar.email    = ''
  hatalar.password = ''

  if (!form.email) {
    hatalar.email = 'E-posta adresi zorunludur.'
    gecerli = false
  } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.email)) {
    hatalar.email = 'Geçerli bir e-posta giriniz.'
    gecerli = false
  }

  if (!form.password) {
    hatalar.password = 'Şifre zorunludur.'
    gecerli = false
  } else if (form.password.length < 6) {
    hatalar.password = 'Şifre en az 6 karakter olmalıdır.'
    gecerli = false
  }

  return gecerli
}

async function girisYap() {
  if (!dogrula()) return
  const basarili = await authStore.giris(form.email, form.password)
  if (basarili) {
    router.push(route.query.redirect || '/panel')
  }
}

async function kayitOl() {
  if (!kayitForm.ad.trim() || !kayitForm.soyad.trim() || !kayitForm.email.trim() || kayitForm.password.length < 6) {
    authStore.hata = 'Lütfen tüm zorunlu alanları doldurunuz (şifre en az 6 karakter).'
    return
  }
  const basarili = await authStore.kayit({ ...kayitForm })
  if (basarili) {
    router.push('/panel')
  }
}
</script>

<style scoped>
.auth-tabs {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 6px;
  background: var(--gri-cok-acik);
  padding: 4px;
  border-radius: 10px;
  margin-bottom: 22px;
}

.auth-tab {
  border: none;
  background: transparent;
  padding: 9px 10px;
  border-radius: 8px;
  font-weight: 600;
  font-size: 0.88rem;
  color: var(--gri-koyu);
  cursor: pointer;
  transition: all 0.2s ease;
}

.auth-tab.aktif {
  background: var(--beyaz);
  color: var(--mavi);
  box-shadow: var(--golge-kucuk);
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
  border: 2px solid rgba(255,255,255,0.4);
  border-top-color: white;
  border-radius: 50%;
  animation: donel 0.7s linear infinite;
}

@keyframes donel {
  to { transform: rotate(360deg); }
}
</style>
