<script setup>
import { computed, onMounted, onUnmounted, reactive, ref } from 'vue'
import '@fontsource/caprasimo/400.css'
import '@fontsource/permanent-marker/400.css'
import '@fontsource/playfair-display/400.css'
import '@fontsource/playfair-display/600.css'
import '@fontsource/playfair-display/700.css'
import { apiClient } from '@/api/client'
import { publicCheckoutApi } from '@/api/publicCheckout'
import { CATEGORIES, resolveProductCategory } from '@/data/productCategories'
import ProductImage from '@/utils/productImage'

const THEME_STORAGE_KEY = 'koperasi.catalog.theme'
const THEMES = [
  {
    id: 'biru-lime',
    name: 'Biru Lime',
    swatches: ['#1E45FB', '#CDF22B', '#F1FACB'],
  },
  {
    id: 'marun-krem',
    name: 'Marun Krem',
    swatches: ['#6E1F2F', '#EDE6DD', '#EDE6DD'],
  },
  {
    id: 'aegean-scarlet',
    name: 'Aegean Scarlet',
    swatches: ['#1664B0', '#D21624', '#EFE8DE'],
  },

  {
    id: 'abu-slate',
    name: 'Abu Slate',
    swatches: ['#C4C4C4', '#7A86A8', '#EDEDED'],
  },
]

function readStoredTheme() {
  try {
    const stored = window.localStorage.getItem(THEME_STORAGE_KEY)
    return THEMES.some((theme) => theme.id === stored) ? stored : 'biru-lime'
  } catch {
    return 'biru-lime'
  }
}

const activeTheme = ref(readStoredTheme())
const themePanelOpen = ref(false)
const themeControls = ref(null)
const themeTrigger = ref(null)

function toggleThemePanel() {
  themePanelOpen.value = !themePanelOpen.value
}

function selectTheme(theme) {
  activeTheme.value = theme.id
  themePanelOpen.value = false

  try {
    window.localStorage.setItem(THEME_STORAGE_KEY, theme.id)
  } catch {
    // localStorage bisa tidak tersedia; tema tetap berlaku di halaman ini.
  }
}

function handleOutsidePointer(event) {
  if (!themePanelOpen.value) return

  if (themeControls.value && !themeControls.value.contains(event.target)) {
    themePanelOpen.value = false
  }
}

function handleEscape(event) {
  if (event.key !== 'Escape' || !themePanelOpen.value) return

  themePanelOpen.value = false
  themeTrigger.value?.focus()
}

const products = ref([])
const search = ref('')
const loading = ref(true)
const errorMessage = ref('')
const activeCategory = ref(CATEGORIES[0])
const heroStates = reactive({})
let timer = null

const activeHeroSlug = computed(() => activeCategory.value.slug)
const heroVisible = computed(() => heroStates[activeHeroSlug.value] === 'loaded')

async function loadProducts() {
  try {
    const data = await apiClient('/products')
    products.value = Array.isArray(data) ? data : (data?.data ?? [])
    errorMessage.value = ''
  } catch (error) {
    errorMessage.value = error.message || 'Gagal memuat daftar barang'
  } finally {
    loading.value = false
  }
}

function heroSrc(slug) {
  return `/images/hero/${slug}.png`
}

function preloadHeroes() {
  CATEGORIES.forEach((category) => {
    const image = new Image()
    image.onload = () => {
      heroStates[category.slug] = 'loaded'
    }
    image.onerror = () => {
      heroStates[category.slug] = 'failed'
    }
    image.src = heroSrc(category.slug)
  })
}

function markHeroFailed(slug) {
  heroStates[slug] = 'failed'
}

function selectCategory(category) {
  activeCategory.value = category
}

onMounted(() => {
  preloadHeroes()
  loadProducts()
  document.addEventListener('pointerdown', handleOutsidePointer)
  document.addEventListener('keydown', handleEscape)
  // Perbarui stok otomatis tiap 30 detik.
  timer = setInterval(loadProducts, 30000)
})

onUnmounted(() => {
  if (timer) clearInterval(timer)
  document.removeEventListener('pointerdown', handleOutsidePointer)
  document.removeEventListener('keydown', handleEscape)
})

const categorizedProducts = computed(() =>
  products.value.map((product) => ({
    ...product,
    resolvedCategory: resolveProductCategory(product),
  })),
)

const filtered = computed(() => {
  const keyword = search.value.trim().toLowerCase()
  const category = activeCategory.value.label

  return categorizedProducts.value.filter((product) => {
    const matchesCategory = category === 'Semua Produk' || product.resolvedCategory === category
    const matchesSearch = !keyword || product.name.toLowerCase().includes(keyword)

    return matchesCategory && matchesSearch
  })
})

function formatRupiah(value) {
  return 'Rp ' + Number(value).toLocaleString('id-ID')
}

const MAX_ITEM_QUANTITY = 5
const MAX_CART_TYPES = 5

const cart = ref([])
const cartOpen = ref(false)
const isPurchasing = ref(false)
const purchaseResult = ref(null)
const purchaseError = ref('')

const cartItemCount = computed(() =>
  cart.value.reduce((total, item) => total + item.quantity, 0),
)

const cartTotal = computed(() =>
  cart.value.reduce((total, item) => total + item.price * item.quantity, 0),
)

function isOutOfStock(product) {
  return Number(product?.stock) <= 0
}

function maxQuantityForProduct(product) {
  const stock = Number(product?.stock)
  if (!Number.isFinite(stock)) return MAX_ITEM_QUANTITY
  return Math.min(MAX_ITEM_QUANTITY, Math.max(0, stock))
}

function itemMaxQuantity(item) {
  const currentProduct = products.value.find((product) => product.id === item.product_id)
  const stock = currentProduct ? Number(currentProduct.stock) : Number(item.stock)
  if (!Number.isFinite(stock)) return MAX_ITEM_QUANTITY
  return Math.min(MAX_ITEM_QUANTITY, Math.max(0, stock))
}

function isCartAddDisabled(product) {
  if (isOutOfStock(product)) return true

  const existing = cart.value.find((item) => item.product_id === product.id)
  if (existing) {
    return existing.quantity >= maxQuantityForProduct(product)
  }

  return cart.value.length >= MAX_CART_TYPES
}

