import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore, useSiteStore } from '../store/index.js'

const Anasayfa      = () => import('../views/Anasayfa.vue')
const Ilanlar       = () => import('../views/Ilanlar.vue')
const IlanDetay     = () => import('../views/IlanDetay.vue')
const Favoriler     = () => import('../views/Favoriler.vue')
const Giris         = () => import('../views/auth/Giris.vue')
const PanelAnasayfa = () => import('../views/panel/PanelAnasayfa.vue')
const PanelIlanlar  = () => import('../views/panel/PanelIlanlar.vue')
const IlanEkle      = () => import('../views/panel/IlanEkle.vue')
const IlanDuzenle   = () => import('../views/panel/IlanDuzenle.vue')
const PanelTalepler = () => import('../views/panel/PanelTalepler.vue')
const PanelAyarlar  = () => import('../views/panel/PanelAyarlar.vue')
const PanelAdmin    = () => import('../views/panel/PanelAdmin.vue')

const routes = [
  {
    path: '/',
    name: 'Anasayfa',
    component: Anasayfa,
    meta: { title: 'Anasayfa' },
  },
  {
    path: '/ilanlar',
    name: 'Ilanlar',
    component: Ilanlar,
    meta: { title: 'İlanlar' },
  },
  {
    path: '/ilanlar/:id',
    name: 'IlanDetay',
    component: IlanDetay,
    meta: { title: 'İlan Detayı' },
  },
  {
    path: '/favoriler',
    name: 'Favoriler',
    component: Favoriler,
    meta: { title: 'Favori İlanlarım' },
  },
  {
    path: '/giris',
    name: 'Giris',
    component: Giris,
    meta: { title: 'Emlakçı Girişi', guestOnly: true },
  },
  {
    path: '/panel',
    name: 'PanelAnasayfa',
    component: PanelAnasayfa,
    meta: { title: 'Panel - Dashboard', requiresAuth: true },
  },
  {
    path: '/panel/ilanlar',
    name: 'PanelIlanlar',
    component: PanelIlanlar,
    meta: { title: 'Panel - İlanlarım', requiresAuth: true },
  },
  {
    path: '/panel/ilan-ekle',
    name: 'IlanEkle',
    component: IlanEkle,
    meta: { title: 'Panel - İlan Ekle', requiresAuth: true },
  },
  {
    path: '/panel/ilanlar/:id/duzenle',
    name: 'IlanDuzenle',
    component: IlanDuzenle,
    meta: { title: 'Panel - İlan Düzenle', requiresAuth: true },
  },
  {
    path: '/panel/talepler',
    name: 'PanelTalepler',
    component: PanelTalepler,
    meta: { title: 'Panel - Müşteri Talepleri', requiresAuth: true },
  },
  {
    path: '/panel/ayarlar',
    name: 'PanelAyarlar',
    component: PanelAyarlar,
    meta: { title: 'Panel - Profil & Ayarlar', requiresAuth: true },
  },
  {
    path: '/panel/admin',
    name: 'PanelAdmin',
    component: PanelAdmin,
    meta: { title: 'Yönetim Paneli (Admin)', requiresAuth: true, requiresAdmin: true },
  },
  {
    path: '/:pathMatch(.*)*',
    redirect: '/',
  },
]

const router = createRouter({
  history: createWebHistory(),
  routes,
  scrollBehavior(to, from, savedPosition) {
    if (savedPosition) return savedPosition
    return { top: 0, behavior: 'smooth' }
  },
})

router.beforeEach((to, from, next) => {
  const siteStore = useSiteStore()
  const siteAdi = siteStore.ayarlar.site_adi || 'EmlakPort'
  document.title = to.meta.title ? `${to.meta.title} | ${siteAdi}` : siteAdi

  const authStore = useAuthStore()

  if (to.meta.requiresAuth && !authStore.isLoggedIn) {
    return next({ name: 'Giris', query: { redirect: to.fullPath } })
  }

  if (to.meta.requiresAdmin && authStore.emlakci?.rol !== 'admin') {
    return next({ name: 'PanelAnasayfa' })
  }

  if (to.meta.guestOnly && authStore.isLoggedIn) {
    return next({ name: 'PanelAnasayfa' })
  }

  next()
})

export default router
