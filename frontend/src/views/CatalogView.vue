<script setup>
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue'
import '@fontsource/caprasimo/400.css'
import '@fontsource/playfair-display/400.css'
import '@fontsource/playfair-display/600.css'
import '@fontsource/playfair-display/700.css'
import { apiClient } from '@/api/client'
import CatalogBackdrop from '@/components/CatalogBackdrop.vue'
import { CATEGORIES, resolveProductCategory } from '@/data/productCategories'
import ProductImage from '@/utils/productImage'

const DISPLAY_CATEGORY_SLUGS = [
  'alat-belajar',
  'minuman',
  'semua-produk',
  'makanan',
  'diy',
]

const displayCategories = DISPLAY_CATEGORY_SLUGS
  .map((slug) => CATEGORIES.find((c) => c.slug === slug))
  .filter(Boolean)

const products = ref([])
const search = ref('')
const loading = ref(true)
const errorMessage = ref('')
const activeCategory = ref(CATEGORIES[0]) // Default: Semua Produk
const activeIndex = ref(0)
const viewportWidth = ref(typeof window !== 'undefined' ? window.innerWidth : 1280)

// State geser / drag (pointer)
const isDragging = ref(false)
const dragStartX = ref(0)
const dragOffset = ref(0)
const didDrag = ref(false)
const wrappingIds = ref(new Set())
const previousOffsets = new Map()

let timer = null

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

function handleResize() {
  viewportWidth.value = window.innerWidth
}

onMounted(() => {
  loadProducts()
  timer = setInterval(loadProducts, 30000)
  window.addEventListener('resize', handleResize)
})

