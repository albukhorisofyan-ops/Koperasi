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
          <nav class="category-tabs" aria-label="Kategori produk">
            <button
              v-for="category in CATEGORIES"
              :key="category.slug"
              type="button"
              class="category-tab"
              :class="{ active: activeCategory.slug === category.slug }"
              :aria-pressed="activeCategory.slug === category.slug"
              @click="selectCategory(category)"
            >
              {{ category.label }}
            </button>
          </nav>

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
              class="stock-starburst"
              :class="{ empty: product.stock === 0 }"
              :aria-label="`Stok ${product.stock} pcs`"
              :title="`Sisa stok: ${product.stock} pcs`"
            >
              <svg class="stock-starburst-shape" viewBox="0 0 100 100" aria-hidden="true">
                <polygon
                  points="50.00,1.00 56.49,30.03 78.80,10.36 66.99,37.66 96.60,34.86 71.00,50.00 96.60,65.14 66.99,62.34 78.80,89.64 56.49,69.97 50.00,99.00 43.51,69.97 21.20,89.64 33.01,62.34 3.40,65.14 29.00,50.00 3.40,34.86 33.01,37.66 21.20,10.36 43.51,30.03"
                />
              </svg>
              <span class="stock-starburst-value">{{ product.stock }}</span>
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
          <header class="cart-header">
            <h2 class="cart-title">Nota</h2>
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
          </header>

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
                  <div class="quantity-controller">
                    <button
                      type="button"
                      class="btn-qty btn-qty-minus"
                      :disabled="item.quantity <= 1 || isCheckingOut"
                      title="Kurangi jumlah"
                      aria-label="Kurangi jumlah"
                      @click="decrementQuantity(item.product_id)"
                    >
                      <svg
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="3"
                        stroke-linecap="round"
                        aria-hidden="true"
                      >
                        <line x1="5" y1="12" x2="19" y2="12" />
                      </svg>
                    </button>
                    <input
                      type="number"
                      min="1"
                      :max="item.stock"
                      :disabled="isCheckingOut"
                      :value="item.quantity"
                      class="qty-input"
                      aria-label="Jumlah barang"
                      @change="updateQuantity(item.product_id, $event.target.value, item.stock)"
                    />
                    <button
                      type="button"
                      class="btn-qty btn-qty-plus"
                      :disabled="item.quantity >= item.stock || isCheckingOut"
                      title="Tambah jumlah"
                      aria-label="Tambah jumlah"
                      @click="incrementQuantity(item.product_id, item.stock)"
                    >
                      <svg
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="3"
                        stroke-linecap="round"
                        aria-hidden="true"
                      >
                        <line x1="12" y1="5" x2="12" y2="19" />
                        <line x1="5" y1="12" x2="19" y2="12" />
                      </svg>
                    </button>
                  </div>
                </div>

                <div class="cart-item-details">
                  <span class="cart-item-unit-price">{{ formatRupiah(item.price) }} / pcs</span>
                  <span class="cart-item-subtotal">{{ formatRupiah(item.price * item.quantity) }}</span>
                </div>

                <div class="cart-item-footer">
                  <span class="item-stock-limit">maks: {{ item.stock }}</span>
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
                      <polyline points="3 6 5 6 21 6" />
                      <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6" />
                      <path d="M10 11v6" />
                      <path d="M14 11v6" />
                      <path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2" />
                    </svg>
                  </button>
                </div>
              </div>
            </div>

            <!-- Total Ringkasan & Tombol Checkout -->
            <div class="cart-summary">
              <div class="summary-row">
                <span class="summary-label">Barang {{ totalItemsCount }}</span>
              </div>
              <div class="summary-row total-row">
                <span class="total-label">Total Harga</span>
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
  color: var(--ink);
  font-family: var(--font-display);
}

.cashier-layout {
  max-width: 1280px;
  margin: 0 auto;
  padding: 30px 20px 60px;
  box-sizing: border-box;
  display: grid;
  grid-template-columns: minmax(0, 1fr) 372px;
  gap: 30px;
  align-items: start;
}

/* Kolom Kiri: Kategori & Katalog */
.catalog-section {
  min-width: 0;
}

.category-bar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 14px;
  margin-bottom: 16px;
}

.category-tabs {
  flex: 1;
  min-width: 0;
  display: flex;
  align-items: center;
  gap: 22px;
  overflow-x: auto;
  scrollbar-width: none;
  -webkit-overflow-scrolling: touch;
}

