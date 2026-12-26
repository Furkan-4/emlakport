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
          <div class="hero-hizli-linkler">
            <RouterLink to="/ilanlar?gorunum=harita" class="hero-chip">🗺️ Haritada Ara</RouterLink>
            <RouterLink to="/ilanlar?tur=satilik" class="hero-chip">🏡 Satılıklar</RouterLink>
            <RouterLink to="/ilanlar?tur=kiralik" class="hero-chip">🔑 Kiralıklar</RouterLink>
            <RouterLink to="/giris?tab=kayit&redirect=/panel/ilan-ekle" class="hero-chip hero-chip--vurgu">+ Ücretsiz İlan Ver</RouterLink>
          </div>
        </div>
      </div>
    </section>

    <!-- Canlı Portföy İstatistikleri -->
    <section class="istatistik-bandi">
      <div class="container">
        <div class="canli-istatistik-grid">
          <div class="canli-stat">
            <div class="canli-stat__sayi">{{ istatistikler.toplam_ilan }}</div>
            <div class="canli-stat__etiket">Aktif İlan</div>
          </div>
          <div class="canli-stat">
            <div class="canli-stat__sayi">{{ istatistikler.satilik_ilan }}</div>
            <div class="canli-stat__etiket">Satılık Portföy</div>
          </div>
          <div class="canli-stat">
            <div class="canli-stat__sayi">{{ istatistikler.kiralik_ilan }}</div>
            <div class="canli-stat__etiket">Kiralık Portföy</div>
          </div>
          <div class="canli-stat">
            <div class="canli-stat__sayi">{{ istatistikler.sehir_sayisi }}</div>
            <div class="canli-stat__etiket">Farklı Şehir</div>
          </div>
          <div class="canli-stat">
            <div class="canli-stat__sayi">{{ istatistikler.danisman_sayisi }}</div>
            <div class="canli-stat__etiket">Aktif Danışman</div>
          </div>
        </div>
      </div>
    </section>

    <!-- Hızlı Kategori Linkleri -->
    <section style="background:var(--beyaz); padding: 22px 0; border-bottom: 1px solid var(--gri-acik);">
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

    <!-- Popüler Şehir Kartları -->
    <section class="bolum">
      <div class="container">
        <div class="bolum-ust">
          <div>
            <h2 class="bolum__baslik bolum__baslik-cizgi">Popüler Şehirler</h2>
            <p class="bolum__alt-baslik mt-2">En çok aranan bölgelerdeki güncel fırsatları keşfedin</p>
          </div>
          <RouterLink to="/ilanlar?gorunum=harita" class="btn btn--outline btn--kucuk">
            🗺️ Tümünü Haritada Gör
          </RouterLink>
        </div>

        <div class="sehir-grid">
          <RouterLink
            v-for="sehir in populerSehirler"
            :key="sehir.anahtar"
            :to="sehir.link"
            class="sehir-kart"
          >
            <img :src="sehir.gorsel" :alt="sehir.ad" loading="lazy" />
            <div class="sehir-kart__overlay">
              <span class="sehir-kart__sayi">{{ sehirSayilari[sehir.anahtar] ?? 0 }} ilan</span>
              <h3 class="sehir-kart__ad">{{ sehir.ad }}</h3>
              <p class="sehir-kart__alt">{{ sehir.alt }}</p>
            </div>
          </RouterLink>
        </div>
      </div>
    </section>

    <!-- Öne Çıkan İlanlar -->
    <section class="bolum bolum--gri">
      <div class="container">
        <div class="bolum-ust">
          <div>
            <h2 class="bolum__baslik bolum__baslik-cizgi">Öne Çıkan İlanlar</h2>
            <p class="bolum__alt-baslik mt-2">Seçilmiş en iyi gayrimenkul fırsatları</p>
          </div>
          <RouterLink to="/ilanlar" class="btn btn--outline btn--kucuk">
            Tümünü Gör →
          </RouterLink>
        </div>

        <div v-if="ilanStore.loading" class="yukleniyor">
          <div class="yukleniyor__spinner"></div>
          <p>İlanlar yükleniyor...</p>
        </div>

        <div v-else-if="ilanStore.oneCikanlar.length" class="ilan-grid ilan-grid--uc">
          <IlanKart
            v-for="ilan in ilanStore.oneCikanlar"
            :key="ilan.id"
            :ilan="ilan"
          />
        </div>

        <div v-else class="bos-durum">
          <div class="bos-durum__ikon">🏠</div>
          <p class="bos-durum__baslik">Henüz öne çıkan ilan yok</p>
        </div>
      </div>
    </section>

    <!-- Son Eklenen İlanlar -->
    <section class="bolum">
      <div class="container">
        <div class="bolum-ust">
          <div>
            <h2 class="bolum__baslik bolum__baslik-cizgi">Son Eklenen İlanlar</h2>
            <p class="bolum__alt-baslik mt-2">Portföye yeni katılan en güncel satılık ve kiralık mülkler</p>
          </div>
          <RouterLink to="/ilanlar" class="btn btn--outline btn--kucuk">
            Tüm İlanlar →
          </RouterLink>
        </div>

        <div v-if="ozetYukleniyor" class="yukleniyor">
          <div class="yukleniyor__spinner"></div>
          <p>Son ilanlar yükleniyor...</p>
        </div>

        <div v-else-if="sonIlanlar.length" class="ilan-grid ilan-grid--uc">
          <IlanKart
            v-for="ilan in sonIlanlar"
            :key="`son-${ilan.id}`"
            :ilan="ilan"
          />
        </div>

        <div class="text-center mt-4">
          <RouterLink to="/ilanlar" class="btn btn--birincil btn--buyuk">
            Tüm İlanları İncele →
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
        <div class="ozellik-kart-grid">
          <div
            v-for="ozellik in ozellikler"
            :key="ozellik.baslik"
            class="ozellik-vitrin-kart"
          >
            <div style="font-size:2.4rem; margin-bottom:12px;">{{ ozellik.ikon }}</div>
            <h3 style="font-weight:700; margin-bottom:8px; color:var(--metin);">{{ ozellik.baslik }}</h3>
            <p style="font-size:0.9rem; color:var(--gri-koyu);">{{ ozellik.aciklama }}</p>
          </div>
        </div>
      </div>
    </section>

    <!-- Sıkça Sorulan Sorular (SSS) -->
    <section class="bolum">
      <div class="container container--dar">
        <div class="text-center mb-4">
          <h2 class="bolum__baslik">Sıkça Sorulan Sorular</h2>
          <p class="bolum__alt-baslik mt-2">Üyelik, ilan ekleme ve iletişim hakkında merak edilenler</p>
        </div>

        <div class="sss-liste">
          <div
            v-for="(soru, index) in sssListesi"
            :key="index"
            :class="['sss-oge', { acik: acikSoru === index }]"
          >
            <button
              type="button"
              class="sss-baslik"
              @click="acikSoru = acikSoru === index ? null : index"
              :aria-expanded="acikSoru === index"
            >
              <span>{{ soru.s }}</span>
              <span class="sss-ikon">{{ acikSoru === index ? '−' : '+' }}</span>
            </button>
            <div v-show="acikSoru === index" class="sss-cevap">
              {{ soru.c }}
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Çağrı Bandı (CTA) -->
    <section class="cta-bandi">
      <div class="container cta-bandi__inner">
        <div>
          <h2 class="cta-bandi__baslik">Gayrimenkulünüzü Hemen Yayınlayın</h2>
          <p class="cta-bandi__metin">Ücretsiz üye olun, fotoğraflarınızı ve harita konumunuzu ekleyip dakikalar içinde yayına alın.</p>
        </div>
        <div style="display:flex; gap:12px; flex-wrap:wrap;">
          <RouterLink
            :to="authStore.isLoggedIn ? '/panel/ilan-ekle' : '/giris?tab=kayit&redirect=/panel/ilan-ekle'"
            class="btn btn--turuncu btn--buyuk"
          >
            + Ücretsiz İlan Ver
          </RouterLink>
          <RouterLink to="/ilanlar?gorunum=harita" class="btn cta-btn-ikincil btn--buyuk">
            🗺️ Haritada Keşfet
          </RouterLink>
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
            <RouterLink to="/ilanlar?gorunum=harita" class="footer__link">Harita Görünümü</RouterLink>
            <RouterLink to="/ilanlar?tur=satilik" class="footer__link">Satılık</RouterLink>
            <RouterLink to="/ilanlar?tur=kiralik" class="footer__link">Kiralık</RouterLink>
            <RouterLink to="/favoriler" class="footer__link">Favorilerim</RouterLink>
          </div>
          <div>
            <div class="footer__baslik">Danışman Portalı</div>
            <RouterLink to="/giris" class="footer__link">Giriş Yap / Üye Ol</RouterLink>
            <RouterLink to="/panel/ilan-ekle" class="footer__link">İlan Ekle</RouterLink>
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
import { useIlanStore, useSiteStore, useAuthStore } from '../store/index.js'
import api from '../services/api.js'
import IlanKart from '../components/IlanKart.vue'

