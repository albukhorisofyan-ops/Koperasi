<script setup>
import { computed, onMounted, onUnmounted, reactive, ref } from 'vue'
import '@fontsource/caprasimo/400.css'
import '@fontsource/playfair-display/400.css'
import '@fontsource/playfair-display/600.css'
import '@fontsource/playfair-display/700.css'
import { apiClient } from '@/api/client'
import { CATEGORIES, resolveProductCategory } from '@/data/productCategories'
import ProductImage from '@/utils/productImage'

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
  // Perbarui stok otomatis tiap 30 detik.
  timer = setInterval(loadProducts, 30000)
})

onUnmounted(() => {
  if (timer) clearInterval(timer)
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
</script>

<template>
  <div class="catalog-page">
    <section class="hero">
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

    <main class="catalog-main">
      <aside class="category-sidebar">
        <h2 class="section-title">Kategori</h2>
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
            {{ category.label }}
          </button>
        </nav>
      </aside>

      <section class="catalog-content">
        <div class="catalog-toolbar">
          <input
            v-model="search"
            type="search"
            class="search"
            placeholder="Cari nama barang..."
            aria-label="Cari nama barang"
          />
        </div>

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
            </div>
          </article>
        </TransitionGroup>
      </section>
    </main>
  </div>
</template>

<style scoped>
.catalog-page {
  min-height: 100vh;
  background: #f8f5f0;
  color: #1b1416;
  font-family: 'Playfair Display', Georgia, serif;
}

/* Hero */
.hero {
  position: relative;
  min-height: clamp(280px, 38vw, 380px);
  padding: 36px 20px 150px;
  box-sizing: border-box;
  background: #ede6dd;
  display: flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
}

.hero-title {
  position: relative;
  z-index: 1;
  margin: 0;
  color: #6e1f2f;
  font-family: 'Caprasimo', 'Playfair Display', Georgia, serif;
  font-size: clamp(2.5rem, 6vw, 5rem);
  font-weight: 400;
  line-height: 0.9;
  letter-spacing: 0.015em;
  text-align: center;
  transform: translateY(-8%);
}

.hero-image {
  position: absolute;
  left: 50%;
  bottom: 0;
  z-index: 2;
  width: auto;
  height: clamp(130px, 23vw, 230px);
  max-width: min(78%, 620px);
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

/* Layout */
.catalog-main {
  width: 100%;
  max-width: 1200px;
  margin: 0 auto;
  padding: 44px 24px 72px;
  box-sizing: border-box;
  display: grid;
  grid-template-columns: 200px minmax(0, 1fr);
  gap: 44px;
  align-items: start;
}

.category-sidebar {
  position: sticky;
  top: 24px;
}

.section-title {
  margin: 0 0 18px;
  color: #1b1416;
  font-family: 'Playfair Display', Georgia, serif;
  font-size: 1.45rem;
  font-weight: 700;
}

.category-list {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.category-button {
  padding: 10px 14px;
  border: 0;
  border-radius: 999px;
  background: transparent;
  color: #1b1416;
  font-family: 'Playfair Display', Georgia, serif;
  font-size: 1rem;
  font-weight: 600;
  text-align: left;
  cursor: pointer;
}

.category-button:hover {
  background: #ede6dd;
  color: #6e1f2f;
}

.category-button.active {
  background: #6e1f2f;
  color: #f8f5f0;
}

.catalog-content {
  min-width: 0;
}

.catalog-toolbar {
  display: flex;
  justify-content: flex-end;
  margin-bottom: 24px;
}

.search {
  width: min(100%, 260px);
  padding: 7px 0;
  border: 0;
  border-bottom: 1px solid #9a8f89;
  border-radius: 0;
  background: transparent;
  color: #1b1416;
  font-family: 'Playfair Display', Georgia, serif;
  font-size: 0.95rem;
  outline: none;
}

.search::placeholder {
  color: #9a8f89;
}

.search:focus {
  border-bottom-color: #6e1f2f;
}

/* Product grid */
.product-grid {
  position: relative;
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 30px 20px;
}

.product-card {
  display: flex;
  flex-direction: column;
  gap: 10px;
  min-width: 0;
}

.product-card .product-image {
  width: 100%;
  aspect-ratio: 1 / 1;
  margin: 0;
  border: 0;
  border-radius: 16px;
  background: #ede6dd;
  display: flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
}

.product-card .product-image :deep(.product-image-file) {
  width: 100%;
  height: 100%;
  padding: 14px;
  box-sizing: border-box;
  object-fit: contain;
  display: block;
}
.product-card .product-image :deep(.product-image-placeholder) {
  width: 64px;
  height: 64px;
  border-radius: 50%;
  background: #f8f5f0;
  color: #6e1f2f;
  font-size: 1.5rem;
  font-weight: 700;
  display: flex;
  align-items: center;
  justify-content: center;
}

.card-caption {
  display: flex;
  flex-direction: column;
  gap: 3px;
}

@media (hover: hover) {
  .product-card .product-image {
    transition:
      transform 300ms cubic-bezier(0.2, 0.8, 0.2, 1),
      box-shadow 300ms ease;
  }

  .product-card .product-image :deep(.product-image-file) {
    transition: transform 400ms cubic-bezier(0.2, 0.8, 0.2, 1);
  }

  .product-card:hover .product-image {
    transform: translateY(-6px);
    box-shadow: 0 14px 28px rgba(110, 31, 47, 0.18);
  }

  .product-card:hover .product-image :deep(.product-image-file) {
    transform: scale(1.1);
  }
}

@media (prefers-reduced-motion: reduce) {
  .product-card .product-image,
  .product-card .product-image :deep(.product-image-file) {
    transition: none;
  }

  .product-card:hover .product-image,
  .product-card:hover .product-image :deep(.product-image-file) {
    transform: none;
  }
}

.product-name {
  margin: 0;
  color: #1b1416;
  font-family: 'Playfair Display', Georgia, serif;
  font-size: 1rem;
  font-weight: 600;
  line-height: 1.25;
}

.product-card:hover .product-name {
  color: #6e1f2f;
}

.product-price {
  margin: 0;
  color: #9a8f89;
  font-size: 0.85rem;
  font-weight: 500;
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
  width: calc((100% - 60px) / 4);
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

/* States */
.info {
  margin: 0;
  color: #9a8f89;
  font-size: 0.95rem;
}

.error {
  margin: 0;
  padding: 12px 16px;
  border: 1px solid #d8b4bc;
  border-radius: 10px;
  background: #f5e9ec;
  color: #6e1f2f;
  font-size: 0.9rem;
}

/* Tablet */
@media (max-width: 1024px) {
  .catalog-main {
    grid-template-columns: 170px minmax(0, 1fr);
    gap: 32px;
  }

  .product-grid {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }

  .cards-leave-active {
    width: calc((100% - 40px) / 3);
  }
}

/* HP: kategori jadi chip horizontal, grid 2 kolom. */
@media (max-width: 760px) {
  .hero {
    min-height: 250px;
    padding: 28px 16px 62px;
  }

  .hero-title {
    font-size: clamp(1.05rem, 5.5vw, 4rem);
  }

  .hero-image {
    height: clamp(110px, 30vw, 165px);
  }

  .catalog-main {
    grid-template-columns: 1fr;
    gap: 20px;
    padding: 24px 16px 48px;
  }

  .category-sidebar {
    position: static;
    min-width: 0;
  }

  .section-title {
    margin-bottom: 10px;
    font-size: 1.15rem;
  }

  .category-list {
    flex-direction: row;
    gap: 8px;
    overflow-x: auto;
    padding-bottom: 4px;
    scrollbar-width: none;
    -webkit-overflow-scrolling: touch;
  }

  .category-list::-webkit-scrollbar {
    display: none;
  }

  .category-button {
    flex: 0 0 auto;
    padding: 8px 15px;
    border: 1px solid #d8cfc5;
    font-size: 0.9rem;
    white-space: nowrap;
  }

  .catalog-toolbar {
    justify-content: stretch;
    margin-bottom: 18px;
  }

  .search {
    width: 100%;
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
</style>
