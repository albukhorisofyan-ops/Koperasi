<script setup>
import { computed } from 'vue'
import { RouterView, RouterLink, useRoute, useRouter } from 'vue-router'
import '@fontsource/caprasimo/400.css'
import '@fontsource/playfair-display/400.css'
import '@fontsource/playfair-display/600.css'
import '@fontsource/playfair-display/700.css'
import { logout } from '@/api/auth'
import AdminBackdrop from '@/components/AdminBackdrop.vue'
import ThemeSwitcher from '@/components/ThemeSwitcher.vue'
import { useTheme } from '@/composables/useTheme'

const { activeTheme } = useTheme()
const route = useRoute()
const router = useRouter()

const showAdminChrome = computed(() => !['login', 'catalog'].includes(route.name))

async function handleLogout() {
  await logout()
  router.push({ name: 'login' })
}
</script>

<template>
  <div class="app-layout" :data-theme="activeTheme">
    <AdminBackdrop v-if="showAdminChrome" />

    <header v-if="showAdminChrome" class="app-header">
      <div class="header-content">
        <div class="brand">
          <span class="brand-name">KOPERASI</span>
        </div>

        <div class="header-actions">
          <nav class="nav-links" aria-label="Navigasi utama">
            <RouterLink to="/" class="nav-link" exact-active-class="active">Kasir</RouterLink>
            <RouterLink to="/products" class="nav-link" active-class="active">Kelola Barang</RouterLink>
            <RouterLink to="/transactions" class="nav-link" active-class="active">Riwayat Transaksi</RouterLink>
          </nav>

          <div class="header-tools">
            <ThemeSwitcher />
            <button type="button" class="logout-btn" @click="handleLogout">Keluar</button>
          </div>
        </div>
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
  background-color: #f8f5f0;
  color: #1b1416;
  font-family: 'Playfair Display', Georgia, serif;
  -webkit-font-smoothing: antialiased;
}
</style>

<style scoped>
.app-layout {
  position: relative;
  isolation: isolate;
  min-height: 100vh;
  display: flex;
  flex-direction: column;
  background-color: var(--page-bg);
  color: var(--ink);
  font-family: 'Playfair Display', Georgia, serif;
  transition: background-color 300ms ease;
}

.app-header {
  position: relative;
  z-index: 2;
  background: transparent;
}

.header-content {
  max-width: 1240px;
  margin: 0 auto;
  padding: clamp(20px, 3vw, 32px) 20px 14px;
  box-sizing: border-box;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 24px;
}

.brand {
  display: flex;
  align-items: center;
  min-width: 0;
}

.brand-name {
  color: var(--header-text);
  font-family: var(--font-display);
  font-size: clamp(1.7rem, 3vw, 2.15rem);
  font-weight: 700;
  line-height: 1;
  letter-spacing: -0.01em;
  transition: color 300ms ease;
}

.header-actions {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  gap: clamp(16px, 2vw, 28px);
  flex: 1;
}

.nav-links {
  display: flex;
  align-items: center;
  gap: clamp(16px, 2vw, 26px);
  flex-wrap: wrap;
}

.nav-link {
  padding: 4px 0;
  color: var(--header-text);
  opacity: 0.78;
  font-family: 'Playfair Display', Georgia, serif;
  font-size: 0.9rem;
  font-weight: 600;
  text-decoration: none;
  white-space: nowrap;
  transition:
    opacity 200ms ease,
    color 300ms ease,
    font-size 200ms ease;
}

.nav-link:hover {
  opacity: 1;
}

.nav-link.active {
  opacity: 1;
  font-size: 1.1rem;
  font-weight: 700;
}

.header-tools {
  display: flex;
  align-items: center;
  gap: 12px;
  flex: 0 0 auto;
}

.logout-btn {
  padding: 9px 18px;
  border: 2px solid #1b1416;
  border-radius: 999px;
  background-color: var(--accent);
  color: var(--on-accent);
  font-family: 'Playfair Display', Georgia, serif;
  font-size: 0.875rem;
  font-weight: 700;
  line-height: 1.2;
  cursor: pointer;
  transition:
    background-color 300ms ease,
    color 300ms ease,
    filter 180ms ease;
}

.logout-btn:hover {
  filter: brightness(0.95);
}

.logout-btn:focus-visible {
  outline: 2px solid var(--header-text);
  outline-offset: 3px;
}

.app-main {
  position: relative;
  z-index: 1;
  flex: 1;
}

@media (max-width: 900px) {
  .header-content {
    flex-wrap: wrap;
    gap: 14px 24px;
  }

  .header-actions {
    flex-wrap: wrap;
  }
}

@media (max-width: 760px) {
  .header-content {
    flex-direction: column;
    align-items: flex-start;
    gap: 14px;
    padding: 18px 16px 8px;
  }

  .brand-name {
    font-size: 1.65rem;
  }

  .header-actions {
    width: 100%;
    flex-direction: column;
    align-items: stretch;
    gap: 12px;
  }

  .nav-links {
    width: 100%;
    justify-content: space-between;
    gap: 10px;
  }

  .nav-link {
    font-size: 0.85rem;
  }

  .nav-link.active {
    font-size: 1rem;
  }

  .header-tools {
    justify-content: flex-end;
  }
}

@media (prefers-reduced-motion: reduce) {
  .app-layout,
  .brand-name,
  .nav-link,
  .logout-btn {
    transition: none;
  }
}
</style>
