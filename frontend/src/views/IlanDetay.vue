<template>
  <div class="ilan-detay">
    <!-- Yükleniyor -->
    <div v-if="ilanStore.loading" class="container">
      <div class="yukleniyor">
        <div class="yukleniyor__spinner"></div>
        <p>İlan yükleniyor...</p>
      </div>
    </div>

    <!-- Hata -->
    <div v-else-if="ilanStore.hata" class="container" style="padding:60px 0; text-align:center;">
      <div class="bos-durum__ikon">⚠️</div>
      <h2 style="margin-bottom:12px;">İlan Bulunamadı</h2>
      <p style="color:var(--gri-koyu); margin-bottom:24px;">{{ ilanStore.hata }}</p>
      <RouterLink to="/ilanlar" class="btn btn--birincil">← İlanlara Dön</RouterLink>
    </div>

    <!-- İlan Detay -->
    <div v-else-if="ilan" class="container">
      <!-- Breadcrumb + Aksiyonlar -->
      <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:16px;">
        <div class="breadcrumb">
          <RouterLink to="/">Anasayfa</RouterLink>
          <span>›</span>
          <RouterLink to="/ilanlar">İlanlar</RouterLink>
          <span>›</span>
          <span>{{ ilan.baslik }}</span>
        </div>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
          <button
            type="button"
            :class="['btn btn--kucuk', favori ? 'btn--turuncu' : 'btn--outline']"
            @click="favoriDegistir"
          >
            {{ favori ? '❤️ Favoride' : '🤍 Favoriye Ekle' }}
          </button>
          <button type="button" class="btn btn--birincil btn--kucuk" @click="linkKopyala">
            🔗 Paylaş
          </button>
          <button type="button" class="btn btn--ikincil btn--kucuk" @click="qrAcik = true">
            🖨️ QR Afiş
          </button>
        </div>
      </div>

      <div class="ilan-detay__grid">
        <!-- Sol Kolon: Galeri + Detaylar -->
        <div>
          <!-- Fotoğraf Galerisi -->
          <FotoGaleri :fotolar="ilan.fotolar || []" />

          <!-- Başlık + Fiyat -->
          <div class="detay-kutu" style="margin-top:20px;">
            <div style="display:flex; gap:10px; flex-wrap:wrap; align-items:center; margin-bottom:12px;">
              <span :class="['durum-etiketi', `durum-etiketi--${ilan.tur}`]">
                {{ ilan.tur === 'satilik' ? 'Satılık' : 'Kiralık' }}
              </span>
              <span class="durum-etiketi" style="background:var(--gri-acik); color:var(--metin-acik);">
                {{ mulkTipiEtiket }}
              </span>
              <span v-if="ilan.one_cikan" style="background:#fff8e1; color:#f57f17; padding:3px 10px; border-radius:20px; font-size:0.78rem; font-weight:700;">
                ⭐ Öne Çıkan
              </span>
              <span style="margin-left:auto; font-size:0.84rem; color:var(--gri-koyu);">
                👁️ {{ ilan.goruntulenme || 0 }} görüntülenme
              </span>
            </div>
            <h1 class="ilan-detay__baslik">{{ ilan.baslik }}</h1>
            <div class="ilan-detay__konum">📍 {{ konumMetni }}</div>
            <div class="ilan-detay__fiyat">{{ formatFiyat(ilan.fiyat) }}</div>
          </div>

          <!-- Özellikler Grid -->
          <div class="ozellikler-grid">
            <div v-if="ilan.m2_net" class="ozellik-kutu">
              <div class="ozellik-kutu__ikon">📐</div>
              <div class="ozellik-kutu__deger">{{ ilan.m2_net }} m²</div>
              <div class="ozellik-kutu__etiket">Net Alan</div>
            </div>
            <div v-if="ilan.m2_brut" class="ozellik-kutu">
              <div class="ozellik-kutu__ikon">📏</div>
              <div class="ozellik-kutu__deger">{{ ilan.m2_brut }} m²</div>
              <div class="ozellik-kutu__etiket">Brüt Alan</div>
            </div>
            <div v-if="ilan.oda_sayisi" class="ozellik-kutu">
              <div class="ozellik-kutu__ikon">🛏️</div>
              <div class="ozellik-kutu__deger">{{ ilan.oda_sayisi }}</div>
              <div class="ozellik-kutu__etiket">Oda Sayısı</div>
            </div>
            <div v-if="ilan.banyo_sayisi" class="ozellik-kutu">
              <div class="ozellik-kutu__ikon">🚿</div>
              <div class="ozellik-kutu__deger">{{ ilan.banyo_sayisi }}</div>
              <div class="ozellik-kutu__etiket">Banyo</div>
            </div>
            <div v-if="ilan.kat !== null && ilan.kat !== undefined" class="ozellik-kutu">
              <div class="ozellik-kutu__ikon">🏢</div>
              <div class="ozellik-kutu__deger">{{ ilan.kat === 0 ? 'Giriş / Müstakil' : ilan.kat + '. Kat' }}</div>
              <div class="ozellik-kutu__etiket">Bulunduğu Kat</div>
            </div>
            <div v-if="ilan.bina_kat" class="ozellik-kutu">
              <div class="ozellik-kutu__ikon">🏗️</div>
              <div class="ozellik-kutu__deger">{{ ilan.bina_kat }}</div>
              <div class="ozellik-kutu__etiket">Toplam Kat</div>
            </div>
            <div v-if="ilan.bina_yasi !== null && ilan.bina_yasi !== undefined" class="ozellik-kutu">
              <div class="ozellik-kutu__ikon">📅</div>
              <div class="ozellik-kutu__deger">{{ ilan.bina_yasi === 0 ? 'Sıfır' : ilan.bina_yasi + ' Yıl' }}</div>
              <div class="ozellik-kutu__etiket">Bina Yaşı</div>
            </div>
            <div v-if="ilan.isitma_tipi" class="ozellik-kutu">
              <div class="ozellik-kutu__ikon">🔥</div>
              <div class="ozellik-kutu__deger" style="font-size:0.85rem;">{{ ilan.isitma_tipi }}</div>
              <div class="ozellik-kutu__etiket">Isıtma</div>
            </div>
          </div>

          <!-- Açıklama -->
          <div class="detay-kutu">
            <h2 class="detay-kutu__baslik">İlan Açıklaması</h2>
            <div class="aciklama-metni">{{ ilan.aciklama }}</div>
          </div>

          <!-- Ek Bilgiler -->
          <div class="detay-kutu" style="margin-top:20px;" v-if="ilan.tapu_durumu || ilan.aidat || ilan.adres">
            <h2 class="detay-kutu__baslik">Ek Bilgiler</h2>
            <table class="bilgi-tablo">
              <tbody>
                <tr v-if="ilan.tapu_durumu">
                  <td>Tapu Durumu</td>
                  <td><strong>{{ ilan.tapu_durumu }}</strong></td>
                </tr>
                <tr v-if="ilan.aidat">
                  <td>Aidat</td>
                  <td><strong>{{ formatFiyat(ilan.aidat) }} / ay</strong></td>
                </tr>
                <tr v-if="ilan.adres">
                  <td>Adres</td>
                  <td><strong>{{ ilan.adres }}</strong></td>
                </tr>
              </tbody>
            </table>
          </div>

          <!-- Harita (Koordinat varsa) -->
          <div class="detay-kutu" style="margin-top:20px;" v-if="haritaEmbedUrl">
            <h2 class="detay-kutu__baslik">🗺️ Konum Haritası</h2>
            <iframe
              :src="haritaEmbedUrl"
              style="width:100%; height:300px; border:1px solid var(--gri-acik); border-radius:10px;"
              loading="lazy"
              referrerpolicy="no-referrer-when-downgrade"
              title="İlan Konumu"
            ></iframe>
          </div>
        </div>

        <!-- Sağ Kolon: Emlakçı Kartı + Sizi Arayalım -->
        <div>
          <div class="emlakci-kart" v-if="ilan.emlakci">
            <img
              v-if="ilan.emlakci.foto_url"
              :src="ilan.emlakci.foto_url"
              :alt="emlakciAdi"
              class="emlakci-kart__foto"
            />
            <div v-else class="emlakci-kart__foto-yok">👤</div>
            <div class="emlakci-kart__ad">{{ emlakciAdi }}</div>
            <div style="font-size:0.82rem; color:var(--gri-koyu); margin-bottom:6px;">
              {{ ilan.emlakci.unvan || 'Gayrimenkul Danışmanı' }}
            </div>
            <div class="emlakci-kart__telefon">{{ ilan.emlakci.telefon || 'Telefon bilgisi yok' }}</div>

            <a
              v-if="ilan.emlakci.telefon"
              :href="`tel:${ilan.emlakci.telefon}`"
              class="btn btn--birincil btn--blok mb-2"
            >📞 Hemen Ara</a>
            <a
              v-if="whatsappLink"
              :href="whatsappLink"
              target="_blank"
              class="btn btn--whatsapp btn--blok"
            >💬 WhatsApp ile Yaz</a>
          </div>

          <!-- Sizi Arayalım Formu (CRM Lead) -->
          <div class="detay-kutu" style="margin-top:16px;">
            <h2 class="detay-kutu__baslik">📩 Bilgi & Randevu Talebi</h2>
            <p style="font-size:0.84rem; color:var(--gri-koyu); margin-bottom:14px;">
              Bilgilerinizi bırakın, danışmanımız bu ilan için sizi hemen arasın.
            </p>

            <div v-if="talepGonderildi" style="background:#e8f5e9; color:#1b5e20; padding:14px; border-radius:8px; font-size:0.9rem; font-weight:600;">
              ✅ Talebiniz alındı! En kısa sürede sizinle iletişime geçeceğiz.
            </div>

            <form v-else @submit.prevent="talepGonder">
              <div class="form-grup">
                <label>Ad Soyad *</label>
                <input type="text" class="form-input" v-model="talepForm.ad_soyad" required placeholder="Adınız Soyadınız" />
              </div>
              <div class="form-grup">
                <label>Telefon *</label>
                <input type="tel" class="form-input" v-model="talepForm.telefon" required placeholder="05XX XXX XX XX" />
              </div>
              <div class="form-grup">
                <label>E-posta (isteğe bağlı)</label>
                <input type="email" class="form-input" v-model="talepForm.email" placeholder="ornek@email.com" />
              </div>
              <div class="form-grup">
                <label>Mesajınız</label>
                <textarea class="form-textarea" rows="3" v-model="talepForm.mesaj" placeholder="İlanı görmek istiyorum..."></textarea>
              </div>
              <button type="submit" class="btn btn--birincil btn--blok" :disabled="talepYukleniyor">
                {{ talepYukleniyor ? '⏳ Gönderiliyor...' : '📤 Talep Gönder' }}
              </button>
            </form>
          </div>

          <!-- İlan Bilgileri -->
          <div class="detay-kutu" style="margin-top:16px;">
            <h2 class="detay-kutu__baslik">İlan Bilgileri</h2>
            <div style="font-size:0.88rem; color:var(--gri-koyu);">
              <div style="margin-bottom:8px;">
                <strong>İlan No:</strong> #{{ ilan.id }}
              </div>
              <div>
                <strong>Yayın Tarihi:</strong> {{ formatTarih(ilan.created_at) }}
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Benzer İlanlar Önerisi -->
      <section v-if="benzerIlanlar.length" style="margin-top:44px; padding-top:28px; border-top:1px solid var(--gri-acik);">
        <div style="display:flex; justify-content:space-between; align-items:flex-end; flex-wrap:wrap; gap:12px; margin-bottom:20px;">
          <div>
            <h2 class="bolum__baslik bolum__baslik-cizgi" style="font-size:1.35rem;">Benzer İlanlar</h2>
            <p style="font-size:0.88rem; color:var(--gri-koyu); margin-top:4px;">Bu ilana benzer diğer güncel portföy seçenekleri</p>
          </div>
          <RouterLink :to="`/ilanlar?sehir=${encodeURIComponent(ilan.sehir)}&tur=${ilan.tur}`" class="btn btn--outline btn--kucuk">
            Daha Fazla Gör →
          </RouterLink>
        </div>
        <div class="ilan-grid ilan-grid--uc">
          <IlanKart v-for="b in benzerIlanlar" :key="`benzer-${b.id}`" :ilan="b" />
        </div>
      </section>

      <!-- QR Kodlu Vitrin Afişi Modalı -->
      <QrAfisModal v-if="qrAcik && ilan" :ilan="ilan" @kapat="qrAcik = false" />
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted, watch, inject } from 'vue'
import { useRoute } from 'vue-router'
import { useIlanStore, useSiteStore } from '../store/index.js'
import api from '../services/api.js'
import FotoGaleri from '../components/FotoGaleri.vue'
import IlanKart from '../components/IlanKart.vue'
import QrAfisModal from '../components/QrAfisModal.vue'

