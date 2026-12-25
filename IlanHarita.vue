<template>
  <div class="harita-kapsayici">
    <div ref="haritaEl" class="harita-tuval"></div>
    <div v-if="!ilanlar.length" class="harita-bos">
      Haritada gösterilecek ilan bulunamadı.
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, onBeforeUnmount, watch, nextTick } from 'vue'
import { useRouter } from 'vue-router'

const props = defineProps({
  ilanlar: {
    type: Array,
    default: () => [],
  },
})

const router = useRouter()
const haritaEl = ref(null)
let map = null
let markersLayer = null

const sehirKoordinat = {
  istanbul: [41.0082, 28.9784],
  ankara: [39.9334, 32.8597],
  izmir: [38.4237, 27.1428],
  antalya: [36.8969, 30.7133],
  mugla: [37.2153, 28.3636],
  bodrum: [37.0344, 27.4305],
  bursa: [40.1885, 29.0610],
  adana: [37.0000, 35.3213],
  trabzon: [41.0027, 39.7168],
  eskisehir: [39.7767, 30.5206],
  kocaeli: [40.8533, 29.8815],
  mersin: [36.8121, 34.6415],
  gaziantep: [37.0662, 37.3833],
  konya: [37.8746, 32.4932],
}

function normalize(str) {
  return String(str || '')
    .toLowerCase()
    .replace(/ı/g, 'i')
    .replace(/İ/g, 'i')
    .replace(/ğ/g, 'g')
    .replace(/ü/g, 'u')
    .replace(/ş/g, 's')
    .replace(/ö/g, 'o')
    .replace(/ç/g, 'c')
    .trim()
}

function formatKisaFiyat(fiyat) {
  const n = Number(fiyat || 0)
  if (n >= 1000000) return `${(n / 1000000).toFixed(n % 1000000 === 0 ? 0 : 1)}M ₺`
  if (n >= 1000) return `${Math.round(n / 1000)}B ₺`
  return `${n.toLocaleString('tr-TR')} ₺`
}

function formatTamFiyat(fiyat) {
  return new Intl.NumberFormat('tr-TR', {
    style: 'currency',
    currency: 'TRY',
    minimumFractionDigits: 0,
    maximumFractionDigits: 0,
  }).format(fiyat || 0)
}

function escapeHtml(text) {
  const div = document.createElement('div')
  div.textContent = String(text || '')
  return div.innerHTML
}

function ilanKoordinat(ilan, index) {
  const lat = Number(ilan.koordinat_lat)
  const lng = Number(ilan.koordinat_lng)
  if (lat && lng && !Number.isNaN(lat) && !Number.isNaN(lng)) {
    return [lat, lng]
  }
  const ilceKey = normalize(ilan.ilce)
  const sehirKey = normalize(ilan.sehir)
  const base = sehirKoordinat[ilceKey] || sehirKoordinat[sehirKey] || [39.0, 35.0]
  // Aynı şehirde üst üste binmesin diye küçük ofset
  const jitter = (index % 7 - 3) * 0.008
  return [base[0] + jitter, base[1] - jitter]
}

function initMap() {
  if (!haritaEl.value || !window.L) return
  if (map) {
    map.remove()
    map = null
  }

  map = window.L.map(haritaEl.value, { scrollWheelZoom: true }).setView([39.0, 31.5], 6)
  window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; OpenStreetMap',
    maxZoom: 18,
  }).addTo(map)

  markersLayer = window.L.layerGroup().addTo(map)
  renderMarkers()
}

