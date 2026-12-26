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
      <!-- Veritabanı Durum Uyarısı (Sadece Admin) -->
      <div
        v-if="istatistikler.is_admin && istatistikler.veritabani"
        :class="['db-durum-kutu', istatistikler.veritabani.kalici ? 'db-kalici' : 'db-gecici']"
      >
        <div>
          <strong>
            {{ istatistikler.veritabani.kalici
              ? '✅ Kalıcı Veritabanı Aktif'
              : '⚠️ Geçici Veritabanı (SQLite) Kullanılıyor' }}
          </strong>
          <div style="font-size:0.84rem; margin-top:2px;">
            <template v-if="istatistikler.veritabani.kalici">
              Bağlantı: <strong>{{ istatistikler.veritabani.driver.toUpperCase() }}</strong> — Site güncellense bile eklenen ilanlar, üyeler ve fotoğraflar silinmez.
            </template>
            <template v-else>
              Site her güncellendiğinde / yeniden başlatıldığında yeni ilanlar ve üyeler sıfırlanabilir.
              Kalıcı olması için Render → Environment kısmına ücretsiz bir <strong>Supabase <code>DATABASE_URL</code></strong> ekleyin.
            </template>
          </div>
          <div v-if="istatistikler.veritabani.uyari" style="font-size:0.8rem; margin-top:4px; opacity:0.9;">
            Not: {{ istatistikler.veritabani.uyari }}
          </div>
        </div>
        <RouterLink to="/panel/admin" class="btn btn--ikincil btn--kucuk" style="white-space:nowrap;">
          👑 Admin Yönetimi
        </RouterLink>
      </div>

      <!-- İstatistik Kartları (SADECE GERÇEK / ÖRNEK HARİÇ VERİLER) -->
      <div class="istatistik-grid">
        <div class="istatistik-kart">
          <div class="istatistik-kart__ikon">🏠</div>
          <div>
            <div class="istatistik-kart__sayi">{{ gosterilen.ilan }}</div>
            <div class="istatistik-kart__etiket">
              {{ istatistikler.is_admin ? 'Gerçek İlan (Örnek Hariç)' : 'Benim İlanlarım' }}
            </div>
          </div>
        </div>

        <RouterLink
          v-if="istatistikler.is_admin"
          to="/panel/admin"
          class="istatistik-kart istatistik-kart--yesil"
          style="text-decoration:none;"
        >
          <div class="istatistik-kart__ikon" style="background:#e8f5e9;">👥</div>
          <div>
            <div class="istatistik-kart__sayi">{{ istatistikler.sistem?.aktif_musteri_sayisi ?? 0 }}</div>
            <div class="istatistik-kart__etiket">Aktif Müşteri / Üye</div>
          </div>
        </RouterLink>
        <div v-else class="istatistik-kart istatistik-kart--yesil">
          <div class="istatistik-kart__ikon" style="background:#e8f5e9;">✅</div>
          <div>
            <div class="istatistik-kart__sayi">{{ istatistikler.aktif_ilan || 0 }}</div>
            <div class="istatistik-kart__etiket">Aktif Yayında</div>
          </div>
        </div>

        <div class="istatistik-kart istatistik-kart--turuncu">
          <div class="istatistik-kart__ikon" style="background:#fff3e0;">👁️</div>
          <div>
            <div class="istatistik-kart__sayi">{{ gosterilen.goruntulenme }}</div>
            <div class="istatistik-kart__etiket">Gerçek Görüntülenme</div>
          </div>
        </div>

        <RouterLink to="/panel/talepler" class="istatistik-kart istatistik-kart--sari" style="text-decoration:none;">
          <div class="istatistik-kart__ikon" style="background:#fff8e1;">📩</div>
          <div>
            <div class="istatistik-kart__sayi">
              {{ gosterilen.yeni_talep }}
              <span style="font-size:0.8rem; font-weight:500; color:var(--gri-koyu);">
                / {{ gosterilen.toplam_talep }}
              </span>
            </div>
            <div class="istatistik-kart__etiket">Gerçek Müşteri Talebi</div>
          </div>
        </RouterLink>
      </div>

      <!-- Özet Barı -->
      <div class="detay-kutu mb-3" style="display:flex; flex-wrap:wrap; gap:20px; justify-content:space-between; align-items:center;">
        <div style="display:flex; flex-wrap:wrap; gap:24px;">
          <div>
            <span style="font-size:0.8rem; color:var(--gri-koyu); display:block;">Gerçek Satılık / Kiralık</span>
            <strong>{{ gosterilen.satilik }} Satılık · {{ gosterilen.kiralik }} Kiralık</strong>
          </div>
          <div>
            <span style="font-size:0.8rem; color:var(--gri-koyu); display:block;">Öne Çıkan (Gerçek)</span>
            <strong>⭐ {{ gosterilen.one_cikan }} İlan</strong>
          </div>
          <div>
            <span style="font-size:0.8rem; color:var(--gri-koyu); display:block;">Aktif Satılık Portföy Değeri</span>
            <strong style="color:var(--mavi);">{{ formatFiyat(gosterilen.portfoy_degeri) }}</strong>
          </div>
          <div v-if="gosterilen.demo_sayisi > 0">
            <span style="font-size:0.8rem; color:var(--gri-koyu); display:block;">Örnek (Göstermelik) İlan</span>
            <span style="font-size:0.9rem; font-weight:700; color:#b45309;">{{ gosterilen.demo_sayisi }} adet (istatistik dışı)</span>
          </div>
        </div>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
          <RouterLink to="/panel/ilanlar" class="btn btn--ikincil btn--kucuk">İlanlarımı Yönet</RouterLink>
          <RouterLink v-if="istatistikler.is_admin" to="/panel/admin" class="btn btn--outline btn--kucuk">Tüm Üyeler & İlanlar</RouterLink>
        </div>
      </div>

      <!-- Aktif Müşteriler / Üyeler (Sadece Admin) -->
      <div v-if="istatistikler.is_admin" class="tablo-kapsayici mb-3">
        <div class="tablo-baslik">
          <h3>👥 Aktif Müşteriler / Kayıtlı Üyeler ({{ istatistikler.sistem?.aktif_musteri_sayisi ?? 0 }})</h3>
          <RouterLink to="/panel/admin" class="btn btn--ikincil btn--kucuk">Tümünü Yönet →</RouterLink>
        </div>

        <div v-if="!istatistikler.sistem?.aktif_musteriler?.length" class="bos-durum" style="padding:28px;">
          <p class="bos-durum__metin" style="margin-bottom:0;">Henüz aktif kayıtlı müşteri bulunmuyor.</p>
        </div>

        <div v-else style="overflow-x:auto;">
          <table class="tablo">
            <thead>
              <tr>
                <th>Ad Soyad</th>
                <th>E-posta</th>
                <th>Telefon</th>
                <th>Yetki</th>
                <th>Gerçek İlan</th>
                <th>Kayıt Tarihi</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="m in istatistikler.sistem.aktif_musteriler" :key="m.id">
                <td style="font-weight:700;">{{ m.ad }} {{ m.soyad }}</td>
                <td style="font-size:0.86rem;">{{ m.email }}</td>
                <td style="font-size:0.86rem;">{{ m.telefon || '-' }}</td>
                <td>
                  <span :class="['durum-etiketi', m.rol === 'admin' ? 'durum-etiketi--satilik' : 'durum-etiketi--aktif']">
                    {{ m.rol === 'admin' ? 'Admin' : 'Üye / Danışman' }}
                  </span>
                </td>
                <td style="font-weight:700; text-align:center;">{{ m.ilan_sayisi }}</td>
                <td style="font-size:0.82rem; color:var(--gri-koyu);">{{ formatTarih(m.created_at) }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Gerçek Son İlanlar Tablosu (Örnekler Hariç) -->
      <div class="tablo-kapsayici">
        <div class="tablo-baslik">
          <h3>
            {{ istatistikler.is_admin ? '📋 Son Eklenen Gerçek İlanlar (Örnekler Hariç)' : '📋 Son İlanlarım' }}
          </h3>
          <RouterLink to="/panel/ilan-ekle" class="btn btn--birincil btn--kucuk">
            + Yeni İlan Ekle
          </RouterLink>
        </div>

        <div v-if="!sonIlanlar.length" class="bos-durum" style="padding:36px;">
          <div class="bos-durum__ikon">📋</div>
          <h3 class="bos-durum__baslik">Henüz Gerçek İlan Eklenmedi</h3>
          <p class="bos-durum__metin">
            Örnek (göstermelik) ilanlar istatistiklere dahil edilmez. İlk gerçek ilanınızı eklediğinizde burada listelenecektir.
          </p>
          <RouterLink to="/panel/ilan-ekle" class="btn btn--birincil">+ İlk İlanı Ekle</RouterLink>
        </div>

        <div v-else style="overflow-x:auto;">
          <table class="tablo">
            <thead>
              <tr>
                <th>#</th>
                <th>İlan</th>
                <th v-if="istatistikler.is_admin">Ekleyen</th>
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
                    >{{ truncate(ilan.baslik, 34) }}</RouterLink>
                  </div>
                </td>
                <td v-if="istatistikler.is_admin" style="font-size:0.85rem;">
                  {{ ilan.emlakci ? `${ilan.emlakci.ad} ${ilan.emlakci.soyad}` : '-' }}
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
                  >
                    {{ ilan.aktif ? 'Aktif' : 'Pasif' }}
                  </button>
                </td>
                <td>
                  <div class="islem-butonlari">
                    <button
                      type="button"
                      class="btn btn--kucuk"
                      :class="ilan.one_cikan ? 'btn--turuncu' : 'btn--ikincil'"
                      @click="oneCikanToggle(ilan)"
                      :title="ilan.one_cikan ? 'Öne çıkanlardan kaldır' : 'Öne çıkar'"
                    >{{ ilan.one_cikan ? '★ Öne' : '☆ Öne' }}</button>
                    <RouterLink :to="`/panel/ilanlar/${ilan.id}/duzenle`" class="btn btn--kucuk btn--ikincil">✏️ Düzenle</RouterLink>
                    <button type="button" class="btn btn--kucuk btn--tehlike" @click="ilanSil(ilan.id)">🗑️ Sil</button>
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
import { useIlanStore } from '../../store/index.js'
import api from '../../services/api.js'
import PanelLayout from '../../components/PanelLayout.vue'

const ilanStore = useIlanStore()
const toast = inject('toast', null)

const yukleniyor    = ref(true)
const istatistikler = ref({})
const sonIlanlar    = ref([])

const gosterilen = computed(() => {
  const s = istatistikler.value
  if (s.is_admin && s.sistem) {
    return {
      ilan: s.sistem.gercek_ilan || 0,
      satilik: s.sistem.gercek_satilik || 0,
      kiralik: s.sistem.gercek_kiralik || 0,
      one_cikan: s.sistem.gercek_one_cikan || 0,
      goruntulenme: s.sistem.gercek_goruntulenme || 0,
      portfoy_degeri: s.sistem.gercek_portfoy_degeri || 0,
      demo_sayisi: s.sistem.demo_ilan_sayisi || 0,
      yeni_talep: s.sistem.gercek_yeni_talep || 0,
      toplam_talep: s.sistem.gercek_toplam_talep || 0,
    }
  }
  return {
    ilan: s.toplam_ilan || 0,
    satilik: s.satilik_ilan || 0,
    kiralik: s.kiralik_ilan || 0,
    one_cikan: s.one_cikan_ilan || 0,
    goruntulenme: s.toplam_goruntulenme || 0,
    portfoy_degeri: s.portfoy_degeri || 0,
    demo_sayisi: s.demo_ilan_sayisi || 0,
    yeni_talep: s.yeni_talep || 0,
    toplam_talep: s.toplam_talep || 0,
  }
})

async function verileriYukle() {
  yukleniyor.value = true
  try {
    const res = await api.get('/panel/istatistikler')
    istatistikler.value = res.data.data || {}
    sonIlanlar.value    = res.data.data?.son_ilanlar || []
  } catch (_) {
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
    verileriYukle()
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

function formatTarih(tarih) {
  return tarih ? new Date(tarih).toLocaleDateString('tr-TR') : '-'
}

function truncate(str, n) {
  return str && str.length > n ? str.slice(0, n) + '...' : str
}

onMounted(verileriYukle)
</script>

<style scoped>
.db-durum-kutu {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 16px;
  flex-wrap: wrap;
  padding: 14px 18px;
  border-radius: 12px;
  margin-bottom: 20px;
  font-size: 0.9rem;
}

.db-kalici {
  background: #e8f5e9;
  border: 1px solid #a5d6a7;
  color: #1b5e20;
}

.db-gecici {
  background: #fff8e1;
  border: 1px solid #ffe082;
  color: #7c4a03;
}
</style>
