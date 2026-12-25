<template>
  <div id="emlak-app">
    <Navbar v-if="!isPanelRoute" />
    <router-view />
    <!-- Toast Bildirimleri -->
    <div class="toast-container" v-if="toast.visible">
      <div :class="['toast', `toast--${toast.type}`]">
        <span class="toast-icon">{{ toast.type === 'basarili' ? '✓' : '✕' }}</span>
        {{ toast.mesaj }}
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, provide, reactive, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import Navbar from './components/Navbar.vue'
import { useSiteStore } from './store/index.js'

const route = useRoute()
const siteStore = useSiteStore()

const isPanelRoute = computed(() =>
  route.path.startsWith('/panel') || route.path === '/giris'
)

const toast = reactive({ visible: false, mesaj: '', type: 'basarili', timer: null })

function gosterToast(mesaj, type = 'basarili', sure = 3200) {
  if (toast.timer) clearTimeout(toast.timer)
  toast.mesaj   = mesaj
  toast.type    = type
  toast.visible = true
  toast.timer   = setTimeout(() => { toast.visible = false }, sure)
}

provide('toast', gosterToast)

onMounted(() => {
  siteStore.ayarlariYukle()
})
</script>
