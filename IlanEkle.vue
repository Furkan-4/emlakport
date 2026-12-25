<template>
  <PanelLayout baslik="Yeni İlan Ekle">
    <template #topbar-actions>
      <RouterLink to="/panel/ilanlar" class="btn btn--ikincil btn--kucuk">← İlanlarım</RouterLink>
    </template>

    <div v-if="genelHata" ref="hataKutusu" class="hata-alert mb-3">
      ⚠️ {{ genelHata }}
    </div>

    <form @submit.prevent="kaydet" novalidate>
      <div class="ilan-form-grid">
        <!-- Sol: Form Alanları -->
        <div>
          <!-- 1. Temel Bilgiler -->
          <div class="detay-kutu">
            <h2 class="detay-kutu__baslik">
              <span class="bolum-no">1</span> Temel Bilgiler
            </h2>

            <div class="form-grup">
              <label for="baslik">İlan Başlığı <span style="color:var(--kirmizi)">*</span></label>
              <input
                id="baslik"
                type="text"
                :class="['form-input', { hata: hatalar.baslik }]"
                v-model="form.baslik"
                placeholder="Örn: Kadıköy Moda'da 3+1 Deniz Manzaralı Daire"
                maxlength="255"
                @input="hatalar.baslik = ''"
              />
              <span v-if="hatalar.baslik" class="form-hata-mesaj">{{ hatalar.baslik }}</span>
            </div>

            <div class="form-satir">
              <div class="form-grup">
                <label for="tur">İlan Türü <span style="color:var(--kirmizi)">*</span></label>
                <select
                  id="tur"
                  :class="['form-select', { hata: hatalar.tur }]"
                  v-model="form.tur"
                  @change="hatalar.tur = ''"
                >
                  <option value="">Seçiniz</option>
                  <option value="satilik">Satılık</option>
                  <option value="kiralik">Kiralık</option>
                </select>
                <span v-if="hatalar.tur" class="form-hata-mesaj">{{ hatalar.tur }}</span>
              </div>

              <div class="form-grup">
                <label for="mulk_tipi">Mülk Tipi <span style="color:var(--kirmizi)">*</span></label>
                <select
                  id="mulk_tipi"
                  :class="['form-select', { hata: hatalar.mulk_tipi }]"
                  v-model="form.mulk_tipi"
                  @change="hatalar.mulk_tipi = ''"
                >
                  <option value="">Seçiniz</option>
                  <option value="daire">Daire</option>
                  <option value="villa">Villa</option>
                  <option value="arsa">Arsa</option>
                  <option value="isyeri">İş Yeri</option>
                  <option value="mustakil">Müstakil Ev</option>
                  <option value="yazlik">Yazlık</option>
                </select>
                <span v-if="hatalar.mulk_tipi" class="form-hata-mesaj">{{ hatalar.mulk_tipi }}</span>
              </div>
            </div>

            <div class="form-grup">
              <label for="fiyat">Fiyat (₺) <span style="color:var(--kirmizi)">*</span></label>
              <input
                id="fiyat"
                type="number"
                :class="['form-input', { hata: hatalar.fiyat }]"
                v-model="form.fiyat"
                placeholder="Örn: 8500000"
                min="0"
                @input="hatalar.fiyat = ''"
              />
              <span v-if="fiyatOnizleme" class="form-ipucu" style="color:var(--mavi); font-weight:700;">
                Görünüm: {{ fiyatOnizleme }}
              </span>
              <span v-if="hatalar.fiyat" class="form-hata-mesaj">{{ hatalar.fiyat }}</span>
            </div>

            <div class="form-grup">
              <label for="aciklama">Açıklama <span style="color:var(--kirmizi)">*</span></label>
              <textarea
                id="aciklama"
                :class="['form-textarea', { hata: hatalar.aciklama }]"
                v-model="form.aciklama"
                placeholder="Mülk hakkında detaylı bilgi, ulaşım, çevre özellikleri..."
                rows="5"
                @input="hatalar.aciklama = ''"
              ></textarea>
              <span v-if="hatalar.aciklama" class="form-hata-mesaj">{{ hatalar.aciklama }}</span>
            </div>
          </div>

          <!-- 2. Konum Bilgileri & Harita -->
          <div class="detay-kutu" style="margin-top:20px;">
            <h2 class="detay-kutu__baslik">
              <span class="bolum-no">2</span> Konum & Harita
            </h2>

            <div class="form-satir">
              <div class="form-grup">
                <label for="sehir">Şehir <span style="color:var(--kirmizi)">*</span></label>
                <input
                  id="sehir"
                  type="text"
                  list="sehir-listesi"
                  :class="['form-input', { hata: hatalar.sehir }]"
                  v-model="form.sehir"
                  placeholder="İstanbul"
                  @input="hatalar.sehir = ''"
                  @change="sehirSecildi"
                />
                <datalist id="sehir-listesi">
                  <option v-for="s in Object.keys(sehirMerkezleri)" :key="s" :value="s" />
                </datalist>
                <span v-if="hatalar.sehir" class="form-hata-mesaj">{{ hatalar.sehir }}</span>
              </div>
              <div class="form-grup">
                <label for="ilce">İlçe</label>
                <input id="ilce" type="text" class="form-input" v-model="form.ilce" placeholder="Kadıköy" />
              </div>
            </div>

            <div class="form-satir">
              <div class="form-grup">
                <label for="mahalle">Mahalle</label>
                <input id="mahalle" type="text" class="form-input" v-model="form.mahalle" placeholder="Moda Mahallesi" />
              </div>
              <div class="form-grup">
                <label for="adres">Açık Adres</label>
                <input id="adres" type="text" class="form-input" v-model="form.adres" placeholder="Cadde / Sokak" />
              </div>
            </div>

            <KonumSeciciHarita
              :lat="form.koordinat_lat"
              :lng="form.koordinat_lng"
              @sec="konumSecildi"
              @temizle="konumTemizle"
            />

            <div class="form-satir mt-2">
              <div class="form-grup" style="margin-bottom:0;">
                <label>Enlem (Otomatik)</label>
                <input type="number" step="any" class="form-input" v-model="form.koordinat_lat" placeholder="Haritadan seçin" />
              </div>
              <div class="form-grup" style="margin-bottom:0;">
                <label>Boylam (Otomatik)</label>
                <input type="number" step="any" class="form-input" v-model="form.koordinat_lng" placeholder="Haritadan seçin" />
              </div>
            </div>
          </div>

          <!-- 3. Mülk Özellikleri -->
          <div class="detay-kutu" style="margin-top:20px;">
            <h2 class="detay-kutu__baslik">
              <span class="bolum-no">3</span> Mülk Özellikleri
            </h2>

            <div class="form-satir form-satir--uc">
              <div class="form-grup">
                <label>Oda Sayısı</label>
                <select class="form-select" v-model="form.oda_sayisi">
                  <option value="">Seçiniz</option>
                  <option v-for="oda in odaSecenekleri" :key="oda" :value="oda">{{ oda }}</option>
                </select>
              </div>
              <div class="form-grup">
                <label>Banyo Sayısı</label>
                <input type="number" class="form-input" v-model="form.banyo_sayisi" min="0" max="20" />
              </div>
              <div class="form-grup">
                <label>Net m²</label>
                <input type="number" class="form-input" v-model="form.m2_net" min="0" />
              </div>
            </div>

            <div class="form-satir form-satir--uc">
              <div class="form-grup">
                <label>Brüt m²</label>
                <input type="number" class="form-input" v-model="form.m2_brut" min="0" />
              </div>
              <div class="form-grup">
                <label>Bulunduğu Kat</label>
                <input type="number" class="form-input" v-model="form.kat" />
              </div>
              <div class="form-grup">
                <label>Toplam Kat</label>
                <input type="number" class="form-input" v-model="form.bina_kat" min="0" />
              </div>
            </div>

            <div class="form-satir form-satir--uc">
              <div class="form-grup">
                <label>Bina Yaşı</label>
                <input type="number" class="form-input" v-model="form.bina_yasi" min="0" placeholder="0 = Sıfır" />
              </div>
              <div class="form-grup">
                <label>Isıtma Tipi</label>
                <select class="form-select" v-model="form.isitma_tipi">
                  <option value="">Seçiniz</option>
                  <option v-for="tip in isitmaTipleri" :key="tip" :value="tip">{{ tip }}</option>
                </select>
              </div>
              <div class="form-grup">
                <label>Aidat (₺/ay)</label>
                <input type="number" class="form-input" v-model="form.aidat" min="0" />
              </div>
            </div>

            <div class="form-grup" style="margin-bottom:0;">
              <label>Tapu Durumu</label>
              <select class="form-select" v-model="form.tapu_durumu">
                <option value="">Seçiniz</option>
                <option v-for="tip in tapuDurumlari" :key="tip" :value="tip">{{ tip }}</option>
              </select>
            </div>
          </div>

          <!-- 4. Fotoğraflar -->
          <div class="detay-kutu" style="margin-top:20px;">
            <h2 class="detay-kutu__baslik">
              <span class="bolum-no">4</span> Fotoğraflar
            </h2>

            <div
              class="foto-yukle"
              :class="{ 'surukle-uzerinde': surukleUzerinde }"
              @click="fotoDosyaInput.click()"
              @dragover.prevent="surukleUzerinde = true"
              @dragleave="surukleUzerinde = false"
              @drop.prevent="surukleyipBirak"
            >
              <div class="foto-yukle__ikon">📷</div>
              <div class="foto-yukle__metin">Bilgisayardan / telefondan fotoğraf seçin veya sürükleyin</div>
              <div class="foto-yukle__alt-metin">JPG, PNG, WebP — Otomatik optimize edilir (En fazla 10 fotoğraf)</div>
            </div>

            <input
              ref="fotoDosyaInput"
              type="file"
              multiple
              accept="image/jpeg,image/png,image/webp"
              style="display:none;"
              @change="fotografEkle"
            />

            <div style="display:flex; gap:8px; margin-top:14px;">
              <input
                type="url"
                class="form-input"
                v-model="yeniUrl"
                placeholder="veya fotoğraf bağlantısı (https://...) yapıştırın"
                @keyup.enter.prevent="urlFotoEkle"
              />
              <button type="button" class="btn btn--ikincil" @click="urlFotoEkle">URL Ekle</button>
            </div>

            <div v-if="fotoIsleniyor" class="form-ipucu mt-2">⏳ Fotoğraflar optimize ediliyor...</div>

            <div v-if="fotoListesi.length" class="foto-onizleme-grid">
              <div v-for="(foto, index) in fotoListesi" :key="index" class="foto-onizleme">
                <img :src="foto" :alt="`Fotoğraf ${index + 1}`" />
                <span v-if="index === 0" class="kapak-etiket">Kapak</span>
                <button type="button" class="foto-onizleme__sil" @click.prevent="fotoListesi.splice(index, 1)">✕</button>
              </div>
            </div>
            <p v-if="fotoListesi.length" class="form-ipucu mt-1">
              {{ fotoListesi.length }} fotoğraf eklenecek (İlk fotoğraf kapak olarak görünür)
            </p>
          </div>
        </div>

        <!-- Sağ: Yayın Ayarları -->
        <div>
          <div class="detay-kutu" style="position:sticky; top:90px;">
            <h2 class="detay-kutu__baslik">Yayın Ayarları</h2>

            <div class="form-grup">
              <label style="display:flex; align-items:center; gap:10px; cursor:pointer;">
                <input type="checkbox" v-model="form.aktif" style="width:18px; height:18px; accent-color:var(--mavi);" />
                <span>İlanı hemen yayınla (Aktif)</span>
              </label>
              <span class="form-ipucu">İşareti kaldırırsanız taslak olarak kaydedilir.</span>
            </div>

            <div class="form-grup">
              <label style="display:flex; align-items:center; gap:10px; cursor:pointer;">
                <input type="checkbox" v-model="form.one_cikan" style="width:18px; height:18px; accent-color:#f9a825;" />
                <span>Öne Çıkan İlan</span>
              </label>
              <span class="form-ipucu">Anasayfada üst vitrinde gösterilir.</span>
            </div>

            <div style="border-top:1px solid var(--gri-acik); padding-top:16px; margin-top:8px;">
              <button
                type="submit"
                class="btn btn--birincil btn--blok btn--buyuk"
                :disabled="kaydediliyor || fotoIsleniyor"
              >
                <span v-if="kaydediliyor">⏳ Kaydediliyor...</span>
                <span v-else>✅ İlanı Yayınla</span>
              </button>
              <RouterLink to="/panel/ilanlar" class="btn btn--ikincil btn--blok" style="margin-top:10px;">
                İptal
              </RouterLink>
            </div>
          </div>
        </div>
      </div>
    </form>
  </PanelLayout>
