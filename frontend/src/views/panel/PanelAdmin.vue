<template>
  <PanelLayout baslik="👑 Admin Yönetimi">
    <template #topbar-actions>
      <button
        v-if="(ozet.demo_ilan || 0) > 0"
        class="btn btn--tehlike btn--kucuk"
        @click="demoTemizle"
      >🧹 Örnek Verileri Temizle ({{ ozet.demo_ilan }})</button>
      <button class="btn btn--ikincil btn--kucuk" @click="tumunuYukle">🔄 Yenile</button>
    </template>

    <!-- Veritabanı Durumu -->
    <div
      v-if="ozet.veritabani"
      :class="['db-durum-kutu', ozet.veritabani.kalici ? 'db-kalici' : 'db-gecici']"
    >
      <strong>
        {{ ozet.veritabani.kalici
          ? `✅ Kalıcı Veritabanı (${ozet.veritabani.driver.toUpperCase()}) — Güncellemede veriler silinmez.`
          : '⚠️ Geçici Veritabanı (SQLite) — Site her güncellendiğinde yeni ilanlar ve üyeler sıfırlanabilir. Supabase DATABASE_URL bağlayın.' }}
      </strong>
    </div>

    <!-- Sistem Geneli İstatistik Kartları -->
    <div class="istatistik-grid mb-3">
      <div class="istatistik-kart">
        <div class="istatistik-kart__ikon">👥</div>
        <div>
          <div class="istatistik-kart__sayi">
            {{ ozet.aktif_uye || 0 }}
            <span style="font-size:0.8rem; font-weight:500; color:var(--gri-koyu);">/ {{ ozet.toplam_uye || 0 }}</span>
          </div>
          <div class="istatistik-kart__etiket">Aktif / Toplam Üye</div>
        </div>
      </div>

      <div class="istatistik-kart istatistik-kart--yesil">
        <div class="istatistik-kart__ikon" style="background:#e8f5e9;">🏠</div>
        <div>
          <div class="istatistik-kart__sayi">
            {{ ozet.aktif_ilan || 0 }}
            <span style="font-size:0.8rem; font-weight:500; color:var(--gri-koyu);">/ {{ ozet.toplam_ilan || 0 }}</span>
          </div>
          <div class="istatistik-kart__etiket">Aktif / Toplam İlan</div>
        </div>
      </div>

      <div class="istatistik-kart istatistik-kart--turuncu">
        <div class="istatistik-kart__ikon" style="background:#fff3e0;">👁️</div>
        <div>
          <div class="istatistik-kart__sayi">{{ ozet.toplam_goruntulenme || 0 }}</div>
          <div class="istatistik-kart__etiket">Toplam Görüntülenme</div>
        </div>
      </div>

      <div class="istatistik-kart istatistik-kart--sari">
        <div class="istatistik-kart__ikon" style="background:#fff8e1;">📩</div>
        <div>
          <div class="istatistik-kart__sayi">
            {{ ozet.yeni_talep || 0 }}
            <span style="font-size:0.8rem; font-weight:500; color:var(--gri-koyu);">/ {{ ozet.toplam_talep || 0 }}</span>
          </div>
          <div class="istatistik-kart__etiket">Yeni / Toplam Talep</div>
        </div>
      </div>
    </div>

    <!-- Sekmeler -->
    <div class="admin-sekmeler">
      <button
        type="button"
        :class="['admin-sekme', { aktif: sekme === 'ilanlar' }]"
        @click="sekme = 'ilanlar'"
      >
        📋 Gerçek İlanlar ({{ ozet.gercek_ilan || 0 }})
      </button>
      <button
        type="button"
        :class="['admin-sekme', { aktif: sekme === 'uyeler' }]"
        @click="sekme = 'uyeler'"
      >
        👥 Üyeler / Müşteriler ({{ ozet.aktif_uye || 0 }} aktif)
      </button>
    </div>

    <!-- ─── TÜM İLANLAR SEKMESİ ──────────────────────────────────────── -->
    <div v-if="sekme === 'ilanlar'">
      <div class="detay-kutu mb-3">
        <div class="admin-filtre-satir">
          <div class="form-grup" style="margin-bottom:0;">
            <label>İlan veya Üye Ara</label>
            <input
              type="text"
              class="form-input"
              v-model="ilanFiltre.q"
              placeholder="Başlık, şehir, ilçe veya danışman adı..."
              @keyup.enter="ilanlariYukle(1)"
            />
          </div>
          <div class="form-grup" style="margin-bottom:0;">
            <label>Tür</label>
            <select class="form-select" v-model="ilanFiltre.tur" @change="ilanlariYukle(1)">
              <option value="">Tümü</option>
              <option value="satilik">Satılık</option>
              <option value="kiralik">Kiralık</option>
            </select>
          </div>
          <div class="form-grup" style="margin-bottom:0;">
            <label>Kaynak</label>
            <select class="form-select" v-model="ilanFiltre.tip" @change="ilanlariYukle(1)">
              <option value="gercek">Sadece Gerçek İlanlar</option>
              <option value="tumu">Tümü (Örnek Dahil)</option>
              <option value="demo">Sadece Örnek (Demo)</option>
            </select>
          </div>
          <div class="form-grup" style="margin-bottom:0;">
            <label>Durum</label>
            <select class="form-select" v-model="ilanFiltre.aktif" @change="ilanlariYukle(1)">
              <option value="">Tümü</option>
              <option value="1">Aktif</option>
              <option value="0">Pasif</option>
            </select>
          </div>
          <button class="btn btn--birincil" @click="ilanlariYukle(1)">Ara</button>
        </div>
      </div>

      <div v-if="ilanYukleniyor" class="yukleniyor">
        <div class="yukleniyor__spinner"></div>
        <p>Tüm ilanlar yükleniyor...</p>
      </div>

      <div v-else class="tablo-kapsayici">
        <div class="tablo-baslik">
          <h3>Sistemdeki Tüm İlanlar ({{ ilanMeta.toplam }})</h3>
        </div>

        <div v-if="!ilanlar.length" class="bos-durum" style="padding:40px;">
          <div class="bos-durum__ikon">📋</div>
          <h3 class="bos-durum__baslik">İlan Bulunamadı</h3>
        </div>

        <div v-else style="overflow-x:auto;">
          <table class="tablo">
            <thead>
              <tr>
                <th>#</th>
                <th>İlan</th>
                <th>Sahibi</th>
                <th>Tür</th>
                <th>Fiyat</th>
                <th>Durum</th>
                <th>Öne Çıkan</th>
                <th>İşlem</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="ilan in ilanlar" :key="ilan.id">
                <td style="font-size:0.82rem; color:var(--gri-koyu);">#{{ ilan.id }}</td>
                <td>
                  <div style="display:flex; align-items:center; gap:10px;">
                    <img
                      v-if="ilan.kapak_foto?.url"
                      :src="ilan.kapak_foto.url"
                      alt=""
                      style="width:46px; height:34px; object-fit:cover; border-radius:6px; flex-shrink:0;"
                    />
                    <div>
                      <RouterLink :to="`/ilanlar/${ilan.id}`" target="_blank" style="color:var(--mavi); font-weight:600; display:block;">
                        {{ truncate(ilan.baslik, 34) }}
                        <span v-if="ilan.is_demo" style="font-size:0.7rem; background:#fff3e0; color:#b45309; padding:2px 6px; border-radius:4px; margin-left:4px;">Örnek</span>
                        <span v-else style="font-size:0.7rem; background:#e8f5e9; color:#1b5e20; padding:2px 6px; border-radius:4px; margin-left:4px;">Gerçek</span>
                      </RouterLink>
                      <span style="font-size:0.78rem; color:var(--gri-koyu);">
                        {{ ilan.ilce ? `${ilan.ilce}, ` : '' }}{{ ilan.sehir }} · 👁️ {{ ilan.goruntulenme || 0 }}
                      </span>
                    </div>
                  </div>
                </td>
                <td style="font-size:0.86rem;">
                  {{ ilan.emlakci ? `${ilan.emlakci.ad} ${ilan.emlakci.soyad}` : '-' }}
                </td>
                <td>
                  <span :class="['durum-etiketi', `durum-etiketi--${ilan.tur}`]">
                    {{ ilan.tur === 'satilik' ? 'Satılık' : 'Kiralık' }}
                  </span>
                </td>
                <td style="font-weight:700; color:var(--mavi); white-space:nowrap;">{{ formatFiyat(ilan.fiyat) }}</td>
                <td>
                  <button
                    type="button"
                    @click="ilanDurumToggle(ilan)"
                    :class="['durum-etiketi', ilan.aktif ? 'durum-etiketi--aktif' : 'durum-etiketi--pasif']"
                    style="border:none; cursor:pointer;"
                  >
                    {{ ilan.aktif ? 'Aktif' : 'Pasif' }}
                  </button>
                </td>
                <td>
                  <button type="button" class="btn btn--kucuk btn--ikincil" @click="ilanOneCikanToggle(ilan)">
                    {{ ilan.one_cikan ? '⭐ Evet' : '☆ Hayır' }}
                  </button>
                </td>
                <td>
                  <div class="islem-butonlari">
                    <RouterLink :to="`/panel/ilanlar/${ilan.id}/duzenle`" class="btn btn--kucuk btn--ikincil">✏️ Düzenle</RouterLink>
                    <button type="button" class="btn btn--kucuk btn--tehlike" @click="ilanSil(ilan.id)">🗑️ Sil</button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div v-if="ilanMeta.son_sayfa > 1" class="sayfalama" style="padding:16px;">
          <button class="sayfalama__btn" :disabled="ilanMeta.sayfa === 1" @click="ilanlariYukle(ilanMeta.sayfa - 1)">‹</button>
          <button
            v-for="s in ilanMeta.son_sayfa"
            :key="s"
            :class="['sayfalama__btn', { aktif: s === ilanMeta.sayfa }]"
            @click="ilanlariYukle(s)"
          >{{ s }}</button>
          <button class="sayfalama__btn" :disabled="ilanMeta.sayfa === ilanMeta.son_sayfa" @click="ilanlariYukle(ilanMeta.sayfa + 1)">›</button>
        </div>
      </div>
    </div>

    <!-- ─── TÜM ÜYELER SEKMESİ ───────────────────────────────────────── -->
    <div v-else>
      <div v-if="uyeYukleniyor" class="yukleniyor">
        <div class="yukleniyor__spinner"></div>
        <p>Üyeler yükleniyor...</p>
      </div>

      <div v-else class="tablo-kapsayici">
        <div class="tablo-baslik">
          <h3>Kayıtlı Tüm Üyeler ({{ filtrelenmisUyeler.length }})</h3>
          <input
            type="text"
            class="form-input"
            v-model="uyeAra"
            placeholder="Üye adı veya e-posta ara..."
            style="max-width:260px; padding:7px 12px;"
          />
        </div>

        <div style="overflow-x:auto;">
          <table class="tablo">
            <thead>
              <tr>
                <th>#</th>
                <th>Ad Soyad</th>
                <th>E-posta / Telefon</th>
                <th>İlan Sayısı</th>
                <th>Yetki</th>
                <th>Durum</th>
                <th>Kayıt Tarihi</th>
                <th>İşlem</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="u in filtrelenmisUyeler" :key="u.id">
                <td style="font-size:0.82rem; color:var(--gri-koyu);">#{{ u.id }}</td>
                <td>
                  <div style="font-weight:700;">
                    <button
                      type="button"
                      @click="uyeIlanlariniAc(u)"
                      style="background:none; border:none; padding:0; color:var(--mavi); font-weight:700; cursor:pointer; text-align:left;"
                    >{{ u.ad }} {{ u.soyad }}</button>
                    <span v-if="u.id === authStore.emlakci?.id" style="font-size:0.75rem; color:var(--gri-koyu);"> (Siz)</span>
                    <span v-if="u.is_demo" style="font-size:0.7rem; background:#fff3e0; color:#b45309; padding:2px 6px; border-radius:4px; margin-left:4px;">Örnek</span>
                  </div>
                  <div style="font-size:0.78rem; color:var(--gri-koyu);">{{ u.unvan }}</div>
                </td>
                <td>
                  <div style="font-size:0.86rem;">{{ u.email }}</div>
                  <div style="font-size:0.78rem; color:var(--gri-koyu);">{{ u.telefon || '-' }}</div>
                </td>
                <td style="font-weight:700; text-align:center;">
                  <button
                    type="button"
                    class="btn btn--kucuk btn--birincil"
                    @click="uyeIlanlariniAc(u)"
                  >📋 {{ u.ilan_sayisi }} İlan</button>
                </td>
                <td>
                  <select
                    class="form-select"
                    style="padding:5px 8px; font-size:0.82rem; min-width:110px;"
                    :value="u.rol"
                    :disabled="u.id === authStore.emlakci?.id"
                    @change="rolDegistir(u, $event.target.value)"
                  >
                    <option value="danisman">Danışman</option>
                    <option value="admin">Admin</option>
                  </select>
                </td>
                <td>
                  <button
                    type="button"
                    :disabled="u.id === authStore.emlakci?.id"
                    @click="uyeDurumToggle(u)"
                    :class="['durum-etiketi', u.aktif ? 'durum-etiketi--aktif' : 'durum-etiketi--pasif']"
                    style="border:none;"
                    :style="{ cursor: u.id === authStore.emlakci?.id ? 'not-allowed' : 'pointer' }"
                  >
                    {{ u.aktif ? 'Aktif' : 'Pasif' }}
                  </button>
                </td>
                <td style="font-size:0.82rem; color:var(--gri-koyu); white-space:nowrap;">
                  {{ formatTarih(u.created_at) }}
                </td>
                <td>
                  <button
                    type="button"
                    class="btn btn--kucuk btn--tehlike"
                    :disabled="u.id === authStore.emlakci?.id"
                    @click="uyeSil(u)"
                    title="Üyeyi ve ilanlarını sil"
                  >🗑️ Sil</button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Üyenin Eklediği İlanlar Modalı -->
    <div v-if="seciliUye" class="uye-modal-arkaplan" @click.self="seciliUye = null">
      <div class="uye-modal">
        <div class="uye-modal__baslik">
          <div>
            <h3 style="margin:0; color:var(--metin);">👤 {{ seciliUye.ad }} {{ seciliUye.soyad }} — Eklediği İlanlar</h3>
            <p style="font-size:0.84rem; color:var(--gri-koyu); margin-top:2px;">
              {{ seciliUye.email }} <span v-if="seciliUye.telefon">· {{ seciliUye.telefon }}</span>
            </p>
          </div>
          <button type="button" class="btn btn--ikincil btn--kucuk" @click="seciliUye = null">✕ Kapat</button>
        </div>

        <div v-if="seciliUyeYukleniyor" class="yukleniyor" style="padding:36px;">
          <div class="yukleniyor__spinner"></div>
          <p>Üyenin ilanları yükleniyor...</p>
        </div>

        <div v-else-if="!seciliUyeIlanlari.length" class="bos-durum" style="padding:36px;">
          <div class="bos-durum__ikon">📭</div>
          <h3 class="bos-durum__baslik">Henüz İlan Eklememiş</h3>
          <p class="bos-durum__metin" style="margin-bottom:0;">Bu üye henüz siteye herhangi bir ilan yüklememiş.</p>
        </div>

        <div v-else class="uye-modal__icerik">
          <table class="tablo">
            <thead>
              <tr>
                <th>#</th>
                <th>İlan</th>
                <th>Tür</th>
                <th>Fiyat</th>
                <th>Görüntülenme</th>
                <th>Durum</th>
                <th>İşlem</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="ilan in seciliUyeIlanlari" :key="ilan.id">
                <td style="font-size:0.82rem; color:var(--gri-koyu);">#{{ ilan.id }}</td>
                <td>
                  <div style="display:flex; align-items:center; gap:10px;">
                    <img
                      v-if="ilan.kapak_foto?.url"
                      :src="ilan.kapak_foto.url"
                      alt=""
                      style="width:46px; height:34px; object-fit:cover; border-radius:6px; flex-shrink:0;"
                    />
                    <div>
                      <RouterLink :to="`/ilanlar/${ilan.id}`" target="_blank" style="color:var(--mavi); font-weight:600; display:block;">
                        {{ truncate(ilan.baslik, 36) }}
                        <span v-if="ilan.is_demo" style="font-size:0.7rem; background:#fff3e0; color:#b45309; padding:2px 6px; border-radius:4px; margin-left:4px;">Örnek</span>
                      </RouterLink>
                      <span style="font-size:0.78rem; color:var(--gri-koyu);">{{ ilan.ilce ? `${ilan.ilce}, ` : '' }}{{ ilan.sehir }}</span>
                    </div>
                  </div>
                </td>
                <td>
                  <span :class="['durum-etiketi', `durum-etiketi--${ilan.tur}`]">
                    {{ ilan.tur === 'satilik' ? 'Satılık' : 'Kiralık' }}
                  </span>
                </td>
                <td style="font-weight:700; color:var(--mavi); white-space:nowrap;">{{ formatFiyat(ilan.fiyat) }}</td>
                <td>👁️ {{ ilan.goruntulenme || 0 }}</td>
                <td>
                  <button
                    type="button"
                    @click="modalIlanDurumToggle(ilan)"
                    :class="['durum-etiketi', ilan.aktif ? 'durum-etiketi--aktif' : 'durum-etiketi--pasif']"
                    style="border:none; cursor:pointer;"
                  >{{ ilan.aktif ? 'Aktif' : 'Pasif' }}</button>
                </td>
                <td>
                  <div class="islem-butonlari">
                    <RouterLink :to="`/panel/ilanlar/${ilan.id}/duzenle`" class="btn btn--kucuk btn--ikincil">✏️ Düzenle</RouterLink>
                    <button type="button" class="btn btn--kucuk btn--tehlike" @click="modalIlanSil(ilan.id)">🗑️ Sil</button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </PanelLayout>
