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
                    {{ product.stock }}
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
  color: #1b1416;
  font-family: 'Playfair Display', Georgia, serif;
}

.manage-layout {
  max-width: 1240px;
  margin: 0 auto;
  padding: 28px 20px 56px;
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
  margin-bottom: 22px;
}

.page-heading {
  min-width: 0;
}

.page-title {
  margin: 0;
  font-family: 'Playfair Display', Georgia, serif;
  font-size: 1.65rem;
  font-weight: 700;
  color: var(--header-text);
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
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 7px;
  padding: 9px 16px;
  background-color: #f8f5f0;
  border: 1px solid #d8cfc4;
  border-radius: 999px;
  color: #1b1416;
  font-family: 'Playfair Display', Georgia, serif;
  font-size: 0.875rem;
  font-weight: 600;
  cursor: pointer;
  transition: background-color 0.2s ease, color 0.2s ease, border-color 0.2s ease;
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
  margin-bottom: 20px;
  border-radius: 14px;
  font-size: 0.9rem;
  font-weight: 600;
  line-height: 1.4;
}

.alert-inline {
  display: inline-flex;
  align-items: center;
  gap: 8px;
}

.alert-success {
  background-color: #f8f5f0;
  border: 1px solid #cdf22b;
  color: #1b1416;
}

.alert-success .icon-svg {
  color: #1e45fb;
}

.alert-danger {
  background-color: #fdecee;
  border: 1px solid #f2b8be;
  color: #b42318;
}

.btn-close-alert {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 2px;
  background: none;
  border: none;
  color: inherit;
  cursor: pointer;
  flex-shrink: 0;
}

/* Grid Dua Panel */
.manage-grid {
  display: grid;
  grid-template-columns: minmax(300px, 370px) minmax(0, 1fr);
  gap: 24px;
  align-items: start;
}

.panel {
  background-color: #f8f5f0;
  border: 1px solid #dfd6cb;
  border-radius: 20px;
  box-shadow: 0 6px 22px rgba(27, 20, 22, 0.06);
}

.form-card {
  padding: 24px;
}

.list-card {
  overflow: hidden;
}

.panel-heading {
  margin-bottom: 20px;
}

.card-title {
  margin: 0 0 6px;
  font-family: 'Playfair Display', Georgia, serif;
  font-size: 1.25rem;
  font-weight: 700;
  color: #1e45fb;
  line-height: 1.3;
}

.card-subtitle {
  margin: 0;
  color: #9a8f89;
  font-size: 0.85rem;
  line-height: 1.5;
}

.list-heading {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 14px;
  margin-bottom: 0;
  padding: 20px 22px;
  border-bottom: 1px solid #e5ddd3;
}

.list-heading .card-title {
  margin: 0;
}

