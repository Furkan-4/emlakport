<template>
  <PanelLayout baslik="İlanlarım">
    <template #topbar-actions>
      <RouterLink to="/panel/ilan-ekle" class="btn btn--birincil btn--kucuk">
        + Yeni İlan Ekle
      </RouterLink>
    </template>

    <!-- Filtre Barı -->
    <div class="detay-kutu mb-3">
      <div style="display:grid; grid-template-columns: 2fr 1fr 1fr auto; gap:12px; align-items:end;">
        <div class="form-grup" style="margin-bottom:0;">
          <label>İlan Ara</label>
          <input
            type="text"
            class="form-input"
            v-model="filtre.q"
            placeholder="Başlık, şehir, ilçe..."
            @keyup.enter="yukle(1)"
          />
        </div>
        <div class="form-grup" style="margin-bottom:0;">
          <label>Tür</label>
          <select class="form-select" v-model="filtre.tur" @change="yukle(1)">
            <option value="">Tümü</option>
            <option value="satilik">Satılık</option>
            <option value="kiralik">Kiralık</option>
          </select>
        </div>
        <div class="form-grup" style="margin-bottom:0;">
          <label>Durum</label>
          <select class="form-select" v-model="filtre.aktif" @change="yukle(1)">
            <option value="">Tümü</option>
            <option value="1">Aktif</option>
            <option value="0">Pasif</option>
          </select>
        </div>
        <button class="btn btn--birincil" @click="yukle(1)">Ara</button>
      </div>
    </div>

    <!-- Yükleniyor -->
    <div v-if="yukleniyor" class="yukleniyor">
      <div class="yukleniyor__spinner"></div>
      <p>İlanlar yükleniyor...</p>
    </div>

    <!-- Tablo -->
    <div v-else class="tablo-kapsayici">
      <div class="tablo-baslik">
        <h3>Tüm İlanlarım ({{ meta.toplam }})</h3>
        <button v-if="filtre.q || filtre.tur || filtre.aktif !== ''" class="btn btn--ikincil btn--kucuk" @click="temizle">
          Filtreyi Temizle
        </button>
      </div>

      <div v-if="!ilanlar.length" class="bos-durum" style="padding:40px;">
        <div class="bos-durum__ikon">🏠</div>
        <h3 class="bos-durum__baslik">İlan Bulunamadı</h3>
        <p class="bos-durum__metin">Filtrelerinize uygun ilan yok veya henüz ilan eklemediniz.</p>
        <RouterLink to="/panel/ilan-ekle" class="btn btn--birincil">+ Yeni İlan Ekle</RouterLink>
      </div>

      <div v-else style="overflow-x:auto;">
        <table class="tablo">
          <thead>
            <tr>
              <th>#</th>
              <th>İlan</th>
              <th>Tür</th>
              <th>Fiyat</th>
              <th>Konum</th>
              <th>Görüntülenme</th>
              <th>Durum</th>
              <th>Öne Çıkan</th>
              <th>İşlem</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="ilan in ilanlar" :key="ilan.id">
              <td style="color:var(--gri-koyu); font-size:0.82rem;">#{{ ilan.id }}</td>
              <td>
                <div style="display:flex; align-items:center; gap:10px;">
                  <img
                    v-if="ilan.kapak_foto?.url"
                    :src="ilan.kapak_foto.url"
                    alt=""
                    style="width:48px; height:36px; object-fit:cover; border-radius:6px; flex-shrink:0;"
                  />
                  <div>
                    <RouterLink :to="`/ilanlar/${ilan.id}`" target="_blank" style="color:var(--mavi); font-weight:600; display:block;">
                      {{ truncate(ilan.baslik, 40) }}
                    </RouterLink>
                    <span style="font-size:0.78rem; color:var(--gri-koyu);">
                      {{ formatTarih(ilan.created_at) }}
                    </span>
                  </div>
                </div>
              </td>
              <td>
                <span :class="['durum-etiketi', `durum-etiketi--${ilan.tur}`]">
                  {{ ilan.tur === 'satilik' ? 'Satılık' : 'Kiralık' }}
                </span>
              </td>
              <td style="font-weight:700; color:var(--mavi); white-space:nowrap;">{{ formatFiyat(ilan.fiyat) }}</td>
              <td>{{ ilan.ilce ? `${ilan.ilce}, ` : '' }}{{ ilan.sehir }}</td>
              <td>👁️ {{ ilan.goruntulenme || 0 }}</td>
              <td>
                <button
                  type="button"
                  @click="durumToggle(ilan)"
                  :class="['durum-etiketi', ilan.aktif ? 'durum-etiketi--aktif' : 'durum-etiketi--pasif']"
                  style="border:none; cursor:pointer;"
                >
                  {{ ilan.aktif ? 'Aktif' : 'Pasif' }}
                </button>
              </td>
              <td>
                <button
                  type="button"
                  class="btn btn--kucuk btn--ikincil"
                  @click="oneCikanToggle(ilan)"
                >
                  {{ ilan.one_cikan ? '⭐ Evet' : '☆ Hayır' }}
                </button>
              </td>
              <td>
                <div style="display:flex; gap:6px;">
                  <RouterLink :to="`/panel/ilanlar/${ilan.id}/duzenle`" class="btn btn--kucuk btn--ikincil" title="Düzenle">✏️</RouterLink>
                  <button class="btn btn--kucuk btn--tehlike" @click="ilanSil(ilan.id)" title="Sil">🗑️</button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Sayfalama -->
      <div v-if="meta.son_sayfa > 1" class="sayfalama" style="padding:16px;">
        <button class="sayfalama__btn" :disabled="meta.sayfa === 1" @click="yukle(meta.sayfa - 1)">‹</button>
        <button
          v-for="s in meta.son_sayfa"
          :key="s"
          :class="['sayfalama__btn', { aktif: s === meta.sayfa }]"
          @click="yukle(s)"
        >{{ s }}</button>
        <button class="sayfalama__btn" :disabled="meta.sayfa === meta.son_sayfa" @click="yukle(meta.sayfa + 1)">›</button>
      </div>
    </div>
  </PanelLayout>