</template>

<script setup>
import { ref, reactive, computed, onMounted, inject } from 'vue'
import { useAuthStore, useIlanStore } from '../../store/index.js'
import api from '../../services/api.js'
import PanelLayout from '../../components/PanelLayout.vue'

const authStore = useAuthStore()
const ilanStore = useIlanStore()
const toast = inject('toast', null)

const sekme = ref('ilanlar')
const ozet = ref({})

const ilanYukleniyor = ref(true)
const ilanlar = ref([])
const ilanMeta = ref({ toplam: 0, sayfa: 1, son_sayfa: 1 })
const ilanFiltre = reactive({ q: '', tur: '', aktif: '', tip: 'gercek' })

const uyeYukleniyor = ref(true)
const uyeler = ref([])
const uyeAra = ref('')

const seciliUye = ref(null)
const seciliUyeYukleniyor = ref(false)
const seciliUyeIlanlari = ref([])

const filtrelenmisUyeler = computed(() => {
  const q = uyeAra.value.trim().toLowerCase()
  if (!q) return uyeler.value
  return uyeler.value.filter(u =>
    `${u.ad} ${u.soyad}`.toLowerCase().includes(q) ||
    (u.email || '').toLowerCase().includes(q)
  )
})

async function ozetYukle() {
  try {
    const res = await api.get('/admin/ozet')
    ozet.value = res.data?.data || {}
  } catch (_) {}
}

