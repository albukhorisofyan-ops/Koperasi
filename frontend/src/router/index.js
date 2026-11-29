import { createRouter, createWebHistory } from 'vue-router'
import { getToken, setUnauthorizedHandler } from '@/api/client'
import LoginView from '@/views/LoginView.vue'
import CatalogView from '@/views/CatalogView.vue'
import CashierView from '@/views/CashierView.vue'
import DemoView from '@/views/DemoView.vue'
import HistoryView from '@/views/HistoryView.vue'
import ManageProductsView from '@/views/ManageProductsView.vue'

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    {
      path: '/katalog',
      name: 'catalog',
      component: CatalogView,
    },
    {
      path: '/login',
      name: 'login',
      component: LoginView,
    },
    {
      path: '/',
      name: 'cashier',
      component: CashierView,
      meta: { requiresAuth: true },
    },
    {
      path: '/products',
      name: 'manage-products',
      component: ManageProductsView,
      meta: { requiresAuth: true },
    },
    {
      path: '/transactions',
      name: 'transactions',
      component: HistoryView,
      meta: { requiresAuth: true },
    },
    {
      path: '/demo',
      name: 'demo-edge-case',
      component: DemoView,
      meta: { requiresAuth: true },
    },
  ],
})

// Penjaga rute: halaman kasir hanya bisa dibuka setelah login.
router.beforeEach((to) => {
  const loggedIn = !!getToken()

  if (to.meta.requiresAuth && !loggedIn) {
    return { name: 'login', query: { redirect: to.fullPath } }
  }

  if (to.name === 'login' && loggedIn) {
    return { name: 'cashier' }
  }
})

// Jika server menjawab 401 (sesi habis), kembali ke halaman login.
setUnauthorizedHandler(() => {
  if (router.currentRoute.value.name !== 'login') {
    router.push({
      name: 'login',
      query: { redirect: router.currentRoute.value.fullPath },
    })
  }
})

export default router