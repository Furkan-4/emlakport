import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import api from '../services/api.js'

/**
 * Site Store - Firma / Ofis ayarları ve favori ilanlar
 */
export const useSiteStore = defineStore('site', () => {
  const ayarlar = ref({
    site_adi: 'EmlakPort',
    site_slogan: 'Güvenilir & Modern Gayrimenkul Portalı',
    ofis_telefon: '+90 (212) 444 0 123',
    ofis_whatsapp: '905325551234',
    ofis_email: 'info@emlakport.com',
    ofis_adres: 'Büyükdere Cad. No:142 Levent / Beşiktaş / İstanbul',
  })
  const yuklendi = ref(false)
  const favoriler = ref(JSON.parse(localStorage.getItem('emlak_favoriler') || '[]'))

  const favoriSayisi = computed(() => favoriler.value.length)

  async function ayarlariYukle() {
    if (yuklendi.value) return
    try {
      const res = await api.get('/ayarlar')
      if (res.data?.data) {
        ayarlar.value = { ...ayarlar.value, ...res.data.data }
      }
      yuklendi.value = true
    } catch (_) {}
  }

  async function ayarlariGuncelle(yeniAyarlar) {
    const res = await api.put('/panel/ayarlar', yeniAyarlar)
    if (res.data?.data) {
      ayarlar.value = { ...ayarlar.value, ...res.data.data }
    }
    return res.data
  }

  function favoriMi(id) {
    return favoriler.value.includes(Number(id))
  }

  function favoriToggle(id) {
    const numId = Number(id)
    const idx = favoriler.value.indexOf(numId)
    if (idx === -1) {
      favoriler.value.push(numId)
    } else {
      favoriler.value.splice(idx, 1)
    }
    localStorage.setItem('emlak_favoriler', JSON.stringify(favoriler.value))
    return idx === -1
  }

  return {
    ayarlar,
    yuklendi,
    favoriler,
    favoriSayisi,
    ayarlariYukle,
    ayarlariGuncelle,
    favoriMi,
    favoriToggle,
  }
})

/**
 * Auth Store - Emlakçı oturum yönetimi
 */
export const useAuthStore = defineStore('auth', () => {
  const emlakci = ref(JSON.parse(localStorage.getItem('emlakci') || 'null'))
  const token   = ref(localStorage.getItem('token') || null)
  const loading = ref(false)
  const hata    = ref(null)

  const isLoggedIn = computed(() => !!token.value && !!emlakci.value)
  const tamAd      = computed(() =>
    emlakci.value ? `${emlakci.value.ad} ${emlakci.value.soyad}` : ''
  )

  function oturumuKaydet(yeniToken, yeniEmlakci) {
    token.value   = yeniToken
    emlakci.value = yeniEmlakci
    localStorage.setItem('token', yeniToken)
    localStorage.setItem('emlakci', JSON.stringify(yeniEmlakci))
    api.defaults.headers.common['Authorization'] = `Bearer ${yeniToken}`
  }

  async function giris(email, password) {
    loading.value = true
    hata.value    = null
    try {
      const res = await api.post('/giris', { email, password })
      oturumuKaydet(res.data.token, res.data.emlakci)
      return true
    } catch (err) {
      hata.value = err.response?.data?.mesaj || 'Giriş başarısız.'
      return false
    } finally {
      loading.value = false
    }
  }

  async function kayit(payload) {
    loading.value = true
    hata.value    = null
    try {
      const res = await api.post('/kayit', payload)
      oturumuKaydet(res.data.token, res.data.emlakci)
      return true
    } catch (err) {
      hata.value = err.response?.data?.mesaj || 'Kayıt başarısız.'
      return false
    } finally {
      loading.value = false
    }
  }

  async function cikis() {
    try {
      await api.post('/cikis')
    } catch (_) {
      // Token zaten geçersiz olabilir
    } finally {
      token.value   = null
      emlakci.value = null
      localStorage.removeItem('token')
      localStorage.removeItem('emlakci')
      delete api.defaults.headers.common['Authorization']
    }
  }

  async function profilYukle() {
    if (!token.value) return
    try {
      const res     = await api.get('/profil')
      emlakci.value = res.data.emlakci
      localStorage.setItem('emlakci', JSON.stringify(emlakci.value))
    } catch (_) {
      cikis()
    }
  }

  async function profilGuncelle(formData) {
    const res = await api.post('/profil/guncelle', formData, {
      headers: { 'Content-Type': 'multipart/form-data' },
    })
    if (res.data?.emlakci) {
      emlakci.value = res.data.emlakci
      localStorage.setItem('emlakci', JSON.stringify(emlakci.value))
    }
    return res.data
  }

  if (token.value) {
    api.defaults.headers.common['Authorization'] = `Bearer ${token.value}`
  }

  return {
    emlakci, token, loading, hata,
    isLoggedIn, tamAd,
    giris, kayit, cikis, profilYukle, profilGuncelle,
  }
})