const route     = useRoute()
const ilanStore = useIlanStore()
const siteStore = useSiteStore()
const toast     = inject('toast', null)

const ilan = computed(() => ilanStore.mevcutIlan)
const favori = computed(() => ilan.value ? siteStore.favoriMi(ilan.value.id) : false)
const benzerIlanlar = ref([])
const qrAcik = ref(false)

const talepYukleniyor = ref(false)
const talepGonderildi = ref(false)
const talepForm = reactive({
  ad_soyad: '',
  telefon: '',
  email: '',
  mesaj: '',
})

const mulkTipiEtiket = computed(() => {
  const etiketler = {
    daire: 'Daire', villa: 'Villa', arsa: 'Arsa',
    isyeri: 'İş Yeri', mustakil: 'Müstakil', yazlik: 'Yazlık',
  }
  return etiketler[ilan.value?.mulk_tipi] || ilan.value?.mulk_tipi
})

const konumMetni = computed(() => {
  if (!ilan.value) return ''
  return [ilan.value.mahalle, ilan.value.ilce, ilan.value.sehir].filter(Boolean).join(', ')
})

const emlakciAdi = computed(() =>
  ilan.value?.emlakci ? `${ilan.value.emlakci.ad} ${ilan.value.emlakci.soyad}` : ''
)

