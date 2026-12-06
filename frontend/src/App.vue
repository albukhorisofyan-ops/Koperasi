<script setup>
import { RouterView, RouterLink, useRoute, useRouter } from 'vue-router'
import '@fontsource/caprasimo/400.css'
import '@fontsource/playfair-display/400.css'
import '@fontsource/playfair-display/600.css'
import '@fontsource/playfair-display/700.css'
import { logout } from '@/api/auth'

const route = useRoute()
const router = useRouter()

async function handleLogout() {
  await logout()
  router.push({ name: 'login' })
}
</script>

<template>
  <div class="app-layout">
    <header v-if="!['login', 'catalog'].includes(route.name)" class="app-header">
      <div class="header-content">
        <div class="brand">
          <span class="brand-name">KOPERASI</span>
        </div>
        <nav class="nav-links" aria-label="Navigasi utama">
          <RouterLink to="/" class="nav-link" active-class="active">Kasir</RouterLink>
          <RouterLink to="/products" class="nav-link" active-class="active">Kelola Barang</RouterLink>
          <RouterLink to="/transactions" class="nav-link" active-class="active">Riwayat Transaksi</RouterLink>
          <button type="button" class="logout-btn" @click="handleLogout">Keluar</button>
        </nav>
      </div>
    </header>

    <main class="app-main">
      <RouterView />
    </main>
  </div>
</template>

<style>
/* Global reset & typography */
body {
  margin: 0;
  padding: 0;
  background-color: #ede6dd;
  color: #1b1416;
  font-family: 'Playfair Display', Georgia, serif;
  -webkit-font-smoothing: antialiased;
}
</style>

<style scoped>
.app-layout {
  min-height: 100vh;
  display: flex;
  flex-direction: column;
  background-color: #ede6dd;
}

.app-header {
  background-color: #f8f5f0;
  border-bottom: 1px solid #dfd6cb;
  position: sticky;
  top: 0;
  z-index: 20;
}

.header-content {
  max-width: 1240px;
  margin: 0 auto;
  padding: 12px 20px;
  min-height: 64px;
  box-sizing: border-box;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
}

.brand {
  display: flex;
  align-items: center;
}

.brand-name {
  font-family: 'Caprasimo', 'Playfair Display', Georgia, serif;
  font-size: 1.55rem;
  font-weight: 400;
  letter-spacing: 0.02em;
  color: #6e1f2f;
  line-height: 1;
}

.nav-links {
  display: flex;
  align-items: center;
  gap: 20px;
  flex-wrap: wrap;
}

.nav-link {
  text-decoration: none;
  color: #9a8f89;
  font-family: 'Playfair Display', Georgia, serif;
  font-size: 0.9rem;
  font-weight: 600;
  padding: 4px 2px;
  transition: color 0.2s ease, font-size 0.2s ease;
}

.nav-link:hover {
  color: #6e1f2f;
}

.nav-link.active {
  color: #1b1416;
  font-size: 1.08rem;
  font-weight: 700;
}

.logout-btn {
  border: 1px solid #6e1f2f;
  background-color: #6e1f2f;
  color: #f8f5f0;
  font-family: 'Playfair Display', Georgia, serif;
  font-size: 0.875rem;
  font-weight: 600;
  padding: 7px 16px;
  border-radius: 999px;
  cursor: pointer;
  transition: background-color 0.2s ease, border-color 0.2s ease;
}

.logout-btn:hover {
  background-color: #561624;
  border-color: #561624;
}

.app-main {
  flex: 1;
}

@media (max-width: 720px) {
  .header-content {
    flex-direction: column;
    align-items: flex-start;
    gap: 10px;
    padding: 12px 16px;
  }

  .nav-links {
    width: 100%;
    gap: 14px;
    justify-content: space-between;
  }

  .nav-link {
    font-size: 0.85rem;
  }

  .nav-link.active {
    font-size: 0.98rem;
  }
}

@media (prefers-reduced-motion: reduce) {
  .nav-link,
  .logout-btn {
    transition: none;
  }
}
</style>