</template>

<script setup>
import { ref, reactive, computed, inject, nextTick } from 'vue'
import { useRouter } from 'vue-router'
import { useIlanStore } from '../../store/index.js'
import PanelLayout from '../../components/PanelLayout.vue'
import KonumSeciciHarita from '../../components/KonumSeciciHarita.vue'

const router    = useRouter()
const ilanStore = useIlanStore()
const toast     = inject('toast', null)

const kaydediliyor    = ref(false)
const fotoIsleniyor   = ref(false)
const genelHata       = ref('')
const hataKutusu      = ref(null)
const surukleUzerinde = ref(false)
const fotoDosyaInput  = ref(null)
const yeniUrl         = ref('')
const fotoListesi     = ref([])

const odaSecenekleri = ['1+0', '1+1', '2+1', '3+1', '4+1', '4+2', '5+1', '5+2']
const isitmaTipleri  = ['Doğalgaz', 'Merkezi', 'Kombi', 'Soba', 'Yerden Isıtma', 'Klima', 'Yok']
const tapuDurumlari  = ['Kat Mülkiyeti', 'Kat İrtifakı', 'Hisseli Tapu', 'Arsa Tapulu', 'Müstakil Tapulu']

const sehirMerkezleri = {
  'İstanbul': [41.0082, 28.9784],
  'Ankara': [39.9334, 32.8597],
  'İzmir': [38.4237, 27.1428],
  'Antalya': [36.8969, 30.7133],
  'Muğla': [37.2153, 28.3636],
  'Bursa': [40.1885, 29.0610],
  'Adana': [37.0000, 35.3213],
  'Eskişehir': [39.7767, 30.5206],
  'Trabzon': [41.0027, 39.7168],
  'Kocaeli': [40.8533, 29.8815],
  'Mersin': [36.8121, 34.6415],
  'Konya': [37.8746, 32.4932],
  'Gaziantep': [37.0662, 37.3833],
}

