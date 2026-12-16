<script setup>
import { ref, computed, onMounted } from 'vue'
import { productApi, checkoutApi } from '@/api'
import { useCart } from '@/composables/useCart'
import { CATEGORIES, resolveProductCategory } from '@/data/productCategories'
import ProductImage from '@/utils/productImage'

const products = ref([])
const loading = ref(false)
const error = ref(null)
const searchQuery = ref('')
const activeCategory = ref(CATEGORIES[0])

// State Checkout
const isCheckingOut = ref(false)
const checkoutError = ref(null)
const checkoutSuccess = ref(null)

const {
  cartItems,
  addToCart,
  updateQuantity,
  incrementQuantity,
  decrementQuantity,
  removeFromCart,
  clearCart,
  totalItemsCount,
  totalPrice,
  getItemQuantityInCart,
} = useCart()

const fetchProducts = async () => {
  loading.value = true
  error.value = null
  try {
    const data = await productApi.getProducts()
    products.value = Array.isArray(data) ? data : (data?.data || [])
  } catch (err) {
    error.value = err.message || 'Gagal memuat daftar barang.'
  } finally {
    loading.value = false
  }
}

const selectCategory = (category) => {
  activeCategory.value = category
}

const filteredProducts = computed(() => {
  const q = searchQuery.value.toLowerCase().trim()
  const categoryLabel = activeCategory.value.label

  return products.value.filter((p) => {
    const matchesCategory = categoryLabel === 'Semua Produk' || resolveProductCategory(p) === categoryLabel
    const matchesSearch = !q || p.name.toLowerCase().includes(q)
    return matchesCategory && matchesSearch
  })
})

const formatRupiah = (number) => {
  if (number === undefined || number === null) return 'Rp 0'
  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    minimumFractionDigits: 0,
    maximumFractionDigits: 0,
  }).format(number)
}

const formatDate = (dateStr) => {
  if (!dateStr) return new Date().toLocaleString('id-ID')
  return new Date(dateStr).toLocaleString('id-ID', {
    dateStyle: 'medium',
    timeStyle: 'short',
  })
}

/**
 * Memproses checkout transaksi kasir.
 * Menangani state loading, error dari backend, dan muat ulang stok setelah gagal maupun sukses.
 */
const handleCheckout = async () => {
  if (cartItems.value.length === 0 || isCheckingOut.value) return

  isCheckingOut.value = true
  checkoutError.value = null
  checkoutSuccess.value = null

  try {
    const payload = cartItems.value.map((item) => ({
      product_id: item.product_id,
      quantity: item.quantity,
    }))

    const response = await checkoutApi.checkout(payload)

    // Simpan struk transaksi sukses
    checkoutSuccess.value = response.transaction || response.data || response
    clearCart()

    // Muat ulang stok katalog barang
    await fetchProducts()
  } catch (err) {
    // Tampilkan pesan error spesifik dari backend (misal: "Stok Pulpen tidak cukup")
    checkoutError.value = err.message || 'Terjadi kesalahan saat memproses checkout.'

    // Wajib: muat ulang stok setelah gagal agar kasir melihat stok riil terbaru
    await fetchProducts()
  } finally {
    isCheckingOut.value = false
  }
}

const dismissError = () => {
  checkoutError.value = null
}

const closeReceiptModal = () => {
  checkoutSuccess.value = null
}

onMounted(() => {
  fetchProducts()
})
</script>

