<template>
  <div class="anasayfa">
    <!-- Hero Banner -->
    <section class="hero">
      <div class="container">
        <h1 class="hero__baslik">
          Hayalinizdeki Mülkü<br />Birlikte Bulalım
        </h1>
        <p class="hero__alt-baslik">
          {{ siteStore.ayarlar.site_slogan || 'Satılık ve kiralık gayrimenkul ilanları arasından size en uygun olanı keşfedin.' }}
        </p>

        <!-- Hızlı Arama -->
        <div class="arama-kutusu">
          <div class="arama-kutusu__satirlar">
            <div class="arama-kutusu__grup" style="flex:2">
              <label>Ne arıyorsunuz?</label>
              <input
                type="text"
                class="form-input"
                placeholder="Şehir, ilçe veya anahtar kelime... (örn: Bodrum, Kadıköy)"
                v-model="aramaMetni"
                @keyup.enter="aramaYap"
              />
            </div>
            <div class="arama-kutusu__grup">
              <label>İlan Türü</label>
              <select class="form-select" v-model="aramaTur">
                <option value="">Tümü</option>
                <option value="satilik">Satılık</option>
                <option value="kiralik">Kiralık</option>
              </select>
            </div>
            <div class="arama-kutusu__grup">
              <label>Mülk Tipi</label>
              <select class="form-select" v-model="aramaMulkTipi">
                <option value="">Tümü</option>
                <option value="daire">Daire</option>
                <option value="villa">Villa</option>
                <option value="arsa">Arsa</option>
                <option value="isyeri">İş Yeri</option>
                <option value="mustakil">Müstakil</option>
                <option value="yazlik">Yazlık</option>
              </select>
            </div>
            <div class="arama-kutusu__grup" style="flex:0">
              <label>&nbsp;</label>
              <button class="btn btn--birincil btn--buyuk" @click="aramaYap">
                🔍 Ara
              </button>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Hızlı Kategori Linkleri -->
    <section style="background:var(--beyaz); padding: 24px 0; border-bottom: 1px solid var(--gri-acik);">
      <div class="container">
        <div style="display:flex; gap:12px; flex-wrap:wrap; justify-content:center;">
          <RouterLink
            v-for="kategori in kategoriler"
            :key="kategori.deger"
            :to="`/ilanlar?mulk_tipi=${kategori.deger}`"
            class="kategori-link"
          >
            {{ kategori.ikon }} {{ kategori.etiket }}
          </RouterLink>
        </div>
      </div>
    </section>

    <!-- Öne Çıkan İlanlar -->
    <section class="bolum">
      <div class="container">
        <div class="mb-4">
          <h2 class="bolum__baslik bolum__baslik-cizgi">Öne Çıkan İlanlar</h2>
          <p class="bolum__alt-baslik mt-2">Seçilmiş en iyi gayrimenkul fırsatları</p>
        </div>

        <!-- Yükleniyor -->
        <div v-if="ilanStore.loading" class="yukleniyor">
          <div class="yukleniyor__spinner"></div>
          <p>İlanlar yükleniyor...</p>
        </div>

        <!-- İlanlar -->
        <div v-else-if="ilanStore.oneCikanlar.length" class="ilan-grid ilan-grid--uc">
          <IlanKart
            v-for="ilan in ilanStore.oneCikanlar"
            :key="ilan.id"
            :ilan="ilan"
          />
        </div>

        <!-- Boş -->
        <div v-else class="bos-durum">
          <div class="bos-durum__ikon">🏠</div>
          <p class="bos-durum__baslik">Henüz öne çıkan ilan yok</p>
        </div>

        <div class="text-center mt-4">
          <RouterLink to="/ilanlar" class="btn btn--outline btn--buyuk">
            Tüm İlanları Gör →
          </RouterLink>
        </div>
      </div>
    </section>

    <!-- Neden Biz? -->
    <section class="bolum bolum--gri">
      <div class="container">
        <div class="text-center mb-4">
          <h2 class="bolum__baslik">Neden Bizi Tercih Edin?</h2>
        </div>
        <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(220px,1fr)); gap:24px;">
          <div
            v-for="ozellik in ozellikler"
            :key="ozellik.baslik"
            style="text-align:center; padding:32px 20px; background:var(--beyaz); border-radius:var(--border-radius-buyuk); box-shadow:var(--golge-kucuk);"
          >
            <div style="font-size:2.5rem; margin-bottom:12px;">{{ ozellik.ikon }}</div>
            <h3 style="font-weight:700; margin-bottom:8px; color:var(--metin);">{{ ozellik.baslik }}</h3>
            <p style="font-size:0.9rem; color:var(--gri-koyu);">{{ ozellik.aciklama }}</p>
          </div>
        </div>
      </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
      <div class="container">
        <div class="footer__grid">
          <div>
            <div class="footer__marka">🏠 {{ siteStore.ayarlar.site_adi || 'EmlakPort' }}</div>
            <p class="footer__aciklama">
              {{ siteStore.ayarlar.site_slogan }}
            </p>
            <p class="footer__aciklama mt-2" v-if="siteStore.ayarlar.ofis_adres">
              📍 {{ siteStore.ayarlar.ofis_adres }}
            </p>
            <p class="footer__aciklama" v-if="siteStore.ayarlar.ofis_telefon">
              📞 {{ siteStore.ayarlar.ofis_telefon }} · ✉️ {{ siteStore.ayarlar.ofis_email }}
            </p>
          </div>
          <div>
            <div class="footer__baslik">Hızlı Linkler</div>
            <RouterLink to="/" class="footer__link">Anasayfa</RouterLink>
            <RouterLink to="/ilanlar" class="footer__link">Tüm İlanlar</RouterLink>
            <RouterLink to="/ilanlar?tur=satilik" class="footer__link">Satılık</RouterLink>
            <RouterLink to="/ilanlar?tur=kiralik" class="footer__link">Kiralık</RouterLink>
            <RouterLink to="/favoriler" class="footer__link">Favorilerim</RouterLink>
          </div>
          <div>
            <div class="footer__baslik">Danışman Portalı</div>
            <RouterLink to="/giris" class="footer__link">Emlakçı Girişi / Kayıt</RouterLink>
            <RouterLink to="/panel" class="footer__link">İlan Yönetimi</RouterLink>
            <RouterLink to="/panel/talepler" class="footer__link">Müşteri Talepleri</RouterLink>
          </div>
        </div>
        <div class="footer__alt">
          <p>© {{ new Date().getFullYear() }} {{ siteStore.ayarlar.site_adi || 'EmlakPort' }}. Tüm hakları saklıdır.</p>
        </div>
      </div>
    </footer>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useIlanStore, useSiteStore } from '../store/index.js'