function addButtonTitle(product) {
  if (isOutOfStock(product)) return 'Stok habis'
  if (!isCartAddDisabled(product)) return undefined

  const inCart = cart.value.some((item) => item.product_id === product.id)
  return inCart ? 'Jumlah maksimal 5' : 'Maksimal 5 jenis barang'
}

function addToCart(product) {
  if (isCartAddDisabled(product)) return

  purchaseResult.value = null
  purchaseError.value = ''

  const existing = cart.value.find((item) => item.product_id === product.id)
  if (existing) {
    existing.quantity += 1
    return
  }

  cart.value.push({
    product_id: product.id,
    name: product.name,
    price: product.price,
    stock: Number(product.stock),
    quantity: 1,
  })
}

function incrementCartItem(productId) {
  const item = cart.value.find((entry) => entry.product_id === productId)
  if (!item || item.quantity >= itemMaxQuantity(item)) return

  purchaseResult.value = null
  purchaseError.value = ''
  item.quantity += 1
}

function decrementCartItem(productId) {
  const index = cart.value.findIndex((entry) => entry.product_id === productId)
  if (index === -1) return

  purchaseResult.value = null
  purchaseError.value = ''

  if (cart.value[index].quantity > 1) {
    cart.value[index].quantity -= 1
  } else {
    cart.value.splice(index, 1)
  }
}

function removeCartItem(productId) {
  purchaseResult.value = null
  purchaseError.value = ''
  cart.value = cart.value.filter((item) => item.product_id !== productId)
}

function clearCart() {
  cart.value = []
  purchaseResult.value = null
  purchaseError.value = ''
}

function toggleCart() {
  cartOpen.value = !cartOpen.value
}

function closeCart() {
  cartOpen.value = false
}

function handleCartEscape(event) {
  if (event.key === 'Escape' && cartOpen.value) {
    cartOpen.value = false
  }
}

async function handlePublicCheckout() {
  if (isPurchasing.value || cart.value.length === 0) return

  isPurchasing.value = true
  purchaseResult.value = null
  purchaseError.value = ''

  try {
    const items = cart.value.map((item) => ({
      product_id: item.product_id,
      quantity: item.quantity,
    }))
    const response = await publicCheckoutApi.checkout(items)
    const transaction = response?.data ?? response?.transaction ?? response

    purchaseResult.value = {
      id: transaction?.id ?? response?.id ?? null,
      total: transaction?.total ?? response?.total ?? cartTotal.value,
    }
    cart.value = []
    await loadProducts()
  } catch (error) {
    if (error?.status === 404) {
      purchaseError.value = 'Pembelian online belum aktif.'
    } else {
      purchaseError.value = error?.message || 'Pembelian gagal. Silakan coba lagi.'
    }
    await loadProducts()
  } finally {
    isPurchasing.value = false
  }
}

onMounted(() => {
  document.addEventListener('keydown', handleCartEscape)
})

onUnmounted(() => {
  document.removeEventListener('keydown', handleCartEscape)
})
</script>