<template>
  <div class="cashier-page">
    <div class="cashier-layout">
      <!-- Kolom Kiri: Kategori & Katalog Barang -->
      <section class="catalog-section">
        <div class="category-bar">
          <div class="category-group">
            <h2 class="section-title">Kategori</h2>
            <nav class="category-chips" aria-label="Kategori produk">
              <button
                v-for="category in CATEGORIES"
                :key="category.slug"
                type="button"
                class="category-chip"
                :class="{ active: activeCategory.slug === category.slug }"
                :aria-pressed="activeCategory.slug === category.slug"
                @click="selectCategory(category)"
              >
                {{ category.label }}
              </button>
            </nav>
          </div>

          <button
            type="button"
            class="btn-refresh"
            :disabled="loading"
            @click="fetchProducts"
          >
            <svg
              class="icon-svg"
              :class="{ spinning: loading }"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
              stroke-linecap="round"
              stroke-linejoin="round"
              aria-hidden="true"
            >
              <path d="M21 12a9 9 0 1 1-2.64-6.36" />
              <polyline points="21 3 21 9 15 9" />
            </svg>
            <span>{{ loading ? 'Memuat...' : 'Muat Ulang' }}</span>
          </button>
        </div>

        <!-- Search Bar -->
        <div class="search-bar">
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
            v-model="searchQuery"
            type="text"
            placeholder="Cari nama barang..."
            class="search-input"
            aria-label="Cari nama barang"
          />
        </div>

        <!-- State Loading -->
        <div v-if="loading && products.length === 0" class="state-card loading-state">
          <div class="spinner"></div>
          <p>Mengambil data barang dari server...</p>
        </div>

        <!-- State Error -->
        <div v-else-if="error" class="state-card error-state">
          <p class="error-msg">
            <svg
              class="icon-svg inline-icon"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
              stroke-linecap="round"
              stroke-linejoin="round"
              aria-hidden="true"
            >
              <path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z" />
              <line x1="12" y1="9" x2="12" y2="13" />
              <line x1="12" y1="17" x2="12.01" y2="17" />
            </svg>
            <span>{{ error }}</span>
          </p>
          <button type="button" class="btn-retry" @click="fetchProducts">Coba Lagi</button>
        </div>

        <!-- State Kosong -->
        <div v-else-if="filteredProducts.length === 0" class="state-card empty-state">
          <p v-if="searchQuery">Tidak ada barang dengan nama "{{ searchQuery }}".</p>
          <p v-else>Belum ada barang aktif yang tersedia di kategori ini.</p>
        </div>

        <!-- Grid Barang -->
        <div v-else class="product-grid">
          <article
            v-for="product in filteredProducts"
            :key="product.id"
            class="product-card"
            :class="{
              'out-of-stock': product.stock === 0,
              'in-cart': getItemQuantityInCart(product.id) > 0,
            }"
          >
            <span
              class="stock-bubble"
              :class="{ empty: product.stock === 0 }"
              :aria-label="`Stok ${product.stock} pcs`"
              :title="`Sisa stok: ${product.stock} pcs`"
            >
              {{ product.stock }}
            </span>

            <ProductImage :name="product.name" :image-url="product.image_url" />

            <div class="product-info">
              <h3 class="product-name">{{ product.name }}</h3>
              <div class="product-price">{{ formatRupiah(product.price) }}</div>
            </div>

            <!-- Tombol Tambah ke Keranjang -->
            <button
              type="button"
              class="btn-add-cart"
              :disabled="product.stock === 0 || getItemQuantityInCart(product.id) >= product.stock"
              @click="addToCart(product)"
            >
              <span v-if="product.stock === 0">Stok Habis</span>
              <span v-else-if="getItemQuantityInCart(product.id) >= product.stock">Stok Maksimal</span>
              <span v-else>
                + Tambah <span v-if="getItemQuantityInCart(product.id) > 0">({{ getItemQuantityInCart(product.id) }})</span>
              </span>
            </button>
          </article>
        </div>
      </section>

      <!-- Kolom Kanan: Panel Nota (Sticky) -->
      <aside class="cart-section">
        <div class="cart-card">
          <div class="cart-header">
            <div class="cart-title-row">
              <h2 class="cart-title">Nota</h2>
              <span v-if="totalItemsCount > 0" class="cart-count-badge">
                {{ totalItemsCount }} item
              </span>
            </div>
            <button
              v-if="cartItems.length > 0"
              type="button"
              class="btn-clear-cart"
              :disabled="isCheckingOut"
              title="Kosongkan Nota"
              aria-label="Kosongkan Nota"
              @click="clearCart"
            >
              <svg
                class="icon-svg"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
                stroke-linecap="round"
                stroke-linejoin="round"
                aria-hidden="true"
              >
                <polyline points="3 6 5 6 21 6" />
                <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6" />
                <path d="M10 11v6" />
                <path d="M14 11v6" />
                <path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2" />
              </svg>
            </button>
          </div>

          <!-- Banner Error Checkout -->
          <div v-if="checkoutError" class="checkout-alert-error">
            <svg
              class="alert-icon-svg"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
              stroke-linecap="round"
              stroke-linejoin="round"
              aria-hidden="true"
            >
              <circle cx="12" cy="12" r="10" />
              <line x1="12" y1="8" x2="12" y2="12" />
              <line x1="12" y1="16" x2="12.01" y2="16" />
            </svg>
            <div class="alert-body">
              <div class="alert-title">Checkout Gagal!</div>
              <div class="alert-message">{{ checkoutError }}</div>
              <div class="alert-sub">Stok barang di katalog telah dimuat ulang otomatis.</div>
            </div>
            <button type="button" class="btn-alert-close" title="Tutup" aria-label="Tutup" @click="dismissError">
              <svg
                class="icon-svg-sm"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
                stroke-linecap="round"
                stroke-linejoin="round"
                aria-hidden="true"
              >
                <line x1="18" y1="6" x2="6" y2="18" />
                <line x1="6" y1="6" x2="18" y2="18" />
              </svg>
            </button>
          </div>

          <!-- Nota Kosong -->
          <div v-if="cartItems.length === 0" class="cart-empty">
            <p class="empty-text">Nota Kosong</p>
          </div>

          <!-- Daftar Item di Nota -->
          <div v-else class="cart-content">
            <div class="cart-items-list">
              <div
                v-for="item in cartItems"
                :key="item.product_id"
                class="cart-item"
              >
                <div class="cart-item-header">
                  <span class="cart-item-name">{{ item.name }}</span>
                  <button
                    type="button"
                    class="btn-remove-item"
                    :disabled="isCheckingOut"
                    title="Hapus barang"
                    aria-label="Hapus barang"
                    @click="removeFromCart(item.product_id)"
                  >
                    <svg
                      class="icon-svg-sm"
                      viewBox="0 0 24 24"
                      fill="none"
                      stroke="currentColor"
                      stroke-width="2"
                      stroke-linecap="round"
                      stroke-linejoin="round"
                      aria-hidden="true"
                    >
                      <line x1="18" y1="6" x2="6" y2="18" />
                      <line x1="6" y1="6" x2="18" y2="18" />
                    </svg>
                  </button>
                </div>

                <div class="cart-item-details">
                  <span class="cart-item-unit-price">{{ formatRupiah(item.price) }} / pcs</span>
                  <span class="cart-item-subtotal">{{ formatRupiah(item.price * item.quantity) }}</span>
                </div>

                <div class="cart-item-controls">
                  <div class="quantity-controller">
                    <button
                      type="button"
                      class="btn-qty"
                      :disabled="item.quantity <= 1 || isCheckingOut"
                      @click="decrementQuantity(item.product_id)"
                    >
                      -
                    </button>
                    <input
                      type="number"
                      min="1"
                      :max="item.stock"
                      :disabled="isCheckingOut"
                      :value="item.quantity"
                      class="qty-input"
                      @change="updateQuantity(item.product_id, $event.target.value, item.stock)"
                    />
                    <button
                      type="button"
                      class="btn-qty"
                      :disabled="item.quantity >= item.stock || isCheckingOut"
                      @click="incrementQuantity(item.product_id, item.stock)"
                    >
                      +
                    </button>
                  </div>
                  <span class="item-stock-limit">maks: {{ item.stock }}</span>
                </div>
              </div>
            </div>

            <!-- Total Ringkasan & Tombol Checkout -->
            <div class="cart-summary">
              <div class="summary-row">
                <span class="summary-label">Total Kuantitas:</span>
                <span class="summary-value">{{ totalItemsCount }} pcs</span>
              </div>
              <div class="summary-row total-row">
                <span class="total-label">Total Bayar:</span>
                <span class="total-amount">{{ formatRupiah(totalPrice) }}</span>
              </div>

              <!-- Tombol Checkout -->
              <button
                type="button"
                class="btn-checkout"
                :disabled="cartItems.length === 0 || isCheckingOut"
                @click="handleCheckout"
              >
                <span v-if="isCheckingOut" class="btn-checkout-loading">
                  <span class="spinner-small"></span> Memproses Checkout...
                </span>
                <span v-else>
                  Proses Checkout ({{ formatRupiah(totalPrice) }})
                </span>
              </button>
            </div>
          </div>
        </div>
      </aside>

      <!-- Modal Struk Transaksi Sukses -->
      <div v-if="checkoutSuccess" class="modal-backdrop" @click.self="closeReceiptModal">
        <div class="receipt-card">
          <div class="receipt-header">
            <div class="receipt-badge-success">
              <svg
                class="icon-svg-sm"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2.5"
                stroke-linecap="round"
                stroke-linejoin="round"
                aria-hidden="true"
              >
                <polyline points="20 6 9 17 4 12" />
              </svg>
              <span>Transaksi Berhasil</span>
            </div>
            <h2 class="receipt-title">Struk Penjualan Koperasi</h2>
            <div class="receipt-meta">
              <span>No: #{{ checkoutSuccess.id }}</span>
              <span>{{ formatDate(checkoutSuccess.created_at) }}</span>
            </div>
          </div>

          <div class="receipt-divider"></div>

          <div class="receipt-items">
            <div
              v-for="item in checkoutSuccess.items"
              :key="item.id"
              class="receipt-item-row"
            >
              <div class="receipt-item-desc">
                <span class="item-desc-name">{{ item.product ? item.product.name : `Barang #${item.product_id}` }}</span>
                <span class="item-desc-calc">
                  {{ item.quantity }} x {{ formatRupiah(item.price_at_purchase) }}
                </span>
              </div>
              <span class="receipt-item-subtotal">
                {{ formatRupiah(item.subtotal) }}
              </span>
            </div>
          </div>

          <div class="receipt-divider"></div>

          <div class="receipt-total-row">
            <span class="receipt-total-label">TOTAL AKHIR:</span>
            <span class="receipt-total-amount">{{ formatRupiah(checkoutSuccess.total) }}</span>
          </div>

          <div class="receipt-footer">
            <p class="receipt-thanks">Terima kasih atas kunjungan Anda!</p>
            <button type="button" class="btn-receipt-close" @click="closeReceiptModal">
              Transaksi Baru
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.cashier-page {
  min-height: calc(100vh - 65px);
  /* Latar transparan agar tema global dan dekorasi admin terlihat. */
  background-color: transparent;
  color: #1b1416;
  font-family: 'Playfair Display', Georgia, serif;
}