.category-tabs::-webkit-scrollbar {
  display: none;
}

.category-tab {
  flex: 0 0 auto;
  padding: 8px 0 9px;
  background: transparent;
  border: 0;
  border-bottom: 4px solid transparent;
  border-radius: 0;
  color: var(--header-text);
  font-family: var(--font-display);
  font-size: 1.02rem;
  font-weight: 700;
  line-height: 1.1;
  opacity: 0.72;
  cursor: pointer;
  transition: opacity 0.2s ease, border-color 0.2s ease;
}

.category-tab:hover {
  opacity: 1;
}

.category-tab.active {
  opacity: 1;
  border-bottom-color: var(--accent);
}

.category-tab:focus-visible {
  outline: 2px solid var(--accent);
  outline-offset: 3px;
}

.btn-refresh {
  flex-shrink: 0;
  display: inline-flex;
  align-items: center;
  gap: 7px;
  padding: 8px 14px;
  box-sizing: border-box;
  background-color: var(--card);
  color: var(--ink);
  border: 2px solid var(--ink);
  border-radius: 999px;
  font-family: var(--font-display);
  font-size: 0.82rem;
  font-weight: 700;
  cursor: pointer;
  box-shadow: 0 2px 0 color-mix(in srgb, var(--ink) 25%, transparent);
  transition: transform 0.15s ease, box-shadow 0.15s ease, opacity 0.15s ease;
}

.btn-refresh:hover:not(:disabled) {
  transform: translateY(-1px);
}

.btn-refresh:active:not(:disabled) {
  transform: translateY(1px);
  box-shadow: none;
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
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 0 18px;
  margin-bottom: 22px;
  box-sizing: border-box;
  background-color: var(--card);
  border: 2px solid transparent;
  border-radius: 999px;
  box-shadow: 0 4px 14px color-mix(in srgb, var(--ink) 8%, transparent);
  transition: border-color 0.2s ease, box-shadow 0.2s ease;
}

.search-bar:focus-within {
  border-color: var(--accent);
  box-shadow: 0 0 0 3px color-mix(in srgb, var(--accent) 35%, transparent);
}

.search-icon {
  width: 18px;
  height: 18px;
  flex-shrink: 0;
  color: var(--muted);
  pointer-events: none;
}

.search-input {
  flex: 1;
  min-width: 0;
  padding: 13px 0;
  background: transparent;
  border: 0;
  color: var(--ink);
  font-family: var(--font-display);
  font-size: 0.95rem;
  outline: none;
}

.search-input::placeholder {
  color: var(--muted);
}

/* State Cards */
.state-card {
  padding: 56px 24px;
  background-color: var(--card);
  border: 2px dashed var(--muted);
  border-radius: 22px;
  color: var(--muted);
  font-family: var(--font-display);
  text-align: center;
}

.state-card p {
  margin: 0;
}

.spinner {
  width: 34px;
  height: 34px;
  margin: 0 auto 14px;
  border: 3px solid var(--muted);
  border-top-color: var(--accent);
  border-radius: 50%;
  animation: spin 0.8s linear infinite;
}

@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}

.error-state {
  border-color: var(--danger);
}

.error-msg {
  margin: 0 0 14px;
  color: var(--danger);
  font-weight: 700;
}

.btn-retry {
  padding: 9px 20px;
  background-color: var(--accent);
  color: var(--on-accent);
  border: 2px solid var(--ink);
  border-radius: 999px;
  font-family: var(--font-display);
  font-weight: 700;
  cursor: pointer;
}

.btn-retry:hover {
  opacity: 0.85;
}

/* Grid Barang */
.product-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 26px 18px;
  padding: 8px 4px 0;
}

.product-card {
  position: relative;
  display: flex;
  flex-direction: column;
  gap: 12px;
  padding: 16px;
  background-color: var(--card);
  border: 2px solid transparent;
  border-radius: 22px;
  box-shadow: 0 6px 18px color-mix(in srgb, var(--ink) 9%, transparent);
  transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
}

.product-card:hover {
  transform: translateY(-3px);
  box-shadow: 0 12px 24px color-mix(in srgb, var(--ink) 15%, transparent);
}

.product-card.in-cart {
  border-color: var(--ink);
}

.product-card.out-of-stock {
  opacity: 0.78;
}

