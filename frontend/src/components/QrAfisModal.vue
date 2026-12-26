<template>
  <div class="qr-modal-overlay" @click.self="$emit('kapat')">
    <div class="qr-modal">
      <!-- Üst Araç Çubuğu (Yazdırmada Gizlenir) -->
      <div class="qr-modal__araclar no-print">
        <div>
          <h3 style="margin:0; font-size:1.05rem; color:var(--metin);">🖨️ QR Kodlu Vitrin Afişi</h3>
          <p style="margin:2px 0 0; font-size:0.82rem; color:var(--gri-koyu);">
            Ofis camına, bina girişine asabilir veya PDF olarak kaydedip paylaşabilirsiniz.
          </p>
        </div>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
          <button type="button" class="btn btn--birincil btn--kucuk" @click="yazdir">
            🖨️ Yazdır / PDF
          </button>
          <button type="button" class="btn btn--ikincil btn--kucuk" @click="linkKopyala">
            🔗 Linki Kopyala
          </button>
          <button type="button" class="btn btn--ikincil btn--kucuk" @click="$emit('kapat')">
            ✕ Kapat
          </button>
        </div>
      </div>

      <!-- Yazdırılabilir Afiş Alanı -->
      <div class="qr-afis-wrap">
        <div class="qr-afis" id="qr-yazdir-alani">
          <!-- Üst Marka Şeridi -->
          <div class="qr-afis__ust">
            <div class="qr-afis__marka">
              <span class="qr-afis__logo">🏠</span>
              <div>
                <div class="qr-afis__marka-ad">{{ siteStore.ayarlar.site_adi || 'EmlakPort' }}</div>
                <div class="qr-afis__marka-slogan">{{ siteStore.ayarlar.site_slogan || 'Güvenilir Gayrimenkul' }}</div>
              </div>
            </div>
            <div :class="['qr-afis__tur', ilan.tur === 'kiralik' ? 'kiralik' : 'satilik']">
              {{ ilan.tur === 'kiralik' ? 'KİRALIK' : 'SATILIK' }}
            </div>
          </div>

          <!-- Kapak Fotoğrafı -->
          <div class="qr-afis__foto" v-if="kapakFoto">
            <img :src="kapakFoto" :alt="ilan.baslik" />
          </div>

          <!-- Başlık, Konum ve Fiyat -->
          <div class="qr-afis__govde">
            <div class="qr-afis__konum">📍 {{ konumMetni }}</div>
            <h1 class="qr-afis__baslik">{{ ilan.baslik }}</h1>
            <div class="qr-afis__fiyat">{{ formatFiyat(ilan.fiyat) }}</div>

            <!-- Özellikler -->
            <div class="qr-afis__ozellikler">
              <div v-if="ilan.m2_net || ilan.m2_brut" class="qr-oz">
                <span class="qr-oz__deger">{{ ilan.m2_net || ilan.m2_brut }} m²</span>
                <span class="qr-oz__etiket">{{ ilan.m2_net ? 'Net Alan' : 'Brüt Alan' }}</span>
              </div>
              <div v-if="ilan.oda_sayisi" class="qr-oz">
                <span class="qr-oz__deger">{{ ilan.oda_sayisi }}</span>
                <span class="qr-oz__etiket">Oda Sayısı</span>
              </div>
              <div v-if="ilan.banyo_sayisi" class="qr-oz">
                <span class="qr-oz__deger">{{ ilan.banyo_sayisi }}</span>
                <span class="qr-oz__etiket">Banyo</span>
              </div>
              <div v-if="ilan.kat !== null && ilan.kat !== undefined" class="qr-oz">
                <span class="qr-oz__deger">{{ ilan.kat === 0 ? 'Giriş' : ilan.kat + '. Kat' }}</span>
                <span class="qr-oz__etiket">Bulunduğu Kat</span>
              </div>
            </div>
          </div>

          <!-- Alt QR & İletişim Bölümü -->
          <div class="qr-afis__alt">
            <div class="qr-afis__iletisim">
              <div class="qr-afis__cta">Tüm fotoğraflar, konum ve detaylar için QR kodu telefonunuzla okutun</div>
              <div v-if="ilan.emlakci" class="qr-afis__danisman">
                <div class="qr-afis__danisman-ad">{{ ilan.emlakci.ad }} {{ ilan.emlakci.soyad }}</div>
                <div class="qr-afis__danisman-tel">📞 {{ ilan.emlakci.telefon || siteStore.ayarlar.ofis_telefon }}</div>
              </div>
              <div class="qr-afis__url">İlan No: #{{ ilan.id }} · {{ kisaUrl }}</div>
            </div>
            <div class="qr-afis__kod-kutu">
              <div ref="qrEl" class="qr-kod"></div>
              <span class="qr-kod-yazi">Kodu Okut</span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, nextTick, inject } from 'vue'
