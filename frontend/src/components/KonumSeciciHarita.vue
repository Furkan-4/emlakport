<template>
  <div class="secici-kapsayici">
    <div class="secici-ust">
      <span class="secici-ipucu">📍 Haritaya tıklayarak veya pini sürükleyerek ilan konumunu seçebilirsiniz</span>
      <button v-if="lat && lng" type="button" class="btn btn--ikincil btn--kucuk" @click="$emit('temizle')">
        Konumu Temizle
      </button>
    </div>
    <div ref="haritaEl" class="secici-tuval"></div>
  </div>
</template>

<script setup>
import { ref, onMounted, onBeforeUnmount, watch, nextTick } from 'vue'

const props = defineProps({
  lat: {
    type: [Number, String],
    default: '',
  },
  lng: {
    type: [Number, String],
    default: '',
  },
})

const emit = defineEmits(['sec', 'temizle'])
const haritaEl = ref(null)
let map = null
let marker = null

function markerKoy(lat, lng) {
  if (!map || !window.L) return
  if (marker) {
    marker.setLatLng([lat, lng])
  } else {
    marker = window.L.marker([lat, lng], { draggable: true }).addTo(map)
    marker.on('dragend', () => {
      const pos = marker.getLatLng()
      emit('sec', {
        lat: Number(pos.lat.toFixed(6)),
        lng: Number(pos.lng.toFixed(6)),
      })
    })
  }
}

function initMap() {
  if (!haritaEl.value || !window.L) return
  if (map) {
    map.remove()
    map = null
  }

  const initLat = Number(props.lat) || 41.0082
  const initLng = Number(props.lng) || 28.9784
  const zoom = props.lat && props.lng ? 13 : 6

  map = window.L.map(haritaEl.value).setView([initLat, initLng], zoom)
  window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; OpenStreetMap',
  }).addTo(map)

  if (props.lat && props.lng) {
    markerKoy(Number(props.lat), Number(props.lng))
  }

  map.on('click', (e) => {
    const lat = Number(e.latlng.lat.toFixed(6))
    const lng = Number(e.latlng.lng.toFixed(6))
    markerKoy(lat, lng)
    emit('sec', { lat, lng })
  })
}

watch(
  () => [props.lat, props.lng],
  ([yeniLat, yeniLng]) => {
    if (!map) return
    const latNum = Number(yeniLat)
    const lngNum = Number(yeniLng)
    if (latNum && lngNum && !Number.isNaN(latNum) && !Number.isNaN(lngNum)) {
      markerKoy(latNum, lngNum)
    } else if (marker) {
      map.removeLayer(marker)
      marker = null
    }
  }
)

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

onBeforeUnmount(() => {
  if (map) {
    map.remove()
    map = null
  }
})
</script>

<style scoped>
.secici-kapsayici {
  margin-top: 12px;
}

.secici-ust {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 8px;
  margin-bottom: 8px;
}

.secici-ipucu {
  font-size: 0.83rem;
  color: var(--gri-koyu);
}

.secici-tuval {
  width: 100%;
  height: 260px;
  border-radius: 10px;
  border: 1px solid var(--gri-acik);
  overflow: hidden;
  z-index: 1;
}
</style>