/**
 * İlan Store - İlan listesi ve filtre yönetimi
 */
export const useIlanStore = defineStore('ilan', () => {
  const ilanlar     = ref([])
  const oneCikanlar = ref([])
  const mevcutIlan  = ref(null)
  const loading     = ref(false)
  const hata        = ref(null)
  const meta        = ref({ toplam: 0, sayfa: 1, son_sayfa: 1, per_page: 12 })
  const filtreler   = ref({
    q: '', tur: '', mulk_tipi: '', sehir: '', ilce: '',
    fiyat_min: '', fiyat_max: '',
    m2_min: '', m2_max: '',
    oda_sayisi: '',
    sirala: 'created_at', yon: 'desc',
  })

  async function ilanlariGetir(sayfa = 1) {
    loading.value = true
    hata.value    = null
    try {
      const params = { ...filtreler.value, page: sayfa }
      Object.keys(params).forEach(k => {
        if (params[k] === '' || params[k] === null || params[k] === undefined) delete params[k]
      })
      const res     = await api.get('/ilanlar', { params })
      ilanlar.value = res.data.data || []
      meta.value    = res.data.meta || { toplam: 0, sayfa: 1, son_sayfa: 1, per_page: 12 }
    } catch (err) {
      hata.value = 'İlanlar yüklenirken hata oluştu.'
    } finally {
      loading.value = false
    }
  }

  async function oneCikanlariGetir() {
    loading.value = true
    try {
      const res         = await api.get('/ilanlar/one-cikanlar')
      oneCikanlar.value = res.data.data || []
    } catch (_) {
      oneCikanlar.value = []
    } finally {
      loading.value = false
    }
  }

  async function ilanGetir(id) {
    loading.value    = true
    hata.value       = null
    mevcutIlan.value = null
    try {
      const res        = await api.get(`/ilanlar/${id}`)
      mevcutIlan.value = res.data.data
    } catch (err) {
      hata.value = err.response?.data?.mesaj || 'İlan bulunamadı.'
    } finally {
      loading.value = false
    }
  }

  async function ilanOlustur(formData) {
    const res = await api.post('/ilanlar', formData, {
      headers: { 'Content-Type': 'multipart/form-data' },
    })
    return res.data
  }

  async function ilanGuncelle(id, formData) {
    formData.append('_method', 'PUT')
    const res = await api.post(`/ilanlar/${id}`, formData, {
      headers: { 'Content-Type': 'multipart/form-data' },
    })
    return res.data
  }

  async function ilanSil(id) {
    const res = await api.delete(`/ilanlar/${id}`)
    return res.data
  }

  async function durumDegistir(id) {
    const res = await api.patch(`/ilanlar/${id}/durum`)
    return res.data
  }

  async function oneCikanDegistir(id) {
    const res = await api.patch(`/ilanlar/${id}/one-cikan`)
    return res.data
  }

  function filtreleriSifirla() {
    Object.keys(filtreler.value).forEach(k => {
      filtreler.value[k] = k === 'sirala' ? 'created_at' : k === 'yon' ? 'desc' : ''
    })
  }

  return {
    ilanlar, oneCikanlar, mevcutIlan, loading, hata, meta, filtreler,
    ilanlariGetir, oneCikanlariGetir, ilanGetir,
    ilanOlustur, ilanGuncelle, ilanSil, durumDegistir, oneCikanDegistir,
    filtreleriSifirla,
  }
})
