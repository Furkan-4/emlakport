<template>
  <nav class="navbar">
    <div class="container">
      <div class="navbar__inner">
        <!-- Logo -->
        <RouterLink to="/" class="navbar__logo">
          <span class="navbar__logo-ikon">🏠</span>
          {{ siteStore.ayarlar.site_adi || 'EmlakPort' }}
        </RouterLink>

        <!-- Hamburger (mobil) -->
        <button
          class="navbar__hamburger"
          @click="menuAcik = !menuAcik"
          aria-label="Menüyü aç"
        >
          <span></span>
          <span></span>
          <span></span>
        </button>

        <!-- Menü -->
        <div :class="['navbar__menu', { acik: menuAcik }]">
          <RouterLink to="/" class="navbar__link" @click="menuKapat">Anasayfa</RouterLink>
          <RouterLink to="/ilanlar" class="navbar__link" @click="menuKapat">İlanlar</RouterLink>
          <RouterLink to="/ilanlar?gorunum=harita" class="navbar__link" @click="menuKapat">🗺️ Harita</RouterLink>
          <RouterLink to="/favoriler" class="navbar__link" @click="menuKapat">
            ❤️ Favoriler
            <span v-if="siteStore.favoriSayisi > 0" class="fav-badge">{{ siteStore.favoriSayisi }}</span>
          </RouterLink>

          <template v-if="authStore.isLoggedIn">
            <RouterLink to="/panel/ilan-ekle" class="navbar__btn-ilan" @click="menuKapat">
              + İlan Ver
            </RouterLink>
            <RouterLink to="/panel" class="navbar__link" @click="menuKapat">
              Panelim
            </RouterLink>
            <button class="navbar__btn-giris" @click="cikisYap">Çıkış</button>
          </template>
          <template v-else>
            <RouterLink to="/giris" class="navbar__link" @click="menuKapat">
              Giriş Yap
            </RouterLink>
            <RouterLink to="/giris?tab=kayit&redirect=/panel/ilan-ekle" class="navbar__btn-ilan" @click="menuKapat">
              + Ücretsiz İlan Ver
            </RouterLink>
          </template>
        </div>
      </div>
    </div>
  </nav>
</template>

<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore, useSiteStore } from '../store/index.js'

const router    = useRouter()
const authStore = useAuthStore()
const siteStore = useSiteStore()
const menuAcik  = ref(false)

function menuKapat() {
  menuAcik.value = false
}

async function cikisYap() {
  await authStore.cikis()
  menuKapat()
  router.push('/')
}
</script>

<style scoped>
.fav-badge {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-width: 20px;
  height: 20px;
  padding: 0 6px;
  border-radius: 999px;
  background: var(--turuncu);
  color: #fff;
  font-size: 0.72rem;
  font-weight: 700;
  margin-left: 4px;
}

.navbar__btn-ilan {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  padding: 8px 16px;
  border-radius: 8px;
  background: var(--turuncu);
  color: #ffffff !important;
  border: none;
  cursor: pointer;
  font-weight: 700;
  font-size: 0.88rem;
  line-height: 1.2;
  transition: background 0.2s ease, transform 0.2s ease;
  white-space: nowrap;
  flex-shrink: 0;
}

.navbar__btn-ilan:hover {
  background: var(--turuncu-acik);
  transform: translateY(-1px);
}
</style>