const whatsappLink = computed(() => {
  const raw = ilan.value?.emlakci?.whatsapp || ilan.value?.emlakci?.telefon
  if (!raw) return null
  let digits = String(raw).replace(/\D/g, '')
  if (digits.startsWith('0')) digits = '90' + digits.slice(1)
  else if (!digits.startsWith('90') && digits.length === 10) digits = '90' + digits
  const text = encodeURIComponent(`Merhaba, #${ilan.value.id} numaralı "${ilan.value.baslik}" ilanı hakkında bilgi almak istiyorum.`)
  return `https://wa.me/${digits}?text=${text}`
})

const haritaEmbedUrl = computed(() => {
  const lat = Number(ilan.value?.koordinat_lat)
  const lng = Number(ilan.value?.koordinat_lng)
  if (!lat || !lng) return null
  const delta = 0.015
  const bbox = `${lng - delta},${lat - delta},${lng + delta},${lat + delta}`
  return `https://www.openstreetmap.org/export/embed.html?bbox=${bbox}&layer=mapnik&marker=${lat},${lng}`
})

function favoriDegistir() {
  if (!ilan.value) return
  const eklendi = siteStore.favoriToggle(ilan.value.id)
  toast?.(eklendi ? 'Favorilere eklendi.' : 'Favorilerden çıkarıldı.', 'basarili')
}

