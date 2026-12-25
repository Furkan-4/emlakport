<template>
  <div class="galeri-wrapper" v-if="fotolar && fotolar.length > 0">
    <!-- Ana Fotoğraf -->
    <div class="galeri">
      <div class="galeri__ana">
        <img
          :src="aktifFoto.url"
          :alt="`Fotoğraf ${aktifIndex + 1}`"
          :key="aktifFoto.id"
        />
        <!-- Sayaç -->
        <div class="galeri__sayac">{{ aktifIndex + 1 }} / {{ fotolar.length }}</div>
        <!-- Ok butonları -->
        <button
          v-if="fotolar.length > 1"
          class="galeri__ok galeri__ok--sol"
          @click.prevent="oncekiFoto"
          aria-label="Önceki fotoğraf"
        >‹</button>
        <button
          v-if="fotolar.length > 1"
          class="galeri__ok galeri__ok--sag"
          @click.prevent="sonrakiFoto"
          aria-label="Sonraki fotoğraf"
        >›</button>
      </div>
    </div>

    <!-- Thumbnail Şeridi -->
    <div v-if="fotolar.length > 1" class="galeri__thumbnail-serit" ref="thumbnailSerit">
      <div
        v-for="(foto, index) in fotolar"
        :key="foto.id"
        :class="['galeri__thumbnail', { aktif: index === aktifIndex }]"
        @click="aktifIndex = index"
        :ref="el => { if (index === aktifIndex) aktifThumbnail = el }"
      >
        <img :src="foto.thumb_url || foto.url" :alt="`Küçük resim ${index + 1}`" loading="lazy" />
      </div>
    </div>
  </div>

  <!-- Fotoğraf Yok -->
  <div v-else class="galeri">
    <div class="galeri__ana">
      <div class="kart__foto-yok" style="aspect-ratio:16/9; background:#f5f5f5; border-radius:12px;">
        <span>🏠</span>
        <span>Fotoğraf bulunmuyor</span>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, watch, nextTick } from 'vue'

const props = defineProps({
  fotolar: {
    type: Array,
    default: () => [],
  },
})

const aktifIndex    = ref(0)
const thumbnailSerit = ref(null)
const aktifThumbnail = ref(null)

const aktifFoto = computed(() => props.fotolar[aktifIndex.value] || {})

function oncekiFoto() {
  aktifIndex.value = aktifIndex.value === 0
    ? props.fotolar.length - 1
    : aktifIndex.value - 1
}

function sonrakiFoto() {
  aktifIndex.value = aktifIndex.value === props.fotolar.length - 1
    ? 0
    : aktifIndex.value + 1
}

// Aktif thumbnail'i görünür yap
watch(aktifIndex, async () => {
  await nextTick()
  if (aktifThumbnail.value && thumbnailSerit.value) {
    aktifThumbnail.value.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' })
  }
})

// Klavye desteği
function klavyeIsle(e) {
  if (e.key === 'ArrowLeft') oncekiFoto()
  if (e.key === 'ArrowRight') sonrakiFoto()
}

import { onMounted, onUnmounted } from 'vue'

onMounted(() => window.addEventListener('keydown', klavyeIsle))
onUnmounted(() => window.removeEventListener('keydown', klavyeIsle))
</script>