const router    = useRouter()
const ilanStore = useIlanStore()
const siteStore = useSiteStore()
const authStore = useAuthStore()

const aramaMetni    = ref('')
const aramaTur      = ref('')
const aramaMulkTipi = ref('')

const ozetYukleniyor = ref(true)
const sonIlanlar     = ref([])
const acikSoru       = ref(0)

const istatistikler = ref({
  toplam_ilan: 0,
  satilik_ilan: 0,
  kiralik_ilan: 0,
  sehir_sayisi: 0,
  danisman_sayisi: 0,
})

const sehirSayilari = ref({
  istanbul: 0,
  bodrum: 0,
  izmir: 0,
  ankara: 0,
  antalya: 0,
})

const populerSehirler = [
  {
    anahtar: 'istanbul',
    ad: 'İstanbul',
    alt: 'Merkezi daireler ve plazalar',
    link: '/ilanlar?sehir=İstanbul',
    gorsel: 'https://images.unsplash.com/photo-1524231757912-21f4fe3a7200?w=800',
  },
  {
    anahtar: 'bodrum',
    ad: 'Bodrum',
    alt: 'Deniz manzaralı villalar',
    link: '/ilanlar?ilce=Bodrum',
    gorsel: 'https://images.unsplash.com/photo-1512917774080-9991f1c4c750?w=800',
  },
  {
    anahtar: 'izmir',
    ad: 'İzmir',
    alt: 'Sahil ve taş ev yaşamı',
    link: '/ilanlar?sehir=İzmir',
    gorsel: 'https://images.unsplash.com/photo-1600585154526-990dced4db0d?w=800',
  },
  {
    anahtar: 'ankara',
    ad: 'Ankara',
    alt: 'Güvenlikli site ve ofisler',
    link: '/ilanlar?sehir=Ankara',
    gorsel: 'https://images.unsplash.com/photo-1502672260266-1c1ef2d93688?w=800',
  },
  {
    anahtar: 'antalya',
    ad: 'Antalya',
    alt: 'Dört mevsim yazlık konutlar',
    link: '/ilanlar?sehir=Antalya',
    gorsel: 'https://images.unsplash.com/photo-1545324418-cc1a3fa10c00?w=800',
  },
]