async function ilanlariYukle(sayfa = 1) {
  ilanYukleniyor.value = true
  try {
    const params = { page: sayfa, per_page: 20, tip: ilanFiltre.tip }
    if (ilanFiltre.q) params.q = ilanFiltre.q
    if (ilanFiltre.tur) params.tur = ilanFiltre.tur
    if (ilanFiltre.aktif !== '') params.aktif = ilanFiltre.aktif
    const res = await api.get('/admin/ilanlar', { params })
    ilanlar.value = res.data?.data || []
    ilanMeta.value = res.data?.meta || { toplam: 0, sayfa: 1, son_sayfa: 1 }
  } catch (_) {
    toast?.('İlanlar yüklenemedi.', 'hata')
  } finally {
    ilanYukleniyor.value = false
  }
}

async function uyeleriYukle() {
  uyeYukleniyor.value = true
  try {
    const res = await api.get('/admin/kullanicilar')
    uyeler.value = res.data?.data || []
  } catch (_) {
    toast?.('Üyeler yüklenemedi.', 'hata')
  } finally {
    uyeYukleniyor.value = false
  }
}

async function demoTemizle() {
  if (!confirm('Başlangıçta gelen tüm örnek (göstermelik) ilan, talep ve demo danışman silinecek. Gerçek ilanlarınıza ve üyelerinize dokunulmayacak. Devam edilsin mi?')) return
  try {
    const res = await api.delete('/admin/demo-temizle')
    toast?.(res.data?.mesaj || 'Örnek veriler temizlendi.', 'basarili')
    tumunuYukle()
  } catch (err) {
    toast?.(err.response?.data?.mesaj || 'Örnek veriler temizlenemedi.', 'hata')
  }
}

