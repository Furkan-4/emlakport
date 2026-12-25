<template>
  <div>
    <div style="background:var(--beyaz); border-bottom:1px solid var(--gri-acik); padding:24px 0;">
      <div class="container">
        <h1 style="font-size:1.5rem; font-weight:800; color:var(--metin);">❤️ Favori İlanlarım</h1>
        <p style="font-size:0.9rem; color:var(--gri-koyu); margin-top:4px;">
          Beğendiğiniz ve kaydettiğiniz gayrimenkul ilanları
        </p>
      </div>
    </div>

    <div class="container" style="padding:36px 20px 60px;">
      <div v-if="yukleniyor" class="yukleniyor">
        <div class="yukleniyor__spinner"></div>
        <p>Favori ilanlarınız yükleniyor...</p>
      </div>

      <div v-else-if="favoriIlanlar.length" class="ilan-grid ilan-grid--uc">
        <IlanKart
          v-for="ilan in favoriIlanlar"
          :key="ilan.id"
          :ilan="ilan"
        />
      </div>

      <div v-else class="bos-durum">
        <div class="bos-durum__ikon">🤍</div>
        <h3 class="bos-durum__baslik">Henüz Favori İlanınız Yok</h3>
        <p class="bos-durum__metin">İlan kartlarındaki kalp simgesine tıklayarak beğendiğiniz mülkleri buraya kaydedebilirsiniz.</p>
        <RouterLink to="/ilanlar" class="btn btn--birincil">İlanları Keşfet</RouterLink>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, watch } from 'vue'
import { useSiteStore } from '../store/index.js'
import api from '../services/api.js'
import IlanKart from '../components/IlanKart.vue'

const siteStore = useSiteStore()
const yukleniyor = ref(false)
const favoriIlanlar = ref([])

async function yukle() {
  if (!siteStore.favoriler.length) {
    favoriIlanlar.value = []
    return
  }
  yukleniyor.value = true
  try {
    const res = await api.get('/ilanlar', {
      params: { ids: siteStore.favoriler.join(','), per_page: 50 },
    })
    favoriIlanlar.value = res.data.data || []
  } catch (_) {
    favoriIlanlar.value = []
  } finally {
    yukleniyor.value = false
  }
}

onMounted(yukle)
watch(() => siteStore.favoriler.length, yukle)
</script>
