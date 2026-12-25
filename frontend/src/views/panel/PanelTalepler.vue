<template>
  <PanelLayout baslik="Müşteri Talepleri (CRM)">
    <div v-if="yukleniyor" class="yukleniyor">
      <div class="yukleniyor__spinner"></div>
      <p>Talepler yükleniyor...</p>
    </div>

    <template v-else>
      <!-- Durum Filtreleri -->
      <div style="display:flex; gap:8px; flex-wrap:wrap; margin-bottom:20px;">
        <button
          v-for="s in durumFiltreleri"
          :key="s.deger"
          :class="['btn btn--kucuk', seciliDurum === s.deger ? 'btn--birincil' : 'btn--ikincil']"
          @click="seciliDurum = s.deger"
        >
          {{ s.etiket }} ({{ sayiHesapla(s.deger) }})
        </button>
      </div>

      <div class="tablo-kapsayici">
        <div class="tablo-baslik">
          <h3>Gelen Müşteri Talepleri</h3>
          <button class="btn btn--ikincil btn--kucuk" @click="yukle">🔄 Yenile</button>
        </div>

        <div v-if="!filtrelenmisTalepler.length" class="bos-durum" style="padding:40px;">
          <div class="bos-durum__ikon">📩</div>
          <h3 class="bos-durum__baslik">Talep Bulunmuyor</h3>
          <p class="bos-durum__metin">Ziyaretçiler ilan sayfalarından iletişim formu gönderdiğinde burada listelenir.</p>
        </div>

        <div v-else style="overflow-x:auto;">
          <table class="tablo">
            <thead>
              <tr>
                <th>Müşteri</th>
                <th>İletişim</th>
                <th>İlgili İlan</th>
                <th>Mesaj</th>
                <th>Tarih</th>
                <th>Durum</th>
                <th>İşlem</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="t in filtrelenmisTalepler" :key="t.id">
                <td style="font-weight:600;">{{ t.ad_soyad }}</td>
                <td>
                  <div style="font-size:0.88rem;">📞 {{ t.telefon }}</div>
                  <div v-if="t.email" style="font-size:0.8rem; color:var(--gri-koyu);">{{ t.email }}</div>
                </td>
                <td>
                  <RouterLink
                    v-if="t.ilan_id"
                    :to="`/ilanlar/${t.ilan_id}`"
                    target="_blank"
                    style="color:var(--mavi); font-weight:600; font-size:0.88rem;"
                  >
                    #{{ t.ilan_id }} {{ truncate(t.ilan_baslik || 'İlan', 28) }}
                  </RouterLink>
                  <span v-else style="color:var(--gri-koyu); font-size:0.85rem;">Genel Talep</span>
                </td>
                <td style="max-width:260px; font-size:0.88rem; color:var(--metin-acik);">
                  {{ t.mesaj }}
                </td>
                <td style="font-size:0.82rem; color:var(--gri-koyu); white-space:nowrap;">
                  {{ formatTarih(t.created_at) }}
                </td>
                <td>
                  <select
                    class="form-select"
                    style="padding:6px 10px; font-size:0.82rem; min-width:115px;"
                    :value="t.durum"
                    @change="durumGuncelle(t, $event.target.value)"
                  >
                    <option value="yeni">🆕 Yeni</option>
                    <option value="arandi">📞 Arandı</option>
                    <option value="olumlu">✅ Olumlu</option>
                    <option value="olumsuz">❌ Olumsuz</option>
                  </select>
                </td>
                <td>
                  <div style="display:flex; gap:6px;">
                    <a :href="`tel:${t.telefon}`" class="btn btn--kucuk btn--ikincil" title="Ara">📞</a>
                    <a
                      :href="whatsappUrl(t.telefon)"
                      target="_blank"
                      class="btn btn--kucuk btn--basarili"
                      style="background:#25D366;"
                      title="WhatsApp"
                    >💬</a>
                    <button class="btn btn--kucuk btn--tehlike" @click="talepSil(t.id)" title="Sil">🗑️</button>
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
import { ref, computed, onMounted, inject } from 'vue'
import api from '../../services/api.js'
import PanelLayout from '../../components/PanelLayout.vue'

const toast = inject('toast')
const yukleniyor = ref(true)
const talepler = ref([])
const seciliDurum = ref('')

const durumFiltreleri = [
  { deger: '', etiket: 'Tümü' },
  { deger: 'yeni', etiket: '🆕 Yeni' },
  { deger: 'arandi', etiket: '📞 Arandı' },
  { deger: 'olumlu', etiket: '✅ Olumlu' },
  { deger: 'olumsuz', etiket: '❌ Olumsuz' },
]

const filtrelenmisTalepler = computed(() => {
  if (!seciliDurum.value) return talepler.value
  return talepler.value.filter(t => t.durum === seciliDurum.value)
})

function sayiHesapla(durum) {
  if (!durum) return talepler.value.length
  return talepler.value.filter(t => t.durum === durum).length
}

async function yukle() {
  yukleniyor.value = true
  try {
    const res = await api.get('/panel/talepler')
    talepler.value = res.data.data || []
  } catch (_) {
    toast?.('Talepler yüklenemedi.', 'hata')
  } finally {
    yukleniyor.value = false
  }
}

async function durumGuncelle(talep, yeniDurum) {
  try {
    await api.patch(`/panel/talepler/${talep.id}`, { durum: yeniDurum })
    talep.durum = yeniDurum
    toast?.('Talep durumu güncellendi.', 'basarili')
  } catch (_) {
    toast?.('Durum güncellenemedi.', 'hata')
  }
}

async function talepSil(id) {
  if (!confirm('Bu müşteri talebini silmek istiyor musunuz?')) return
  try {
    await api.delete(`/panel/talepler/${id}`)
    talepler.value = talepler.value.filter(t => t.id !== id)
    toast?.('Talep silindi.', 'basarili')
  } catch (_) {
    toast?.('Talep silinemedi.', 'hata')
  }
}

function whatsappUrl(tel) {
  let digits = (tel || '').replace(/\D/g, '')
  if (digits.startsWith('0')) digits = '90' + digits.slice(1)
  else if (!digits.startsWith('90') && digits.length === 10) digits = '90' + digits
  return `https://wa.me/${digits}`
}

function formatTarih(tarih) {
  if (!tarih) return ''
  return new Date(tarih).toLocaleString('tr-TR', {
    day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit',
  })
}

function truncate(str, n) {
  return str && str.length > n ? str.slice(0, n) + '...' : str
}

onMounted(yukle)
</script>