async function tumunuYukle() {
  await Promise.all([ozetYukle(), ilanlariYukle(ilanMeta.value.sayfa), uyeleriYukle()])
}

async function ilanDurumToggle(ilan) {
  try {
    const res = await ilanStore.durumDegistir(ilan.id)
    ilan.aktif = res.aktif
    toast?.(res.mesaj, 'basarili')
    ozetYukle()
  } catch (_) {
    toast?.('Durum değiştirilemedi.', 'hata')
  }
}

async function ilanOneCikanToggle(ilan) {
  try {
    const res = await ilanStore.oneCikanDegistir(ilan.id)
    ilan.one_cikan = res.one_cikan
    toast?.(res.mesaj, 'basarili')
    ozetYukle()
  } catch (_) {
    toast?.('İşlem başarısız.', 'hata')
  }
}

async function ilanSil(id) {
  if (!confirm('Bu ilanı silmek istediğinizden emin misiniz?')) return
  try {
    await ilanStore.ilanSil(id)
    toast?.('İlan silindi.', 'basarili')
    tumunuYukle()
  } catch (_) {
    toast?.('Silme başarısız.', 'hata')
  }
}

async function uyeDurumToggle(u) {
  try {
    const res = await api.patch(`/admin/kullanicilar/${u.id}/durum`)
    u.aktif = res.data.aktif
    toast?.(res.data.mesaj, 'basarili')
    ozetYukle()
  } catch (err) {
    toast?.(err.response?.data?.mesaj || 'İşlem başarısız.', 'hata')
  }
}