const form = reactive({
  baslik: '', aciklama: '', fiyat: '', tur: '', mulk_tipi: '',
  sehir: '', ilce: '', mahalle: '', adres: '',
  koordinat_lat: '', koordinat_lng: '',
  oda_sayisi: '', banyo_sayisi: '', m2_brut: '', m2_net: '',
  kat: '', bina_kat: '', bina_yasi: '',
  isitma_tipi: '', aidat: '', tapu_durumu: '',
  aktif: true, one_cikan: false,
})

const hatalar = reactive({
  baslik: '', aciklama: '', fiyat: '', tur: '', mulk_tipi: '', sehir: '',
})

const fiyatOnizleme = computed(() => {
  const n = Number(form.fiyat)
  if (!form.fiyat || Number.isNaN(n) || n <= 0) return ''
  return new Intl.NumberFormat('tr-TR', {
    style: 'currency', currency: 'TRY',
    minimumFractionDigits: 0, maximumFractionDigits: 0,
  }).format(n)
})

function sehirSecildi() {
  const coords = sehirMerkezleri[form.sehir]
  if (coords && (!form.koordinat_lat || !form.koordinat_lng)) {
    form.koordinat_lat = coords[0]
    form.koordinat_lng = coords[1]
  }
}

function konumSecildi({ lat, lng }) {
  form.koordinat_lat = lat
  form.koordinat_lng = lng
}

