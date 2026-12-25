<template>
  <PanelLayout baslik="Yeni İlan Ekle">
    <template #topbar-actions>
      <RouterLink to="/panel/ilanlar" class="btn btn--ikincil btn--kucuk">← İlanlarım</RouterLink>
    </template>

    <div v-if="genelHata" class="hata-alert mb-3">⚠️ {{ genelHata }}</div>

    <form @submit.prevent="kaydet" enctype="multipart/form-data">
      <div class="ilan-form-grid">
        <!-- Sol: Form Alanları -->
        <div>
          <!-- Temel Bilgiler -->
          <div class="detay-kutu">
            <h2 class="detay-kutu__baslik">Temel Bilgiler</h2>

            <div class="form-grup">
              <label>İlan Başlığı <span style="color:red">*</span></label>
              <input
                type="text"
                :class="['form-input', { hata: hatalar.baslik }]"
                v-model="form.baslik"
                placeholder="Örn: Kadıköy'de 3+1 Deniz Manzaralı Daire"
                maxlength="255"
              />
              <span class="form-hata-mesaj">{{ hatalar.baslik }}</span>
            </div>

            <div class="form-satir">
              <div class="form-grup">
                <label>İlan Türü <span style="color:red">*</span></label>
                <select :class="['form-select', { hata: hatalar.tur }]" v-model="form.tur">
                  <option value="">Seçiniz</option>
                  <option value="satilik">Satılık</option>
                  <option value="kiralik">Kiralık</option>
                </select>
                <span class="form-hata-mesaj">{{ hatalar.tur }}</span>
              </div>
              <div class="form-grup">
                <label>Mülk Tipi <span style="color:red">*</span></label>
                <select :class="['form-select', { hata: hatalar.mulk_tipi }]" v-model="form.mulk_tipi">
                  <option value="">Seçiniz</option>
                  <option value="daire">Daire</option>
                  <option value="villa">Villa</option>
                  <option value="arsa">Arsa</option>
                  <option value="isyeri">İş Yeri</option>
                  <option value="mustakil">Müstakil Ev</option>
                  <option value="yazlik">Yazlık</option>
                </select>
                <span class="form-hata-mesaj">{{ hatalar.mulk_tipi }}</span>
              </div>
            </div>

            <div class="form-grup">
              <label>Fiyat (₺) <span style="color:red">*</span></label>
              <input
                type="number"
                :class="['form-input', { hata: hatalar.fiyat }]"
                v-model="form.fiyat"
                placeholder="Örn: 8500000"
                min="0"
              />
              <span class="form-hata-mesaj">{{ hatalar.fiyat }}</span>
            </div>

            <div class="form-grup">
              <label>Açıklama <span style="color:red">*</span></label>
              <textarea
                :class="['form-textarea', { hata: hatalar.aciklama }]"
                v-model="form.aciklama"
                placeholder="Mülk hakkında detaylı bilgi, ulaşım, çevre özellikleri..."
                rows="6"
              ></textarea>
              <span class="form-hata-mesaj">{{ hatalar.aciklama }}</span>
            </div>
          </div>

          <!-- Konum Bilgileri -->
          <div class="detay-kutu" style="margin-top:20px;">
            <h2 class="detay-kutu__baslik">Konum Bilgileri</h2>

            <div class="form-satir">
              <div class="form-grup">
                <label>Şehir <span style="color:red">*</span></label>
                <input
                  type="text"
                  :class="['form-input', { hata: hatalar.sehir }]"
                  v-model="form.sehir"
                  placeholder="İstanbul"
                />
                <span class="form-hata-mesaj">{{ hatalar.sehir }}</span>
              </div>
              <div class="form-grup">
                <label>İlçe</label>
                <input type="text" class="form-input" v-model="form.ilce" placeholder="Kadıköy" />
              </div>
            </div>

            <div class="form-satir">
              <div class="form-grup">
                <label>Mahalle</label>
                <input type="text" class="form-input" v-model="form.mahalle" placeholder="Moda Mahallesi" />
              </div>
              <div class="form-grup">
                <label>Açık Adres</label>
                <input type="text" class="form-input" v-model="form.adres" placeholder="Cadde / Sokak" />
              </div>
            </div>

            <div class="form-satir">
              <div class="form-grup">
                <label>Enlem (Latitude - İsteğe Bağlı)</label>
                <input type="number" step="any" class="form-input" v-model="form.koordinat_lat" placeholder="41.0082" />
              </div>
              <div class="form-grup">
                <label>Boylam (Longitude - İsteğe Bağlı)</label>
                <input type="number" step="any" class="form-input" v-model="form.koordinat_lng" placeholder="28.9784" />
              </div>
            </div>
          </div>

          <!-- Mülk Özellikleri -->
          <div class="detay-kutu" style="margin-top:20px;">
            <h2 class="detay-kutu__baslik">Mülk Özellikleri</h2>

            <div class="form-satir form-satir--uc">
              <div class="form-grup">
                <label>Oda Sayısı</label>
                <select class="form-select" v-model="form.oda_sayisi">
                  <option value="">Seçiniz</option>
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
                  <option value="Doğalgaz">Doğalgaz</option>
                  <option value="Merkezi">Merkezi</option>
                  <option value="Kombi">Kombi</option>
                  <option value="Soba">Soba</option>
                  <option value="Yerden Isıtma">Yerden Isıtma</option>
                  <option value="Klima">Klima</option>
                  <option value="Yok">Isıtma Yok</option>
                </select>
              </div>
              <div class="form-grup">
                <label>Aidat (₺/ay)</label>
                <input type="number" class="form-input" v-model="form.aidat" min="0" />
              </div>
            </div>

            <div class="form-grup">
              <label>Tapu Durumu</label>
              <select class="form-select" v-model="form.tapu_durumu">
                <option value="">Seçiniz</option>
                <option value="Kat Mülkiyeti">Kat Mülkiyeti</option>
                <option value="Kat İrtifakı">Kat İrtifakı</option>
                <option value="Hisseli Tapu">Hisseli Tapu</option>
                <option value="Arsa Tapulu">Arsa Tapulu</option>
                <option value="Müstakil Tapulu">Müstakil Tapulu</option>
              </select>
            </div>
          </div>

          <!-- Fotoğraflar -->
          <div class="detay-kutu" style="margin-top:20px;">
            <h2 class="detay-kutu__baslik">Fotoğraflar</h2>

            <div
              class="foto-yukle"
              :class="{ 'surukle-uzerinde': surukleUzerinde }"
              @click="fotoDosyaInput.click()"
              @dragover.prevent="surukleUzerinde = true"
              @dragleave="surukleUzerinde = false"
              @drop.prevent="surukleyipBirak"
            >
              <div class="foto-yukle__ikon">📷</div>
              <div class="foto-yukle__metin">Bilgisayardan fotoğraf eklemek için tıklayın veya sürükleyin</div>
              <div class="foto-yukle__alt-metin">JPG, PNG, WebP — Maks. 5MB / fotoğraf</div>
            </div>

            <input
              ref="fotoDosyaInput"
              type="file"
              multiple
              accept="image/jpeg,image/png,image/webp"
              style="display:none;"
              @change="fotografEkle"
            />

            <!-- URL ile fotoğraf ekleme -->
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

            <!-- Önizleme -->
            <div v-if="onizlemeler.length || fotoUrlleri.length" class="foto-onizleme-grid">
              <div v-for="(onizleme, index) in onizlemeler" :key="`dosya-${index}`" class="foto-onizleme">
                <img :src="onizleme" :alt="`Fotoğraf ${index + 1}`" />
                <button class="foto-onizleme__sil" @click.prevent="fotografKaldir(index)">✕</button>
              </div>
              <div v-for="(url, index) in fotoUrlleri" :key="`url-${index}`" class="foto-onizleme">
                <img :src="url" :alt="`URL Fotoğraf ${index + 1}`" />
                <button class="foto-onizleme__sil" @click.prevent="fotoUrlleri.splice(index, 1)">✕</button>
              </div>
            </div>
            <p v-if="onizlemeler.length || fotoUrlleri.length" class="form-ipucu mt-1">
              Toplam {{ onizlemeler.length + fotoUrlleri.length }} fotoğraf eklenecek
            </p>
          </div>
        </div>

        <!-- Sağ: Ayarlar -->
        <div>
          <div class="detay-kutu" style="position:sticky; top:90px;">
            <h2 class="detay-kutu__baslik">Yayın Ayarları</h2>

            <div class="form-grup">
              <label style="display:flex; align-items:center; gap:10px; cursor:pointer;">
                <input type="checkbox" v-model="form.aktif" style="width:18px; height:18px; accent-color:var(--mavi);" />
                <span>İlanı Yayınla (Aktif)</span>
              </label>
              <span class="form-ipucu">İşaretliyse ilan hemen yayına girer.</span>
            </div>

            <div class="form-grup">
              <label style="display:flex; align-items:center; gap:10px; cursor:pointer;">
                <input type="checkbox" v-model="form.one_cikan" style="width:18px; height:18px; accent-color:#f9a825;" />
                <span>Öne Çıkan</span>
              </label>
              <span class="form-ipucu">Anasayfada öne çıkan bölümünde gösterilir.</span>
            </div>

            <div style="border-top:1px solid var(--gri-acik); padding-top:16px; margin-top:8px;">
              <button type="submit" class="btn btn--birincil btn--blok btn--buyuk" :disabled="kaydediliyor">
                <span v-if="kaydediliyor">⏳ Kaydediliyor...</span>
                <span v-else>✅ İlanı Kaydet</span>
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
import { ref, reactive, inject } from 'vue'
import { useRouter } from 'vue-router'
import { useIlanStore } from '../../store/index.js'
import PanelLayout from '../../components/PanelLayout.vue'