<template>
  <div class="catalog-page" :data-theme="activeTheme">
    <div ref="themeControls" class="theme-controls">
      <button
        ref="themeTrigger"
        type="button"
        class="theme-toggle"
        aria-label="Pengaturan warna"
        aria-haspopup="dialog"
        aria-controls="catalog-theme-panel"
        :aria-expanded="themePanelOpen"
        @click="toggleThemePanel"
      >
        <svg
          viewBox="0 0 24 24"
          fill="none"
          stroke="currentColor"
          stroke-width="1.8"
          stroke-linecap="round"
          stroke-linejoin="round"
          aria-hidden="true"
        >
          <circle cx="12" cy="12" r="3" />
          <path
            d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1Z"
          />
        </svg>
      </button>

      <Transition name="theme-pop">
        <div
          v-if="themePanelOpen"
          id="catalog-theme-panel"
          class="theme-panel"
          role="dialog"
          aria-label="Pengaturan warna"
        >
          <p class="theme-panel-title">Warna Halaman</p>
          <div class="theme-options">
            <button
              v-for="theme in THEMES"
              :key="theme.id"
              type="button"
              class="theme-option"
              :class="{ active: activeTheme === theme.id }"
              :aria-pressed="activeTheme === theme.id"
              @click="selectTheme(theme)"
            >
              <span class="theme-swatches" aria-hidden="true">
                <span
                  v-for="(color, swatchIndex) in theme.swatches"
                  :key="`${theme.id}-${swatchIndex}`"
                  class="theme-swatch"
                  :style="{ backgroundColor: color }"
                ></span>
              </span>
              <span class="theme-name">{{ theme.name }}</span>
              <svg
                v-if="activeTheme === theme.id"
                class="theme-check"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2.4"
                stroke-linecap="round"
                stroke-linejoin="round"
                aria-hidden="true"
              >
                <path d="m5 12 4.5 4.5L19 7" />
              </svg>
            </button>
          </div>
        </div>
      </Transition>
    </div>

    <section class="hero">
      <div class="hero-decor" aria-hidden="true">
        <svg class="starburst starburst--left" viewBox="0 0 100 100">
          <polygon
            points="50.00,2.00 55.12,27.58 70.83,6.75 64.34,32.02 87.53,20.07 70.72,40.02 96.80,39.32 73.00,50.00 96.80,60.68 70.72,59.98 87.53,79.93 64.34,67.98 70.83,93.25 55.12,72.42 50.00,98.00 44.88,72.42 29.17,93.25 35.66,67.98 12.47,79.93 29.28,59.98 3.20,60.68 27.00,50.00 3.20,39.32 29.28,40.02 12.47,20.07 35.66,32.02 29.17,6.75 44.88,27.58"
          />
        </svg>
        <svg class="starburst starburst--top" viewBox="0 0 100 100">
          <polygon
            points="50.00,2.00 55.12,27.58 70.83,6.75 64.34,32.02 87.53,20.07 70.72,40.02 96.80,39.32 73.00,50.00 96.80,60.68 70.72,59.98 87.53,79.93 64.34,67.98 70.83,93.25 55.12,72.42 50.00,98.00 44.88,72.42 29.17,93.25 35.66,67.98 12.47,79.93 29.28,59.98 3.20,60.68 27.00,50.00 3.20,39.32 29.28,40.02 12.47,20.07 35.66,32.02 29.17,6.75 44.88,27.58"
          />
        </svg>
        <svg class="starburst starburst--right" viewBox="0 0 100 100">
          <polygon
            points="50.00,2.00 55.12,27.58 70.83,6.75 64.34,32.02 87.53,20.07 70.72,40.02 96.80,39.32 73.00,50.00 96.80,60.68 70.72,59.98 87.53,79.93 64.34,67.98 70.83,93.25 55.12,72.42 50.00,98.00 44.88,72.42 29.17,93.25 35.66,67.98 12.47,79.93 29.28,59.98 3.20,60.68 27.00,50.00 3.20,39.32 29.28,40.02 12.47,20.07 35.66,32.02 29.17,6.75 44.88,27.58"
          />
        </svg>
      </div>

      <h1 class="hero-title">KOPERASI</h1>

      <Transition name="hero" mode="out-in">
        <img
          v-if="heroVisible"
          :key="activeHeroSlug"
          class="hero-image"
          :src="heroSrc(activeHeroSlug)"
          alt=""
          aria-hidden="true"
          decoding="async"
          fetchpriority="high"
          @error="markHeroFailed(activeHeroSlug)"
        />
      </Transition>
    </section>

    <main class="catalog-card">
      <header class="catalog-header">
        <h2 class="catalog-title">Katalog</h2>

        <div class="catalog-header-actions">
          <div class="catalog-toolbar">
            <div class="search-field">
              <svg
                class="search-icon"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
                stroke-linecap="round"
                stroke-linejoin="round"
                aria-hidden="true"
              >
                <circle cx="11" cy="11" r="6.5" />
                <path d="m16 16 4 4" />
              </svg>
              <input
                v-model="search"
                type="search"
                class="search"
                placeholder="Cari nama barang..."
                aria-label="Cari nama barang"
              />
            </div>
          </div>

          <button
            type="button"
            class="cart-toggle"
            aria-controls="catalog-cart-drawer"
            :aria-expanded="cartOpen"
            @click="toggleCart"
          >
            Keranjang ({{ cartItemCount }})
          </button>
        </div>
      </header>

      <div class="catalog-body">
        <aside class="category-sidebar">
          <h3 class="section-title">Kategori</h3>
          <nav class="category-list" aria-label="Kategori produk">
            <button
              v-for="category in CATEGORIES"
              :key="category.slug"
              type="button"
              class="category-button"
              :class="{ active: activeCategory.slug === category.slug }"
              :aria-pressed="activeCategory.slug === category.slug"
              @click="selectCategory(category)"
            >
              <svg
                class="category-icon"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="1.8"
                stroke-linecap="round"
                stroke-linejoin="round"
                aria-hidden="true"
              >
                <template v-if="category.slug === 'semua-produk'">
                  <rect x="3.5" y="3.5" width="7" height="7" rx="1.6" />
                  <rect x="13.5" y="3.5" width="7" height="7" rx="1.6" />
                  <rect x="3.5" y="13.5" width="7" height="7" rx="1.6" />
                  <rect x="13.5" y="13.5" width="7" height="7" rx="1.6" />
                </template>
                <template v-else-if="category.slug === 'alat-belajar'">
                  <path d="M12 6.5C10.5 5 8.6 4.5 5 4.5v13c3.6 0 5.5.5 7 2 1.5-1.5 3.4-2 7-2v-13c-3.6 0-5.5.5-7 2Z" />
                  <path d="M12 6.5v13" />
                </template>
                <template v-else-if="category.slug === 'minuman'">
                  <path d="M6 8h12l-1.3 10.2a2 2 0 0 1-2 1.8H9.3a2 2 0 0 1-2-1.8L6 8Z" />
                  <path d="m14 8 2.4-4.5" />
                  <path d="M8 12h8" />
                </template>
                <template v-else-if="category.slug === 'makanan'">
                  <path d="M4 11a8 8 0 0 0 16 0" />
                  <path d="M3 11h18" />
                  <path d="M8 7.5c0-1 .8-1.5.8-2.5" />
                  <path d="M12 7c0-1.2 1-1.5 1-2.8" />
                  <path d="M16 7.5c0-1 .8-1.5.8-2.5" />
                </template>
                <template v-else>
                  <path d="m14 4 6 6-2.5 2.5-6-6L14 4Z" />
                  <path d="M11 9 4 16l4 4 7-7" />
                </template>
              </svg>
              <span>{{ category.label }}</span>
            </button>
          </nav>
        </aside>

        <section class="catalog-content">
          <p v-if="loading" class="info">Memuat...</p>
          <p v-else-if="errorMessage" class="error">{{ errorMessage }}</p>
          <p v-else-if="filtered.length === 0" class="info">Barang tidak ditemukan.</p>

          <TransitionGroup v-else tag="div" name="cards" class="product-grid">
            <article
              v-for="(product, index) in filtered"
              :key="`${activeHeroSlug}-${product.id}`"
              class="product-card"
              :style="{ '--i': index }"
            >
              <ProductImage :name="product.name" :image-url="product.image_url" />
              <div class="card-caption">
                <h2 class="product-name">{{ product.name }}</h2>
                <p class="product-price">{{ formatRupiah(product.price) }}</p>
                <button
                  type="button"
                  class="add-to-cart"
                  :disabled="isCartAddDisabled(product)"
                  :title="addButtonTitle(product)"
                  @click="addToCart(product)"
                >
                  {{ isOutOfStock(product) ? 'Habis' : '+ Keranjang' }}
                </button>
              </div>
            </article>
          </TransitionGroup>
        </section>
      </div>
    </main>

    <Transition name="cart-fade">
      <div
        v-if="cartOpen"
        class="cart-overlay"
        aria-hidden="true"
        @click="closeCart"
      ></div>
    </Transition>

    <Transition name="cart-drawer">
      <aside
        v-if="cartOpen"
        id="catalog-cart-drawer"
        class="cart-drawer"
        role="dialog"
        aria-modal="true"
        aria-labelledby="catalog-cart-title"
      >
        <header class="cart-drawer-header">
          <h2 id="catalog-cart-title" class="cart-drawer-title">Keranjang</h2>
          <button
            type="button"
            class="cart-close"
            aria-label="Tutup keranjang"
            @click="closeCart"
          >
            <svg
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
              stroke-linecap="round"
              stroke-linejoin="round"
              aria-hidden="true"
            >
              <path d="m6 6 12 12" />
              <path d="m18 6-12 12" />
            </svg>
          </button>
        </header>

        <div class="cart-drawer-body">
          <div v-if="purchaseResult" class="cart-success" role="status">
            <p class="cart-success-title">Pembelian berhasil</p>
            <p class="cart-success-line">Nomor transaksi: {{ purchaseResult.id }}</p>
            <p class="cart-success-line">Total: {{ formatRupiah(purchaseResult.total) }}</p>
          </div>

          <p v-if="purchaseError" class="cart-error" role="alert">{{ purchaseError }}</p>

          <p v-if="cart.length === 0 && !purchaseResult" class="cart-empty">
            Keranjang masih kosong.
          </p>

          <ul v-else-if="cart.length > 0" class="cart-list">
            <li v-for="item in cart" :key="item.product_id" class="cart-item">
              <div class="cart-item-info">
                <p class="cart-item-name">{{ item.name }}</p>
                <p class="cart-item-price">{{ formatRupiah(item.price) }}</p>
              </div>

              <div class="cart-item-controls">
                <div class="qty-control" role="group" :aria-label="`Jumlah ${item.name}`">
                  <button
                    type="button"
                    class="qty-button"
                    :disabled="isPurchasing"
                    :aria-label="`Kurangi jumlah ${item.name}`"
                    @click="decrementCartItem(item.product_id)"
                  >
                    -
                  </button>
                  <span class="qty-value">{{ item.quantity }}</span>
                  <button
                    type="button"
                    class="qty-button"
                    :disabled="isPurchasing || item.quantity >= itemMaxQuantity(item)"
                    :aria-label="`Tambah jumlah ${item.name}`"
                    @click="incrementCartItem(item.product_id)"
                  >
                    +
                  </button>
                </div>
                <button
                  type="button"
                  class="cart-remove"
                  :disabled="isPurchasing"
                  :aria-label="`Hapus ${item.name} dari keranjang`"
                  @click="removeCartItem(item.product_id)"
                >
                  Hapus
                </button>
              </div>

              <p class="cart-item-subtotal">{{ formatRupiah(item.price * item.quantity) }}</p>
            </li>
          </ul>
        </div>

        <footer class="cart-drawer-footer">
          <div class="cart-total-row">
            <span>Total</span>
            <strong>{{ formatRupiah(cartTotal) }}</strong>
          </div>

          <div class="cart-actions">
            <button
              type="button"
              class="cart-clear"
              :disabled="cart.length === 0 || isPurchasing"
              @click="clearCart"
            >
              Kosongkan
            </button>
            <button
              type="button"
              class="cart-buy"
              :disabled="cart.length === 0 || isPurchasing"
              @click="handlePublicCheckout"
            >
              {{ isPurchasing ? 'Memproses...' : 'Beli' }}
            </button>
          </div>
        </footer>
      </aside>
    </Transition>
  </div>