</template>

<script setup>
import { ref, reactive, onMounted, inject } from 'vue'
import { useIlanStore } from '../../store/index.js'
import api from '../../services/api.js'
import PanelLayout from '../../components/PanelLayout.vue'

const ilanStore = useIlanStore()
const toast = inject('toast')

const yukleniyor = ref(true)
const ilanlar = ref([])
const meta = ref({ toplam: 0, sayfa: 1, son_sayfa: 1 })
const filtre = reactive({ q: '', tur: '', aktif: '' })

async function yukle(sayfa = 1) {
  yukleniyor.value = true
  try {
    const params = { page: sayfa, per_page: 15 }
    if (filtre.q) params.q = filtre.q
    if (filtre.tur) params.tur = filtre.tur
    if (filtre.aktif !== '') params.aktif = filtre.aktif
    const res = await api.get('/panel/ilanlar', { params })
    ilanlar.value = res.data.data || []
    meta.value = res.data.meta || { toplam: 0, sayfa: 1, son_sayfa: 1 }
  } catch (_) {
    toast?.('İlanlar yüklenemedi.', 'hata')
  } finally {
    yukleniyor.value = false
  }
}

function temizle() {
  filtre.q = ''
  filtre.tur = ''
  filtre.aktif = ''
  yukle(1)
}

async function durumToggle(ilan) {
  try {
    const res = await ilanStore.durumDegistir(ilan.id)
    ilan.aktif = res.aktif
    toast?.(res.mesaj, 'basarili')
  } catch (_) {
    toast?.('Durum değiştirilemedi.', 'hata')
  }
}

async function oneCikanToggle(ilan) {
  try {
    const res = await ilanStore.oneCikanDegistir(ilan.id)
    ilan.one_cikan = res.one_cikan
    toast?.(res.mesaj, 'basarili')
  } catch (_) {
    toast?.('İşlem başarısız.', 'hata')
  }
}

async function ilanSil(id) {
  if (!confirm('Bu ilanı kalıcı olarak silmek istediğinize emin misiniz?')) return
  try {
    await ilanStore.ilanSil(id)
    toast?.('İlan silindi.', 'basarili')
    yukle(meta.value.sayfa)
  } catch (_) {
    toast?.('Silme başarısız.', 'hata')
  }
}

function formatFiyat(fiyat) {
  return new Intl.NumberFormat('tr-TR', {
    style: 'currency', currency: 'TRY',
    minimumFractionDigits: 0, maximumFractionDigits: 0,
  }).format(fiyat || 0)
}

function formatTarih(tarih) {
  return tarih ? new Date(tarih).toLocaleDateString('tr-TR') : ''
}

function truncate(str, n) {
  return str && str.length > n ? str.slice(0, n) + '...' : str
}

onMounted(() => yukle(1))
</script>
