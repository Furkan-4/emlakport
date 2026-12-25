<template>
  <div class="filtre-panel">
    <div class="filtre-panel__baslik">
      <span>🔍 Filtreler</span>
      <button type="button" class="btn btn--kucuk btn--ikincil" @click="sifirla">Temizle</button>
    </div>

    <!-- Arama -->
    <div class="filtre-panel__grup">
      <label>Arama</label>
      <input
        type="text"
        class="form-input"
        placeholder="Başlık, şehir, ilçe..."
        v-model="yerelFiltre.q"
        @input="aramaDebounce"
      />
    </div>

    <!-- Tür -->
    <div class="filtre-panel__grup">
      <label>İlan Türü</label>
      <select class="form-select" v-model="yerelFiltre.tur" @change="uygula">
        <option value="">Tümü</option>
        <option value="satilik">Satılık</option>
        <option value="kiralik">Kiralık</option>
      </select>
    </div>

    <!-- Mülk Tipi -->
    <div class="filtre-panel__grup">
      <label>Mülk Tipi</label>
      <select class="form-select" v-model="yerelFiltre.mulk_tipi" @change="uygula">
        <option value="">Tüm Tipler</option>
        <option value="daire">Daire</option>
        <option value="villa">Villa</option>
        <option value="arsa">Arsa</option>
        <option value="isyeri">İş Yeri</option>
        <option value="mustakil">Müstakil Ev</option>
        <option value="yazlik">Yazlık</option>
      </select>
    </div>

    <!-- Şehir -->
    <div class="filtre-panel__grup">
      <label>Şehir</label>
      <input
        type="text"
        class="form-input"
        placeholder="İstanbul, Ankara, İzmir..."
        v-model="yerelFiltre.sehir"
        @input="aramaDebounce"
      />
    </div>

    <!-- İlçe -->
    <div class="filtre-panel__grup">
      <label>İlçe</label>
      <input
        type="text"
        class="form-input"
        placeholder="İlçe adı..."
        v-model="yerelFiltre.ilce"
        @input="aramaDebounce"
      />
    </div>

    <!-- Fiyat Aralığı -->
    <div class="filtre-panel__grup">
      <label>Fiyat Aralığı (₺)</label>
      <div class="filtre-panel__aralik">
        <input
          type="number"
          class="form-input"
          placeholder="Min"
          v-model="yerelFiltre.fiyat_min"
          @change="uygula"
          min="0"
        />
        <input
          type="number"
          class="form-input"
          placeholder="Max"
          v-model="yerelFiltre.fiyat_max"
          @change="uygula"
          min="0"
        />
      </div>
    </div>

    <!-- m² Aralığı -->
    <div class="filtre-panel__grup">
      <label>Alan (m²)</label>
      <div class="filtre-panel__aralik">
        <input
          type="number"
          class="form-input"
          placeholder="Min"
          v-model="yerelFiltre.m2_min"
          @change="uygula"
          min="0"
        />
        <input
          type="number"
          class="form-input"
          placeholder="Max"
          v-model="yerelFiltre.m2_max"
          @change="uygula"
          min="0"
        />
      </div>
    </div>

    <!-- Oda Sayısı -->
    <div class="filtre-panel__grup">
      <label>Oda Sayısı</label>
      <select class="form-select" v-model="yerelFiltre.oda_sayisi" @change="uygula">
        <option value="">Tümü</option>
        <option value="1+0">1+0 (Stüdyo)</option>
        <option value="1+1">1+1</option>
        <option value="2+1">2+1</option>
        <option value="3+1">3+1</option>
        <option value="4+1">4+1</option>
        <option value="4+2">4+2</option>
        <option value="5+1">5+1</option>
        <option value="5+2">5+2</option>
      </select>
    </div>

    <!-- Sıralama -->
    <div class="filtre-panel__grup">
      <label>Sıralama</label>
      <select class="form-select" v-model="yerelFiltre.sirala" @change="uygula">
        <option value="created_at">En Yeni</option>
        <option value="fiyat_asc">Fiyat: Düşükten Yükseğe</option>
        <option value="fiyat_desc">Fiyat: Yüksekten Düşüğe</option>
      </select>
    </div>

    <button type="button" class="btn btn--birincil btn--blok" @click="uygula">
      Filtrele
    </button>
  </div>
</template>

<script setup>
import { reactive, watch } from 'vue'
import { useIlanStore } from '../store/index.js'

const ilanStore = useIlanStore()
const emit      = defineEmits(['filtrele'])

const yerelFiltre = reactive({
  q: '',
  tur: '',
  mulk_tipi: '',
  sehir: '',
  ilce: '',
  fiyat_min: '',
  fiyat_max: '',
  m2_min: '',
  m2_max: '',
  oda_sayisi: '',
  sirala: 'created_at',
})

// Store filtreleri URL üzerinden değiştiğinde yerel formu senkronize et
watch(
  () => ({ ...ilanStore.filtreler }),
  (yeni) => {
    yerelFiltre.q          = yeni.q || ''
    yerelFiltre.tur        = yeni.tur || ''
    yerelFiltre.mulk_tipi  = yeni.mulk_tipi || ''
    yerelFiltre.sehir      = yeni.sehir || ''
    yerelFiltre.ilce       = yeni.ilce || ''
    yerelFiltre.fiyat_min  = yeni.fiyat_min || ''
    yerelFiltre.fiyat_max  = yeni.fiyat_max || ''
    yerelFiltre.m2_min     = yeni.m2_min || ''
    yerelFiltre.m2_max     = yeni.m2_max || ''
    yerelFiltre.oda_sayisi = yeni.oda_sayisi || ''
    if (yeni.sirala === 'fiyat' && yeni.yon === 'asc') yerelFiltre.sirala = 'fiyat_asc'
    else if (yeni.sirala === 'fiyat' && yeni.yon === 'desc') yerelFiltre.sirala = 'fiyat_desc'
    else yerelFiltre.sirala = 'created_at'
  },
  { immediate: true, deep: true }
)

let debounceTimer = null

function aramaDebounce() {
  clearTimeout(debounceTimer)
  debounceTimer = setTimeout(uygula, 450)
}

function uygula() {
  let sirala = 'created_at'
  let yon    = 'desc'
  if (yerelFiltre.sirala === 'fiyat_asc')  { sirala = 'fiyat'; yon = 'asc' }
  if (yerelFiltre.sirala === 'fiyat_desc') { sirala = 'fiyat'; yon = 'desc' }

  Object.assign(ilanStore.filtreler, {
    ...yerelFiltre,
    sirala,
    yon,
  })
  emit('filtrele')
}

function sifirla() {
  Object.keys(yerelFiltre).forEach(k => {
    yerelFiltre[k] = k === 'sirala' ? 'created_at' : ''
  })
  ilanStore.filtreleriSifirla()
  emit('filtrele')
}
</script>