</template>

<style scoped>
.catalog-page {
  --hero-bg: #1e45fb;
  --accent: #cdf22b;
  --tint: #f1facb;
  --on-primary: #cdf22b;
  --hero-surface: var(--hero-bg);
  --title-color: #ffffff;
  --overlap: 60px;
  position: relative;
  min-height: 100vh;
  background-color: #f8f5f0;
  color: #1b1416;
  font-family: 'Playfair Display', Georgia, serif;
} 

.catalog-page[data-theme='marun-krem'] {
  --hero-bg: #6e1f2f;
  --accent: #ede6dd;
  --tint: #ede6dd;
  --on-primary: #f8f5f0;
}

.catalog-page[data-theme='aegean-scarlet'] {
  --hero-bg: #1664b0;
  --accent: #d21624;
  --tint: #efe8de;
  --on-primary: #ffffff;
}

.catalog-page[data-theme='abu-slate'] {
  --hero-surface: #c4c4c4;
  --hero-bg: #6f7ba0;
  --accent: #7a86a8;
  --tint: #ededed;
  --on-primary: #ffffff;
  --title-color: #1b1416;
}

/* Hero */
.hero {
  position: relative;
  min-height: calc(clamp(360px, 44vw, 500px) + var(--overlap));
  padding: clamp(88px, 11vw, 128px) 20px 96px;
  box-sizing: border-box;
  background-color: var(--hero-surface);
  display: flex;
  align-items: flex-start;
  justify-content: center;
  overflow: hidden;
  transition: background-color 300ms ease;
}

.hero-decor {
  position: absolute;
  inset: 0;
  overflow: hidden;
  pointer-events: none;
}

.starburst {
  position: absolute;
  display: block;
  transform-origin: center;
  animation: starburst-spin 80s linear infinite;
  will-change: transform;
}

.starburst polygon {
  fill: var(--accent);
  stroke: #1b1416;
  stroke-width: 3;
  stroke-linejoin: round;
  vector-effect: non-scaling-stroke;
}

.starburst--left {
  --s: clamp(104px, 18vw, 250px);
  width: var(--s);
  height: var(--s);
  left: calc(23% - var(--s) / 2);
  top: calc(30% - var(--s) / 2);
  animation-duration: 86s;
}

.starburst--top {
  --s: clamp(70px, 12vw, 170px);
  width: var(--s);
  height: var(--s);
  left: calc(61.5% - var(--s) / 2);
  top: calc(var(--s) * -0.22);
  animation-duration: 64s;
  animation-direction: reverse;
}

.starburst--right {
  --s: clamp(70px, 12vw, 170px);
  width: var(--s);
  height: var(--s);
  right: calc(var(--s) * -0.1);
  top: calc(60% - var(--s) / 2);
  animation-duration: 96s;
}

@keyframes starburst-spin {
  from {
    transform: rotate(0deg);
  }

  to {
    transform: rotate(360deg);
  }
}

.hero-title {
  position: relative;
  z-index: 2;
  margin: 0;
  color: var(--title-color);
  font-family: 'Permanent Marker', 'Caprasimo', 'Playfair Display', cursive;
  font-size: clamp(3.4rem, 11.5vw, 8.4rem);
  font-weight: 400;
  line-height: 0.88;
  letter-spacing: 0.01em;
  text-align: center;
  text-shadow: 0 4px 0 rgba(27, 20, 22, 0.18);
  transform: rotate(-2deg);
}

