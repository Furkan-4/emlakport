<template>
  <RouterLink :to="`/ilanlar/${ilan.id}`" class="kart">
    <!-- Fotoğraf -->
    <div class="kart__foto">
      <img
        v-if="kapakFoto && !fotoHatali"
        :src="kapakFoto"
        :alt="ilan.baslik"
        loading="lazy"
        @error="fotoHatali = true"
      />
      <div v-else class="kart__foto-yok">
        <span>🏠</span>
        <span>Fotoğraf yok</span>
      </div>

      <!-- Etiketler -->
      <span :class="['kart__etiket', `kart__etiket--${ilan.tur}`]">
        {{ ilan.tur === 'satilik' ? 'Satılık' : 'Kiralık' }}
      </span>
      <span v-if="ilan.one_cikan" class="kart__one-cikan">⭐ Öne Çıkan</span>

      <!-- Favori Butonu -->
      <button
        type="button"
        class="kart__favori-btn"
        :class="{ aktif: favori }"
        @click.prevent.stop="favoriDegistir"
        :title="favori ? 'Favorilerden çıkar' : 'Favorilere ekle'"
      >
        {{ favori ? '❤️' : '🤍' }}
      </button>
    </div>

    <!-- İçerik -->
    <div class="kart__icerik">
      <div style="display:flex; justify-content:space-between; align-items:center; gap:8px;">
        <div class="kart__fiyat">{{ formatFiyat(ilan.fiyat) }}</div>
        <span v-if="ilan.goruntulenme" style="font-size:0.78rem; color:var(--gri-koyu);">
          👁️ {{ ilan.goruntulenme }}
        </span>
      </div>
      <h3 class="kart__baslik">{{ ilan.baslik }}</h3>
      <p class="kart__konum">
        📍 {{ ilan.ilce ? `${ilan.ilce}, ` : '' }}{{ ilan.sehir }}
      </p>
      <div class="kart__ozellikler">
        <span v-if="ilan.m2_net || ilan.m2_brut" class="kart__ozellik">
          📐 {{ ilan.m2_net || ilan.m2_brut }} m²
        </span>
        <span v-if="ilan.oda_sayisi" class="kart__ozellik">🛏️ {{ ilan.oda_sayisi }}</span>
        <span v-if="ilan.banyo_sayisi" class="kart__ozellik">🚿 {{ ilan.banyo_sayisi }} banyo</span>
        <span class="kart__ozellik">{{ mulkTipiEtiket }}</span>
      </div>
    </div>
  </RouterLink>
</template>

<script setup>
import { ref, computed, inject } from 'vue'
import { useSiteStore } from '../store/index.js'

const props = defineProps({
  ilan: {
    type: Object,
    required: true,
  },
})

const siteStore = useSiteStore()
const toast = inject('toast', null)
const fotoHatali = ref(false)

const favori = computed(() => siteStore.favoriMi(props.ilan.id))

const kapakFoto = computed(() => {
  if (props.ilan.kapak_foto) return props.ilan.kapak_foto.url
  if (props.ilan.fotolar && props.ilan.fotolar.length > 0) return props.ilan.fotolar[0].url
  return null
})

const mulkTipiEtiket = computed(() => {
  const etiketler = {
    daire: '🏢 Daire',
    villa: '🏡 Villa',
    arsa: '🌿 Arsa',
    isyeri: '🏪 İş Yeri',
    mustakil: '🏠 Müstakil',
    yazlik: '⛱️ Yazlık',
  }
  return etiketler[props.ilan.mulk_tipi] || props.ilan.mulk_tipi
})

function favoriDegistir() {
  const eklendi = siteStore.favoriToggle(props.ilan.id)
  toast?.(eklendi ? 'Favorilere eklendi.' : 'Favorilerden çıkarıldı.', 'basarili')
}

function formatFiyat(fiyat) {
  return new Intl.NumberFormat('tr-TR', {
    style: 'currency',
    currency: 'TRY',
    minimumFractionDigits: 0,
    maximumFractionDigits: 0,
  }).format(fiyat || 0)
}
</script>

<style scoped>
.kart__favori-btn {
  position: absolute;
  bottom: 10px;
  right: 10px;
  width: 34px;
  height: 34px;
  border-radius: 50%;
  border: none;
  background: rgba(255, 255, 255, 0.92);
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.16);
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  font-size: 0.95rem;
  transition: transform 0.2s ease;
  z-index: 2;
}

.kart__favori-btn:hover {
  transform: scale(1.12);
}
</style>