.cashier-layout {
  max-width: 1240px;
  margin: 0 auto;
  padding: 28px 20px 56px;
  box-sizing: border-box;
  display: grid;
  grid-template-columns: minmax(0, 1fr) 360px;
  gap: 28px;
  align-items: start;
}

/* Kolom Kiri: Kategori & Katalog */
.catalog-section {
  min-width: 0;
}

.category-bar {
  display: flex;
  justify-content: space-between;
  align-items: flex-end;
  gap: 16px;
  margin-bottom: 18px;
}

.category-group {
  min-width: 0;
  flex: 1;
}

.section-title {
  margin: 0 0 12px;
  font-family: 'Playfair Display', Georgia, serif;
  font-size: 1.45rem;
  font-weight: 700;
  color: var(--header-text);
  transition: color 300ms ease;
}

.category-chips {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.category-chip {
  padding: 8px 16px;
  border: 1px solid #d8cfc4;
  border-radius: 999px;
  background-color: #f8f5f0;
  color: #1b1416;
  font-family: 'Playfair Display', Georgia, serif;
  font-size: 0.9rem;
  font-weight: 600;
  cursor: pointer;
  white-space: nowrap;
  transition: background-color 0.2s ease, color 0.2s ease, border-color 0.2s ease;
}

.category-chip:hover {
  border-color: #1e45fb;
  color: #1e45fb;
}

.category-chip.active {
  background-color: #1e45fb;
  border-color: #1e45fb;
  color: #cdf22b;
}

.btn-refresh {
  flex-shrink: 0;
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 8px 14px;
  background-color: #f8f5f0;
  border: 1px solid #d8cfc4;
  border-radius: 999px;
  color: #1b1416;
  font-family: 'Playfair Display', Georgia, serif;
  font-size: 0.85rem;
  font-weight: 600;
  cursor: pointer;
  transition: border-color 0.2s ease, color 0.2s ease, background-color 0.2s ease;
}

.btn-refresh:hover:not(:disabled) {
  border-color: #1e45fb;
  color: #1e45fb;
}

.btn-refresh:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.icon-svg {
  width: 16px;
  height: 16px;
  flex-shrink: 0;
}

.icon-svg-sm {
  width: 14px;
  height: 14px;
  flex-shrink: 0;
}

.spinning {
  animation: spin 0.9s linear infinite;
}

.inline-icon {
  vertical-align: text-bottom;
  margin-right: 6px;
}

/* Search Bar */
.search-bar {
  position: relative;
  margin-bottom: 24px;
}

.search-icon {
  position: absolute;
  left: 14px;
  top: 50%;
  transform: translateY(-50%);
  width: 16px;
  height: 16px;
  color: #9a8f89;
  pointer-events: none;
}

.search-input {
  width: 100%;
  padding: 11px 16px 11px 40px;
  font-family: 'Playfair Display', Georgia, serif;
  font-size: 0.95rem;
  color: #1b1416;
  background-color: #f8f5f0;
  border: 1px solid #d8cfc4;
  border-radius: 12px;
  box-sizing: border-box;
  outline: none;
  transition: border-color 0.2s ease, box-shadow 0.2s ease;
}

.search-input::placeholder {
  color: #9a8f89;
}

.search-input:focus {
  border-color: #1e45fb;
  box-shadow: 0 0 0 3px rgba(30, 69, 251, 0.12);
}

/* State Cards */
.state-card {
  padding: 48px 24px;
  text-align: center;
  border-radius: 16px;
  background-color: #f8f5f0;
  border: 1px dashed #c9beb3;
  color: #9a8f89;
}

.spinner {
  width: 32px;
  height: 32px;
  margin: 0 auto 12px;
  border: 3px solid #dfd6cb;
  border-top-color: #1e45fb;
  border-radius: 50%;
  animation: spin 0.8s linear infinite;
}

@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}