/* Badge stok bintang 10 duri di pojok kiri atas kartu */
.stock-starburst {
  position: absolute;
  top: -18px;
  left: -16px;
  z-index: 2;
  width: 64px;
  height: 64px;
  display: grid;
  place-items: center;
  color: var(--accent);
  filter: drop-shadow(0 3px 3px color-mix(in srgb, var(--ink) 22%, transparent));
  pointer-events: none;
}

.stock-starburst-shape {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  overflow: visible;
}

.stock-starburst-shape polygon {
  fill: currentColor;
  stroke: var(--ink);
  stroke-width: 2.5;
  stroke-linejoin: round;
  vector-effect: non-scaling-stroke;
}

.stock-starburst-value {
  position: relative;
  z-index: 1;
  color: var(--on-accent);
  font-family: var(--font-display);
  font-size: 0.85rem;
  font-weight: 700;
  line-height: 1;
  font-variant-numeric: lining-nums tabular-nums;
}

.stock-starburst.empty {
  color: var(--muted);
}

.stock-starburst.empty .stock-starburst-value {
  color: var(--ink);
}

.product-card :deep(.product-image) {
  width: 100%;
  aspect-ratio: 1 / 1;
  border-radius: 16px;
  background-color: var(--tint);
  display: flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
}

.product-card :deep(.product-image-file) {
  width: 100%;
  height: 100%;
  padding: 14px;
  box-sizing: border-box;
  object-fit: contain;
  display: block;
}

.product-card :deep(.product-image-placeholder) {
  width: 64px;
  height: 64px;
  border-radius: 50%;
  background-color: var(--card);
  color: var(--ink);
  font-family: var(--font-display);
  font-size: 1.5rem;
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
  color: var(--ink);
  font-family: var(--font-display);
  font-size: 1.02rem;
  font-weight: 700;
  line-height: 1.25;
  overflow-wrap: anywhere;
}

.product-price {
  color: var(--muted);
  font-family: var(--font-display);
  font-size: 1rem;
  font-weight: 700;
  font-variant-numeric: lining-nums tabular-nums;
}

.btn-add-cart {
  width: 100%;
  margin-top: auto;
  padding: 9px 12px;
  box-sizing: border-box;
  background-color: transparent;
  color: var(--ink);
  border: 2px solid var(--ink);
  border-radius: 999px;
  font-family: var(--font-display);
  font-size: 0.85rem;
  font-weight: 700;
  font-variant-numeric: lining-nums tabular-nums;
  cursor: pointer;
  transition: background-color 0.15s ease, color 0.15s ease, border-color 0.15s ease, opacity 0.15s ease;
}

.btn-add-cart:hover:not(:disabled) {
  background-color: var(--ink);
  color: var(--card);
}

.btn-add-cart:disabled {
  border-color: var(--muted);
  color: var(--muted);
  opacity: 0.7;
  cursor: not-allowed;
}

/* Kolom Kanan: Nota Sticky */
.cart-section {
  position: sticky;
  top: 84px;
}

.cart-card {
  position: relative;
  display: flex;
  flex-direction: column;
  background-color: var(--card);
  border: 2px solid var(--ink);
  border-radius: 22px;
  box-shadow: 0 10px 26px color-mix(in srgb, var(--ink) 16%, transparent);
}

.cart-header {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  min-height: 40px;
  padding: 10px 18px 2px;
  box-sizing: border-box;
}

/* Label Nota berupa tab miring yang menimpa pojok kiri atas */
.cart-title {
  position: absolute;
  top: -24px;
  left: -10px;
  z-index: 3;
  margin: 0;
  padding: 3px 24px 5px;
  background-color: var(--accent);
  color: var(--on-accent);
  border: 2px solid var(--ink);
  border-radius: 10px;
  font-family: var(--font-display);
  font-size: 1.25rem;
  font-weight: 700;
  line-height: 1.05;
  transform: rotate(-6deg);
  transform-origin: left center;
  box-shadow: 0 4px 0 color-mix(in srgb, var(--ink) 18%, transparent);
}

.btn-clear-cart {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 7px;
  background: transparent;
  border: 2px solid transparent;
  border-radius: 50%;
  color: var(--ink);
  cursor: pointer;
  transition: color 0.15s ease, background-color 0.15s ease, border-color 0.15s ease, opacity 0.15s ease;
}

.btn-clear-cart:hover:not(:disabled) {
  background-color: color-mix(in srgb, var(--danger) 10%, transparent);
  border-color: var(--danger);
  color: var(--danger);
}