async function rolDegistir(u, yeniRol) {
  try {
    const res = await api.patch(`/admin/kullanicilar/${u.id}/rol`, { rol: yeniRol })
    u.rol = res.data.rol
    toast?.(res.data.mesaj, 'basarili')
    ozetYukle()
  } catch (err) {
    toast?.(err.response?.data?.mesaj || 'Yetki güncellenemedi.', 'hata')
    uyeleriYukle()
  }
}

async function uyeIlanlariniAc(u) {
  seciliUye.value = u
  seciliUyeIlanlari.value = []
  seciliUyeYukleniyor.value = true
  try {
    const res = await api.get(`/admin/kullanicilar/${u.id}/ilanlar`)
    seciliUye.value = res.data?.uye || u
    seciliUyeIlanlari.value = res.data?.data || []
  } catch (_) {
    toast?.('Üyenin ilanları yüklenemedi.', 'hata')
  } finally {
    seciliUyeYukleniyor.value = false
  }
}

async function modalIlanDurumToggle(ilan) {
  try {
    const res = await ilanStore.durumDegistir(ilan.id)
    ilan.aktif = res.aktif
    toast?.(res.mesaj, 'basarili')
    ozetYukle()
  } catch (_) {
    toast?.('Durum değiştirilemedi.', 'hata')
  }
}

