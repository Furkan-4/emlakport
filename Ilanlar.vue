<template>
  <div>
    <!-- Başlık Çubuğu -->
    <div style="background:var(--beyaz); border-bottom:1px solid var(--gri-acik); padding:20px 0;">
      <div class="container">
        <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px;">
          <div>
            <h1 style="font-size:1.4rem; font-weight:800; color:var(--metin);">Emlak İlanları</h1>
            <p style="font-size:0.88rem; color:var(--gri-koyu); margin-top:2px;">
              <template v-if="!ilanStore.loading">
                {{ ilanStore.meta.toplam }} ilan bulundu
              </template>
            </p>
          </div>
          <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
            <!-- Liste / Harita Görünüm Anahtarı -->
            <div class="gorunum-secici">
              <button
                type="button"
                :class="['gorunum-btn', { aktif: gorunum === 'liste' }]"
                @click="gorunumDegistir('liste')"
              >📋 Liste</button>
              <button
                type="button"
                :class="['gorunum-btn', { aktif: gorunum === 'harita' }]"
                @click="gorunumDegistir('harita')"
              >🗺️ Harita</button>
            </div>
            <!-- Mobil filtre toggle -->
            <button class="btn btn--ikincil mobil-filtre-btn" @click="filtreAcik = !filtreAcik">
              🔍 {{ filtreAcik ? 'Filtreleri Gizle' : 'Filtreler' }}
            </button>
          </div>
        </div>
      </div>
    </div>

    <div class="container">
      <div class="ilanlar-sayfa">
        <!-- Sol: Filtre Paneli -->
        <div :class="['filtre-wrapper', { acik: filtreAcik }]">
          <AramaFiltre @filtrele="filtreUygulandi" />
        </div>

        <!-- Sağ: İlanlar / Harita -->
        <div class="ilanlar-liste">
          <div v-if="ilanStore.loading" class="yukleniyor">
            <div class="yukleniyor__spinner"></div>
            <p>İlanlar yükleniyor...</p>
          </div>

          <template v-else>
            <!-- Harita Görünümü -->
            <template v-if="gorunum === 'harita'">
              <IlanHarita :ilanlar="ilanStore.ilanlar" />
              <div v-if="ilanStore.ilanlar.length" class="mt-3">
                <p style="font-size:0.86rem; color:var(--gri-koyu); margin-bottom:12px;">
                  Haritada <strong>{{ ilanStore.ilanlar.length }}</strong> ilan gösteriliyor. Fiyata tıklayıp detaya gidebilirsiniz.
                </p>
              </div>
            </template>

            <!-- Liste Görünümü -->
            <template v-else>
              <div v-if="ilanStore.ilanlar.length" class="ilan-grid">
                <IlanKart
                  v-for="ilan in ilanStore.ilanlar"
                  :key="ilan.id"
                  :ilan="ilan"
                />
              </div>

              <div v-else class="bos-durum">
                <div class="bos-durum__ikon">🔍</div>
                <h3 class="bos-durum__baslik">Sonuç Bulunamadı</h3>
                <p class="bos-durum__metin">Arama kriterlerinizi değiştirmeyi deneyin.</p>
                <button class="btn btn--birincil" @click="filtreleriSifirla">
                  Filtreleri Temizle
                </button>
              </div>
            </template>

            <!-- Sayfalama -->
            <div v-if="gorunum === 'liste' && ilanStore.meta.son_sayfa > 1" class="sayfalama">
              <button
                class="sayfalama__btn"
                :disabled="ilanStore.meta.sayfa === 1"
                @click="ilanlarGetir(ilanStore.meta.sayfa - 1)"
              >‹</button>

              <template v-for="sayfa in sayfaNumaralari" :key="sayfa">
                <button
                  v-if="sayfa !== '...'"
                  :class="['sayfalama__btn', { aktif: sayfa === ilanStore.meta.sayfa }]"
                  @click="ilanlarGetir(sayfa)"
                >{{ sayfa }}</button>
                <span v-else style="padding:0 4px; color:var(--gri);">…</span>
              </template>

              <button
                class="sayfalama__btn"
                :disabled="ilanStore.meta.sayfa === ilanStore.meta.son_sayfa"
                @click="ilanlarGetir(ilanStore.meta.sayfa + 1)"
              >›</button>
            </div>
          </template>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useIlanStore } from '../store/index.js'