function konumTemizle() {
  form.koordinat_lat = ''
  form.koordinat_lng = ''
}

function resmiKucult(dosya) {
  return new Promise((resolve, reject) => {
    const reader = new FileReader()
    reader.onload = (e) => {
      const img = new Image()
      img.onload = () => {
        const maxW = 1280
        let w = img.width
        let h = img.height
        if (w > maxW) {
          h = Math.round((h * maxW) / w)
          w = maxW
        }
        const canvas = document.createElement('canvas')
        canvas.width = w
        canvas.height = h
        const ctx = canvas.getContext('2d')
        ctx.drawImage(img, 0, 0, w, h)
        resolve(canvas.toDataURL('image/jpeg', 0.78))
      }
      img.onerror = reject
      img.src = e.target.result
    }
    reader.onerror = reject
    reader.readAsDataURL(dosya)
  })
}

async function dosyalarIisle(dosyalar) {
  if (!dosyalar.length) return
  if (fotoListesi.value.length >= 10) {
    toast?.('En fazla 10 fotoğraf ekleyebilirsiniz.', 'hata')
    return
  }

  fotoIsleniyor.value = true
  try {
    for (const dosya of dosyalar) {
      if (fotoListesi.value.length >= 10) break
      if (!dosya.type.startsWith('image/')) {
        toast?.(`"${dosya.name}" geçerli bir resim dosyası değil.`, 'hata')
        continue
      }
      if (dosya.size > 10 * 1024 * 1024) {
        toast?.(`"${dosya.name}" 10MB sınırını aşıyor.`, 'hata')
        continue
      }
      const dataUri = await resmiKucult(dosya)
      fotoListesi.value.push(dataUri)
    }
  } catch (_) {
    toast?.('Fotoğraf işlenirken bir sorun oluştu.', 'hata')
  } finally {
    fotoIsleniyor.value = false
    if (fotoDosyaInput.value) fotoDosyaInput.value.value = ''
  }
}