const router    = useRouter()
const ilanStore = useIlanStore()
const toast     = inject('toast')

const kaydediliyor    = ref(false)
const genelHata       = ref('')
const surukleUzerinde = ref(false)
const fotoDosyaInput  = ref(null)
const seciliFotolar   = ref([])
const onizlemeler     = ref([])
const yeniUrl         = ref('')
const fotoUrlleri     = ref([])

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

function fotografEkle(e) {
  dosyalarIisle(Array.from(e.target.files || []))
}

function surukleyipBirak(e) {
  surukleUzerinde.value = false
  const dosyalar = Array.from(e.dataTransfer.files || []).filter(f => f.type.startsWith('image/'))
  dosyalarIisle(dosyalar)
}

function dosyalarIisle(dosyalar) {
  dosyalar.forEach(dosya => {
    if (dosya.size > 5 * 1024 * 1024) {
      toast?.(`"${dosya.name}" 5MB sınırını aşıyor.`, 'hata')
      return
    }
    seciliFotolar.value.push(dosya)
    const reader = new FileReader()
    reader.onload = (e) => onizlemeler.value.push(e.target.result)
    reader.readAsDataURL(dosya)
  })
}

function fotografKaldir(index) {
  seciliFotolar.value.splice(index, 1)
  onizlemeler.value.splice(index, 1)
}