.hero-image {
  position: absolute;
  left: 50%;
  bottom: calc(var(--overlap) - 1px);
  z-index: 2;
  width: auto;
  height: clamp(170px, 27vw, 300px);
  max-width: min(76%, 620px);
  object-fit: contain;
  object-position: bottom center;
  transform: translate(-50%, 0);
  transform-origin: bottom center;
  pointer-events: none;
  user-select: none;
}

.hero-enter-active {
  transition:
    transform 550ms cubic-bezier(0.16, 1.12, 0.3, 1),
    opacity 550ms ease-out,
    filter 550ms ease-out;
}

.hero-leave-active {
  transition:
    transform 350ms ease-in,
    opacity 350ms ease-in,
    filter 350ms ease-in;
}

.hero-enter-from,
.hero-leave-to {
  opacity: 0;
  filter: blur(5px);
  transform: translate(-50%, 100%);
}

/* Pengaturan warna */
.theme-controls {
  position: absolute;
  top: clamp(16px, 3vw, 26px);
  left: clamp(16px, 3vw, 26px);
  z-index: 30;
}

.theme-toggle {
  width: 46px;
  height: 46px;
  padding: 0;
  border: 1px solid color-mix(in srgb, var(--on-primary) 58%, transparent);
  border-radius: 50%;
  background: color-mix(in srgb, var(--hero-bg) 68%, #1b1416);
  color: var(--on-primary);
  display: grid;
  place-items: center;
  cursor: pointer;
  box-shadow: 0 4px 0 rgba(27, 20, 22, 0.22);
  transition:
    background-color 300ms ease,
    color 300ms ease,
    border-color 300ms ease,
    transform 180ms ease;
}

.theme-toggle:hover {
  transform: translateY(-1px);
}

.theme-toggle svg {
  width: 21px;
  height: 21px;
}

.theme-panel {
  position: absolute;
  top: calc(100% + 12px);
  left: 0;
  width: min(264px, calc(100vw - 32px));
  padding: 14px;
  box-sizing: border-box;
  border: 1px solid #ded5ca;
  border-radius: 16px;
  background: #f8f5f0;
  box-shadow: 0 20px 44px rgba(27, 20, 22, 0.22);
}

.theme-panel-title {
  margin: 0 0 9px;
  color: #9a8f89;
  font-family: 'Playfair Display', Georgia, serif;
  font-size: 0.68rem;
  font-weight: 700;
  letter-spacing: 0.13em;
  text-transform: uppercase;
}

.theme-options {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.theme-option {
  width: 100%;
  padding: 10px;
  border: 0;
  border-radius: 10px;
  background: transparent;
  color: #1b1416;
  display: flex;
  align-items: center;
  gap: 10px;
  font-family: 'Playfair Display', Georgia, serif;
  font-size: 0.92rem;
  font-weight: 600;
  text-align: left;
  cursor: pointer;
  transition:
    background-color 300ms ease,
    color 300ms ease;
}

.theme-option:hover {
  background: #f1ece5;
}

.theme-option.active {
  background: var(--tint);
}

.theme-swatches {
  flex: 0 0 auto;
  display: flex;
  align-items: center;
}

.theme-swatch {
  width: 15px;
  height: 15px;
  margin-left: -4px;
  border: 1px solid rgba(27, 20, 22, 0.28);
  border-radius: 50%;
}

.theme-swatch:first-child {
  margin-left: 0;
}

.theme-name {
  flex: 1;
}

.theme-check {
  width: 18px;
  height: 18px;
  flex: 0 0 auto;
  color: var(--hero-bg);
  transition: color 300ms ease;
}

.theme-pop-enter-active,
.theme-pop-leave-active {
  transition:
    opacity 180ms ease,
    transform 180ms ease;
}

.theme-pop-enter-from,
.theme-pop-leave-to {
  opacity: 0;
  transform: translateY(-6px) scale(0.98);
}

/* Kartu katalog */
.catalog-card {
  position: relative;
  z-index: 3;
  width: calc(100% - 32px);
  max-width: 1100px;
  margin: calc(var(--overlap) * -1) auto 0;
  padding: clamp(26px, 4vw, 46px);
  box-sizing: border-box;
  border-radius: 28px 28px 0 0;
  background: #f8f5f0;
}

.catalog-header {
  margin-bottom: clamp(22px, 3vw, 34px);
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 22px;
}

.catalog-title {
  margin: 0;
  color: #1b1416;
  font-family: 'Playfair Display', Georgia, serif;
  font-size: clamp(2.1rem, 4vw, 3.3rem);
  font-weight: 700;
  line-height: 1;
  letter-spacing: -0.02em;
}

.catalog-toolbar {
  flex: 0 1 320px;
  display: flex;
  justify-content: flex-end;
}

.search-field {
  position: relative;
  width: min(100%, 320px);
}

.search-icon {
  position: absolute;
  top: 50%;
  left: 16px;
  width: 18px;
  height: 18px;
  color: #ffffff;
  opacity: 0.86;
  transform: translateY(-50%);
  pointer-events: none;
}

.search {
  width: 100%;
  padding: 12px 20px 12px 44px;
  box-sizing: border-box;
  border: 1px solid transparent;
  border-radius: 999px;
  background-color: var(--hero-bg);
  color: #ffffff;
  font-family: 'Playfair Display', Georgia, serif;
  font-size: 0.92rem;
  outline: none;
  transition:
    background-color 300ms ease,
    color 300ms ease,
    border-color 300ms ease,
    box-shadow 300ms ease;
}

.search::placeholder {
  color: #ffffff;
  opacity: 0.82;
}

.search:focus {
  border-color: var(--accent);
  box-shadow: 0 0 0 3px color-mix(in srgb, var(--accent) 32%, transparent);
}

/* Kategori dan kisi barang */
.catalog-body {
  display: grid;
  grid-template-columns: 196px minmax(0, 1fr);
  gap: clamp(28px, 4vw, 46px);
  align-items: start;
}

.category-sidebar {
  position: sticky;
  top: 24px;
}

.section-title {
  margin: 0 0 14px;
  color: #9a8f89;
  font-family: 'Playfair Display', Georgia, serif;
  font-size: 0.7rem;
  font-weight: 700;
  letter-spacing: 0.14em;
  text-transform: uppercase;
}

.category-list {
  display: flex;
  flex-direction: column;
  gap: 5px;
}

.category-button {
  width: 100%;
  padding: 11px 13px;
  border: 0;
  border-radius: 999px;
  background: transparent;
  color: #1b1416;
  display: flex;
  align-items: center;
  gap: 10px;
  font-family: 'Playfair Display', Georgia, serif;
  font-size: 0.96rem;
  font-weight: 600;
  line-height: 1.2;
  text-align: left;
  cursor: pointer;
  transition:
    background-color 300ms ease,
    color 300ms ease;
}

.category-icon {
  width: 19px;
  height: 19px;
  flex: 0 0 auto;
}

.category-button:hover {
  background: var(--tint);
  color: var(--hero-bg);
}

.category-button.active,
.category-button.active:hover {
  background: var(--hero-bg);
  color: var(--on-primary);
}

.catalog-content {
  min-width: 0;
}

.product-grid {
  position: relative;
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 30px 24px;
}

.product-card {
  display: flex;
  flex-direction: column;
  gap: 11px;
  min-width: 0;
}

.product-card .product-image {
  width: 100%;
  aspect-ratio: 1 / 1;
  margin: 0;
  border: 0;
  border-radius: 18px;
  background: var(--tint);
  display: flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
  transition:
    transform 300ms cubic-bezier(0.2, 0.8, 0.2, 1),
    box-shadow 300ms ease,
    background-color 300ms ease;
}

.product-card .product-image :deep(.product-image-file) {
  width: 100%;
  height: 100%;
  padding: 13px;
  box-sizing: border-box;
  object-fit: contain;
  display: block;
  transition: transform 400ms cubic-bezier(0.2, 0.8, 0.2, 1);
}

.product-card .product-image :deep(.product-image-placeholder) {
  width: 64px;
  height: 64px;
  border-radius: 50%;
  background: #f8f5f0;
  color: var(--hero-bg);
  font-size: 1.5rem;
  font-weight: 700;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: color 300ms ease;
}

.card-caption {
  display: flex;
  flex-direction: column;
  gap: 3px;
}

.product-name {
  margin: 0;
  color: #1b1416;
  font-family: 'Playfair Display', Georgia, serif;
  font-size: 1rem;
  font-weight: 700;
  line-height: 1.25;
  transition: color 300ms ease;
}

.product-price {
  margin: 0;
  color: #9a8f89;
  font-size: 0.86rem;
  font-weight: 500;
}

@media (hover: hover) {
  .product-card:hover .product-image {
    transform: translateY(-6px);
    box-shadow: 0 14px 26px rgba(27, 20, 22, 0.16);
  }

  .product-card:hover .product-image :deep(.product-image-file) {
    transform: scale(1.08);
  }

  .product-card:hover .product-name {
    color: var(--hero-bg);
  }
}

/* Kartu tenggelam lalu naik saat kategori berganti. */
.cards-enter-active {
  transition:
    transform 550ms cubic-bezier(0.16, 1.12, 0.3, 1),
    opacity 550ms ease-out,
    filter 550ms ease-out;
  transition-delay: calc(320ms + (var(--i, 0) * 40ms));
}

.cards-leave-active {
  position: absolute;
  width: calc((100% - 48px) / 3);
  transition:
    transform 300ms ease-in,
    opacity 300ms ease-in,
    filter 300ms ease-in;
}

.cards-enter-from,
.cards-leave-to {
  opacity: 0;
  filter: blur(4px);
  transform: translateY(30px);
}

.cards-move {
  transition: transform 300ms ease;
}

/* Keadaan memuat, galat, dan kosong */
.info {
  margin: 0;
  color: #9a8f89;
  font-size: 0.95rem;
}

.error {
  margin: 0;
  padding: 12px 16px;
  border: 1px solid #d8cfc5;
  border-radius: 10px;
  background: var(--tint);
  color: #1b1416;
  font-size: 0.9rem;
  transition: background-color 300ms ease;
}

/* Layar sedang */
@media (max-width: 900px) {
  .catalog-body {
    grid-template-columns: 170px minmax(0, 1fr);
    gap: 24px;
  }

  .product-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 26px 18px;
  }

  .cards-leave-active {
    width: calc((100% - 18px) / 2);
  }
}

/* HP: kategori jadi chip horizontal, grid 2 kolom. */
@media (max-width: 760px) {
  .hero {
    min-height: calc(318px + var(--overlap));
    padding: 76px 16px 72px;
  }

  .hero-title {
    font-size: clamp(2.7rem, 13vw, 5rem);
  }

  .hero-image {
    height: clamp(140px, 38vw, 205px);
    max-width: 84%;
  }

  .theme-toggle {
    width: 42px;
    height: 42px;
  }

  .catalog-card {
    width: calc(100% - 20px);
    margin-top: calc(var(--overlap) * -1);
    padding: 24px 16px 46px;
  }

  .catalog-header {
    margin-bottom: 22px;
    flex-direction: column;
    align-items: stretch;
    gap: 16px;
  }

  .catalog-title {
    font-size: 2.1rem;
  }

  .catalog-toolbar {
    flex-basis: auto;
  }

  .search-field {
    width: 100%;
  }

  .catalog-body {
    grid-template-columns: 1fr;
    gap: 18px;
  }

  .category-sidebar {
    position: static;
    min-width: 0;
  }

  .section-title {
    margin-bottom: 8px;
  }

  .category-list {
    flex-direction: row;
    gap: 8px;
    padding: 2px 0 6px;
    overflow-x: auto;
    scrollbar-width: none;
    -webkit-overflow-scrolling: touch;
  }

  .category-list::-webkit-scrollbar {
    display: none;
  }

  .category-button {
    width: auto;
    flex: 0 0 auto;
    padding: 9px 14px;
    border: 1px solid #d8cfc5;
    font-size: 0.9rem;
    white-space: nowrap;
  }

  .catalog-page {
  --overlap: 48px;
  }

  .category-button.active,
  .category-button.active:hover {
    border-color: var(--hero-bg);
  }

  .product-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 22px 14px;
  }

  .cards-leave-active {
    width: calc((100% - 14px) / 2);
  }
}