.error-state {
  background-color: #fdecee;
  border-color: #f2b8be;
}

.error-msg {
  color: #b42318;
  font-weight: 600;
  margin: 0 0 12px;
}

.btn-retry {
  padding: 8px 18px;
  background-color: #1e45fb;
  color: #cdf22b;
  border: none;
  border-radius: 999px;
  font-family: 'Playfair Display', Georgia, serif;
  font-weight: 600;
  cursor: pointer;
}

/* Grid Barang */
.product-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
  gap: 24px 18px;
  padding-top: 8px;
  padding-left: 6px;
}

.product-card {
  position: relative;
  background-color: #f8f5f0;
  border: 2px solid transparent;
  border-radius: 16px;
  padding: 14px;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  gap: 10px;
  box-shadow: 0 2px 8px rgba(27, 20, 22, 0.05);
  transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
}

.product-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 10px 20px rgba(30, 69, 251, 0.1);
}

.product-card.in-cart {
  border-color: #1e45fb;
}

.product-card.out-of-stock {
  opacity: 0.72;
}

/* Bulatan stok lime / abu-abu di pojok kiri atas menimpa tepi */
.stock-bubble {
  position: absolute;
  top: -10px;
  left: -10px;
  z-index: 2;
  min-width: 32px;
  height: 32px;
  padding: 0 6px;
  box-sizing: border-box;
  border-radius: 999px;
  background-color: #cdf22b;
  color: #1e45fb;
  border: 2px solid #f1facb;
  font-size: 0.82rem;
  font-weight: 700;
  font-variant-numeric: lining-nums tabular-nums;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  box-shadow: 0 2px 6px rgba(27, 20, 22, 0.16);
}