async function modalIlanSil(id) {
  if (!confirm('Bu ilanı silmek istediğinizden emin misiniz?')) return
  try {
    await ilanStore.ilanSil(id)
    seciliUyeIlanlari.value = seciliUyeIlanlari.value.filter(i => i.id !== id)
    toast?.('İlan silindi.', 'basarili')
    tumunuYukle()
  } catch (_) {
    toast?.('Silme başarısız.', 'hata')
  }
}

async function uyeSil(u) {
  if (!confirm(`"${u.ad} ${u.soyad}" adlı üyeyi ve tüm ilanlarını silmek istediğinize emin misiniz?`)) return
  try {
    const res = await api.delete(`/admin/kullanicilar/${u.id}`)
    toast?.(res.data.mesaj, 'basarili')
    tumunuYukle()
  } catch (err) {
    toast?.(err.response?.data?.mesaj || 'Silme başarısız.', 'hata')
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

onMounted(tumunuYukle)
</script>

<style scoped>
.admin-sekmeler {
  display: inline-flex;
  gap: 8px;
  margin-bottom: 18px;
  flex-wrap: wrap;
}

.admin-sekme {
  border: 2px solid var(--gri-acik);
  background: var(--beyaz);
  padding: 10px 18px;
  border-radius: 10px;
  font-weight: 700;
  font-size: 0.92rem;
  color: var(--metin-acik);
  cursor: pointer;
  transition: all 0.2s ease;
}

.admin-sekme.aktif {
  border-color: var(--mavi);
  background: var(--mavi);
  color: #ffffff;
}

.admin-filtre-satir {
  display: grid;
  grid-template-columns: 2fr 1fr 1.2fr 1fr auto;
  gap: 12px;
  align-items: end;
}

.db-durum-kutu {
  padding: 12px 16px;
  border-radius: 10px;
  margin-bottom: 18px;
  font-size: 0.88rem;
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

@media (max-width: 820px) {
  .admin-filtre-satir {
    grid-template-columns: 1fr;
  }
}

.uye-modal-arkaplan {
  position: fixed;
  inset: 0;
  background: rgba(15, 23, 42, 0.55);
  z-index: 200;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 20px;
}

.uye-modal {
  background: var(--beyaz);
  width: 100%;
  max-width: 980px;
  max-height: 88vh;
  border-radius: 16px;
  box-shadow: 0 24px 60px rgba(0, 0, 0, 0.3);
  display: flex;
  flex-direction: column;
  overflow: hidden;
}

.uye-modal__baslik {
  padding: 18px 22px;
  border-bottom: 1px solid var(--gri-acik);
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  flex-wrap: wrap;
}

.uye-modal__icerik {
  overflow: auto;
  flex: 1;
}
</style>