const kategoriler = [
  { deger: 'daire',    ikon: '🏢', etiket: 'Daire' },
  { deger: 'villa',    ikon: '🏡', etiket: 'Villa' },
  { deger: 'arsa',     ikon: '🌿', etiket: 'Arsa' },
  { deger: 'isyeri',   ikon: '🏪', etiket: 'İş Yeri' },
  { deger: 'mustakil', ikon: '🏠', etiket: 'Müstakil' },
  { deger: 'yazlik',   ikon: '⛱️', etiket: 'Yazlık' },
]

const ozellikler = [
  { ikon: '🔒', baslik: 'Güvenli İşlem', aciklama: 'Tüm ilanlar kayıtlı üyeler ve danışmanlar tarafından yönetilir.' },
  { ikon: '🗺️', baslik: 'Harita ile Keşif', aciklama: 'Tüm portföyü tek haritada fiyat pinleriyle karşılaştırarak inceleyin.' },
  { ikon: '📞', baslik: 'Direkt İletişim', aciklama: 'Telefon, WhatsApp veya talep formuyla ilan sahibine doğrudan ulaşın.' },
  { ikon: '⚡', baslik: 'Kolay İlan Yönetimi', aciklama: 'Fotoğraf optimizasyonu ve hızlı düzenleme ile ilanınız saniyeler içinde yayında.' },
]