@media (prefers-reduced-motion: reduce) {
  .starburst {
    animation: none;
  }

  .hero,
  .theme-toggle,
  .theme-option,
  .theme-check,
  .search,
  .category-button,
  .product-card .product-name,
  .product-card .product-image :deep(.product-image-placeholder),
  .error {
    transition: none;
  }

  .theme-pop-enter-active,
  .theme-pop-leave-active {
    transition: none;
  }

  .product-card .product-image,
  .product-card .product-image :deep(.product-image-file) {
    transition: none;
  }

  .product-card:hover .product-image,
  .product-card:hover .product-image :deep(.product-image-file) {
    transform: none;
  }

  .hero-enter-active,
  .hero-leave-active,
  .cards-enter-active,
  .cards-leave-active,
  .cards-move {
    transition: none;
  }

  .hero-enter-from,
  .hero-leave-to,
  .cards-enter-from,
  .cards-leave-to {
    opacity: 1;
    filter: none;
    transform: translate(-50%, 0);
  }

  .cards-enter-from,
  .cards-leave-to {
    transform: none;
  }
}

/* Tombol keranjang dan pembelian katalog */
.catalog-header-actions {
  flex: 1 1 auto;
  min-width: 0;
  display: flex;
  align-items: center;
  justify-content: flex-end;
  gap: 12px;
}

