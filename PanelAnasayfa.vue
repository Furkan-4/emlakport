<template>
  <PanelLayout baslik="Dashboard">
    <template #topbar-actions>
      <RouterLink to="/panel/ilan-ekle" class="btn btn--birincil btn--kucuk">
        + Yeni İlan
      </RouterLink>
    </template>

    <!-- Yükleniyor -->
    <div v-if="yukleniyor" class="yukleniyor">
      <div class="yukleniyor__spinner"></div>
      <p>Veriler yükleniyor...</p>
    </div>

    <template v-else>
      <!-- İstatistik Kartları -->
      <div class="istatistik-grid">
        <div class="istatistik-kart">
          <div class="istatistik-kart__ikon">📋</div>
          <div>
            <div class="istatistik-kart__sayi">{{ istatistikler.toplam_ilan || 0 }}</div>
            <div class="istatistik-kart__etiket">Toplam İlan</div>
          </div>
        </div>
        <div class="istatistik-kart istatistik-kart--yesil">
          <div class="istatistik-kart__ikon" style="background:#e8f5e9;">✅</div>
          <div>
            <div class="istatistik-kart__sayi">{{ istatistikler.aktif_ilan || 0 }}</div>
            <div class="istatistik-kart__etiket">Aktif Yayında</div>
          </div>
        </div>
        <div class="istatistik-kart istatistik-kart--turuncu">
          <div class="istatistik-kart__ikon" style="background:#fff3e0;">👁️</div>
          <div>
            <div class="istatistik-kart__sayi">{{ istatistikler.toplam_goruntulenme || 0 }}</div>
            <div class="istatistik-kart__etiket">Toplam Görüntülenme</div>
          </div>
        </div>
        <RouterLink to="/panel/talepler" class="istatistik-kart istatistik-kart--sari" style="text-decoration:none;">
          <div class="istatistik-kart__ikon" style="background:#fff8e1;">📩</div>
          <div>
            <div class="istatistik-kart__sayi">
              {{ istatistikler.yeni_talep || 0 }}
              <span style="font-size:0.8rem; font-weight:500; color:var(--gri-koyu);">
                / {{ istatistikler.toplam_talep || 0 }}
              </span>
            </div>
            <div class="istatistik-kart__etiket">Yeni Müşteri Talebi</div>
          </div>
        </RouterLink>
      </div>

      <!-- Hızlı Özet Barı -->
      <div class="detay-kutu mb-3" style="display:flex; flex-wrap:wrap; gap:20px; justify-content:space-between; align-items:center;">
        <div style="display:flex; flex-wrap:wrap; gap:24px;">
          <div>
            <span style="font-size:0.82rem; color:var(--gri-koyu); display:block;">Satılık / Kiralık</span>
            <strong>{{ istatistikler.satilik_ilan || 0 }} Satılık · {{ istatistikler.kiralik_ilan || 0 }} Kiralık</strong>
          </div>
          <div>
            <span style="font-size:0.82rem; color:var(--gri-koyu); display:block;">Öne Çıkan</span>
            <strong>⭐ {{ istatistikler.one_cikan_ilan || 0 }} İlan</strong>
          </div>
          <div>
            <span style="font-size:0.82rem; color:var(--gri-koyu); display:block;">Aktif Satılık Portföy Değeri</span>
            <strong style="color:var(--mavi);">{{ formatFiyat(istatistikler.portfoy_degeri || 0) }}</strong>
          </div>
        </div>
        <div style="display:flex; gap:10px;">
          <RouterLink to="/panel/ilanlar" class="btn btn--ikincil btn--kucuk">Tüm İlanları Yönet</RouterLink>
          <RouterLink to="/panel/talepler" class="btn btn--outline btn--kucuk">Talepleri Gör</RouterLink>
        </div>
      </div>

      <!-- Son İlanlar Tablosu -->
      <div class="tablo-kapsayici">
        <div class="tablo-baslik">
          <h3>Son İlanlarım</h3>
          <RouterLink to="/panel/ilan-ekle" class="btn btn--birincil btn--kucuk">
            + Yeni İlan Ekle
          </RouterLink>
        </div>

        <div v-if="!sonIlanlar.length" class="bos-durum" style="padding:40px;">
          <div class="bos-durum__ikon">📋</div>
          <h3 class="bos-durum__baslik">Henüz İlan Yok</h3>
          <p class="bos-durum__metin">İlk ilanınızı oluşturmak için aşağıdaki butona tıklayın.</p>
          <RouterLink to="/panel/ilan-ekle" class="btn btn--birincil">İlan Ekle</RouterLink>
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
                <th>İşlem</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="ilan in sonIlanlar" :key="ilan.id">
                <td style="color:var(--gri-koyu); font-size:0.82rem;">#{{ ilan.id }}</td>
                <td>
                  <div style="display:flex; align-items:center; gap:10px;">
                    <img
                      v-if="ilan.kapak_foto?.url"
                      :src="ilan.kapak_foto.url"
                      alt=""
                      style="width:44px; height:34px; object-fit:cover; border-radius:6px; flex-shrink:0;"
                    />
                    <RouterLink
                      :to="`/ilanlar/${ilan.id}`"
                      style="color:var(--mavi); font-weight:600;"
                      target="_blank"
                    >{{ truncate(ilan.baslik, 36) }}</RouterLink>
                  </div>
                </td>
                <td>
                  <span :class="['durum-etiketi', `durum-etiketi--${ilan.tur}`]">
                    {{ ilan.tur === 'satilik' ? 'Satılık' : 'Kiralık' }}
                  </span>
                </td>
                <td style="font-weight:700; color:var(--mavi); white-space:nowrap;">{{ formatFiyat(ilan.fiyat) }}</td>
                <td>{{ ilan.ilce ? `${ilan.ilce}, ` : '' }}{{ ilan.sehir }}</td>
                <td style="font-size:0.85rem; color:var(--gri-koyu);">👁️ {{ ilan.goruntulenme || 0 }}</td>
                <td>
                  <button
                    type="button"
                    @click="durumToggle(ilan)"
                    :class="['durum-etiketi', ilan.aktif ? 'durum-etiketi--aktif' : 'durum-etiketi--pasif']"
                    style="border:none; cursor:pointer;"
                    title="Aktif / Pasif durumunu değiştir"
                  >
                    {{ ilan.aktif ? 'Aktif' : 'Pasif' }}
                  </button>
                </td>
                <td>
                  <div style="display:flex; gap:6px;">
                    <button
                      type="button"
                      class="btn btn--kucuk btn--ikincil"
                      @click="oneCikanToggle(ilan)"
                      :title="ilan.one_cikan ? 'Öne çıkanlardan kaldır' : 'Öne çıkar'"
                    >{{ ilan.one_cikan ? '⭐' : '☆' }}</button>
                    <RouterLink
                      :to="`/panel/ilanlar/${ilan.id}/duzenle`"
                      class="btn btn--kucuk btn--ikincil"
                      title="Düzenle"
                    >✏️</RouterLink>
                    <button
                      type="button"
                      class="btn btn--kucuk btn--tehlike"
                      @click="ilanSil(ilan.id)"
                      title="Sil"
                    >🗑️</button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </template>
  </PanelLayout>
