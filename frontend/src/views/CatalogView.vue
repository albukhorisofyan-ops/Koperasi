<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { apiClient } from '@/api/client'
import ProductImage from '@/utils/productImage'

const products = ref([])
const search = ref('')
const loading = ref(true)
const errorMessage = ref('')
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

onMounted(() => {
  loadProducts()
  // Perbarui stok otomatis tiap 30 detik.
  timer = setInterval(loadProducts, 30000)
})

onUnmounted(() => {
  if (timer) clearInterval(timer)
})

const filtered = computed(() => {
  const keyword = search.value.trim().toLowerCase()
  if (!keyword) return products.value
  return products.value.filter((p) => p.name.toLowerCase().includes(keyword))
})

function formatRupiah(value) {
  return 'Rp ' + Number(value).toLocaleString('id-ID')
}

function statusOf(stock) {
  if (stock <= 0) return { label: 'Habis', css: 'out' }
  if (stock <= 5) return { label: 'Hampir habis', css: 'low' }
  return { label: 'Tersedia', css: 'ok' }
}
</script>

<template>
  <div class="catalog-page">
    <header class="catalog-header">
      <div class="catalog-title">
        <span class="icon">🏪</span>
        <div>
          <h1>Koperasi</h1>
          <p>Daftar barang dan stok</p>
        </div>
      </div>
    </header>

    <main class="catalog-main">
      <input
        v-model="search"
        type="search"
        class="search"
        placeholder="Cari nama barang..."
      />

      <p v-if="loading" class="info">Memuat...</p>
      <p v-else-if="errorMessage" class="error">{{ errorMessage }}</p>
      <p v-else-if="filtered.length === 0" class="info">Barang tidak ditemukan.</p>

      <div v-else class="grid">
        <article v-for="product in filtered" :key="product.id" class="card">
          <ProductImage :name="product.name" :image-url="product.image_url" />
          <h2>{{ product.name }}</h2>
          <p class="price">{{ formatRupiah(product.price) }}</p>
          <div class="stock-row">
            <span class="stock-label">Sisa stok</span>
            <span class="badge" :class="statusOf(product.stock).css">
              {{ product.stock }} pcs · {{ statusOf(product.stock).label }}
            </span>
          </div>
        </article>
      </div>
    </main>
  </div>
</template>

<style scoped>
.catalog-page {
  min-height: 100vh;
  background: #f8fafc;
}
.catalog-header {
  background: #fff;
  border-bottom: 1px solid #e2e8f0;
  padding: 12px 16px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
}
.catalog-title {
  display: flex;
  align-items: center;
  gap: 10px;
}
.icon { font-size: 1.75rem; }
h1 { margin: 0; font-size: 1.25rem; color: #0f172a; }
.catalog-title p { margin: 0; color: #64748b; font-size: 0.85rem; }
.catalog-main {
  max-width: 1100px;
  margin: 0 auto;
  padding: 16px;
}
.search {
  width: 100%;
  box-sizing: border-box;
  padding: 12px 14px;
  border: 1px solid #cbd5e1;
  border-radius: 12px;
  font-size: 1rem;
  margin-bottom: 16px;
}
.grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
  gap: 16px;
}
.card {
  background: #fff;
  border: 1px solid #e2e8f0;
  border-radius: 14px;
  padding: 16px;
}
.product-image {
  width: 100%;
  aspect-ratio: 1 / 1;
  margin-bottom: 12px;
  border-radius: 10px;
  border: 1px solid #e2e8f0;
  background: #f1f5f9;
  display: flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
}
.product-image :deep(.product-image-file) {
  width: 100%;
  height: 100%;
  object-fit: cover;
  display: block;
}
.product-image :deep(.product-image-placeholder) {
  width: 64px;
  height: 64px;
  border-radius: 50%;
  background: #e2e8f0;
  color: #475569;
  font-size: 1.5rem;
  font-weight: 700;
  display: flex;
  align-items: center;
  justify-content: center;
}
.card h2 { margin: 0 0 8px; font-size: 1.05rem; color: #0f172a; }
.price { margin: 0 0 12px; color: #059669; font-weight: 700; font-size: 1.25rem; }
.stock-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  border-top: 1px solid #f1f5f9;
  padding-top: 10px;
}
.stock-label { color: #64748b; font-size: 0.85rem; }
.badge {
  padding: 4px 10px;
  border-radius: 999px;
  font-size: 0.8rem;
  font-weight: 600;
}
.badge.ok { background: #d1fae5; color: #065f46; }
.badge.low { background: #fef3c7; color: #92400e; }
.badge.out { background: #fee2e2; color: #991b1b; }
.info { color: #64748b; }
.error {
  background: #fef2f2;
  border: 1px solid #fecaca;
  color: #991b1b;
  padding: 10px 12px;
  border-radius: 10px;
}
</style>