import IlanKart from '../components/IlanKart.vue'
import AramaFiltre from '../components/AramaFiltre.vue'
import IlanHarita from '../components/IlanHarita.vue'

const route      = useRoute()
const router     = useRouter()
const ilanStore  = useIlanStore()
const filtreAcik = ref(false)
const gorunum    = ref(route.query.gorunum === 'harita' ? 'harita' : 'liste')

function gorunumDegistir(yeni) {
  gorunum.value = yeni
  if (yeni === 'harita') {
    ilanStore.filtreler.per_page = 50
  } else {
    delete ilanStore.filtreler.per_page
  }
  ilanlarGetir(1)
}

function urldenFiltreUygula() {
  const q = route.query
  ilanStore.filtreleriSifirla()
  if (q.q)         ilanStore.filtreler.q         = String(q.q)
  if (q.tur)       ilanStore.filtreler.tur       = String(q.tur)
  if (q.mulk_tipi) ilanStore.filtreler.mulk_tipi = String(q.mulk_tipi)
  if (q.sehir)     ilanStore.filtreler.sehir     = String(q.sehir)
  if (q.ilce)      ilanStore.filtreler.ilce      = String(q.ilce)
  if (q.gorunum === 'harita') {
    gorunum.value = 'harita'
    ilanStore.filtreler.per_page = 50
  }
}

function filtreUygulandi() {
  filtreAcik.value = false
  if (gorunum.value === 'harita') {
    ilanStore.filtreler.per_page = 50
  }
  ilanlarGetir(1)
}

function ilanlarGetir(sayfa = 1) {
  ilanStore.ilanlariGetir(sayfa)
  if (gorunum.value === 'liste') {
    window.scrollTo({ top: 0, behavior: 'smooth' })
  }
}

function filtreleriSifirla() {
  ilanStore.filtreleriSifirla()
  router.replace({ path: '/ilanlar' })
  ilanlarGetir(1)
}

const sayfaNumaralari = computed(() => {
  const toplam  = ilanStore.meta.son_sayfa
  const mevcut  = ilanStore.meta.sayfa
  const sayilar = []

  if (toplam <= 7) {
    for (let i = 1; i <= toplam; i++) sayilar.push(i)
  } else {
    sayilar.push(1)
    if (mevcut > 3) sayilar.push('...')
    for (let i = Math.max(2, mevcut - 1); i <= Math.min(toplam - 1, mevcut + 1); i++) {
      sayilar.push(i)
    }
    if (mevcut < toplam - 2) sayilar.push('...')
    sayilar.push(toplam)
  }
  return sayilar
})

onMounted(() => {
  urldenFiltreUygula()
  ilanlarGetir(1)
})

watch(() => route.query, () => {
  urldenFiltreUygula()
  ilanlarGetir(1)
})
</script>

<style scoped>
.gorunum-secici {
  display: inline-flex;
  background: var(--gri-cok-acik);
  border: 1px solid var(--gri-acik);
  border-radius: 10px;
  padding: 3px;
  gap: 2px;
}

.gorunum-btn {
  border: none;
  background: transparent;
  padding: 7px 14px;
  border-radius: 7px;
  font-weight: 700;
  font-size: 0.85rem;
  color: var(--gri-koyu);
  cursor: pointer;
  transition: all 0.2s ease;
}

.gorunum-btn.aktif {
  background: var(--mavi);
  color: #ffffff;
}

.mobil-filtre-btn {
  display: none;
}

@media (max-width: 1024px) {
  .mobil-filtre-btn {
    display: inline-flex;
  }
  .filtre-wrapper {
    display: none;
  }
  .filtre-wrapper.acik {
    display: block;
  }
}
</style>