function urlFotoEkle() {
  const val = yeniUrl.value.trim()
  if (!val) return
  try {
    new URL(val)
    fotoUrlleri.value.push(val)
    yeniUrl.value = ''
  } catch (_) {
    toast?.('Geçerli bir fotoğraf URL adresi giriniz.', 'hata')
  }
}

function dogrula() {
  let gecerli = true
  Object.keys(hatalar).forEach(k => { hatalar[k] = '' })

  if (!form.baslik.trim())   { hatalar.baslik    = 'Başlık zorunludur.'; gecerli = false }
  if (!form.aciklama.trim()) { hatalar.aciklama  = 'Açıklama zorunludur.'; gecerli = false }
  if (form.fiyat === '' || Number(form.fiyat) < 0) { hatalar.fiyat = 'Geçerli bir fiyat giriniz.'; gecerli = false }
  if (!form.tur)             { hatalar.tur       = 'İlan türü seçiniz.'; gecerli = false }
  if (!form.mulk_tipi)       { hatalar.mulk_tipi = 'Mülk tipi seçiniz.'; gecerli = false }
  if (!form.sehir.trim())    { hatalar.sehir     = 'Şehir zorunludur.'; gecerli = false }

  return gecerli
}

async function kaydet() {
  if (!dogrula()) return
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
    seciliFotolar.value.forEach(dosya => {
      formData.append('fotolar[]', dosya)
    })
    if (fotoUrlleri.value.length) {
      formData.append('foto_urlleri', JSON.stringify(fotoUrlleri.value))
    }

    await ilanStore.ilanOlustur(formData)
    toast?.('İlan başarıyla oluşturuldu!', 'basarili')
    router.push('/panel/ilanlar')
  } catch (err) {
    genelHata.value = err.response?.data?.mesaj || 'İlan kaydedilemedi.'
    if (err.response?.data?.hatalar) {
      Object.entries(err.response.data.hatalar).forEach(([k, v]) => {
        if (Object.prototype.hasOwnProperty.call(hatalar, k)) {
          hatalar[k] = Array.isArray(v) ? v[0] : v
        }
      })
    }
  } finally {
    kaydediliyor.value = false
  }
}
</script>

<style scoped>
.ilan-form-grid {
  display: grid;
  grid-template-columns: 1fr 320px;
  gap: 24px;
  align-items: start;
}

@media (max-width: 960px) {
  .ilan-form-grid {
    grid-template-columns: 1fr;
  }
}
</style>
