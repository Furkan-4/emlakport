<template>
  <div class="panel-duzen">
    <!-- Mobil Overlay -->
    <div
      v-if="sidebarAcik"
      class="panel-overlay"
      @click="sidebarAcik = false"
    ></div>

    <!-- Sidebar -->
    <aside class="panel-sidebar" :class="{ acik: sidebarAcik }">
      <div class="panel-sidebar__logo">
        <span>🏠</span>
        <span>{{ siteStore.ayarlar.site_adi || 'EmlakPort' }}</span>
      </div>

      <nav class="panel-sidebar__menu">
        <div class="panel-sidebar__menu-baslik">Ana Menü</div>
        <RouterLink
          to="/panel"
          class="panel-sidebar__link"
          exact-active-class="router-link-active"
          @click="sidebarAcik = false"
        >
          <span class="panel-sidebar__link-ikon">📊</span>
          Dashboard
        </RouterLink>
        <RouterLink
          to="/panel/ilanlar"
          class="panel-sidebar__link"
          active-class="router-link-active"
          @click="sidebarAcik = false"
        >
          <span class="panel-sidebar__link-ikon">📋</span>
          İlanlarım
        </RouterLink>
        <RouterLink
          to="/panel/ilan-ekle"
          class="panel-sidebar__link"
          active-class="router-link-active"
          @click="sidebarAcik = false"
        >
          <span class="panel-sidebar__link-ikon">➕</span>
          Yeni İlan Ekle
        </RouterLink>

        <div class="panel-sidebar__menu-baslik">CRM & Yönetim</div>
        <RouterLink
          to="/panel/talepler"
          class="panel-sidebar__link"
          active-class="router-link-active"
          @click="sidebarAcik = false"
        >
          <span class="panel-sidebar__link-ikon">📩</span>
          Müşteri Talepleri
        </RouterLink>
        <RouterLink
          to="/panel/ayarlar"
          class="panel-sidebar__link"
          active-class="router-link-active"
          @click="sidebarAcik = false"
        >
          <span class="panel-sidebar__link-ikon">⚙️</span>
          Profil & Ayarlar
        </RouterLink>

        <template v-if="authStore.emlakci?.rol === 'admin'">
          <div class="panel-sidebar__menu-baslik">Yönetici</div>
          <RouterLink
            to="/panel/admin"
            class="panel-sidebar__link"
            active-class="router-link-active"
            @click="sidebarAcik = false"
          >
            <span class="panel-sidebar__link-ikon">👑</span>
            Admin Yönetimi
          </RouterLink>
        </template>

        <div class="panel-sidebar__menu-baslik">Genel</div>
        <RouterLink to="/" class="panel-sidebar__link" @click="sidebarAcik = false">
          <span class="panel-sidebar__link-ikon">🌐</span>
          Siteyi Görüntüle
        </RouterLink>
      </nav>

      <div class="panel-sidebar__cikis">
        <div class="panel-sidebar__kullanici">
          <div style="font-size:0.75rem; color:rgba(255,255,255,0.55); margin-bottom:2px;">
            {{ authStore.emlakci?.unvan || 'Danışman' }}
          </div>
          <div style="font-size:0.9rem; color:var(--beyaz); font-weight:600;">
            {{ authStore.tamAd }}
          </div>
        </div>
        <button class="btn btn--tehlike btn--blok btn--kucuk" @click="cikisYap">
          🚪 Çıkış Yap
        </button>
      </div>
    </aside>

    <!-- Ana İçerik -->
    <div class="panel-icerik">
      <div class="panel-topbar">
        <div style="display:flex; align-items:center; gap:12px;">
          <button
            class="btn btn--ikincil btn--kucuk panel-mobil-toggle"
            @click="sidebarAcik = !sidebarAcik"
            aria-label="Menü"
          >☰</button>
          <h2 class="panel-topbar__baslik">{{ baslik }}</h2>
        </div>

        <div style="display:flex; align-items:center; gap:12px;">
          <slot name="topbar-actions" />
          <RouterLink to="/panel/ayarlar" class="panel-topbar__profil">
            <img
              v-if="authStore.emlakci?.foto_url"
              :src="authStore.emlakci.foto_url"
              :alt="authStore.tamAd"
              class="panel-topbar__avatar"
            />
            <span v-else>👤</span>
            <span class="panel-topbar__isim">{{ authStore.tamAd }}</span>
          </RouterLink>
        </div>
      </div>

      <main class="panel-main">
        <slot />
      </main>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore, useSiteStore } from '../store/index.js'

defineProps({
  baslik: {
    type: String,
    default: 'Panel',
  },
})

const router = useRouter()
const authStore = useAuthStore()
const siteStore = useSiteStore()
const sidebarAcik = ref(false)

async function cikisYap() {
  await authStore.cikis()
  router.push('/giris')
}
</script>

<style scoped>
.panel-overlay {
  display: none;
}

.panel-mobil-toggle {
  display: none;
}

.panel-sidebar__kullanici {
  padding: 12px;
  margin-bottom: 12px;
  background: rgba(255, 255, 255, 0.08);
  border-radius: 8px;
}

.panel-topbar__avatar {
  width: 30px;
  height: 30px;
  border-radius: 50%;
  object-fit: cover;
}

@media (max-width: 768px) {
  .panel-mobil-toggle {
    display: inline-flex;
  }
  .panel-overlay {
    display: block;
    position: fixed;
    inset: 0;
    background: rgba(0, 0, 0, 0.45);
    z-index: 90;
  }
  .panel-topbar__isim {
    display: none;
  }
}
</style>