function renderMarkers() {
  if (!map || !markersLayer || !window.L) return
  markersLayer.clearLayers()

  const bounds = []
  props.ilanlar.forEach((ilan, idx) => {
    const [lat, lng] = ilanKoordinat(ilan, idx)
    bounds.push([lat, lng])

    const isKiralik = ilan.tur === 'kiralik'
    const icon = window.L.divIcon({
      className: 'emlak-fiyat-pin-wrap',
      html: `<div class="emlak-fiyat-pin ${isKiralik ? 'kiralik' : 'satilik'}">${formatKisaFiyat(ilan.fiyat)}</div>`,
      iconSize: [78, 30],
      iconAnchor: [39, 15],
    })

    const foto = ilan.kapak_foto?.url
    const konum = [ilan.ilce, ilan.sehir].filter(Boolean).join(', ')
    const safeTitle = escapeHtml(ilan.baslik)
    const safeKonum = escapeHtml(konum)
    const fotoHtml = foto
      ? `<img src="${escapeHtml(foto)}" alt="" style="width:100%;height:110px;object-fit:cover;border-radius:8px;margin-bottom:8px;" />`
      : ''

    const popupHtml = `
      <div style="width:220px;font-family:inherit;">
        ${fotoHtml}
        <div style="font-size:0.74rem;font-weight:700;color:${isKiralik ? '#e65100' : '#1a237e'};margin-bottom:2px;">
          ${isKiralik ? 'Kiralık' : 'Satılık'}${ilan.oda_sayisi ? ' · ' + escapeHtml(ilan.oda_sayisi) : ''}${ilan.m2_net ? ' · ' + escapeHtml(ilan.m2_net) + ' m²' : ''}
        </div>
        <div style="font-weight:800;font-size:0.98rem;color:#111827;margin-bottom:4px;">${formatTamFiyat(ilan.fiyat)}</div>
        <div style="font-weight:600;font-size:0.84rem;line-height:1.3;margin-bottom:4px;">${safeTitle}</div>
        <div style="font-size:0.78rem;color:#64748b;margin-bottom:8px;">📍 ${safeKonum}</div>
        <button type="button" data-ilan-id="${ilan.id}" class="emlak-popup-btn">İlanı İncele →</button>
      </div>
    `

    const marker = window.L.marker([lat, lng], { icon }).bindPopup(popupHtml, { maxWidth: 250 })
    marker.on('popupopen', (e) => {
      const btn = e.popup.getElement()?.querySelector('.emlak-popup-btn')
      if (btn) {
        btn.onclick = () => router.push(`/ilanlar/${ilan.id}`)
      }
    })
    marker.addTo(markersLayer)
  })

  if (bounds.length === 1) {
    map.setView(bounds[0], 13)
  } else if (bounds.length > 1) {
    map.fitBounds(bounds, { padding: [40, 40], maxZoom: 14 })
  }
}

onMounted(async () => {
  await nextTick()
  if (window.L) {
    initMap()
  } else {
    const timer = setInterval(() => {
      if (window.L) {
        clearInterval(timer)
        initMap()
      }
    }, 150)
  }
})

watch(
  () => props.ilanlar,
  async () => {
    await nextTick()
    renderMarkers()
  },
  { deep: true }
)

onBeforeUnmount(() => {
  if (map) {
    map.remove()
    map = null
  }
})
</script>

<style scoped>
.harita-kapsayici {
  position: relative;
  border-radius: 14px;
  overflow: hidden;
  border: 1px solid var(--gri-acik);
  box-shadow: var(--golge-kucuk);
  background: #e5e7eb;
}

.harita-tuval {
  width: 100%;
  height: 560px;
  z-index: 1;
}

.harita-bos {
  position: absolute;
  inset: auto 16px 16px 16px;
  background: rgba(255, 255, 255, 0.95);
  padding: 10px 14px;
  border-radius: 8px;
  text-align: center;
  font-size: 0.9rem;
  font-weight: 600;
  color: var(--metin-acik);
  z-index: 10;
}

:deep(.emlak-fiyat-pin-wrap) {
  background: transparent;
  border: none;
}

:deep(.emlak-fiyat-pin) {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 4px 10px;
  border-radius: 999px;
  font-size: 0.78rem;
  font-weight: 800;
  color: #ffffff;
  white-space: nowrap;
  box-shadow: 0 3px 10px rgba(0, 0, 0, 0.28);
  border: 2px solid #ffffff;
  transition: transform 0.15s ease;
}

:deep(.emlak-fiyat-pin.satilik) {
  background: #1a237e;
}

:deep(.emlak-fiyat-pin.kiralik) {
  background: #e65100;
}

:deep(.emlak-fiyat-pin:hover) {
  transform: scale(1.1);
}

:deep(.emlak-popup-btn) {
  width: 100%;
  padding: 7px 10px;
  border: none;
  border-radius: 7px;
  background: #1a237e;
  color: #fff;
  font-weight: 700;
  font-size: 0.82rem;
  cursor: pointer;
}

:deep(.emlak-popup-btn:hover) {
  background: #0d1b5e;
}

@media (max-width: 768px) {
  .harita-tuval {
    height: 440px;
  }
}
</style>