.catalog-header-actions .catalog-toolbar,
.catalog-header-actions .search-field {
  min-width: 0;
}

.cart-toggle,
.add-to-cart {
  font-family: 'Playfair Display', Georgia, serif;
  font-weight: 700;
  cursor: pointer;
  transition:
    background-color 300ms ease,
    color 300ms ease,
    border-color 300ms ease,
    opacity 300ms ease;
}

.cart-toggle {
  flex: 0 0 auto;
  padding: 12px 18px;
  border: 1px solid var(--hero-bg);
  border-radius: 999px;
  background: var(--tint);
  color: var(--hero-bg);
  font-size: 0.88rem;
  white-space: nowrap;
}

.cart-toggle:hover,
.cart-toggle[aria-expanded='true'] {
  background: var(--hero-bg);
  color: var(--on-primary);
}

.add-to-cart {
  align-self: flex-start;
  margin-top: 8px;
  padding: 8px 14px;
  border: 1px solid var(--hero-bg);
  border-radius: 999px;
  background: color-mix(in srgb, var(--hero-bg) 7%, var(--tint));
  color: var(--hero-bg);
  font-size: 0.82rem;
  line-height: 1.2;
}

.add-to-cart:hover:not(:disabled) {
  background: var(--hero-bg);
  color: var(--on-primary);
}

.add-to-cart:disabled {
  cursor: not-allowed;
  opacity: 0.55;
}

.cart-toggle:focus-visible,
.add-to-cart:focus-visible,
.cart-close:focus-visible,
.qty-button:focus-visible,
.cart-remove:focus-visible,
.cart-clear:focus-visible,
.cart-buy:focus-visible {
  outline: 2px solid var(--hero-bg);
  outline-offset: 2px;
}

/* Panel keranjang */
.cart-overlay {
  position: fixed;
  inset: 0;
  z-index: 50;
  background: color-mix(in srgb, var(--hero-bg) 42%, transparent);
}

.cart-fade-enter-active,
.cart-fade-leave-active {
  transition: opacity 220ms ease;
}

.cart-fade-enter-from,
.cart-fade-leave-to {
  opacity: 0;
}

.cart-drawer {
  position: fixed;
  top: 0;
  right: 0;
  bottom: 0;
  z-index: 55;
  width: min(420px, 100vw);
  max-width: 100%;
  display: flex;
  flex-direction: column;
  box-sizing: border-box;
  border-left: 1px solid color-mix(in srgb, var(--hero-bg) 20%, transparent);
  background: var(--tint);
  color: var(--hero-bg);
  box-shadow: -18px 0 40px color-mix(in srgb, var(--hero-bg) 28%, transparent);
  transition:
    background-color 300ms ease,
    color 300ms ease;
}

.cart-drawer-enter-active,
.cart-drawer-leave-active {
  transition:
    transform 300ms cubic-bezier(0.2, 0.8, 0.2, 1),
    opacity 220ms ease;
}

.cart-drawer-enter-from,
.cart-drawer-leave-to {
  opacity: 0.8;
  transform: translateX(100%);
}

.cart-drawer-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  padding: 22px 22px 16px;
  border-bottom: 1px solid color-mix(in srgb, var(--hero-bg) 18%, transparent);
}

.cart-drawer-title {
  margin: 0;
  color: var(--hero-bg);
  font-family: 'Playfair Display', Georgia, serif;
  font-size: 1.55rem;
  font-weight: 700;
  line-height: 1.1;
}

.cart-close {
  width: 38px;
  height: 38px;
  padding: 0;
  border: 1px solid color-mix(in srgb, var(--hero-bg) 28%, transparent);
  border-radius: 50%;
  background: transparent;
  color: var(--hero-bg);
  display: grid;
  place-items: center;
  cursor: pointer;
  transition:
    background-color 300ms ease,
    color 300ms ease,
    border-color 300ms ease;
}

.cart-close svg {
  width: 18px;
  height: 18px;
}

.cart-close:hover {
  border-color: var(--hero-bg);
  background: var(--hero-bg);
  color: var(--on-primary);
}