.stock-bubble.empty {
  background-color: #9a8f89;
  color: #f8f5f0;
}

.product-card :deep(.product-image) {
  width: 100%;
  aspect-ratio: 1 / 1;
  border-radius: 12px;
  background-color: #f1facb;
  display: flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
}

.product-card :deep(.product-image-file) {
  width: 100%;
  height: 100%;
  padding: 12px;
  box-sizing: border-box;
  object-fit: contain;
  display: block;
}

.product-card :deep(.product-image-placeholder) {
  width: 58px;
  height: 58px;
  border-radius: 50%;
  background-color: #f8f5f0;
  color: #1e45fb;
  font-size: 1.4rem;
  font-weight: 700;
  display: flex;
  align-items: center;
  justify-content: center;
}

.product-info {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.product-name {
  margin: 0;
  font-family: 'Playfair Display', Georgia, serif;
  font-size: 1rem;
  font-weight: 600;
  color: #1b1416;
  line-height: 1.3;
}

.product-price {
  font-family: 'Playfair Display', Georgia, serif;
  font-size: 1.05rem;
  font-weight: 700;
  font-variant-numeric: lining-nums tabular-nums;
  color: #1b1416;
}

.btn-add-cart {
  width: 100%;
  padding: 10px 12px;
  background-color: #1e45fb;
  color: #cdf22b;
  border: none;
  border-radius: 10px;
  font-family: 'Playfair Display', Georgia, serif;
  font-weight: 700;
  font-size: 0.875rem;
  font-variant-numeric: lining-nums tabular-nums;
  cursor: pointer;
  transition: background-color 0.15s ease;
}

.btn-add-cart:hover:not(:disabled) {
  background-color: #1736c9;
}

.btn-add-cart:disabled {
  background-color: #9a8f89;
  color: #f8f5f0;
  cursor: not-allowed;
}

/* Kolom Kanan: Nota Sticky */
.cart-section {
  position: sticky;
  top: 84px;
}

.cart-card {
  background-color: #f8f5f0;
  border: 1px solid #dfd6cb;
  border-radius: 16px;
  box-shadow: 0 4px 16px rgba(27, 20, 22, 0.06);
  display: flex;
  flex-direction: column;
  overflow: hidden;
}

.cart-header {
  padding: 16px 18px;
  border-bottom: 1px solid #e5ddd3;
  display: flex;
  justify-content: space-between;
  align-items: center;
  background-color: #f8f5f0;
}

.cart-title-row {
  display: flex;
  align-items: center;
  gap: 10px;
}

.cart-title {
  margin: 0;
  font-family: 'Playfair Display', Georgia, serif;
  font-size: 1.35rem;
  font-weight: 700;
  color: #1e45fb;
}

.cart-count-badge {
  background-color: #f1facb;
  color: #1e45fb;
  font-size: 0.78rem;
  font-weight: 700;
  font-variant-numeric: lining-nums tabular-nums;
  padding: 3px 10px;
  border-radius: 999px;
}

.btn-clear-cart {
  background: transparent;
  border: 1px solid transparent;
  color: #1e45fb;
  cursor: pointer;
  padding: 6px;
  border-radius: 8px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  transition: color 0.15s ease, background-color 0.15s ease;
}

.btn-clear-cart:hover:not(:disabled) {
  color: #1736c9;
  background-color: #f1facb;
}

.btn-clear-cart:disabled {
  opacity: 0.45;
  cursor: not-allowed;
}

/* Alert Error Checkout */
.checkout-alert-error {
  background-color: #fdecee;
  border-bottom: 1px solid #f2b8be;
  padding: 12px 16px;
  display: flex;
  align-items: flex-start;
  gap: 10px;
  animation: slideDown 0.2s ease-out;
}

@keyframes slideDown {
  from {
    opacity: 0;
    transform: translateY(-8px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

.alert-icon-svg {
  width: 18px;
  height: 18px;
  color: #b42318;
  flex-shrink: 0;
  margin-top: 2px;
}

.alert-body {
  flex: 1;
}

.alert-title {
  font-weight: 700;
  color: #b42318;
  font-size: 0.875rem;
  margin-bottom: 2px;
}

.alert-message {
  color: #b42318;
  font-size: 0.85rem;
  font-weight: 600;
}

.alert-sub {
  color: #9a8f89;
  font-size: 0.75rem;
  margin-top: 4px;
}

.btn-alert-close {
  background: none;
  border: none;
  color: #b42318;
  cursor: pointer;
  padding: 2px;
  display: inline-flex;
  align-items: center;
}

/* Nota Kosong */
.cart-empty {
  padding: 64px 20px;
  text-align: center;
  display: flex;
  align-items: center;
  justify-content: center;
}

.empty-text {
  font-family: 'Playfair Display', Georgia, serif;
  font-size: 1rem;
  font-weight: 600;
  color: #9a8f89;
  margin: 0;
}

.cart-content {
  display: flex;
  flex-direction: column;
}

.cart-items-list {
  max-height: 360px;
  overflow-y: auto;
  padding: 14px 16px;
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.cart-item {
  background-color: #f1facb;
  border: 1px solid #dfd6cb;
  border-radius: 10px;
  padding: 10px 12px;
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.cart-item-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 8px;
}

.cart-item-name {
  font-size: 0.92rem;
  font-weight: 700;
  color: #1b1416;
}

.btn-remove-item {
  background: none;
  border: none;
  color: #1e45fb;
  cursor: pointer;
  padding: 2px;
  display: inline-flex;
  align-items: center;
  transition: color 0.15s ease;
}

.btn-remove-item:hover:not(:disabled) {
  color: #1736c9;
}

.btn-remove-item:disabled {
  opacity: 0.4;
  cursor: not-allowed;
}

.cart-item-details {
  display: flex;
  justify-content: space-between;
  font-size: 0.84rem;
  font-variant-numeric: lining-nums tabular-nums;
}

.cart-item-unit-price {
  color: #9a8f89;
}

.cart-item-subtotal {
  font-weight: 700;
  color: #1b1416;
}

.cart-item-controls {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-top: 2px;
}

.quantity-controller {
  display: flex;
  align-items: center;
  border: 1px solid #d0c6ba;
  border-radius: 8px;
  overflow: hidden;
  background-color: #f8f5f0;
}

.btn-qty {
  width: 28px;
  height: 28px;
  border: none;
  background-color: #f1facb;
  color: #1b1416;
  font-family: 'Playfair Display', Georgia, serif;
  font-weight: 700;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: background-color 0.15s ease;
}

.btn-qty:hover:not(:disabled) {
  background-color: #dfd6cb;
}

.btn-qty:disabled {
  opacity: 0.4;
  cursor: not-allowed;
}

.qty-input {
  width: 40px;
  height: 28px;
  border: none;
  background-color: #f8f5f0;
  color: #1b1416;
  text-align: center;
  font-family: 'Playfair Display', Georgia, serif;
  font-size: 0.875rem;
  font-weight: 700;
  font-variant-numeric: lining-nums tabular-nums;
  outline: none;
  -moz-appearance: textfield;
  appearance: textfield;
}

.qty-input:disabled {
  background-color: #f1facb;
}

.qty-input::-webkit-outer-spin-button,
.qty-input::-webkit-inner-spin-button {
  -webkit-appearance: none;
  margin: 0;
}

.item-stock-limit {
  font-size: 0.76rem;
  font-variant-numeric: lining-nums tabular-nums;
  color: #9a8f89;
}

.cart-summary {
  padding: 16px 18px;
  background-color: #f8f5f0;
  border-top: 1px solid #e5ddd3;
}

.summary-row {
  display: flex;
  justify-content: space-between;
  font-size: 0.88rem;
  font-variant-numeric: lining-nums tabular-nums;
  margin-bottom: 8px;
  color: #9a8f89;
}

.summary-value {
  font-weight: 700;
  color: #1b1416;
}

.total-row {
  margin-top: 10px;
  padding-top: 12px;
  border-top: 1px dashed #c9beb3;
  font-size: 1.05rem;
  margin-bottom: 16px;
}

.total-label {
  font-weight: 700;
  color: #1b1416;
}

.total-amount {
  font-weight: 700;
  color: #1e45fb;
  font-size: 1.25rem;
  font-variant-numeric: lining-nums tabular-nums;
}

.btn-checkout {
  width: 100%;
  padding: 12px 16px;
  background-color: #1e45fb;
  color: #cdf22b;
  border: none;
  border-radius: 10px;
  font-family: 'Playfair Display', Georgia, serif;
  font-size: 0.95rem;
  font-weight: 700;
  font-variant-numeric: lining-nums tabular-nums;
  cursor: pointer;
  transition: background-color 0.2s ease;
  display: flex;
  align-items: center;
  justify-content: center;
}

.btn-checkout:hover:not(:disabled) {
  background-color: #1736c9;
}

.btn-checkout:disabled {
  background-color: #9a8f89;
  color: #f8f5f0;
  cursor: not-allowed;
  opacity: 0.75;
}

.btn-checkout-loading {
  display: flex;
  align-items: center;
  gap: 8px;
}

.spinner-small {
  width: 16px;
  height: 16px;
  border: 2px solid #f8f5f0;
  border-top-color: transparent;
  border-radius: 50%;
  animation: spin 0.6s linear infinite;
}

/* Modal Struk Sukses */
.modal-backdrop {
  position: fixed;
  inset: 0;
  background-color: rgba(27, 20, 22, 0.55);
  backdrop-filter: blur(2px);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 50;
  padding: 16px;
  animation: fadeIn 0.2s ease-out;
}

@keyframes fadeIn {
  from { opacity: 0; }
  to { opacity: 1; }
}

.receipt-card {
  background-color: #f8f5f0;
  color: #1b1416;
  width: 100%;
  max-width: 420px;
  border: 1px solid #dfd6cb;
  border-radius: 16px;
  padding: 24px;
  box-shadow: 0 20px 30px rgba(27, 20, 22, 0.2);
  animation: scaleUp 0.2s ease-out;
}

@keyframes scaleUp {
  from { transform: scale(0.96); opacity: 0; }
  to { transform: scale(1); opacity: 1; }
}

.receipt-header {
  text-align: center;
}

.receipt-badge-success {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  background-color: #f1facb;
  color: #1e45fb;
  font-size: 0.825rem;
  font-weight: 700;
  padding: 5px 14px;
  border-radius: 999px;
  margin-bottom: 10px;
}

.receipt-title {
  font-family: 'Playfair Display', Georgia, serif;
  font-size: 1.3rem;
  font-weight: 700;
  color: #1e45fb;
  margin: 0 0 6px;
}

.receipt-meta {
  display: flex;
  justify-content: center;
  gap: 12px;
  font-size: 0.8rem;
  font-variant-numeric: lining-nums tabular-nums;
  color: #9a8f89;
}

.receipt-divider {
  border-top: 1px dashed #c9beb3;
  margin: 16px 0;
}

.receipt-items {
  max-height: 240px;
  overflow-y: auto;
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.receipt-item-row {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  font-size: 0.88rem;
  font-variant-numeric: lining-nums tabular-nums;
}

.receipt-item-desc {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.item-desc-name {
  font-weight: 600;
  color: #1b1416;
}

.item-desc-calc {
  font-size: 0.78rem;
  color: #9a8f89;
}

.receipt-item-subtotal {
  font-weight: 700;
  color: #1b1416;
}

.receipt-total-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  font-size: 1.1rem;
  font-variant-numeric: lining-nums tabular-nums;
}

.receipt-total-label {
  font-weight: 700;
  color: #1b1416;
}

.receipt-total-amount {
  font-weight: 700;
  color: #1e45fb;
  font-size: 1.35rem;
}

.receipt-footer {
  margin-top: 20px;
  text-align: center;
}

.receipt-thanks {
  font-size: 0.85rem;
  color: #9a8f89;
  margin: 0 0 16px;
  font-style: italic;
}

.btn-receipt-close {
  width: 100%;
  padding: 12px;
  background-color: #1e45fb;
  color: #cdf22b;
  border: none;
  border-radius: 10px;
  font-family: 'Playfair Display', Georgia, serif;
  font-weight: 700;
  font-size: 0.95rem;
  cursor: pointer;
  transition: background-color 0.15s ease;
}

.btn-receipt-close:hover {
  background-color: #1736c9;
}

/* Responsif Tablet & HP */
@media (max-width: 900px) {
  .cashier-layout {
    grid-template-columns: 1fr;
    gap: 24px;
  }

  .cart-section {
    position: static;
  }
}

@media (max-width: 760px) {
  .cashier-layout {
    padding: 20px 16px 40px;
  }

  .category-bar {
    flex-direction: column;
    align-items: stretch;
    gap: 12px;
  }

  .btn-refresh {
    align-self: flex-end;
  }

  .category-chips {
    flex-wrap: nowrap;
    overflow-x: auto;
    padding-bottom: 4px;
    scrollbar-width: none;
    -webkit-overflow-scrolling: touch;
  }

  .category-chips::-webkit-scrollbar {
    display: none;
  }

  .category-chip {
    flex: 0 0 auto;
  }

  .product-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 20px 14px;
  }
}

@media (prefers-reduced-motion: reduce) {
  .category-chip,
  .btn-refresh,
  .search-input,
  .product-card,
  .btn-add-cart,
  .btn-clear-cart,
  .btn-remove-item,
  .btn-qty,
  .btn-checkout,
  .btn-receipt-close {
    transition: none;
  }

  .product-card:hover {
    transform: none;
  }

  .spinning,
  .spinner,
  .spinner-small,
  .checkout-alert-error,
  .modal-backdrop,
  .receipt-card {
  animation: none;
  }
}
</style>