.btn-clear-cart:disabled {
  opacity: 0.45;
  cursor: not-allowed;
}

/* Alert Error Checkout */
.checkout-alert-error {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  margin: 4px 16px 12px;
  padding: 12px 14px;
  background-color: var(--card);
  border: 2px solid var(--danger);
  border-radius: 14px;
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
  flex-shrink: 0;
  margin-top: 2px;
  color: var(--danger);
}

.alert-body {
  flex: 1;
  min-width: 0;
}

.alert-title {
  margin-bottom: 2px;
  color: var(--danger);
  font-size: 0.85rem;
  font-weight: 700;
}

.alert-message {
  color: var(--danger);
  font-size: 0.82rem;
  font-weight: 600;
  line-height: 1.3;
  overflow-wrap: anywhere;
}

.alert-sub {
  margin-top: 4px;
  color: var(--muted);
  font-size: 0.72rem;
}

.btn-alert-close {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 2px;
  background: none;
  border: 0;
  border-radius: 50%;
  color: var(--danger);
  cursor: pointer;
}

.btn-alert-close:hover {
  background-color: color-mix(in srgb, var(--danger) 10%, transparent);
}

/* Nota Kosong */
.cart-empty {
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 64px 20px;
  text-align: center;
}

.empty-text {
  margin: 0;
  color: var(--muted);
  font-family: var(--font-display);
  font-size: 1.05rem;
  font-weight: 700;
}

.cart-content {
  display: flex;
  flex-direction: column;
}

.cart-items-list {
  max-height: 380px;
  overflow-y: auto;
  padding: 10px 16px 2px;
  display: flex;
  flex-direction: column;
  gap: 12px;
  scrollbar-width: thin;
  scrollbar-color: var(--muted) transparent;
}

.cart-item {
  display: flex;
  flex-direction: column;
  gap: 8px;
  padding: 12px 14px;
  background-color: var(--card);
  border: 2px solid var(--ink);
  border-radius: 14px;
}

.cart-item-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 10px;
}

.cart-item-name {
  flex: 1;
  min-width: 0;
  color: var(--ink);
  font-family: var(--font-display);
  font-size: 0.9rem;
  font-weight: 700;
  line-height: 1.25;
  overflow-wrap: anywhere;
}

.quantity-controller {
  flex-shrink: 0;
  display: flex;
  align-items: center;
  gap: 5px;
}

.btn-qty {
  width: 27px;
  height: 27px;
  padding: 0;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  border: 2px solid var(--ink);
  border-radius: 50%;
  cursor: pointer;
  transition: transform 0.12s ease, opacity 0.12s ease;
}

.btn-qty svg {
  width: 12px;
  height: 12px;
}

.btn-qty-minus {
  background-color: var(--danger);
  color: var(--card);
}

.btn-qty-plus {
  background-color: var(--accent);
  color: var(--on-accent);
}

.btn-qty:hover:not(:disabled) {
  transform: scale(1.06);
}

.btn-qty:active:not(:disabled) {
  transform: scale(0.96);
}

.btn-qty:disabled {
  opacity: 0.3;
  cursor: not-allowed;
}

.qty-input {
  width: 36px;
  height: 27px;
  padding: 0;
  box-sizing: border-box;
  background-color: var(--tint);
  color: var(--ink);
  border: 2px solid var(--ink);
  border-radius: 999px;
  text-align: center;
  font-family: var(--font-display);
  font-size: 0.82rem;
  font-weight: 700;
  font-variant-numeric: lining-nums tabular-nums;
  outline: none;
  -moz-appearance: textfield;
  appearance: textfield;
}

.qty-input:focus {
  border-color: var(--accent);
}

.qty-input:disabled {
  opacity: 0.6;
}

.qty-input::-webkit-outer-spin-button,
.qty-input::-webkit-inner-spin-button {
  -webkit-appearance: none;
  margin: 0;
}

.cart-item-details {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: 8px;
  font-family: var(--font-display);
  font-variant-numeric: lining-nums tabular-nums;
}

.cart-item-unit-price {
  color: var(--muted);
  font-size: 0.78rem;
}

.cart-item-subtotal {
  color: var(--ink);
  font-size: 0.9rem;
  font-weight: 700;
  white-space: nowrap;
}

.cart-item-footer {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
}

.item-stock-limit {
  color: var(--muted);
  font-size: 0.72rem;
  font-variant-numeric: lining-nums tabular-nums;
}