</template>

<script setup>
import { ref, onMounted, inject } from 'vue'
import { useIlanStore } from '../../store/index.js'
import api from '../../services/api.js'
import PanelLayout from '../../components/PanelLayout.vue'

const ilanStore = useIlanStore()
const toast = inject('toast')

const yukleniyor    = ref(true)
const istatistikler = ref({})
const sonIlanlar    = ref([])

async function verileriYukle() {
  yukleniyor.value = true
  try {
    const res = await api.get('/panel/istatistikler')
    istatistikler.value = res.data.data
    sonIlanlar.value    = res.data.data.son_ilanlar || []
  } catch (e) {
    toast?.('İstatistikler yüklenemedi.', 'hata')
  } finally {
    yukleniyor.value = false
  }
}

async function durumToggle(ilan) {
  try {
    const res = await ilanStore.durumDegistir(ilan.id)
    ilan.aktif = res.aktif
    toast?.(res.mesaj, 'basarili')
    verileriYukle()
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
  if (!confirm('Bu ilanı silmek istediğinizden emin misiniz?')) return
  try {
    await ilanStore.ilanSil(id)
    toast?.('İlan silindi.', 'basarili')
    verileriYukle()
  } catch (_) {
    toast?.('İlan silinirken hata oluştu.', 'hata')
  }
}

function formatFiyat(fiyat) {
  return new Intl.NumberFormat('tr-TR', {
    style: 'currency', currency: 'TRY',
    minimumFractionDigits: 0, maximumFractionDigits: 0,
  }).format(fiyat || 0)
}

function truncate(str, n) {
  return str && str.length > n ? str.slice(0, n) + '...' : str
}

onMounted(verileriYukle)
</script>
