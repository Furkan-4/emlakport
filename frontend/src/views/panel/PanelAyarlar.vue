<template>
  <PanelLayout baslik="Profil & Site Ayarları">
    <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(340px, 1fr)); gap:24px; align-items:start;">
      <!-- Emlakçı Profil Bilgileri -->
      <div class="detay-kutu">
        <h2 class="detay-kutu__baslik">👤 Danışman Profilim</h2>

        <form @submit.prevent="profilKaydet">
          <div style="display:flex; align-items:center; gap:16px; margin-bottom:20px;">
            <img
              v-if="avatarOnizleme || authStore.emlakci?.foto_url"
              :src="avatarOnizleme || authStore.emlakci?.foto_url"
              alt="Profil Fotoğrafı"
              style="width:72px; height:72px; border-radius:50%; object-fit:cover; border:3px solid var(--mavi-cok-acik);"
            />
            <div
              v-else
              style="width:72px; height:72px; border-radius:50%; background:var(--mavi-cok-acik); display:flex; align-items:center; justify-content:center; font-size:2rem;"
            >👤</div>
            <div>
              <label class="btn btn--ikincil btn--kucuk" style="cursor:pointer;">
                📷 Fotoğraf Değiştir
                <input type="file" accept="image/jpeg,image/png,image/webp" style="display:none;" @change="avatarSec" />
              </label>
              <div style="font-size:0.78rem; color:var(--gri-koyu); margin-top:4px;">JPG, PNG, WebP (Maks 5MB)</div>
            </div>
          </div>

          <div class="form-satir">
            <div class="form-grup">
              <label>Ad *</label>
              <input type="text" class="form-input" v-model="profilForm.ad" required />
            </div>
            <div class="form-grup">
              <label>Soyad *</label>
              <input type="text" class="form-input" v-model="profilForm.soyad" required />
            </div>
          </div>

          <div class="form-grup">
            <label>Ünvan</label>
            <input type="text" class="form-input" v-model="profilForm.unvan" placeholder="Gayrimenkul Danışmanı" />
          </div>

          <div class="form-grup">
            <label>Telefon</label>
            <input type="text" class="form-input" v-model="profilForm.telefon" placeholder="+90 532 555 12 34" />
          </div>

          <div class="form-grup">
            <label>Yeni Şifre (isteğe bağlı)</label>
            <input type="password" class="form-input" v-model="profilForm.password" placeholder="Değiştirmek istemiyorsanız boş bırakın" />
          </div>

          <button type="submit" class="btn btn--birincil btn--blok" :disabled="profilKaydediliyor">
            {{ profilKaydediliyor ? '⏳ Kaydediliyor...' : '💾 Profili Güncelle' }}
          </button>
        </form>
      </div>

      <!-- Kurumsal Site Ayarları (Sadece Yönetici) -->
      <div v-if="authStore.emlakci?.rol === 'admin'" class="detay-kutu">
        <h2 class="detay-kutu__baslik">🏢 Ofis & Site Ayarları</h2>

        <form @submit.prevent="ayarKaydet">
          <div class="form-grup">
            <label>Site / Marka Adı</label>
            <input type="text" class="form-input" v-model="siteForm.site_adi" required />
          </div>

          <div class="form-grup">
            <label>Slogan</label>
            <input type="text" class="form-input" v-model="siteForm.site_slogan" />
          </div>

          <div class="form-satir">
            <div class="form-grup">
              <label>Ofis Telefonu</label>
              <input type="text" class="form-input" v-model="siteForm.ofis_telefon" />
            </div>
            <div class="form-grup">
              <label>WhatsApp Numarası</label>
              <input type="text" class="form-input" v-model="siteForm.ofis_whatsapp" placeholder="905325551234" />
            </div>
          </div>

          <div class="form-grup">
            <label>Ofis E-posta</label>
            <input type="email" class="form-input" v-model="siteForm.ofis_email" />
          </div>

          <div class="form-grup">
            <label>Ofis Adresi</label>
            <textarea class="form-textarea" rows="3" v-model="siteForm.ofis_adres"></textarea>
          </div>

          <button type="submit" class="btn btn--birincil btn--blok" :disabled="siteKaydediliyor">
            {{ siteKaydediliyor ? '⏳ Kaydediliyor...' : '💾 Site Ayarlarını Kaydet' }}
          </button>
        </form>
      </div>
    </div>
  </PanelLayout>
</template>

<script setup>
import { ref, reactive, onMounted, inject } from 'vue'
import { useAuthStore, useSiteStore } from '../../store/index.js'
import PanelLayout from '../../components/PanelLayout.vue'

const authStore = useAuthStore()
const siteStore = useSiteStore()
const toast = inject('toast')

const profilKaydediliyor = ref(false)
const siteKaydediliyor = ref(false)
const avatarDosya = ref(null)
const avatarOnizleme = ref('')

const profilForm = reactive({
  ad: '',
  soyad: '',
  unvan: '',
  telefon: '',
  password: '',
})

const siteForm = reactive({
  site_adi: '',
  site_slogan: '',
  ofis_telefon: '',
  ofis_whatsapp: '',
  ofis_email: '',
  ofis_adres: '',
})

function avatarSec(e) {
  const dosya = e.target.files?.[0]
  if (!dosya) return
  avatarDosya.value = dosya
  const reader = new FileReader()
  reader.onload = (ev) => { avatarOnizleme.value = ev.target.result }
  reader.readAsDataURL(dosya)
}

async function profilKaydet() {
  profilKaydediliyor.value = true
  try {
    const fd = new FormData()
    fd.append('ad', profilForm.ad)
    fd.append('soyad', profilForm.soyad)
    fd.append('unvan', profilForm.unvan)
    fd.append('telefon', profilForm.telefon)
    if (profilForm.password) fd.append('password', profilForm.password)
    if (avatarDosya.value) fd.append('foto', avatarDosya.value)

    await authStore.profilGuncelle(fd)
    profilForm.password = ''
    avatarDosya.value = null
    toast?.('Profil bilgileriniz güncellendi!', 'basarili')
  } catch (err) {
    toast?.(err.response?.data?.mesaj || 'Profil güncellenemedi.', 'hata')
  } finally {
    profilKaydediliyor.value = false
  }
}

async function ayarKaydet() {
  siteKaydediliyor.value = true
  try {
    await siteStore.ayarlariGuncelle({ ...siteForm })
    toast?.('Site ayarları kaydedildi!', 'basarili')
  } catch (_) {
    toast?.('Ayarlar kaydedilemedi.', 'hata')
  } finally {
    siteKaydediliyor.value = false
  }
}

onMounted(async () => {
  await Promise.all([authStore.profilYukle(), siteStore.ayarlariYukle()])
  if (authStore.emlakci) {
    profilForm.ad = authStore.emlakci.ad || ''
    profilForm.soyad = authStore.emlakci.soyad || ''
    profilForm.unvan = authStore.emlakci.unvan || ''
    profilForm.telefon = authStore.emlakci.telefon || ''
  }
  Object.assign(siteForm, siteStore.ayarlar)
})
</script>