import IlanKart from '../components/IlanKart.vue'

const router    = useRouter()
const ilanStore = useIlanStore()
const siteStore = useSiteStore()

const aramaMetni    = ref('')
const aramaTur      = ref('')
const aramaMulkTipi = ref('')

const kategoriler = [
  { deger: 'daire',    ikon: '🏢', etiket: 'Daire' },
  { deger: 'villa',    ikon: '🏡', etiket: 'Villa' },
  { deger: 'arsa',     ikon: '🌿', etiket: 'Arsa' },
  { deger: 'isyeri',   ikon: '🏪', etiket: 'İş Yeri' },
  { deger: 'mustakil', ikon: '🏠', etiket: 'Müstakil' },
  { deger: 'yazlik',   ikon: '⛱️', etiket: 'Yazlık' },
]

const ozellikler = [
  { ikon: '🔒', baslik: 'Güvenli İşlem', aciklama: 'Tüm ilanlar doğrulanmış emlakçılar tarafından yayınlanmaktadır.' },
  { ikon: '⚡', baslik: 'Hızlı Sonuç', aciklama: 'Gelişmiş filtreleme ile saniyeler içinde aradığınızı bulun.' },
  { ikon: '📞', baslik: 'Direkt İletişim', aciklama: 'Telefon, WhatsApp veya talep formuyla danışmana doğrudan ulaşın.' },
  { ikon: '🗺️', baslik: 'Geniş Portföy', aciklama: 'Türkiye\'nin dört bir yanından güncel satılık ve kiralık mülkler.' },
]

function aramaYap() {
  const query = {}
  if (aramaMetni.value)    query.q         = aramaMetni.value
  if (aramaTur.value)      query.tur       = aramaTur.value
  if (aramaMulkTipi.value) query.mulk_tipi = aramaMulkTipi.value
  router.push({ path: '/ilanlar', query })
}

onMounted(() => {
  ilanStore.oneCikanlariGetir()
})
</script>

<style scoped>
.kategori-link {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 10px 20px;
  border: 2px solid var(--gri-acik);
  border-radius: 30px;
  font-weight: 600;
  font-size: 0.9rem;
  color: var(--metin-acik);
  transition: all 0.2s ease;
  background: var(--beyaz);
}

.kategori-link:hover {
  border-color: var(--mavi);
  color: var(--mavi);
  background: var(--mavi-cok-acik);
  transform: translateY(-2px);
}
</style>
