<script setup>
import { ref, computed, onMounted } from 'vue'
import { productApi } from '@/api'
import ProductImage from '@/utils/productImage'

const products = ref([])
const loading = ref(false)
const listError = ref(null)
const successNotice = ref(null)
const searchQuery = ref('')

// Form Tambah Barang
const newProduct = ref({
  name: '',
  price: '',
  stock: '',
})
const isSubmittingNew = ref(false)
const createError = ref(null)
const newImageInput = ref(null)
const newImageFile = ref(null)
const newImagePreview = ref('')

// Modal Ganti Gambar
const imageModal = ref({
  open: false,
  id: null,
  name: '',
  currentUrl: '',
  loading: false,
  error: null,
})
const imageInput = ref(null)
const imageFile = ref(null)
const imagePreview = ref('')

// Modal Ubah Barang (Edit)
const editModal = ref({
  open: false,
  id: null,
  name: '',
  price: '',
  loading: false,
  error: null,
})

// Modal Restock (Tambah Stok)
const restockModal = ref({
  open: false,
  id: null,
  name: '',
  currentStock: 0,
  quantity: 1,
  loading: false,
  error: null,
})

// Modal Nonaktifkan Barang
const deactivateModal = ref({
  open: false,
  id: null,
  name: '',
  loading: false,
  error: null,
})

const fetchProducts = async () => {
  loading.value = true
  listError.value = null
  try {
    const data = await productApi.getProducts()
    products.value = Array.isArray(data) ? data : (data?.data || [])
  } catch (err) {
    listError.value = err.message || 'Gagal memuat daftar barang.'
  } finally {
    loading.value = false
  }
}