onUnmounted(() => {
  if (timer) clearInterval(timer)
  window.removeEventListener('resize', handleResize)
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

function computeOffset(index, currentActive, total) {
  if (total <= 1) return 0
  let diff = index - currentActive
  const half = Math.floor(total / 2)
  if (diff > half) diff -= total
  if (diff < -half) diff += total
  // Untuk total genap (mis. 4) agar simetris tidak menumpuk di +2/-2 bersamaan
  if (total % 2 === 0 && diff === -half) {
    diff = half
  }
  return diff
}

watch(filtered, (list) => {
  if (list.length === 0) {
    activeIndex.value = 0
  } else if (activeIndex.value >= list.length) {
    activeIndex.value = 0
  }
  previousOffsets.clear()
  list.forEach((product, idx) => {
    previousOffsets.set(product.id, computeOffset(idx, activeIndex.value, list.length))
  })
})

function updateActiveIndex(nextIdx) {
  const total = filtered.value.length
  if (total <= 1) return

  const normalized = ((nextIdx % total) + total) % total
  if (normalized === activeIndex.value) return

  // Deteksi kartu yang membungkus lewat belakang agar tidak melintas di depan
  const nextWrapping = new Set()
  filtered.value.forEach((product, idx) => {
    const prevOffset = previousOffsets.get(product.id)
    const nextOffset = computeOffset(idx, normalized, total)
    if (prevOffset !== undefined && Math.abs(nextOffset - prevOffset) > 2) {
      nextWrapping.add(product.id)
    }
    previousOffsets.set(product.id, nextOffset)
  })

  wrappingIds.value = nextWrapping
  activeIndex.value = normalized

  if (nextWrapping.size > 0) {
    nextTick(() => {
      requestAnimationFrame(() => {
        wrappingIds.value = new Set()
      })
    })
  }
}

function selectCategory(category) {
  activeCategory.value = category
  activeIndex.value = 0
}

function prev() {
  updateActiveIndex(activeIndex.value - 1)
}

function next() {
  updateActiveIndex(activeIndex.value + 1)
}

function goToIndex(index) {
  updateActiveIndex(index)
}

function handleCardClick(index, offset) {
  if (didDrag.value) return
  if (offset !== 0) {
    goToIndex(index)
  }
}

function onPointerDown(event) {
  if (filtered.value.length <= 1) return
  // Abaikan klik pada tombol navigasi
  if (event.target.closest('button')) return

  isDragging.value = true
  didDrag.value = false
  dragStartX.value = event.clientX
  dragOffset.value = 0
}

function onPointerMove(event) {
  if (!isDragging.value) return
  const delta = event.clientX - dragStartX.value
  if (Math.abs(delta) > 6) {
    didDrag.value = true
  }
  dragOffset.value = Math.max(-120, Math.min(120, delta))
}

function onPointerUp() {
  if (!isDragging.value) return
  const delta = dragOffset.value
  isDragging.value = false
  dragOffset.value = 0

  if (delta <= -45) {
    next()
  } else if (delta >= 45) {
    prev()
  }

  // Reset flag drag setelah click event cycle selesai
  setTimeout(() => {
    didDrag.value = false
  }, 50)
}

function handleKeydown(event) {
  if (event.key === 'ArrowLeft') {
    event.preventDefault()
    prev()
  } else if (event.key === 'ArrowRight') {
    event.preventDefault()
    next()
  }
}

const layoutMetrics = computed(() => {
  if (viewportWidth.value <= 640) {
    return { step1: 118, step2: 205, maxVisibleOffset: 1 }
  }
  if (viewportWidth.value <= 960) {
    return { step1: 158, step2: 290, maxVisibleOffset: 2 }
  }
  return { step1: 192, step2: 355, maxVisibleOffset: 2 }
})

function cardStyle(product, index) {
  const total = filtered.value.length
  const offset = computeOffset(index, activeIndex.value, total)
  const absOffset = Math.abs(offset)
  const { step1, step2, maxVisibleOffset } = layoutMetrics.value

  let translateX = 0
  if (absOffset === 1) {
    translateX = offset * step1
  } else if (absOffset === 2) {
    translateX = Math.sign(offset) * step2
  } else if (absOffset > 2) {
    translateX = Math.sign(offset) * (step2 + 110)
  }

  // Umpan balik geser langsung saat pointer ditarik
  const dragShift = isDragging.value ? dragOffset.value * 0.45 : 0
  const finalX = translateX + dragShift

  let scale = 1
  if (absOffset === 1) scale = 0.87
  else if (absOffset === 2) scale = 0.76
  else if (absOffset > 2) scale = 0.68

  const isVisible = absOffset <= maxVisibleOffset
  const isWrapping = wrappingIds.value.has(product.id)

  let zIndex = 1
  if (offset === 0) zIndex = 5
  else if (absOffset === 1) zIndex = 4
  else if (absOffset === 2) zIndex = 3
  else zIndex = 0

  return {
    transform: `translate3d(${finalX}px, 0, 0) scale(${scale})`,
    zIndex,
    opacity: isWrapping ? 0 : isVisible ? 1 : 0,
    pointerEvents: isVisible && !isWrapping ? 'auto' : 'none',
    transition: isDragging.value || isWrapping ? 'none' : undefined,
  }
}

function formatRupiah(value) {
  return 'Rp ' + Number(value || 0).toLocaleString('id-ID')
}

const backdropProgress = computed(() => {
  const total = filtered.value.length
  if (total <= 1) return 0
  return Math.min(1, Math.max(0, activeIndex.value / (total - 1)))
})
</script>

<template>
  <div class="catalog-page">
    <CatalogBackdrop :progress="backdropProgress" />
    <header class="catalog-header">
      <p class="eyebrow">BARANG-BARANG</p>
      <h1 class="brand-title">KOPERASI</h1>

      <nav class="category-bar" aria-label="Kategori produk">
        <button
          v-for="category in displayCategories"
          :key="category.slug"
          type="button"
          class="category-pill"
          :class="{ active: activeCategory.slug === category.slug }"
          :aria-pressed="activeCategory.slug === category.slug"
          @click="selectCategory(category)"
        >
          {{ category.label }}
        </button>
      </nav>

      <div class="search-wrap">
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
          <circle cx="11" cy="11" r="8" />
          <line x1="21" y1="21" x2="16.65" y2="16.65" />
        </svg>
        <input
          v-model="search"
          type="search"
          class="search"
          placeholder="Cari nama barang..."
          aria-label="Cari nama barang"
        />
      </div>
    </header>

    <main class="catalog-main">
      <p v-if="loading" class="info">Memuat daftar barang...</p>
      <p v-else-if="errorMessage" class="error">{{ errorMessage }}</p>
      <p v-else-if="filtered.length === 0" class="info">Barang tidak ditemukan.</p>

      <section
        v-else
        class="carousel-section"
        tabindex="0"
        aria-label="Katalog barang koperasi"
        @keydown="handleKeydown"
      >
        <div
          class="carousel-stage"
          :class="{ dragging: isDragging }"
          @pointerdown="onPointerDown"
          @pointermove="onPointerMove"
          @pointerup="onPointerUp"
          @pointercancel="onPointerUp"
          @pointerleave="onPointerUp"
        >
          <button
            v-if="filtered.length > 1"
            type="button"
            class="nav-arrow nav-prev"
            aria-label="Barang sebelumnya"
            @click="prev"
          >
            <svg
              class="arrow-icon"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2.2"
              stroke-linecap="round"
              stroke-linejoin="round"
              aria-hidden="true"
            >
              <polyline points="15 18 9 12 15 6" />
            </svg>
          </button>

          <div class="carousel-track">
            <article
              v-for="(product, index) in filtered"
              :key="product.id"
              class="product-card"
              :class="{
                'is-center': computeOffset(index, activeIndex, filtered.length) === 0,
                'out-of-stock': product.stock === 0,
              }"
              :style="cardStyle(product, index)"
              @click="handleCardClick(index, computeOffset(index, activeIndex, filtered.length))"
            >
              <div class="card-media">
                <ProductImage :name="product.name" :image-url="product.image_url" />
              </div>

              <div class="card-caption">
                <h2 class="product-name">{{ product.name }}</h2>
                <p class="product-price">{{ formatRupiah(product.price) }}</p>
              </div>
            </article>
          </div>

          <button
            v-if="filtered.length > 1"
            type="button"
            class="nav-arrow nav-next"
            aria-label="Barang berikutnya"
            @click="next"
          >
            <svg
              class="arrow-icon"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2.2"
              stroke-linecap="round"
              stroke-linejoin="round"
              aria-hidden="true"
            >
              <polyline points="9 18 15 12 9 6" />
            </svg>
          </button>
        </div>

        <div v-if="filtered.length > 1" class="carousel-dots" role="tablist" aria-label="Pilih barang">
          <button
            v-for="(product, index) in filtered"
            :key="`dot-${product.id}`"
            type="button"
            class="dot"
            :class="{ active: index === activeIndex }"
            :aria-label="`Tampilkan ${product.name}`"
            :aria-selected="index === activeIndex"
            @click="goToIndex(index)"
          ></button>
        </div>
      </section>
    </main>
  </div>
</template>

<style scoped>
.catalog-page {
  position: relative;
  min-height: 100vh;
  background-color: #1e45fb;
  color: #ffffff;
  font-family: 'Playfair Display', Georgia, serif;
  display: flex;
  flex-direction: column;
  overflow-x: hidden;
}

/* Header Tengah */
.catalog-header {
  position: relative;
  z-index: 1;
  max-width: 1120px;
  width: 100%;
  margin: 0 auto;
  padding: 44px 20px 16px;
  box-sizing: border-box;
  display: flex;
  flex-direction: column;
  align-items: center;
  text-align: center;
}

.eyebrow {
  margin: 0 0 6px;
  font-family: 'Playfair Display', Georgia, serif;
  font-size: 0.8rem;
  font-weight: 600;
  letter-spacing: 0.16em;
  text-transform: uppercase;
  color: #ffffff;
}

.brand-title {
  margin: 0 0 26px;
  font-family: 'Caprasimo', 'Playfair Display', Georgia, serif;
  font-size: clamp(2.4rem, 5.5vw, 3.75rem);
  font-weight: 400;
  line-height: 0.95;
  letter-spacing: 0.02em;
  color: #ffffff;
}

/* Deretan Chip Kategori */
.category-bar {
  display: flex;
  flex-wrap: wrap;
  justify-content: center;
  align-items: center;
  gap: 12px;
  max-width: 100%;
  margin-bottom: 18px;
}

.category-pill {
  padding: 8px 18px;
  border: 1px solid #ffffff;
  border-radius: 8px;
  background-color: transparent;
  color: #ffffff;
  font-family: 'Playfair Display', Georgia, serif;
  font-size: 0.92rem;
  font-weight: 600;
  cursor: pointer;
  white-space: nowrap;
  transition: background-color 0.2s ease, color 0.2s ease, border-color 0.2s ease;
}

.category-pill:hover {
  border-color: #ffffff;
  color: #ffffff;
  background-color: rgba(255, 255, 255, 0.12);
}

.category-pill.active {
  background-color: #cdf22b;
  border-color: #cdf22b;
  color: #1e45fb;
}

/* Search Ringkas */
.search-wrap {
  position: relative;
  width: min(100%, 260px);
}

.search-icon {
  position: absolute;
  left: 4px;
  top: 50%;
  transform: translateY(-50%);
  width: 15px;
  height: 15px;
  color: #ffffff;
  pointer-events: none;
}

.search {
  width: 100%;
  padding: 7px 6px 7px 26px;
  border: 0;
  border-bottom: 1px solid #ffffff;
  background: transparent;
  color: #ffffff;
  font-family: 'Playfair Display', Georgia, serif;
  font-size: 0.9rem;
  outline: none;
  box-sizing: border-box;
}

.search::placeholder {
  color: rgba(255, 255, 255, 0.7);
}

.search:focus {
  border-bottom-color: #ffffff;
}

/* Area Carousel */
.catalog-main {
  position: relative;
  z-index: 1;
  flex: 1;
  width: 100%;
  max-width: 1120px;
  margin: 0 auto;
  padding: 12px 20px 56px;
  box-sizing: border-box;
  display: flex;
  flex-direction: column;
  align-items: center;
}

.carousel-section {
  width: 100%;
  outline: none;
  display: flex;
  flex-direction: column;
  align-items: center;
}

.carousel-stage {
  position: relative;
  width: 100%;
  height: 410px;
  display: flex;
  align-items: center;
  justify-content: center;
  user-select: none;
  touch-action: pan-y;
  cursor: grab;
}

.carousel-stage.dragging {
  cursor: grabbing;
}

.carousel-track {
  position: relative;
  width: 100%;
  height: 100%;
  display: flex;
  align-items: center;
  justify-content: center;
}

.product-card {
  position: absolute;
  width: 248px;
  min-height: 348px;
  padding: 20px 18px 22px;
  box-sizing: border-box;
  border-radius: 18px;
  background-color: #cdf22b;
  border: 1px solid #cdf22b;
  box-shadow: 0 10px 26px rgba(27, 20, 22, 0.28);
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: space-between;
  gap: 14px;
  cursor: pointer;
  will-change: transform, opacity;
  transition:
    transform 460ms cubic-bezier(0.22, 1, 0.36, 1),
    opacity 360ms ease,
    box-shadow 420ms ease,
    border-color 320ms ease;
}

.product-card.is-center {
  cursor: grab;
  border-color: #cdf22b;
  box-shadow: 0 20px 42px rgba(27, 20, 22, 0.38);
}

.carousel-stage.dragging .product-card.is-center {
  cursor: grabbing;
}

.product-card.out-of-stock .card-media {
  opacity: 0.6;
}

.card-media {
  width: 100%;
  flex: 1;
  display: flex;
  align-items: center;
  justify-content: center;
}

.card-media :deep(.product-image) {
  width: 100%;
  aspect-ratio: 1 / 1;
  display: flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
}

.card-media :deep(.product-image-file) {
  width: 88%;
  height: 88%;
  object-fit: contain;
  display: block;
  pointer-events: none;
}

.card-media :deep(.product-image-placeholder) {
  width: 76px;
  height: 76px;
  border-radius: 50%;
  background-color: #f1facb;
  color: #1e45fb;
  font-size: 1.75rem;
  font-weight: 700;
  display: flex;
  align-items: center;
  justify-content: center;
}

.card-caption {
  width: 100%;
  text-align: center;
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.product-name {
  margin: 0;
  font-family: 'Playfair Display', Georgia, serif;
  font-size: 1.05rem;
  font-weight: 700;
  line-height: 1.25;
  color: #ffffff;
}

.product-price {
  margin: 0;
  font-family: 'Playfair Display', Georgia, serif;
  font-size: 0.98rem;
  font-weight: 600;
  font-variant-numeric: lining-nums tabular-nums;
  color: #ffffff;
}

/* Tombol Panah Kiri & Kanan */
.nav-arrow {
  position: absolute;
  top: 50%;
  transform: translateY(-50%);
  z-index: 10;
  width: 40px;
  height: 40px;
  border-radius: 50%;
  border: 1px solid #ffffff;
  background-color: #ffffff;
  color: #1e45fb;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  box-shadow: 0 4px 14px rgba(27, 20, 22, 0.22);
  transition: background-color 0.2s ease, color 0.2s ease, border-color 0.2s ease;
}

.nav-arrow:hover {
  background-color: #ffffff;
  border-color: #ffffff;
  color: #1736c9;
}

.nav-prev {
  left: 8px;
}

.nav-next {
  right: 8px;
}

.arrow-icon {
  width: 18px;
  height: 18px;
}

/* Indikator Titik */
.carousel-dots {
  display: flex;
  flex-wrap: wrap;
  justify-content: center;
  align-items: center;
  gap: 8px;
  margin-top: 10px;
}

.dot {
  width: 8px;
  height: 8px;
  padding: 0;
  border: none;
  border-radius: 999px;
  background-color: #ffffff;
  cursor: pointer;
  transition: width 0.25s ease, background-color 0.25s ease;
}

.dot.active {
  width: 22px;
  background-color: #cdf22b;
}

/* Status */
.info {
  margin: 48px 0;
  color: #ffffff;
  font-size: 0.98rem;
}

.error {
  margin: 32px 0;
  padding: 12px 18px;
  border: 1px solid #f2b8be;
  border-radius: 10px;
  background: #fdecee;
  color: #b42318;
  font-size: 0.92rem;
}

/* Responsif Tablet */
@media (max-width: 960px) {
  .carousel-stage {
    height: 380px;
  }

  .product-card {
    width: 214px;
    min-height: 316px;
    padding: 16px 14px 18px;
  }
}

/* Responsif HP */
@media (max-width: 640px) {
  .catalog-header {
    padding: 28px 16px 12px;
  }

  .brand-title {
    margin-bottom: 18px;
  }

  .category-bar {
    flex-wrap: nowrap;
    justify-content: flex-start;
    overflow-x: auto;
    padding-bottom: 4px;
    scrollbar-width: none;
    -webkit-overflow-scrolling: touch;
  }

  .category-bar::-webkit-scrollbar {
    display: none;
  }

  .category-pill {
    flex: 0 0 auto;
    padding: 7px 14px;
    font-size: 0.85rem;
  }

  .carousel-stage {
    height: 340px;
  }

  .product-card {
    width: 192px;
    min-height: 286px;
    padding: 14px 12px 16px;
  }

  .nav-prev {
    left: 2px;
  }

  .nav-next {
    right: 2px;
  }

  .nav-arrow {
    width: 34px;
    height: 34px;
  }
}

@media (prefers-reduced-motion: reduce) {
  .category-pill,
  .product-card,
  .nav-arrow,
  .dot {
    transition: none;
  }
}
</style>