.btn-remove-item {
  width: 26px;
  height: 26px;
  padding: 0;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  background: transparent;
  color: var(--muted);
  border: 2px solid var(--muted);
  border-radius: 50%;
  cursor: pointer;
  transition: color 0.15s ease, border-color 0.15s ease, opacity 0.15s ease;
}

.btn-remove-item:hover:not(:disabled) {
  color: var(--danger);
  border-color: var(--danger);
}

.btn-remove-item:disabled {
  opacity: 0.4;
  cursor: not-allowed;
}

.cart-summary {
  margin-top: 12px;
  padding: 16px 18px 18px;
  border-top: 2px dashed color-mix(in srgb, var(--ink) 22%, transparent);
}

.summary-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  margin-bottom: 10px;
  font-family: var(--font-display);
  font-variant-numeric: lining-nums tabular-nums;
}

.summary-label {
  color: var(--ink);
  font-size: 0.92rem;
  font-weight: 700;
}

.total-row {
  margin-top: 12px;
  margin-bottom: 16px;
  padding-top: 12px;
  border-top: 2px dashed color-mix(in srgb, var(--ink) 22%, transparent);
}

.total-label {
  color: var(--ink);
  font-size: 1rem;
  font-weight: 700;
}

.total-amount {
  color: var(--ink);
  font-size: 1.35rem;
  font-weight: 700;
  font-variant-numeric: lining-nums tabular-nums;
}

.btn-checkout {
  width: 100%;
  padding: 13px 16px;
  box-sizing: border-box;
  display: flex;
  align-items: center;
  justify-content: center;
  background-color: var(--accent);
  color: var(--on-accent);
  border: 2px solid var(--ink);
  border-radius: 999px;
  font-family: var(--font-display);
  font-size: 0.95rem;
  font-weight: 700;
  font-variant-numeric: lining-nums tabular-nums;
  cursor: pointer;
  box-shadow: 0 4px 0 var(--ink);
  transition: transform 0.15s ease, box-shadow 0.15s ease, opacity 0.15s ease;
}

.btn-checkout:hover:not(:disabled) {
  transform: translateY(-1px);
  box-shadow: 0 5px 0 var(--ink);
}

.btn-checkout:active:not(:disabled) {
  transform: translateY(3px);
  box-shadow: 0 1px 0 var(--ink);
}

.btn-checkout:disabled {
  opacity: 0.5;
  cursor: not-allowed;
  box-shadow: 0 4px 0 color-mix(in srgb, var(--ink) 45%, transparent);
}

.btn-checkout-loading {
  display: flex;
  align-items: center;
  gap: 8px;
}

.spinner-small {
  width: 16px;
  height: 16px;
  border: 2px solid var(--on-accent);
  border-top-color: transparent;
  border-radius: 50%;
  animation: spin 0.6s linear infinite;
}

/* Modal Struk Sukses */
.modal-backdrop {
  position: fixed;
  inset: 0;
  z-index: 50;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 16px;
  background-color: color-mix(in srgb, var(--ink) 62%, transparent);
  backdrop-filter: blur(2px);
  animation: fadeIn 0.2s ease-out;
}

@keyframes fadeIn {
  from {
    opacity: 0;
  }
  to {
    opacity: 1;
  }
}

.receipt-card {
  width: 100%;
  max-width: 420px;
  padding: 24px;
  box-sizing: border-box;
  background-color: var(--card);
  color: var(--ink);
  border: 2px solid var(--ink);
  border-radius: 22px;
  box-shadow: 0 24px 48px color-mix(in srgb, var(--ink) 30%, transparent);
  animation: scaleUp 0.2s ease-out;
}

@keyframes scaleUp {
  from {
    transform: scale(0.96);
    opacity: 0;
  }
  to {
    transform: scale(1);
    opacity: 1;
  }
}

.receipt-header {
  text-align: center;
}

.receipt-badge-success {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  margin-bottom: 10px;
  padding: 5px 14px;
  background-color: var(--accent);
  color: var(--on-accent);
  border: 2px solid var(--ink);
  border-radius: 999px;
  font-family: var(--font-display);
  font-size: 0.8rem;
  font-weight: 700;
}

.receipt-title {
  margin: 0 0 6px;
  color: var(--ink);
  font-family: var(--font-display);
  font-size: 1.3rem;
  font-weight: 700;
}

.receipt-meta {
  display: flex;
  justify-content: center;
  gap: 12px;
  color: var(--muted);
  font-size: 0.78rem;
  font-variant-numeric: lining-nums tabular-nums;
}