async function linkKopyala() {
  try {
    await navigator.clipboard.writeText(window.location.href)
    toast?.('İlan bağlantısı kopyalandı!', 'basarili')
  } catch (_) {
    toast?.('Bağlantı kopyalanamadı.', 'hata')
  }
}

async function talepGonder() {
  if (!talepForm.ad_soyad.trim() || !talepForm.telefon.trim()) return
  talepYukleniyor.value = true
  try {
    await api.post('/talepler', {
      ilan_id: ilan.value?.id,
      ad_soyad: talepForm.ad_soyad,
      telefon: talepForm.telefon,
      email: talepForm.email,
      mesaj: talepForm.mesaj || `#${ilan.value?.id} numaralı ilan hakkında bilgi almak istiyorum.`,
    })
    talepGonderildi.value = true
    toast?.('Talebiniz başarıyla gönderildi!', 'basarili')
  } catch (err) {
    toast?.(err.response?.data?.mesaj || 'Talep gönderilemedi.', 'hata')
  } finally {
    talepYukleniyor.value = false
  }
}

function formatFiyat(fiyat) {
  return new Intl.NumberFormat('tr-TR', {
    style: 'currency', currency: 'TRY',
    minimumFractionDigits: 0, maximumFractionDigits: 0,
  }).format(fiyat || 0)
}

function formatTarih(tarih) {
  if (!tarih) return ''
  return new Date(tarih).toLocaleDateString('tr-TR', {
    year: 'numeric', month: 'long', day: 'numeric',
  })
}

async function yukle() {
  talepGonderildi.value = false
  benzerIlanlar.value = []
  await ilanStore.ilanGetir(route.params.id)
  if (ilanStore.mevcutIlan) {
    const i = ilanStore.mevcutIlan
    const tur = i.tur === 'kiralik' ? 'Kiralık' : 'Satılık'
    const siteAdi = siteStore.ayarlar.site_adi || 'EmlakPort'
    document.title = `${tur} - ${i.baslik} (${formatFiyat(i.fiyat)}) | ${siteAdi}`
  }
  try {
    const res = await api.get(`/ilanlar/${route.params.id}/benzer`)
    benzerIlanlar.value = res.data?.data || []
  } catch (_) {
    benzerIlanlar.value = []
  }
}

onMounted(yukle)
watch(() => route.params.id, yukle)
</script>

<style scoped>
.breadcrumb {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 0.88rem;
  color: var(--gri-koyu);
  flex-wrap: wrap;
}

.breadcrumb a {
  color: var(--mavi);
}

.breadcrumb a:hover {
  text-decoration: underline;
}

.aciklama-metni {
  font-size: 0.95rem;
  line-height: 1.8;
  color: var(--metin-acik);
  white-space: pre-line;
}

.bilgi-tablo {
  width: 100%;
  border-collapse: collapse;
  font-size: 0.9rem;
}

.bilgi-tablo td {
  padding: 10px 0;
  border-bottom: 1px solid var(--gri-acik);
}

.bilgi-tablo td:first-child {
  color: var(--gri-koyu);
  width: 40%;
}

.bilgi-tablo tr:last-child td {
  border-bottom: none;
}
</style>