/* Form Tambah Barang */
.create-form {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.form-group {
  display: flex;
  flex-direction: column;
  min-width: 0;
}

.form-label {
  margin-bottom: 7px;
  color: #1b1416;
  font-size: 0.825rem;
  font-weight: 600;
}

.invisible-label {
  display: none;
}

.form-input {
  width: 100%;
  padding: 11px 14px;
  box-sizing: border-box;
  background-color: #fffdf9;
  border: 1px solid #d8cfc5;
  border-radius: 12px;
  color: #1b1416;
  font-family: 'Playfair Display', Georgia, serif;
  font-size: 0.92rem;
  outline: none;
  transition: border-color 0.2s ease, box-shadow 0.2s ease;
}

.form-input::placeholder {
  color: #9a8f89;
}

.form-input:focus {
  border-color: #1e45fb;
  box-shadow: 0 0 0 3px rgba(30, 69, 251, 0.12);
}

.form-input.num {
  font-variant-numeric: lining-nums tabular-nums;
}

.form-hint {
  margin-top: 5px;
  color: #9a8f89;
  font-size: 0.75rem;
  line-height: 1.45;
}

.file-input {
  padding: 8px;
  background-color: #f1facb;
  cursor: pointer;
}

.file-input::file-selector-button {
  margin-right: 10px;
  padding: 6px 12px;
  background-color: transparent;
  border: 1px solid #1e45fb;
  border-radius: 999px;
  color: #1e45fb;
  font-family: 'Playfair Display', Georgia, serif;
  font-size: 0.8rem;
  font-weight: 600;
  cursor: pointer;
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
  background-color: #1e45fb;
  border: 1px solid #1e45fb;
  border-radius: 999px;
  color: #cdf22b;
  font-family: 'Playfair Display', Georgia, serif;
  font-size: 0.92rem;
  font-weight: 700;
  cursor: pointer;
  white-space: nowrap;
  transition: background-color 0.2s ease, border-color 0.2s ease;
}

.btn-submit-product:hover:not(:disabled) {
  background-color: #1736c9;
  border-color: #1736c9;
}

.btn-submit-product:disabled {
  background-color: #9a8f89;
  border-color: #9a8f89;
  color: #f8f5f0;
  cursor: not-allowed;
}

.image-preview {
  width: 120px;
  height: 120px;
  margin-top: 10px;
  overflow: hidden;
  background-color: #f1facb;
  border: 1px solid #dfd6cb;
  border-radius: 16px;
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
  color: #9a8f89;
  pointer-events: none;
}

.search-input-small {
  width: 100%;
  padding: 9px 14px 9px 36px;
  box-sizing: border-box;
  background-color: #fffdf9;
  border: 1px solid #d8cfc5;
  border-radius: 12px;
  color: #1b1416;
  font-family: 'Playfair Display', Georgia, serif;
  font-size: 0.875rem;
  outline: none;
  transition: border-color 0.2s ease, box-shadow 0.2s ease;
}

.search-input-small::placeholder {
  color: #9a8f89;
}

.search-input-small:focus {
  border-color: #1e45fb;
  box-shadow: 0 0 0 3px rgba(30, 69, 251, 0.12);
}

/* Baris Daftar Barang */
.product-list {
  display: flex;
  flex-direction: column;
}

.product-row {
  display: grid;
  grid-template-columns: 60px minmax(0, 1fr);
  gap: 14px;
  padding: 16px 20px;
  border-bottom: 1px solid #e8e0d6;
  transition: background-color 0.2s ease, opacity 0.2s ease;
}

.product-row:last-child {
  border-bottom: none;
}

.product-row:hover {
  background-color: rgba(205, 242, 43, 0.22);
}

.product-row.is-inactive {
  opacity: 0.55;
}

.product-thumb {
  width: 60px;
  height: 60px;
  overflow: hidden;
  background-color: #f1facb;
  border: 1px solid #dfd6cb;
  border-radius: 16px;
  display: flex;
  align-items: center;
  justify-content: center;
}

.product-thumb :deep(.product-image) {
  width: 100%;
  height: 100%;
  display: flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
}

.product-thumb :deep(.product-image-file) {
  width: 100%;
  height: 100%;
  padding: 5px;
  box-sizing: border-box;
  object-fit: contain;
  display: block;
}

.product-thumb :deep(.product-image-placeholder) {
  width: 38px;
  height: 38px;
  border-radius: 50%;
  background-color: #f8f5f0;
  color: #1e45fb;
  font-size: 1rem;
  font-weight: 700;
  display: flex;
  align-items: center;
  justify-content: center;
}

.product-body {
  min-width: 0;
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.product-top {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 12px;
}

.product-identity {
  min-width: 0;
}

.product-name {
  margin: 0;
  color: #1b1416;
  font-family: 'Playfair Display', Georgia, serif;
  font-size: 1rem;
  font-weight: 700;
  line-height: 1.3;
  overflow-wrap: anywhere;
}

.product-id {
  display: inline-block;
  margin-top: 3px;
  color: #9a8f89;
  font-size: 0.75rem;
  font-weight: 600;
}

.stock-bubble {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  min-width: 40px;
  height: 40px;
  padding: 0 8px;
  box-sizing: border-box;
  background-color: #cdf22b;
  border: 2px solid #f8f5f0;
  border-radius: 999px;
  color: #1e45fb;
  font-size: 0.85rem;
  font-weight: 700;
  font-variant-numeric: lining-nums tabular-nums;
  box-shadow: 0 2px 6px rgba(27, 20, 22, 0.14);
}

.stock-bubble.empty {
  background-color: #9a8f89;
  color: #f8f5f0;
}

.product-bottom {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 10px;
}

.product-price {
  color: #1b1416;
  font-family: 'Playfair Display', Georgia, serif;
  font-size: 1.02rem;
  font-weight: 700;
  font-variant-numeric: lining-nums tabular-nums;
}

.product-actions {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  flex-wrap: wrap;
  gap: 7px;
}

.btn-action {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 5px;
  padding: 6px 12px;
  background-color: transparent;
  border: 1px solid #1e45fb;
  border-radius: 999px;
  color: #1e45fb;
  font-family: 'Playfair Display', Georgia, serif;
  font-size: 0.78rem;
  font-weight: 600;
  cursor: pointer;
  white-space: nowrap;
  transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
}

.btn-action:hover {
  background-color: #1e45fb;
  border-color: #1e45fb;
  color: #cdf22b;
}

.btn-restock {
  background-color: #1e45fb;
  border-color: #1e45fb;
  color: #cdf22b;
}

.btn-restock:hover {
  background-color: #1736c9;
  border-color: #1736c9;
}

/* State Loading / Error / Kosong */
.state-card {
  padding: 52px 24px;
  text-align: center;
  color: #9a8f89;
}

.state-card p {
  margin: 0;
  font-size: 0.9rem;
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
  color: #b42318;
}

.error-msg {
  color: #b42318;
  font-weight: 600;
}

.btn-retry {
  margin-top: 12px;
  padding: 9px 18px;
  background-color: #1e45fb;
  border: 1px solid #1e45fb;
  border-radius: 999px;
  color: #cdf22b;
  font-family: 'Playfair Display', Georgia, serif;
  font-size: 0.85rem;
  font-weight: 600;
  cursor: pointer;
}

.btn-retry:hover {
  background-color: #1736c9;
  border-color: #1736c9;
}

/* Modal */
.modal-backdrop {
  position: fixed;
  inset: 0;
  z-index: 50;
  padding: 16px;
  background-color: rgba(27, 20, 22, 0.55);
  backdrop-filter: blur(2px);
  display: flex;
  align-items: center;
  justify-content: center;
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

.modal-card {
  width: 100%;
  max-width: 480px;
  max-height: calc(100vh - 32px);
  padding: 24px;
  box-sizing: border-box;
  overflow-y: auto;
  background-color: #f8f5f0;
  border: 1px solid #dfd6cb;
  border-radius: 20px;
  color: #1b1416;
  box-shadow: 0 20px 30px rgba(27, 20, 22, 0.2);
  animation: scaleUp 0.2s ease-out;
}

@keyframes scaleUp {
  from {
    opacity: 0;
    transform: scale(0.96);
  }
  to {
    opacity: 1;
    transform: scale(1);
  }
}

.modal-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  margin-bottom: 16px;
}

.modal-title {
  margin: 0;
  color: #1e45fb;
  font-family: 'Playfair Display', Georgia, serif;
  font-size: 1.2rem;
  font-weight: 700;
}

.btn-close-modal {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 4px;
  background: none;
  border: none;
  border-radius: 8px;
  color: #9a8f89;
  cursor: pointer;
  transition: color 0.15s ease, background-color 0.15s ease;
}

.btn-close-modal:hover {
  color: #1e45fb;
  background-color: #f1facb;
}

.modal-body {
  margin-bottom: 20px;
}

.mb-3 {
  margin-bottom: 12px;
}

.mb-4 {
  margin-bottom: 16px;
}

.restock-product-info,
.image-product-info {
  padding: 12px 14px;
  margin-bottom: 16px;
  background-color: #f1facb;
  border: 1px solid #dfd6cb;
  border-radius: 14px;
}

.info-name {
  color: #1b1416;
  font-size: 0.95rem;
  font-weight: 700;
}

.info-stock {
  margin-top: 2px;
  color: #9a8f89;
  font-size: 0.85rem;
}

.image-preview-modal {
  width: 160px;
  height: 160px;
  margin-bottom: 16px;
}

.image-empty-hint {
  margin: 0 0 16px;
  color: #9a8f89;
  font-size: 0.85rem;
}

.restock-preview {
  padding: 10px 14px;
  background-color: #f1facb;
  border: 1px dashed #c9beb3;
  border-radius: 14px;
  color: #1b1416;
  font-size: 0.875rem;
}

.modal-footer {
  display: flex;
  justify-content: flex-end;
  gap: 10px;
}

.btn-secondary {
  padding: 10px 18px;
  background-color: transparent;
  border: 1px solid #1e45fb;
  border-radius: 999px;
  color: #1e45fb;
  font-family: 'Playfair Display', Georgia, serif;
  font-size: 0.875rem;
  font-weight: 600;
  cursor: pointer;
  transition: background-color 0.15s ease, color 0.15s ease;
}

.btn-secondary:hover:not(:disabled) {
  background-color: #1e45fb;
  color: #cdf22b;
}

.btn-primary,
.btn-danger-action {
  padding: 10px 20px;
  background-color: #1e45fb;
  border: 1px solid #1e45fb;
  border-radius: 999px;
  color: #cdf22b;
  font-family: 'Playfair Display', Georgia, serif;
  font-size: 0.875rem;
  font-weight: 700;
  cursor: pointer;
  transition: background-color 0.15s ease, border-color 0.15s ease;
}

.btn-primary:hover:not(:disabled),
.btn-danger-action:hover:not(:disabled) {
  background-color: #1736c9;
  border-color: #1736c9;
}

.btn-primary:disabled,
.btn-danger-action:disabled,
.btn-secondary:disabled {
  background-color: #9a8f89;
  border-color: #9a8f89;
  color: #f8f5f0;
  cursor: not-allowed;
}

.deactivate-confirm-text {
  margin: 0 0 12px;
  color: #1b1416;
  font-size: 0.95rem;
  line-height: 1.55;
}

.deactivate-info-box {
  padding: 12px;
  background-color: #f1facb;
  border: 1px solid #dfd6cb;
  border-radius: 14px;
  color: #1b1416;
  font-size: 0.825rem;
  line-height: 1.5;
}

.font-bold {
  font-weight: 700;
}

.font-semibold {
  font-weight: 600;
}

.text-muted {
  color: #9a8f89;
}

.text-dark {
  color: #1b1416;
}

.text-price {
  color: #1b1416;
}

.text-maroon {
  color: #1e45fb;
}

.text-center {
  text-align: center;
}

/* Responsif Tablet */
@media (max-width: 1020px) {
  .manage-grid {
    grid-template-columns: 1fr;
  }
}

/* Responsif HP */
@media (max-width: 720px) {
  .manage-layout {
    padding: 20px 16px 40px;
  }

  .page-title {
    font-size: 1.45rem;
  }

  .page-header {
    align-items: flex-start;
  }

  .page-subtitle {
    font-size: 0.85rem;
  }

  .header-actions {
    width: 100%;
  }

  .btn-refresh {
    width: 100%;
  }

  .form-card {
    padding: 20px;
  }

  .list-heading {
    flex-direction: column;
    align-items: stretch;
    padding: 18px;
  }

  .search-box {
    width: 100%;
  }

  .product-row {
    grid-template-columns: 52px minmax(0, 1fr);
    padding: 14px 16px;
    gap: 12px;
  }

  .product-thumb {
    width: 52px;
    height: 52px;
    border-radius: 14px;
  }

  .product-bottom {
    flex-direction: column;
    align-items: flex-start;
  }

  .product-actions {
    width: 100%;
    justify-content: flex-start;
  }

  .modal-card {
    padding: 20px;
  }

  .modal-footer {
    flex-direction: column-reverse;
  }

  .modal-footer .btn-secondary,
  .modal-footer .btn-primary,
  .modal-footer .btn-danger-action {
    width: 100%;
  }
}

@media (prefers-reduced-motion: reduce) {
  .btn-refresh,
  .form-input,
  .search-input-small,
  .product-row,
  .btn-submit-product,
  .btn-action,
  .btn-close-modal,
  .btn-secondary,
  .btn-primary,
  .btn-danger-action {
    transition: none;
  }

  .spinning,
  .spinner,
  .modal-backdrop,
  .modal-card {
    animation: none;
  }
}
</style>