import { useSiteStore } from '../store/index.js'

const props = defineProps({
  ilan: {
    type: Object,
    required: true,
  },
})

defineEmits(['kapat'])

const siteStore = useSiteStore()
const toast = inject('toast', null)
const qrEl = ref(null)

const ilanUrl = computed(() => `${window.location.origin}/ilanlar/${props.ilan.id}`)
const kisaUrl = computed(() => ilanUrl.value.replace(/^https?:\/\//, ''))

const kapakFoto = computed(() => {
  if (props.ilan.fotolar?.length) return props.ilan.fotolar[0].url
  if (props.ilan.kapak_foto?.url) return props.ilan.kapak_foto.url
  return null
})

const konumMetni = computed(() =>
  [props.ilan.mahalle, props.ilan.ilce, props.ilan.sehir].filter(Boolean).join(', ')
)

function formatFiyat(fiyat) {
  return new Intl.NumberFormat('tr-TR', {
    style: 'currency',
    currency: 'TRY',
    minimumFractionDigits: 0,
    maximumFractionDigits: 0,
  }).format(fiyat || 0)
}

function qrOlustur() {
  if (!qrEl.value || !window.QRCode) return
  qrEl.value.innerHTML = ''
  new window.QRCode(qrEl.value, {
    text: ilanUrl.value,
    width: 112,
    height: 112,
    colorDark: '#0f2744',
    colorLight: '#ffffff',
    correctLevel: window.QRCode.CorrectLevel.M,
  })
}

function yazdir() {
  window.print()
}

async function linkKopyala() {
  try {
    await navigator.clipboard.writeText(ilanUrl.value)
    toast?.('İlan bağlantısı kopyalandı!', 'basarili')
  } catch (_) {
    toast?.('Bağlantı kopyalanamadı.', 'hata')
  }
}

onMounted(async () => {
  await nextTick()
  if (window.QRCode) {
    qrOlustur()
  } else {
    const timer = setInterval(() => {
      if (window.QRCode) {
        clearInterval(timer)
        qrOlustur()
      }
    }, 150)
  }
})
</script>

<style scoped>
.qr-modal-overlay {
  position: fixed;
  inset: 0;
  background: rgba(11, 29, 51, 0.72);
  z-index: 2000;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 20px;
  overflow-y: auto;
}

.qr-modal {
  background: var(--beyaz);
  width: 100%;
  max-width: 720px;
  max-height: 92vh;
  border-radius: 18px;
  box-shadow: 0 28px 70px rgba(0, 0, 0, 0.38);
  display: flex;
  flex-direction: column;
  overflow: hidden;
}

.qr-modal__araclar {
  padding: 16px 22px;
  border-bottom: 1px solid var(--gri-acik);
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  flex-wrap: wrap;
  background: #f8fafc;
}

.qr-afis-wrap {
  padding: 22px;
  overflow-y: auto;
  background: #e5e9f0;
  display: flex;
  justify-content: center;
}

.qr-afis {
  width: 100%;
  max-width: 560px;
  background: #ffffff;
  border-radius: 14px;
  overflow: hidden;
  border: 1px solid #cbd5e1;
  box-shadow: 0 10px 30px rgba(15, 39, 68, 0.14);
}

.qr-afis__ust {
  background: #0f2744;
  color: #ffffff;
  padding: 18px 24px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
}

.qr-afis__marka {
  display: flex;
  align-items: center;
  gap: 10px;
}

.qr-afis__logo {
  font-size: 1.7rem;
}

.qr-afis__marka-ad {
  font-size: 1.2rem;
  font-weight: 800;
  line-height: 1.1;
}

.qr-afis__marka-slogan {
  font-size: 0.75rem;
  color: rgba(255, 255, 255, 0.75);
}

.qr-afis__tur {
  padding: 7px 16px;
  border-radius: 999px;
  font-size: 0.88rem;
  font-weight: 800;
  letter-spacing: 0.8px;
}

.qr-afis__tur.satilik {
  background: #c28236;
  color: #ffffff;
}

.qr-afis__tur.kiralik {
  background: #ffffff;
  color: #0f2744;
}

.qr-afis__foto {
  width: 100%;
  height: 250px;
  background: #f1f5f9;
}

.qr-afis__foto img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.qr-afis__govde {
  padding: 20px 24px 16px;
  text-align: center;
}

.qr-afis__konum {
  font-size: 0.9rem;
  font-weight: 600;
  color: #64748b;
  margin-bottom: 6px;
}

.qr-afis__baslik {
  font-size: 1.32rem;
  font-weight: 800;
  color: #0f2744;
  line-height: 1.25;
  margin-bottom: 10px;
}

.qr-afis__fiyat {
  font-size: 2rem;
  font-weight: 800;
  color: #c28236;
  letter-spacing: -0.02em;
  margin-bottom: 16px;
}

.qr-afis__ozellikler {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(90px, 1fr));
  gap: 8px;
}

.qr-oz {
  background: #f6f7f9;
  border: 1px solid #e4e8ee;
  border-radius: 10px;
  padding: 9px 6px;
}

.qr-oz__deger {
  display: block;
  font-size: 1rem;
  font-weight: 800;
  color: #0f2744;
}

.qr-oz__etiket {
  display: block;
  font-size: 0.72rem;
  color: #64748b;
}

.qr-afis__alt {
  margin-top: 8px;
  padding: 18px 24px;
  background: #f6f7f9;
  border-top: 2px dashed #cbd5e1;
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 18px;
}

.qr-afis__iletisim {
  flex: 1;
}

.qr-afis__cta {
  font-size: 0.88rem;
  font-weight: 700;
  color: #0f2744;
  line-height: 1.35;
  margin-bottom: 10px;
}

.qr-afis__danisman-ad {
  font-size: 0.96rem;
  font-weight: 800;
  color: #162231;
}

.qr-afis__danisman-tel {
  font-size: 1.05rem;
  font-weight: 800;
  color: #0f2744;
  margin-top: 2px;
}

.qr-afis__url {
  font-size: 0.74rem;
  color: #64748b;
  margin-top: 6px;
  word-break: break-all;
}

.qr-afis__kod-kutu {
  background: #ffffff;
  border: 2px solid #0f2744;
  border-radius: 12px;
  padding: 8px;
  text-align: center;
  flex-shrink: 0;
}

.qr-kod {
  width: 112px;
  height: 112px;
  display: flex;
  align-items: center;
  justify-content: center;
}

.qr-kod-yazi {
  display: block;
  font-size: 0.72rem;
  font-weight: 800;
  color: #0f2744;
  margin-top: 4px;
  text-transform: uppercase;
  letter-spacing: 0.6px;
}

@media (max-width: 560px) {
  .qr-afis__alt {
    flex-direction: column;
    text-align: center;
  }
}
</style>

<style>
@media print {
  body * {
    visibility: hidden !important;
  }
  #qr-yazdir-alani,
  #qr-yazdir-alani * {
    visibility: visible !important;
  }
  #qr-yazdir-alani {
    position: fixed !important;
    inset: 0 !important;
    margin: 0 auto !important;
    max-width: 100% !important;
    border: none !important;
    box-shadow: none !important;
    border-radius: 0 !important;
  }
  .no-print {
    display: none !important;
  }
}
</style>