const filteredProducts = computed(() => {
  if (!searchQuery.value.trim()) {
    return products.value
  }
  const q = searchQuery.value.toLowerCase().trim()
  return products.value.filter((p) => p.name.toLowerCase().includes(q))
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

const showSuccess = (msg) => {
  successNotice.value = msg
  setTimeout(() => {
    if (successNotice.value === msg) {
      successNotice.value = null
    }
  }, 4000)
}

const revokePreview = (previewRef) => {
  if (previewRef.value) {
    URL.revokeObjectURL(previewRef.value)
    previewRef.value = ''
  }
}

const clearNewImage = () => {
  revokePreview(newImagePreview)
  newImageFile.value = null
  if (newImageInput.value) newImageInput.value.value = ''
}

const handleNewImageChange = (event) => {
  const file = event.target.files?.[0] || null
  revokePreview(newImagePreview)
  newImageFile.value = file
  newImagePreview.value = file ? URL.createObjectURL(file) : ''
}

const clearImageSelection = () => {
  revokePreview(imagePreview)
  imageFile.value = null
  if (imageInput.value) imageInput.value.value = ''
}

const handleImageChange = (event) => {
  const file = event.target.files?.[0] || null
  revokePreview(imagePreview)
  imageFile.value = file
  imagePreview.value = file ? URL.createObjectURL(file) : ''
}

const openImageModal = (product) => {
  clearImageSelection()
  imageModal.value = {
    open: true,
    id: product.id,
    name: product.name,
    currentUrl: product.image_url || '',
    loading: false,
    error: null,
  }
}

const closeImageModal = () => {
  imageModal.value.open = false
  clearImageSelection()
}

const handleUploadImage = async () => {
  imageModal.value.error = null

  if (!imageFile.value) {
    imageModal.value.error = 'Pilih file gambar terlebih dahulu.'
    return
  }

  imageModal.value.loading = true
  try {
    await productApi.uploadProductImage(imageModal.value.id, imageFile.value)

    showSuccess(`Gambar barang "${imageModal.value.name}" berhasil diperbarui!`)
    closeImageModal()

    await fetchProducts()
  } catch (err) {
    imageModal.value.error = err.message || 'Gagal mengunggah gambar barang.'
  } finally {
    imageModal.value.loading = false
  }
}

/**
 * Handle submit tambah barang baru
 */
const handleCreateProduct = async () => {
  createError.value = null

  if (!newProduct.value.name.trim()) {
    createError.value = 'Nama barang harus diisi.'
    return
  }
  if (!newProduct.value.price || parseInt(newProduct.value.price, 10) <= 0) {
    createError.value = 'Harga harus berupa bilangan bulat lebih dari 0.'
    return
  }
  if (newProduct.value.stock === '' || parseInt(newProduct.value.stock, 10) < 0) {
    createError.value = 'Stok awal harus bilangan bulat >= 0.'
    return
  }

  isSubmittingNew.value = true
  try {
    const payload = {
      name: newProduct.value.name.trim(),
      price: parseInt(newProduct.value.price, 10),
      stock: parseInt(newProduct.value.stock, 10),
    }

    if (newImageFile.value) {
      const formData = new FormData()
      Object.entries(payload).forEach(([key, value]) => formData.append(key, value))
      formData.append('image', newImageFile.value)
      await productApi.createProduct(formData)
    } else {
      await productApi.createProduct(payload)
    }

    showSuccess(`Barang "${newProduct.value.name}" berhasil ditambahkan!`)
    newProduct.value = { name: '', price: '', stock: '' }
    clearNewImage()

    // Muat ulang daftar barang
    await fetchProducts()
  } catch (err) {
    createError.value = err.message || 'Gagal menambahkan barang.'
  } finally {
    isSubmittingNew.value = false
  }
}

/**
 * Buka modal ubah nama/harga
 */
const openEditModal = (product) => {
  editModal.value = {
    open: true,
    id: product.id,
    name: product.name,
    price: product.price,
    loading: false,
    error: null,
  }
}

const closeEditModal = () => {
  editModal.value.open = false
}

/**
 * Handle submit simpan perubahan nama/harga
 */
const handleUpdateProduct = async () => {
  editModal.value.error = null

  if (!editModal.value.name.trim()) {
    editModal.value.error = 'Nama barang tidak boleh kosong.'
    return
  }
  if (!editModal.value.price || parseInt(editModal.value.price, 10) <= 0) {
    editModal.value.error = 'Harga harus lebih dari 0.'
    return
  }

  editModal.value.loading = true
  try {
    await productApi.updateProduct(editModal.value.id, {
      name: editModal.value.name.trim(),
      price: parseInt(editModal.value.price, 10),
    })

    showSuccess(`Data barang "${editModal.value.name}" berhasil diperbarui!`)
    closeEditModal()

    // Muat ulang daftar barang
    await fetchProducts()
  } catch (err) {
    editModal.value.error = err.message || 'Gagal memperbarui barang.'
  } finally {
    editModal.value.loading = false
  }
}

/**
 * Buka modal restock
 */
const openRestockModal = (product) => {
  restockModal.value = {
    open: true,
    id: product.id,
    name: product.name,
    currentStock: product.stock,
    quantity: 10,
    loading: false,
    error: null,
  }
}

const closeRestockModal = () => {
  restockModal.value.open = false
}

/**
 * Handle submit tambah stok (restock)
 */
const handleRestockProduct = async () => {
  restockModal.value.error = null

  const qty = parseInt(restockModal.value.quantity, 10)
  if (isNaN(qty) || qty <= 0) {
    restockModal.value.error = 'Jumlah tambahan restock harus bilangan bulat > 0.'
    return
  }

  restockModal.value.loading = true
  try {
    await productApi.restockProduct(restockModal.value.id, qty)

    showSuccess(`Stok "${restockModal.value.name}" berhasil ditambah sebanyak +${qty} pcs!`)
    closeRestockModal()

    // Muat ulang daftar barang
    await fetchProducts()
  } catch (err) {
    restockModal.value.error = err.message || 'Gagal menambahkan stok.'
  } finally {
    restockModal.value.loading = false
  }
}

/**
 * Buka modal nonaktifkan barang
 */
const openDeactivateModal = (product) => {
  deactivateModal.value = {
    open: true,
    id: product.id,
    name: product.name,
    loading: false,
    error: null,
  }
}

const closeDeactivateModal = () => {
  deactivateModal.value.open = false
}

/**
 * Handle submit nonaktifkan barang
 */
const handleDeactivateProduct = async () => {
  deactivateModal.value.error = null
  deactivateModal.value.loading = true
  try {
    await productApi.deactivateProduct(deactivateModal.value.id)

    showSuccess(`Barang "${deactivateModal.value.name}" berhasil dinonaktifkan!`)
    closeDeactivateModal()

    // Muat ulang daftar barang agar barang nonaktif hilang dari daftar
    await fetchProducts()
  } catch (err) {
    deactivateModal.value.error = err.message || 'Gagal menonaktifkan barang.'
  } finally {
    deactivateModal.value.loading = false
  }
}

onMounted(() => {
  fetchProducts()
})
</script>

<template>
  <div class="manage-page">
    <div class="manage-layout">
      <header class="page-header">
        <div class="page-heading">
          <h1 class="page-title">Kelola Barang &amp; Stok</h1>
          <p class="page-subtitle">Tambah barang baru, perbarui nama/harga, atau tambah stok barang (restock)</p>
        </div>
        <div class="header-actions">
          <button type="button" class="btn-refresh" :disabled="loading" @click="fetchProducts">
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
      </header>

      <!-- Alert Sukses Toast/Banner -->
      <div v-if="successNotice" class="alert-banner alert-success">
        <span class="alert-inline">
          <svg
            class="icon-svg"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="2.4"
            stroke-linecap="round"
            stroke-linejoin="round"
            aria-hidden="true"
          >
            <polyline points="20 6 9 17 4 12" />
          </svg>
          <span>{{ successNotice }}</span>
        </span>
        <button type="button" class="btn-close-alert" aria-label="Tutup" @click="successNotice = null">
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

      <div class="manage-grid">
        <!-- Formulir Tambah Barang Baru -->
        <section class="panel form-card">
          <div class="panel-heading">
            <h2 class="card-title">Tambah Barang Baru</h2>
            <p class="card-subtitle">Masukkan rincian nama, harga satuan, dan stok awal barang</p>
          </div>

          <div v-if="createError" class="alert-banner alert-danger">
            <span class="alert-inline">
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
                <circle cx="12" cy="12" r="10" />
                <line x1="12" y1="8" x2="12" y2="12" />
                <line x1="12" y1="16" x2="12.01" y2="16" />
              </svg>
              <span>{{ createError }}</span>
            </span>
            <button type="button" class="btn-close-alert" aria-label="Tutup" @click="createError = null">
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

          <form class="create-form" @submit.prevent="handleCreateProduct">
            <div class="form-group form-group-name">
              <label class="form-label">Nama Barang</label>
              <input
                v-model="newProduct.name"
                type="text"
                placeholder="Contoh: Pulpen Gel 0.5mm"
                class="form-input"
                required
              />
            </div>

            <div class="form-group">
              <label class="form-label">Harga Satuan (Rp)</label>
              <input
                v-model="newProduct.price"
                type="number"
                min="1"
                placeholder="Contoh: 3500"
                class="form-input num"
                required
              />
            </div>

            <div class="form-group">
              <label class="form-label">Stok Awal (pcs)</label>
              <input
                v-model="newProduct.stock"
                type="number"
                min="0"
                placeholder="Contoh: 50"
                class="form-input num"
                required
              />
            </div>

            <div class="form-group form-group-btn">
              <label class="form-label invisible-label">Aksi</label>
              <button
                type="submit"
                class="btn-submit-product"
                :disabled="isSubmittingNew"
              >
                <span v-if="isSubmittingNew">Menyimpan...</span>
                <span v-else>+ Tambah Barang</span>
              </button>
            </div>

            <div class="form-group form-group-image">
              <label class="form-label">Gambar Barang (opsional)</label>
              <input
                ref="newImageInput"
                type="file"
                accept="image/jpeg,image/png,image/webp"
                class="form-input file-input"
                @change="handleNewImageChange"
              />
              <span class="form-hint">Format JPG, JPEG, PNG, atau WEBP. Maksimal 2 MB.</span>
              <div v-if="newImagePreview" class="image-preview">
                <img :src="newImagePreview" alt="Pratinjau gambar barang" />
              </div>
            </div>
          </form>
        </section>

        <!-- Daftar Barang -->
        <section class="panel list-card">
          <div class="panel-heading list-heading">
            <h2 class="card-title num">Daftar Inventaris Barang ({{ products.length }} produk)</h2>
            <div class="search-box">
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
                class="search-input-small"
              />
            </div>
          </div>

          <!-- State Loading -->
          <div v-if="loading && products.length === 0" class="state-card loading-state">
            <div class="spinner"></div>
            <p>Mengambil data barang...</p>
          </div>

          <!-- State Error -->
          <div v-else-if="listError" class="state-card error-state">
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
              <span>{{ listError }}</span>
            </p>
            <button type="button" class="btn-retry" @click="fetchProducts">Coba Lagi</button>
          </div>

          <!-- State Kosong -->
          <div v-else-if="filteredProducts.length === 0" class="state-card empty-state">
            <p v-if="searchQuery">Tidak ada barang yang cocok dengan "{{ searchQuery }}".</p>
            <p v-else>Belum ada barang aktif di database.</p>
          </div>

          <!-- Daftar Barang -->
          <div v-else class="product-list">
            <div
              v-for="product in filteredProducts"
              :key="product.id"
              class="product-row"
              :class="{ 'is-inactive': product.is_active === false }"
            >
              <div class="product-thumb">
                <ProductImage :name="product.name" :image-url="product.image_url" />
              </div>

              <div class="product-body">
                <div class="product-top">
                  <div class="product-identity">
                    <h3 class="product-name">{{ product.name }}</h3>
                    <span class="product-id num">#{{ product.id }}</span>
                  </div>

                  <span
                    class="stock-bubble num"
                    :class="{ empty: product.stock === 0 }"
                    :aria-label="`Sisa stok ${product.stock} pcs`"
                    :title="`Sisa stok: ${product.stock} pcs`"
                  >
                    <svg class="stock-bubble-shape" viewBox="0 0 100 100" aria-hidden="true">
                      <polygon
                        points="50.00,1.00 56.49,30.03 78.80,10.36 66.99,37.66 96.60,34.86 71.00,50.00 96.60,65.14 66.99,62.34 78.80,89.64 56.49,69.97 50.00,99.00 43.51,69.97 21.20,89.64 33.01,62.34 3.40,65.14 29.00,50.00 3.40,34.86 33.01,37.66 21.20,10.36 43.51,30.03"
                      />
                    </svg>
                    <span class="stock-bubble-value">{{ product.stock }}</span>
                  </span>
                </div>

                <div class="product-bottom">
                  <div class="product-price num">{{ formatRupiah(product.price) }}</div>

                  <div class="product-actions">
                    <button
                      type="button"
                      class="btn-action btn-image"
                      title="Ganti Gambar Barang"
                      @click="openImageModal(product)"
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
                        <rect x="3" y="3" width="18" height="18" rx="2" ry="2" />
                        <circle cx="8.5" cy="8.5" r="1.5" />
                        <polyline points="21 15 16 10 5 21" />
                      </svg>
                      <span>Gambar</span>
                    </button>
                    <button
                      type="button"
                      class="btn-action btn-edit"
                      title="Ubah Nama atau Harga"
                      @click="openEditModal(product)"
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
                        <path d="M12 20h9" />
                        <path d="M16.5 3.5a2.121 2.121 0 1 1 3 3L7 19l-4 1 1-4L16.5 3.5z" />
                      </svg>
                      <span>Ubah</span>
                    </button>
                    <button
                      type="button"
                      class="btn-action btn-restock"
                      title="Tambah Stok (Restock)"
                      @click="openRestockModal(product)"
                    >
                      <span>+ Tambah Stok</span>
                    </button>
                    <button
                      type="button"
                      class="btn-action btn-deactivate"
                      title="Nonaktifkan Barang"
                      @click="openDeactivateModal(product)"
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
                        <circle cx="12" cy="12" r="10" />
                        <line x1="4.93" y1="4.93" x2="19.07" y2="19.07" />
                      </svg>
                      <span>Nonaktifkan</span>
                    </button>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </section>
      </div>

      <!-- Modal Ubah Nama / Harga -->
      <div v-if="editModal.open" class="modal-backdrop" @click.self="closeEditModal">
        <div class="modal-card">
          <div class="modal-header">
            <h3 class="modal-title">Ubah Nama / Harga Barang</h3>
            <button type="button" class="btn-close-modal" aria-label="Tutup" @click="closeEditModal">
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
                <line x1="18" y1="6" x2="6" y2="18" />
                <line x1="6" y1="6" x2="18" y2="18" />
              </svg>
            </button>
          </div>

          <div v-if="editModal.error" class="alert-banner alert-danger">
            <span>{{ editModal.error }}</span>
          </div>

          <form @submit.prevent="handleUpdateProduct">
            <div class="modal-body">
              <div class="form-group mb-4">
                <label class="form-label">Nama Barang</label>
                <input
                  v-model="editModal.name"
                  type="text"
                  class="form-input"
                  required
                />
              </div>
              <div class="form-group">
                <label class="form-label">Harga Satuan (Rp)</label>
                <input
                  v-model="editModal.price"
                  type="number"
                  min="1"
                  class="form-input num"
                  required
                />
              </div>
            </div>

            <div class="modal-footer">
              <button
                type="button"
                class="btn-secondary"
                :disabled="editModal.loading"
                @click="closeEditModal"
              >
                Batal
              </button>
              <button
                type="submit"
                class="btn-primary"
                :disabled="editModal.loading"
              >
                <span v-if="editModal.loading">Menyimpan...</span>
                <span v-else>Simpan Perubahan</span>
              </button>
            </div>
          </form>
        </div>
      </div>

      <!-- Modal Ganti Gambar Barang -->
      <div v-if="imageModal.open" class="modal-backdrop" @click.self="closeImageModal">
        <div class="modal-card">
          <div class="modal-header">
            <h3 class="modal-title">Ganti Gambar Barang</h3>
            <button type="button" class="btn-close-modal" aria-label="Tutup" @click="closeImageModal">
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
                <line x1="18" y1="6" x2="6" y2="18" />
                <line x1="6" y1="6" x2="18" y2="18" />
              </svg>
            </button>
          </div>

          <div v-if="imageModal.error" class="alert-banner alert-danger">
            <span>{{ imageModal.error }}</span>
          </div>

          <form @submit.prevent="handleUploadImage">
            <div class="modal-body">
              <div class="image-product-info">
                <div class="info-name">{{ imageModal.name }}</div>
                <div class="info-stock">Gambar baru akan menggantikan gambar lama.</div>
              </div>

              <div v-if="imagePreview || imageModal.currentUrl" class="image-preview image-preview-modal">
                <img
                  :src="imagePreview || imageModal.currentUrl"
                  :alt="`Gambar ${imageModal.name}`"
                />
              </div>
              <p v-else class="image-empty-hint">Barang ini belum memiliki gambar.</p>

              <div class="form-group">
                <label class="form-label">File Gambar</label>
                <input
                  ref="imageInput"
                  type="file"
                  accept="image/jpeg,image/png,image/webp"
                  class="form-input file-input"
                  @change="handleImageChange"
                />
                <span class="form-hint">Format JPG, JPEG, PNG, atau WEBP. Maksimal 2 MB.</span>
              </div>
            </div>

            <div class="modal-footer">
              <button
                type="button"
                class="btn-secondary"
                :disabled="imageModal.loading"
                @click="closeImageModal"
              >
                Batal
              </button>
              <button
                type="submit"
                class="btn-primary"
                :disabled="imageModal.loading || !imageFile"
              >
                <span v-if="imageModal.loading">Mengunggah...</span>
                <span v-else>Unggah Gambar</span>
              </button>
            </div>
          </form>
        </div>
      </div>

      <!-- Modal Tambah Stok (Restock) -->
      <div v-if="restockModal.open" class="modal-backdrop" @click.self="closeRestockModal">
        <div class="modal-card">
          <div class="modal-header">
            <h3 class="modal-title">Tambah Stok (Restock)</h3>
            <button type="button" class="btn-close-modal" aria-label="Tutup" @click="closeRestockModal">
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
                <line x1="18" y1="6" x2="6" y2="18" />
                <line x1="6" y1="6" x2="18" y2="18" />
              </svg>
            </button>
          </div>

          <div v-if="restockModal.error" class="alert-banner alert-danger">
            <span>{{ restockModal.error }}</span>
          </div>

          <form @submit.prevent="handleRestockProduct">
            <div class="modal-body">
              <div class="restock-product-info">
                <div class="info-name">{{ restockModal.name }}</div>
                <div class="info-stock num">Sisa stok saat ini: <strong>{{ restockModal.currentStock }} pcs</strong></div>
              </div>

              <div class="form-group mb-3">
                <label class="form-label">Jumlah Tambahan Restock (pcs)</label>
                <input
                  v-model="restockModal.quantity"
                  type="number"
                  min="1"
                  class="form-input font-bold num"
                  placeholder="Jumlah tambahan, misal: 10"
                  required
                />
                <span class="form-hint">Kuantitas ini akan ditambahkan ke stok saat ini (bukan menimpa).</span>
              </div>

              <div class="restock-preview num">
                Stok setelah restock:
                <strong class="text-maroon">
                  {{ restockModal.currentStock + (parseInt(restockModal.quantity, 10) || 0) }} pcs
                </strong>
              </div>
            </div>

            <div class="modal-footer">
              <button
                type="button"
                class="btn-secondary"
                :disabled="restockModal.loading"
                @click="closeRestockModal"
              >
                Batal
              </button>
              <button
                type="submit"
                class="btn-primary"
                :disabled="restockModal.loading"
              >
                <span v-if="restockModal.loading">Menambahkan...</span>
                <span v-else>+ Tambah Stok</span>
              </button>
            </div>
          </form>
        </div>
      </div>

      <!-- Modal Konfirmasi Nonaktifkan Barang -->
      <div v-if="deactivateModal.open" class="modal-backdrop" @click.self="closeDeactivateModal">
        <div class="modal-card">
          <div class="modal-header">
            <h3 class="modal-title">Nonaktifkan Barang</h3>
            <button type="button" class="btn-close-modal" aria-label="Tutup" @click="closeDeactivateModal">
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
                <line x1="18" y1="6" x2="6" y2="18" />
                <line x1="6" y1="6" x2="18" y2="18" />
              </svg>
            </button>
          </div>

          <div v-if="deactivateModal.error" class="alert-banner alert-danger">
            <span>{{ deactivateModal.error }}</span>
          </div>

          <div class="modal-body">
            <p class="deactivate-confirm-text">
              Apakah Anda yakin ingin menonaktifkan barang <strong>"{{ deactivateModal.name }}"</strong>?
            </p>
            <div class="deactivate-info-box">
              <strong>Catatan:</strong> Barang ini tidak akan dihapus permanen. Barang hanya akan disembunyikan dari daftar jual kasir agar seluruh riwayat transaksi sebelumnya tetap utuh di sistem.
            </div>
          </div>

          <div class="modal-footer">
            <button
              type="button"
              class="btn-secondary"
              :disabled="deactivateModal.loading"
              @click="closeDeactivateModal"
            >
              Batal
            </button>
            <button
              type="button"
              class="btn-danger-action"
              :disabled="deactivateModal.loading"
              @click="handleDeactivateProduct"
            >
              <span v-if="deactivateModal.loading">Memproses...</span>
              <span v-else>Ya, Nonaktifkan</span>
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.manage-page {
  min-height: calc(100vh - 65px);
  /* Latar transparan agar tema global dan dekorasi admin terlihat. */
  background-color: transparent;
  color: var(--ink);
  font-family: var(--font-display);
}

.manage-layout {
  max-width: 1240px;
  margin: 0 auto;
  padding: 30px 20px 60px;
  box-sizing: border-box;
}

.num {
  font-variant-numeric: lining-nums tabular-nums;
}

/* Header Halaman */
.page-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-end;
  flex-wrap: wrap;
  gap: 16px;
  margin-bottom: 14px;
}

.page-heading {
  min-width: 0;
}

.page-title {
  margin: 0;
  color: var(--header-text);
  font-family: var(--font-display);
  font-size: clamp(1.5rem, 2.6vw, 2rem);
  font-weight: 700;
  line-height: 1.1;
  transition: color 300ms ease;
}

.page-subtitle {
  margin: 6px 0 0;
  color: color-mix(in srgb, var(--header-text) 78%, transparent);
  font-size: 0.9rem;
  line-height: 1.45;
  transition: color 300ms ease;
}

.header-actions {
  display: flex;
  align-items: center;
  gap: 10px;
  flex-shrink: 0;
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

.btn-refresh:focus-visible,
.btn-submit-product:focus-visible,
.btn-action:focus-visible,
.btn-retry:focus-visible,
.btn-primary:focus-visible,
.btn-secondary:focus-visible,
.btn-danger-action:focus-visible,
.btn-close-modal:focus-visible,
.btn-close-alert:focus-visible {
  outline: 2px solid var(--accent);
  outline-offset: 2px;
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

.inline-icon {
  vertical-align: text-bottom;
  margin-right: 6px;
}

.spinning {
  animation: spin 0.9s linear infinite;
}

/* Banner Alert */
.alert-banner {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  padding: 12px 16px;
  margin-bottom: 18px;
  border-radius: 14px;
  font-size: 0.88rem;
  font-weight: 700;
  line-height: 1.4;
  animation: fadeIn 0.2s ease-out;
}

.alert-inline {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  min-width: 0;
}

.alert-success {
  background-color: var(--tint);
  border: 2px solid var(--ink);
  color: var(--ink);
}

.alert-success .icon-svg {
  color: var(--ink);
}

.alert-danger {
  background-color: var(--card);
  border: 2px solid var(--danger);
  color: var(--danger);
}

.alert-danger .icon-svg {
  color: var(--danger);
}

.btn-close-alert {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 2px;
  background: none;
  border: 0;
  border-radius: 50%;
  color: inherit;
  cursor: pointer;
  flex-shrink: 0;
}

/* Grid Dua Panel */
.manage-grid {
  display: grid;
  grid-template-columns: minmax(300px, 370px) minmax(0, 1fr);
  gap: 30px;
  align-items: start;
  padding-top: 48px;
}

.panel {
  position: relative;
  background-color: var(--card);
  border: 2px solid var(--ink);
  border-radius: 22px;
  box-shadow: 0 10px 26px color-mix(in srgb, var(--ink) 14%, transparent);
}

.form-card {
  padding: 32px 22px 24px;
}

.list-card {
  padding: 0;
}

.panel-heading {
  margin-bottom: 18px;
}

/* Judul panel berupa tab miring seperti label Nota */
.card-title {
  position: absolute;
  top: -20px;
  left: -10px;
  z-index: 3;
  margin: 0;
  padding: 3px 20px 5px;
  max-width: calc(100% + 10px);
  background-color: var(--accent);
  color: var(--on-accent);
  border: 2px solid var(--ink);
  border-radius: 10px;
  font-family: var(--font-display);
  font-size: 1.15rem;
  font-weight: 700;
  line-height: 1.08;
  transform: rotate(-6deg);
  transform-origin: left center;
  box-shadow: 0 4px 0 color-mix(in srgb, var(--ink) 18%, transparent);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.card-subtitle {
  margin: 0;
  color: var(--muted);
  font-size: 0.84rem;
  line-height: 1.5;
}

.list-heading {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 12px;
  margin: 0;
  padding: 30px 20px 14px;
  border-bottom: 2px dashed color-mix(in srgb, var(--ink) 22%, transparent);
}

.list-heading .card-title {
  margin: 0;
}

/* Form Tambah Barang */
.create-form {
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.form-group {
  display: flex;
  flex-direction: column;
  min-width: 0;
}

.form-label {
  margin-bottom: 6px;
  color: var(--ink);
  font-family: var(--font-display);
  font-size: 0.82rem;
  font-weight: 700;
}

.invisible-label {
  display: none;
}

.form-input {
  width: 100%;
  padding: 11px 14px;
  box-sizing: border-box;
  background-color: var(--tint);
  border: 2px solid var(--ink);
  border-radius: 12px;
  color: var(--ink);
  font-family: var(--font-display);
  font-size: 0.9rem;
  outline: none;
  transition: border-color 0.2s ease, box-shadow 0.2s ease;
}

.form-input::placeholder {
  color: var(--muted);
}

.form-input:focus {
  border-color: var(--accent);
  box-shadow: 0 0 0 3px color-mix(in srgb, var(--accent) 35%, transparent);
}

.form-input.num {
  font-variant-numeric: lining-nums tabular-nums;
}

.form-hint {
  margin-top: 5px;
  color: var(--muted);
  font-size: 0.75rem;
  line-height: 1.45;
}

.file-input {
  padding: 8px;
  cursor: pointer;
}

.file-input::file-selector-button {
  margin-right: 10px;
  padding: 6px 12px;
  background-color: var(--card);
  border: 2px solid var(--ink);
  border-radius: 999px;
  color: var(--ink);
  font-family: var(--font-display);
  font-size: 0.78rem;
  font-weight: 700;
  cursor: pointer;
  transition: background-color 0.15s ease, color 0.15s ease;
}

.file-input::file-selector-button:hover {
  background-color: var(--ink);
  color: var(--card);
}

.form-group-btn {
  margin-top: 2px;
}

.btn-submit-product {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 100%;
  padding: 12px 18px;
  box-sizing: border-box;
  background-color: var(--accent);
  border: 2px solid var(--ink);
  border-radius: 999px;
  color: var(--on-accent);
  font-family: var(--font-display);
  font-size: 0.92rem;
  font-weight: 700;
  cursor: pointer;
  white-space: nowrap;
  box-shadow: 0 4px 0 var(--ink);
  transition: transform 0.15s ease, box-shadow 0.15s ease, opacity 0.15s ease;
}

.btn-submit-product:hover:not(:disabled) {
  transform: translateY(-1px);
  box-shadow: 0 5px 0 var(--ink);
}

.btn-submit-product:active:not(:disabled) {
  transform: translateY(3px);
  box-shadow: 0 1px 0 var(--ink);
}

.btn-submit-product:disabled {
  opacity: 0.5;
  cursor: not-allowed;
  box-shadow: 0 4px 0 color-mix(in srgb, var(--ink) 45%, transparent);
}

.image-preview {
  width: 120px;
  height: 120px;
  margin-top: 10px;
  overflow: hidden;
  background-color: var(--tint);
  border: 2px solid var(--ink);
  border-radius: 14px;
}

.image-preview img {
  display: block;
  width: 100%;
  height: 100%;
  padding: 6px;
  box-sizing: border-box;
  object-fit: contain;
}

/* Pencarian Daftar Barang */
.search-box {
  position: relative;
  width: 240px;
  max-width: 100%;
  flex-shrink: 0;
}

.search-icon {
  position: absolute;
  left: 13px;
  top: 50%;
  width: 15px;
  height: 15px;
  transform: translateY(-50%);
  color: var(--muted);
  pointer-events: none;
}

.search-input-small {
  width: 100%;
  padding: 9px 14px 9px 36px;
  box-sizing: border-box;
  background-color: var(--tint);
  border: 2px solid var(--ink);
  border-radius: 999px;
  color: var(--ink);
  font-family: var(--font-display);
  font-size: 0.85rem;
  outline: none;
  transition: border-color 0.2s ease, box-shadow 0.2s ease;
}

.search-input-small::placeholder {
  color: var(--muted);
}

.search-input-small:focus {
  border-color: var(--accent);
  box-shadow: 0 0 0 3px color-mix(in srgb, var(--accent) 35%, transparent);
}

/* State Loading, Error, Kosong */
.state-card {
  margin: 16px;
  padding: 46px 20px;
  background-color: var(--card);
  border: 2px dashed var(--muted);
  border-radius: 18px;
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

/* Daftar Barang */
.product-list {
  display: flex;
  flex-direction: column;
  gap: 12px;
  padding: 16px 18px 20px;
}

.product-row {
  display: flex;
  align-items: flex-start;
  gap: 14px;
  padding: 13px 14px;
  background-color: var(--card);
  border: 2px solid var(--ink);
  border-radius: 16px;
  box-shadow: 0 3px 0 color-mix(in srgb, var(--ink) 16%, transparent);
  transition: opacity 0.2s ease, transform 0.2s ease, box-shadow 0.2s ease;
}

.product-row:hover {
  transform: translateY(-1px);
  box-shadow: 0 6px 12px color-mix(in srgb, var(--ink) 14%, transparent);
}

.product-row.is-inactive {
  opacity: 0.5;
}

.product-thumb {
  flex-shrink: 0;
  width: 68px;
  height: 68px;
  display: flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
  background-color: var(--tint);
  border: 2px solid var(--ink);
  border-radius: 14px;
}

.product-thumb :deep(.product-image) {
  width: 100%;
  height: 100%;
  display: flex;
  align-items: center;
  justify-content: center;
}

.product-thumb :deep(.product-image-file) {
  width: 100%;
  height: 100%;
  padding: 6px;
  box-sizing: border-box;
  object-fit: contain;
  display: block;
}

.product-thumb :deep(.product-image-placeholder) {
  width: 38px;
  height: 38px;
  display: flex;
  align-items: center;
  justify-content: center;
  background-color: var(--card);
  color: var(--ink);
  border: 2px solid var(--ink);
  border-radius: 50%;
  font-family: var(--font-display);
  font-size: 1rem;
  font-weight: 700;
}

.product-body {
  flex: 1;
  min-width: 0;
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.product-top {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 12px;
}

.product-identity {
  min-width: 0;
}

.product-name {
  margin: 0;
  color: var(--ink);
  font-family: var(--font-display);
  font-size: 1.03rem;
  font-weight: 700;
  line-height: 1.22;
  overflow-wrap: anywhere;
}

.product-id {
  display: inline-block;
  margin-top: 2px;
  color: var(--muted);
  font-size: 0.74rem;
  font-weight: 600;
}

/* Badge stok bintang 10 duri */
.stock-bubble {
  position: relative;
  flex-shrink: 0;
  width: 56px;
  height: 56px;
  display: grid;
  place-items: center;
  color: var(--accent);
  filter: drop-shadow(0 3px 3px color-mix(in srgb, var(--ink) 22%, transparent));
}

.stock-bubble-shape {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  overflow: visible;
}

.stock-bubble-shape polygon {
  fill: currentColor;
  stroke: var(--ink);
  stroke-width: 2.5;
  stroke-linejoin: round;
  vector-effect: non-scaling-stroke;
}

.stock-bubble-value {
  position: relative;
  z-index: 1;
  color: var(--on-accent);
  font-family: var(--font-display);
  font-size: 0.82rem;
  font-weight: 700;
  line-height: 1;
  font-variant-numeric: lining-nums tabular-nums;
}

.stock-bubble.empty {
  color: var(--muted);
}

.stock-bubble.empty .stock-bubble-value {
  color: var(--ink);
}

.product-bottom {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
}

.product-price {
  color: var(--ink);
  font-family: var(--font-display);
  font-size: 1.08rem;
  font-weight: 700;
  line-height: 1.2;
  font-variant-numeric: lining-nums tabular-nums;
}

.product-actions {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 7px;
}

.btn-action {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 5px;
  padding: 6px 11px;
  box-sizing: border-box;
  background-color: transparent;
  border: 2px solid var(--ink);
  border-radius: 999px;
  color: var(--ink);
  font-family: var(--font-display);
  font-size: 0.76rem;
  font-weight: 700;
  line-height: 1.15;
  white-space: nowrap;
  cursor: pointer;
  transition: transform 0.15s ease, background-color 0.15s ease, color 0.15s ease, box-shadow 0.15s ease;
}

.btn-action:hover {
  transform: translateY(-1px);
}

.btn-image:hover,
.btn-edit:hover {
  background-color: var(--ink);
  color: var(--card);
}

.btn-restock {
  background-color: var(--accent);
  color: var(--on-accent);
  box-shadow: 0 2px 0 var(--ink);
}

.btn-restock:hover {
  box-shadow: 0 3px 0 var(--ink);
}

.btn-restock:active {
  transform: translateY(1px);
  box-shadow: 0 1px 0 var(--ink);
}

.btn-deactivate {
  background-color: var(--danger);
  color: var(--card);
}

.btn-deactivate:hover {
  filter: brightness(0.95);
}

/* Modal */
.modal-backdrop {
  position: fixed;
  inset: 0;
  z-index: 50;
  display: flex;
  align-items: flex-start;
  justify-content: center;
  padding: 38px 16px;
  box-sizing: border-box;
  overflow-y: auto;
  background-color: color-mix(in srgb, var(--ink) 62%, transparent);
  backdrop-filter: blur(2px);
  animation: fadeIn 0.2s ease-out;
}

.modal-card {
  position: relative;
  width: 100%;
  max-width: 460px;
  margin: auto;
  padding: 34px 22px 22px;
  box-sizing: border-box;
  background-color: var(--card);
  color: var(--ink);
  border: 2px solid var(--ink);
  border-radius: 22px;
  box-shadow: 0 24px 48px color-mix(in srgb, var(--ink) 30%, transparent);
  animation: scaleUp 0.2s ease-out;
}

.modal-header {
  display: flex;
  justify-content: flex-end;
  align-items: center;
  min-height: 24px;
  margin-bottom: 6px;
}

.modal-title {
  position: absolute;
  top: -20px;
  left: -10px;
  z-index: 3;
  margin: 0;
  padding: 3px 18px 5px;
  max-width: calc(100% + 4px);
  background-color: var(--accent);
  color: var(--on-accent);
  border: 2px solid var(--ink);
  border-radius: 10px;
  font-family: var(--font-display);
  font-size: 1.08rem;
  font-weight: 700;
  line-height: 1.08;
  transform: rotate(-6deg);
  transform-origin: left center;
  box-shadow: 0 4px 0 color-mix(in srgb, var(--ink) 18%, transparent);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.btn-close-modal {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 34px;
  height: 34px;
  padding: 0;
  background-color: var(--tint);
  border: 2px solid var(--ink);
  border-radius: 50%;
  color: var(--ink);
  cursor: pointer;
  transition: color 0.15s ease, border-color 0.15s ease, background-color 0.15s ease;
}

.btn-close-modal:hover {
  background-color: var(--card);
  border-color: var(--danger);
  color: var(--danger);
}

.modal-body {
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.modal-card > .alert-banner {
  margin-bottom: 14px;
}

.mb-4 {
  margin-bottom: 14px;
}

.mb-3 {
  margin-bottom: 12px;
}

.modal-footer {
  display: flex;
  justify-content: flex-end;
  flex-wrap: wrap;
  gap: 10px;
  margin-top: 18px;
}

.btn-primary,
.btn-secondary,
.btn-danger-action {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 10px 18px;
  box-sizing: border-box;
  border: 2px solid var(--ink);
  border-radius: 999px;
  font-family: var(--font-display);
  font-size: 0.86rem;
  font-weight: 700;
  line-height: 1.2;
  cursor: pointer;
  transition: transform 0.15s ease, box-shadow 0.15s ease, background-color 0.15s ease, color 0.15s ease, opacity 0.15s ease;
}

.btn-primary {
  background-color: var(--accent);
  color: var(--on-accent);
  box-shadow: 0 4px 0 var(--ink);
}

.btn-primary:hover:not(:disabled) {
  transform: translateY(-1px);
  box-shadow: 0 5px 0 var(--ink);
}

.btn-primary:active:not(:disabled) {
  transform: translateY(3px);
  box-shadow: 0 1px 0 var(--ink);
}

.btn-secondary {
  background-color: transparent;
  color: var(--ink);
}

.btn-secondary:hover:not(:disabled) {
  background-color: var(--ink);
  color: var(--card);
}

.btn-danger-action {
  background-color: var(--danger);
  color: var(--card);
  box-shadow: 0 4px 0 var(--ink);
}

.btn-danger-action:hover:not(:disabled) {
  transform: translateY(-1px);
  box-shadow: 0 5px 0 var(--ink);
}

.btn-danger-action:active:not(:disabled) {
  transform: translateY(3px);
  box-shadow: 0 1px 0 var(--ink);
}

.btn-primary:disabled,
.btn-secondary:disabled,
.btn-danger-action:disabled {
  opacity: 0.5;
  cursor: not-allowed;
  box-shadow: none;
}

.restock-product-info,
.image-product-info {
  padding: 12px 14px;
  background-color: var(--tint);
  border: 2px solid var(--ink);
  border-radius: 14px;
}

.info-name {
  color: var(--ink);
  font-family: var(--font-display);
  font-size: 1rem;
  font-weight: 700;
  line-height: 1.25;
  overflow-wrap: anywhere;
}

.info-stock {
  margin-top: 3px;
  color: color-mix(in srgb, var(--ink) 72%, transparent);
  font-size: 0.82rem;
  line-height: 1.4;
}

.image-preview-modal {
  width: 100%;
  height: 190px;
  margin-top: 0;
  background-color: var(--tint);
  border: 2px solid var(--ink);
  border-radius: 14px;
}

.image-preview-modal img {
  padding: 10px;
}

.image-empty-hint {
  margin: 0;
  padding: 20px 14px;
  background-color: var(--tint);
  border: 2px dashed var(--muted);
  border-radius: 14px;
  color: var(--muted);
  font-size: 0.84rem;
  font-weight: 600;
  text-align: center;
}

.restock-preview {
  padding: 10px 12px;
  background-color: color-mix(in srgb, var(--accent) 30%, var(--card));
  border: 2px dashed color-mix(in srgb, var(--ink) 45%, transparent);
  border-radius: 12px;
  color: var(--ink);
  font-family: var(--font-display);
  font-size: 0.88rem;
  font-weight: 600;
  line-height: 1.4;
}

.text-maroon {
  color: var(--ink);
}

.font-bold {
  font-weight: 700;
}

.deactivate-confirm-text {
  margin: 0;
  color: var(--ink);
  font-size: 0.9rem;
  line-height: 1.55;
}

.deactivate-info-box {
  margin-top: 12px;
  padding: 11px 13px;
  background-color: var(--tint);
  border: 2px solid var(--ink);
  border-radius: 14px;
  color: var(--ink);
  font-size: 0.82rem;
  line-height: 1.5;
}

@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}

@keyframes fadeIn {
  from {
    opacity: 0;
  }
  to {
    opacity: 1;
  }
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

/* Responsif Tablet & HP */
@media (max-width: 1020px) {
  .manage-grid {
    grid-template-columns: 1fr;
    gap: 60px;
  }
}

@media (max-width: 760px) {
  .manage-layout {
    padding: 24px 16px 44px;
  }

  .page-title {
    font-size: 1.5rem;
  }

  .manage-grid {
    padding-top: 34px;
    gap: 60px;
  }

  .form-card {
    padding: 30px 16px 20px;
  }

  .list-heading {
    padding: 28px 14px 12px;
  }

  .search-box {
    width: 100%;
  }

  .card-title {
    left: -6px;
    padding: 3px 16px 5px;
    font-size: 1.05rem;
  }

  .list-heading .card-title {
    left: -6px;
  }

  .product-list {
    padding: 14px 12px 16px;
  }

  .product-row {
    padding: 11px;
    gap: 11px;
  }

  .product-thumb {
    width: 56px;
    height: 56px;
    border-radius: 12px;
  }

  .stock-bubble {
    width: 50px;
    height: 50px;
  }

  .stock-bubble-value {
    font-size: 0.76rem;
  }

  .product-actions {
    gap: 6px;
  }

  .btn-action {
    padding: 6px 10px;
    font-size: 0.73rem;
  }

  .modal-backdrop {
    padding: 34px 14px;
  }

  .modal-card {
    padding: 32px 16px 18px;
  }

  .modal-title {
    left: -6px;
    padding: 3px 14px 4px;
    font-size: 1rem;
  }

  .modal-footer {
    justify-content: stretch;
  }

  .modal-footer > button {
    flex: 1;
  }
}

@media (max-width: 480px) {
  .product-bottom {
    flex-direction: column;
    align-items: flex-start;
  }

  .product-actions {
    width: 100%;
  }
}

@media (prefers-reduced-motion: reduce) {
  .btn-refresh,
  .form-input,
  .file-input::file-selector-button,
  .btn-submit-product,
  .search-input-small,
  .product-row,
  .btn-action,
  .btn-close-modal,
  .btn-primary,
  .btn-secondary,
  .btn-danger-action {
    transition: none;
  }

  .product-row:hover,
  .btn-action:hover,
  .btn-refresh:hover,
  .btn-submit-product:hover,
  .btn-primary:hover,
  .btn-danger-action:hover {
    transform: none;
  }

  .spinning,
  .spinner,
  .alert-banner,
  .modal-backdrop,
  .modal-card {
    animation: none;
  }
}
</style>