.cart-drawer-body {
  flex: 1 1 auto;
  min-height: 0;
  padding: 18px 22px;
  overflow-y: auto;
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.cart-success,
.cart-error {
  margin: 0;
  padding: 14px 16px;
  border-radius: 14px;
  font-size: 0.9rem;
  line-height: 1.45;
}

.cart-success {
  background: var(--hero-bg);
  color: var(--on-primary);
  box-shadow: 0 6px 0 color-mix(in srgb, var(--hero-bg) 22%, transparent);
}

.cart-success p {
  margin: 0;
}

.cart-success-title {
  font-size: 1rem;
  font-weight: 700;
}

.cart-success-line + .cart-success-line,
.cart-success-title + .cart-success-line {
  margin-top: 4px;
}

.cart-error {
  border-left: 4px solid var(--hero-bg);
  background: color-mix(in srgb, var(--hero-bg) 12%, var(--tint));
  color: var(--hero-bg);
  font-weight: 600;
}

.cart-empty {
  margin: 8px 0 0;
  color: color-mix(in srgb, var(--hero-bg) 68%, transparent);
  font-size: 0.95rem;
}

.cart-list {
  margin: 0;
  padding: 0;
  list-style: none;
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.cart-item {
  display: grid;
  grid-template-columns: minmax(0, 1fr) auto;
  gap: 10px 14px;
  padding: 14px;
  border: 1px solid color-mix(in srgb, var(--hero-bg) 18%, transparent);
  border-radius: 16px;
  background: color-mix(in srgb, var(--hero-bg) 6%, var(--tint));
  transition:
    background-color 300ms ease,
    border-color 300ms ease;
}

.cart-item-info {
  min-width: 0;
}

.cart-item-name {
  margin: 0;
  color: var(--hero-bg);
  font-size: 0.96rem;
  font-weight: 700;
  line-height: 1.25;
}

.cart-item-price {
  margin: 3px 0 0;
  color: color-mix(in srgb, var(--hero-bg) 68%, transparent);
  font-size: 0.8rem;
}

.cart-item-controls {
  grid-column: 1 / -1;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
}

.qty-control {
  display: inline-flex;
  align-items: center;
  gap: 6px;
}

.qty-button {
  width: 32px;
  height: 32px;
  padding: 0;
  border: 1px solid color-mix(in srgb, var(--hero-bg) 28%, transparent);
  border-radius: 50%;
  background: color-mix(in srgb, var(--hero-bg) 8%, var(--tint));
  color: var(--hero-bg);
  font-family: 'Playfair Display', Georgia, serif;
  font-size: 1rem;
  font-weight: 700;
  line-height: 1;
  cursor: pointer;
  transition:
    background-color 300ms ease,
    color 300ms ease,
    border-color 300ms ease,
    opacity 300ms ease;
}

.qty-button:hover:not(:disabled) {
  border-color: var(--hero-bg);
  background: var(--hero-bg);
  color: var(--on-primary);
}

.qty-button:disabled,
.cart-remove:disabled,
.cart-clear:disabled,
.cart-buy:disabled {
  cursor: not-allowed;
  opacity: 0.5;
}

.qty-value {
  min-width: 24px;
  color: var(--hero-bg);
  font-size: 0.92rem;
  font-weight: 700;
  text-align: center;
}

.cart-remove {
  padding: 6px 10px;
  border: 0;
  border-radius: 999px;
  background: transparent;
  color: var(--hero-bg);
  font-family: 'Playfair Display', Georgia, serif;
  font-size: 0.82rem;
  font-weight: 700;
  cursor: pointer;
  transition:
    background-color 300ms ease,
    color 300ms ease,
    opacity 300ms ease;
}

.cart-remove:hover:not(:disabled) {
  background: color-mix(in srgb, var(--hero-bg) 12%, transparent);
}

.cart-item-subtotal {
  grid-column: 1 / -1;
  margin: 0;
  padding-top: 10px;
  border-top: 1px solid color-mix(in srgb, var(--hero-bg) 14%, transparent);
  color: var(--hero-bg);
  font-size: 0.88rem;
  font-weight: 700;
  text-align: right;
}

.cart-drawer-footer {
  padding: 16px 22px 22px;
  border-top: 1px solid color-mix(in srgb, var(--hero-bg) 18%, transparent);
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.cart-total-row {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: 12px;
  color: var(--hero-bg);
  font-size: 0.95rem;
}

.cart-total-row strong {
  font-size: 1.12rem;
}

.cart-actions {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr);
  gap: 10px;
}

.cart-clear,
.cart-buy {
  padding: 12px 18px;
  border-radius: 999px;
  font-family: 'Playfair Display', Georgia, serif;
  font-size: 0.92rem;
  font-weight: 700;
  cursor: pointer;
  transition:
    background-color 300ms ease,
    color 300ms ease,
    border-color 300ms ease,
    opacity 300ms ease;
}

.cart-clear {
  border: 1px solid color-mix(in srgb, var(--hero-bg) 32%, transparent);
  background: transparent;
  color: var(--hero-bg);
}

.cart-clear:hover:not(:disabled) {
  background: color-mix(in srgb, var(--hero-bg) 12%, transparent);
}

.cart-buy {
  border: 1px solid var(--hero-bg);
  background: var(--hero-bg);
  color: var(--on-primary);
}

.cart-buy:hover:not(:disabled) {
  background: color-mix(in srgb, var(--hero-bg) 86%, var(--accent));
}

@media (max-width: 760px) {
  .catalog-header-actions {
    width: 100%;
    gap: 10px;
  }

  .catalog-header-actions .catalog-toolbar {
    flex: 1 1 auto;
    min-width: 0;
  }

  .catalog-header-actions .search-field {
    width: 100%;
  }

  .cart-toggle {
    padding: 11px 14px;
    font-size: 0.82rem;
  }

  .cart-drawer {
    top: auto;
    left: 0;
    right: 0;
    bottom: 0;
    width: 100%;
    max-height: min(86vh, 720px);
    border-left: 0;
    border-top: 1px solid color-mix(in srgb, var(--hero-bg) 20%, transparent);
    border-radius: 22px 22px 0 0;
    box-shadow: 0 -18px 40px color-mix(in srgb, var(--hero-bg) 28%, transparent);
  }

  .cart-drawer-enter-from,
  .cart-drawer-leave-to {
    transform: translateY(100%);
  }

  .cart-drawer-header {
    padding: 18px 18px 14px;
  }

  .cart-drawer-body {
    padding: 16px 18px;
  }

  .cart-drawer-footer {
    padding: 14px 18px 20px;
  }
}

@media (prefers-reduced-motion: reduce) {
  .cart-toggle,
  .add-to-cart,
  .cart-close,
  .qty-button,
  .cart-remove,
  .cart-clear,
  .cart-buy,
  .cart-drawer,
  .cart-item {
    transition: none;
  }

  .cart-fade-enter-active,
  .cart-fade-leave-active,
  .cart-drawer-enter-active,
  .cart-drawer-leave-active {
    transition: none;
  }

  .cart-drawer-enter-from,
  .cart-drawer-leave-to {
    opacity: 1;
    transform: none;
  }
}
</style>