.receipt-divider {
  margin: 16px 0;
  border-top: 2px dashed color-mix(in srgb, var(--ink) 18%, transparent);
}

.receipt-items {
  max-height: 240px;
  overflow-y: auto;
  display: flex;
  flex-direction: column;
  gap: 10px;
  scrollbar-width: thin;
  scrollbar-color: var(--muted) transparent;
}

.receipt-item-row {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 10px;
  font-size: 0.86rem;
  font-variant-numeric: lining-nums tabular-nums;
}

.receipt-item-desc {
  display: flex;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
}

.item-desc-name {
  color: var(--ink);
  font-weight: 700;
}

.item-desc-calc {
  color: var(--muted);
  font-size: 0.76rem;
}

.receipt-item-subtotal {
  color: var(--ink);
  font-weight: 700;
  white-space: nowrap;
}

.receipt-total-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  font-size: 1.05rem;
  font-variant-numeric: lining-nums tabular-nums;
}

.receipt-total-label {
  color: var(--ink);
  font-weight: 700;
}

.receipt-total-amount {
  color: var(--ink);
  font-size: 1.35rem;
  font-weight: 700;
}

.receipt-footer {
  margin-top: 20px;
  text-align: center;
}

.receipt-thanks {
  margin: 0 0 16px;
  color: var(--muted);
  font-size: 0.84rem;
  font-style: italic;
}

.btn-receipt-close {
  width: 100%;
  padding: 12px;
  box-sizing: border-box;
  background-color: var(--accent);
  color: var(--on-accent);
  border: 2px solid var(--ink);
  border-radius: 999px;
  font-family: var(--font-display);
  font-size: 0.95rem;
  font-weight: 700;
  cursor: pointer;
  box-shadow: 0 4px 0 var(--ink);
  transition: transform 0.15s ease, box-shadow 0.15s ease;
}

.btn-receipt-close:hover {
  transform: translateY(-1px);
}

.btn-receipt-close:active {
  transform: translateY(3px);
  box-shadow: 0 1px 0 var(--ink);
}

/* Responsif Tablet & HP */
@media (max-width: 1020px) {
  .cashier-layout {
    grid-template-columns: 1fr;
    gap: 34px;
  }

  .cart-section {
    position: static;
  }
}

@media (max-width: 760px) {
  .cashier-layout {
    padding: 24px 16px 44px;
    gap: 30px;
  }

  .category-tabs {
    gap: 18px;
  }

  .category-tab {
    padding-bottom: 8px;
    border-bottom-width: 3px;
    font-size: 0.95rem;
  }

  .btn-refresh {
    padding: 7px 12px;
    font-size: 0.78rem;
  }

  .search-bar {
    margin-bottom: 18px;
    padding: 0 16px;
  }

  .search-input {
    padding: 12px 0;
  }

  .product-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 24px 12px;
    padding-left: 2px;
    padding-right: 2px;
  }

  .product-card {
    gap: 10px;
    padding: 12px;
  }

  .stock-starburst {
    top: -15px;
    left: -12px;
    width: 56px;
    height: 56px;
  }

  .stock-starburst-value {
    font-size: 0.78rem;
  }

  .product-card :deep(.product-image) {
    border-radius: 13px;
  }

  .product-card :deep(.product-image-file) {
    padding: 10px;
  }

  .product-name {
    font-size: 0.92rem;
  }

  .product-price {
    font-size: 0.9rem;
  }

  .btn-add-cart {
    padding: 8px 10px;
    font-size: 0.78rem;
  }

  .cart-title {
    left: -6px;
    padding: 3px 20px 4px;
    font-size: 1.15rem;
  }

  .cart-header {
    padding-right: 14px;
  }

  .cart-items-list {
    padding: 10px 12px 2px;
  }

  .cart-item {
    padding: 11px 12px;
  }

  .cart-summary {
    padding: 14px 14px 16px;
  }

  .receipt-card {
    padding: 20px;
  }
}

@media (prefers-reduced-motion: reduce) {
  .category-tab,
  .btn-refresh,
  .search-bar,
  .product-card,
  .btn-add-cart,
  .btn-clear-cart,
  .btn-qty,
  .btn-remove-item,
  .btn-checkout,
  .btn-receipt-close {
    transition: none;
  }

  .product-card:hover,
  .btn-qty:hover,
  .btn-checkout:hover,
  .btn-receipt-close:hover {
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