const sssListesi = [
  {
    s: 'Üye olup ilan yayınlamak ücretli mi?',
    c: 'Hayır. Üst menüdeki "Ücretsiz İlan Ver" butonundan saniyeler içinde hesap oluşturabilir ve hiçbir ücret ödemeden satılık veya kiralık ilanınızı yayınlayabilirsiniz.',
  },
  {
    s: 'İlanıma fotoğraf ve harita konumu nasıl eklerim?',
    c: 'İlan ekleme sayfasında bilgisayarınızdan veya telefonunuzdan en fazla 10 fotoğraf sürükleyip bırakabilir ya da bağlantı yapıştırabilirsiniz. Konum bölümünde haritaya tıklayarak mülkünüzün tam yerini işaretleyebilirsiniz.',
  },
  {
    s: 'Yayınladığım ilanı sonradan düzenleyebilir veya gizleyebilir miyim?',
    c: 'Evet. Panelim → İlanlarım bölümünden ilanınızın fiyatını, açıklamasını ve fotoğraflarını dilediğiniz zaman güncelleyebilir, tek tıkla pasif duruma alabilir veya silebilirsiniz.',
  },
  {
    s: 'Beğendiğim ilanları nasıl kaydederim?',
    c: 'İlan kartlarının veya ilan detay sayfasının sağ üstündeki kalp simgesine tıklayarak beğendiğiniz mülkleri Favorilerim sayfanıza ekleyebilirsiniz.',
  },
  {
    s: 'İlan sahibiyle nasıl iletişime geçebilirim?',
    c: 'Her ilanın detay sayfasında doğrudan "Hemen Ara", "WhatsApp ile Yaz" butonları ve danışmanın size dönüş yapması için "Bilgi & Randevu Talebi" formu bulunur.',
  },
]

function aramaYap() {
  const query = {}
  if (aramaMetni.value)    query.q         = aramaMetni.value
  if (aramaTur.value)      query.tur       = aramaTur.value
  if (aramaMulkTipi.value) query.mulk_tipi = aramaMulkTipi.value
  router.push({ path: '/ilanlar', query })
}

async function ozetYukle() {
  ozetYukleniyor.value = true
  try {
    const res = await api.get('/anasayfa-ozet')
    const data = res.data?.data
    if (data) {
      istatistikler.value = data.istatistikler || istatistikler.value
      sehirSayilari.value = data.sehir_sayilari || sehirSayilari.value
      sonIlanlar.value    = data.son_ilanlar || []
    }
  } catch (_) {
    sonIlanlar.value = []
  } finally {
    ozetYukleniyor.value = false
  }
}

onMounted(() => {
  ilanStore.oneCikanlariGetir()
  ozetYukle()
})
</script>

<style scoped>
.hero-hizli-linkler {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
  margin-top: 14px;
  padding-top: 12px;
  border-top: 1px solid var(--gri-acik);
}

.hero-chip {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  padding: 6px 12px;
  border-radius: 999px;
  background: var(--gri-cok-acik);
  color: var(--metin-acik);
  font-size: 0.82rem;
  font-weight: 600;
  transition: all 0.2s ease;
}

.hero-chip:hover {
  background: var(--mavi-cok-acik);
  color: var(--mavi);
}

.hero-chip--vurgu {
  background: #fbf4ea;
  color: var(--turuncu-acik);
}

.hero-chip--vurgu:hover {
  background: var(--turuncu);
  color: #fff;
}

.istatistik-bandi {
  background: #0b1d33;
  color: #ffffff;
  padding: 26px 0;
  border-bottom: 1px solid rgba(255, 255, 255, 0.08);
}

.canli-istatistik-grid {
  display: grid;
  grid-template-columns: repeat(5, 1fr);
  gap: 16px;
  text-align: center;
}

.canli-stat__sayi {
  font-size: 1.9rem;
  font-weight: 800;
  line-height: 1.1;
  color: #ffffff;
}

.canli-stat__etiket {
  font-size: 0.82rem;
  color: rgba(255, 255, 255, 0.72);
  margin-top: 4px;
  font-weight: 500;
}

.bolum-ust {
  display: flex;
  justify-content: space-between;
  align-items: flex-end;
  gap: 16px;
  flex-wrap: wrap;
  margin-bottom: 28px;
}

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