function fotografEkle(e) {
  dosyalarIisle(Array.from(e.target.files || []))
}

function surukleyipBirak(e) {
  surukleUzerinde.value = false
  dosyalarIisle(Array.from(e.dataTransfer.files || []))
}

function urlFotoEkle() {
  const val = yeniUrl.value.trim()
  if (!val) return
  if (fotoListesi.value.length >= 10) {
    toast?.('En fazla 10 fotoğraf ekleyebilirsiniz.', 'hata')
    return
  }
  try {
    const parsed = new URL(val)
    if (!['http:', 'https:'].includes(parsed.protocol)) throw new Error('protocol')
    fotoListesi.value.push(val)
    yeniUrl.value = ''
  } catch (_) {
    toast?.('Geçerli bir http/https fotoğraf adresi giriniz.', 'hata')
  }
}

async function dogrula() {
  let gecerli = true
  Object.keys(hatalar).forEach(k => { hatalar[k] = '' })

  if (!form.baslik.trim())   { hatalar.baslik    = 'İlan başlığı zorunludur.'; gecerli = false }
  if (!form.tur)             { hatalar.tur       = 'Lütfen Satılık veya Kiralık seçiniz.'; gecerli = false }
  if (!form.mulk_tipi)       { hatalar.mulk_tipi = 'Lütfen mülk tipini seçiniz.'; gecerli = false }
  if (form.fiyat === '' || Number(form.fiyat) <= 0) { hatalar.fiyat = 'Geçerli bir fiyat giriniz.'; gecerli = false }
  if (!form.aciklama.trim()) { hatalar.aciklama  = 'İlan açıklaması zorunludur.'; gecerli = false }
  if (!form.sehir.trim())    { hatalar.sehir     = 'Şehir bilgisi zorunludur.'; gecerli = false }

  if (!gecerli) {
    genelHata.value = 'Lütfen kırmızı işaretli zorunlu alanları doldurunuz.'
    await nextTick()
    hataKutusu.value?.scrollIntoView({ behavior: 'smooth', block: 'center' })
  }
  return gecerli
}

async function kaydet() {
  if (!(await dogrula())) return
  kaydediliyor.value = true
  genelHata.value    = ''

  try {
    const formData = new FormData()
    Object.entries(form).forEach(([k, v]) => {
      if (typeof v === 'boolean') {
        formData.append(k, v ? '1' : '0')
      } else if (v !== '' && v !== null && v !== undefined) {
        formData.append(k, v)
      }
    })
    if (fotoListesi.value.length) {
      formData.append('foto_urlleri', JSON.stringify(fotoListesi.value))
    }

    const res = await ilanStore.ilanOlustur(formData)
    toast?.('İlanınız başarıyla yayınlandı!', 'basarili')
    const yeniId = res?.data?.id
    if (yeniId) {
      router.push(`/ilanlar/${yeniId}`)
    } else {
      router.push('/panel/ilanlar')
    }
  } catch (err) {
    genelHata.value = err.response?.data?.mesaj || 'İlan kaydedilemedi. Lütfen tekrar deneyin.'
    if (err.response?.data?.hatalar) {
      Object.entries(err.response.data.hatalar).forEach(([k, v]) => {
        if (Object.prototype.hasOwnProperty.call(hatalar, k)) {
          hatalar[k] = Array.isArray(v) ? v[0] : v
        }
      })
    }
    await nextTick()
    hataKutusu.value?.scrollIntoView({ behavior: 'smooth', block: 'center' })
  } finally {
    kaydediliyor.value = false
  }
}
</script>

<style scoped>
.ilan-form-grid {
  display: grid;
  grid-template-columns: 1fr 310px;
  gap: 24px;
  align-items: start;
}

.bolum-no {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 26px;
  height: 26px;
  border-radius: 50%;
  background: var(--mavi);
  color: #fff;
  font-size: 0.85rem;
  font-weight: 800;
  margin-right: 8px;
}

.kapak-etiket {
  position: absolute;
  bottom: 6px;
  left: 6px;
  background: var(--mavi);
  color: #fff;
  font-size: 0.7rem;
  font-weight: 700;
  padding: 2px 7px;
  border-radius: 5px;
}

@media (max-width: 960px) {
  .ilan-form-grid {
    grid-template-columns: 1fr;
  }
}
</style>