.sehir-grid {
  display: grid;
  grid-template-columns: repeat(5, 1fr);
  gap: 16px;
}

.sehir-kart {
  position: relative;
  height: 230px;
  border-radius: 16px;
  overflow: hidden;
  display: block;
  box-shadow: var(--golge-kucuk);
  transition: transform 0.25s ease, box-shadow 0.25s ease;
}

.sehir-kart:hover {
  transform: translateY(-4px);
  box-shadow: var(--golge-buyuk);
}

.sehir-kart img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  transition: transform 0.4s ease;
}

.sehir-kart:hover img {
  transform: scale(1.06);
}

.sehir-kart__overlay {
  position: absolute;
  inset: 0;
  background: linear-gradient(to top, rgba(13, 27, 94, 0.88) 0%, rgba(13, 27, 94, 0.15) 60%, rgba(0, 0, 0, 0.08) 100%);
  padding: 18px;
  display: flex;
  flex-direction: column;
  justify-content: flex-end;
  color: #ffffff;
}

.sehir-kart__sayi {
  position: absolute;
  top: 12px;
  right: 12px;
  background: rgba(255, 255, 255, 0.92);
  color: var(--mavi);
  font-size: 0.74rem;
  font-weight: 800;
  padding: 3px 10px;
  border-radius: 999px;
}

.sehir-kart__ad {
  font-size: 1.25rem;
  font-weight: 800;
  line-height: 1.2;
}

.sehir-kart__alt {
  font-size: 0.8rem;
  color: rgba(255, 255, 255, 0.84);
  margin-top: 2px;
}

.ozellik-kart-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
  gap: 24px;
}

.ozellik-vitrin-kart {
  text-align: center;
  padding: 32px 20px;
  background: var(--beyaz);
  border-radius: var(--border-radius-buyuk);
  box-shadow: var(--golge-kucuk);
}

.sss-liste {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.sss-oge {
  background: var(--beyaz);
  border: 1px solid var(--gri-acik);
  border-radius: 12px;
  overflow: hidden;
  transition: border-color 0.2s ease, box-shadow 0.2s ease;
}

.sss-oge.acik {
  border-color: var(--mavi);
  box-shadow: var(--golge-kucuk);
}

.sss-baslik {
  width: 100%;
  background: none;
  border: none;
  padding: 18px 20px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 14px;
  text-align: left;
  font-size: 1rem;
  font-weight: 700;
  color: var(--metin);
  cursor: pointer;
}

.sss-ikon {
  flex-shrink: 0;
  width: 28px;
  height: 28px;
  border-radius: 50%;
  background: var(--mavi-cok-acik);
  color: var(--mavi);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 1.1rem;
  font-weight: 800;
}

.sss-cevap {
  padding: 0 20px 18px;
  font-size: 0.93rem;
  line-height: 1.65;
  color: var(--metin-acik);
}

.cta-bandi {
  background: linear-gradient(135deg, #0b1d33 0%, #0f2744 60%, #1c3f68 100%);
  color: #ffffff;
  padding: 52px 0;
}

.cta-bandi__inner {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 24px;
  flex-wrap: wrap;
}

.cta-bandi__baslik {
  font-size: 1.55rem;
  font-weight: 800;
  margin-bottom: 6px;
}

.cta-bandi__metin {
  font-size: 0.95rem;
  color: rgba(255, 255, 255, 0.85);
}

.btn--turuncu {
  background: var(--turuncu);
  color: #ffffff;
  border: none;
}

.btn--turuncu:hover {
  background: var(--turuncu-acik);
}

.cta-btn-ikincil {
  background: rgba(255, 255, 255, 0.14);
  color: #ffffff;
  border: 1px solid rgba(255, 255, 255, 0.4);
}

.cta-btn-ikincil:hover {
  background: rgba(255, 255, 255, 0.24);
}

@media (max-width: 1100px) {
  .sehir-grid {
    grid-template-columns: repeat(3, 1fr);
  }
}

@media (max-width: 768px) {
  .canli-istatistik-grid {
    grid-template-columns: repeat(2, 1fr);
  }
  .canli-istatistik-grid .canli-stat:last-child {
    grid-column: span 2;
  }
  .sehir-grid {
    grid-template-columns: repeat(2, 1fr);
  }
  .sehir-kart {
    height: 175px;
  }
}
</style>
