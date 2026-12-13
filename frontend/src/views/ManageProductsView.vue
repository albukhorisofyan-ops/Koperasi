<script setup>
import { ref, computed, onMounted } from 'vue'
import { productApi } from '@/api'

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
  <div class="manage-container">
    <div class="header-row">
      <div>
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
    </div>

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

    <!-- Formulir Tambah Barang Baru -->
    <div class="card form-card">
      <h2 class="card-title">Tambah Barang Baru</h2>
      <p class="card-subtitle">Masukkan rincian nama, harga satuan, dan stok awal barang</p>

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
    </div>

    <!-- Tabel Daftar Barang -->
    <div class="card table-card">
      <div class="table-card-header">
        <h2 class="card-title num">Daftar Inventaris Barang ({{ products.length }} produk)</h2>
        <div class="search-box">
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
        <p class="error-msg">{{ listError }}</p>
        <button type="button" class="btn-retry" @click="fetchProducts">Coba Lagi</button>
      </div>

      <!-- State Kosong -->
      <div v-else-if="filteredProducts.length === 0" class="state-card empty-state">
        <p v-if="searchQuery">Tidak ada barang yang cocok dengan "{{ searchQuery }}".</p>
        <p v-else>Belum ada barang aktif di database.</p>
      </div>

      <!-- Tabel Data -->
      <div v-else class="table-responsive">
        <table class="product-table">
          <thead>
            <tr>
              <th>ID</th>
              <th>Nama Barang</th>
              <th>Harga Satuan</th>
              <th>Sisa Stok</th>
              <th class="text-center">Aksi Pengelolaan</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="product in filteredProducts" :key="product.id">
              <td class="text-muted num">#{{ product.id }}</td>
              <td class="font-bold text-dark">{{ product.name }}</td>
              <td class="font-semibold text-price num">{{ formatRupiah(product.price) }}</td>
              <td>
                <span
                  class="stock-badge num"
                  :class="{
                    'badge-danger': product.stock === 0,
                    'badge-warning': product.stock > 0 && product.stock <= 5,
                    'badge-success': product.stock > 5,
                  }"
                >
                  {{ product.stock }} pcs
                </span>
              </td>
              <td class="text-center actions-cell">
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
              </td>
            </tr>
          </tbody>
        </table>
      </div>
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
</template>

<style scoped>
.manage-container {
  max-width: 1240px;
  margin: 0 auto;
  padding: 28px 20px 56px;
  font-family: 'Playfair Display', Georgia, serif;
  color: #1b1416;
}

.num {
  font-variant-numeric: lining-nums tabular-nums;
}

.header-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 24px;
  flex-wrap: wrap;
  gap: 12px;
}

.page-title {
  font-size: 1.65rem;
  font-weight: 700;
  color: #1e45fb;
  margin: 0;
}

.page-subtitle {
  font-size: 0.9rem;
  color: #9a8f89;
  margin: 4px 0 0;
}

.btn-refresh {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 8px 16px;
  background-color: #f8f5f0;
  border: 1px solid #d8cfc4;
  border-radius: 999px;
  color: #1b1416;
  font-family: 'Playfair Display', Georgia, serif;
  font-size: 0.875rem;
  font-weight: 600;
  cursor: pointer;
  transition: border-color 0.2s ease, color 0.2s ease;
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

/* Alert Banners */
.alert-banner {
  padding: 12px 16px;
  border-radius: 12px;
  margin-bottom: 20px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  font-size: 0.9rem;
  font-weight: 600;
}

.alert-inline {
  display: inline-flex;
  align-items: center;
  gap: 8px;
}

.alert-success {
  background-color: #f8f5f0;
  color: #1b1416;
  border: 1px solid #1e45fb;
}

.alert-danger {
  background-color: #fdecee;
  color: #b42318;
  border: 1px solid #f2b8be;
}

.btn-close-alert {
  background: none;
  border: none;
  color: inherit;
  cursor: pointer;
  padding: 2px;
  display: inline-flex;
  align-items: center;
}

/* Cards */
.card {
  background-color: #f8f5f0;
  border: 1px solid #dfd6cb;
  border-radius: 16px;
  box-shadow: 0 2px 10px rgba(27, 20, 22, 0.05);
  margin-bottom: 24px;
}

.form-card {
  padding: 24px;
}

.card-title {
  font-size: 1.2rem;
  font-weight: 700;
  color: #1e45fb;
  margin: 0 0 4px;
}

.card-subtitle {
  font-size: 0.85rem;
  color: #9a8f89;
  margin: 0 0 20px;
}

/* Form */
.create-form {
  display: grid;
  grid-template-columns: 2fr 1fr 1fr auto;
  gap: 16px;
  align-items: end;
}

.form-group {
  display: flex;
  flex-direction: column;
}

.form-label {
  font-size: 0.825rem;
  font-weight: 600;
  color: #1b1416;
  margin-bottom: 6px;
}

.invisible-label {
  visibility: hidden;
}

.form-input {
  padding: 10px 14px;
  font-family: 'Playfair Display', Georgia, serif;
  font-size: 0.9rem;
  color: #1b1416;
  background-color: #ffffff;
  border: 1px solid #d0c6ba;
  border-radius: 10px;
  outline: none;
  transition: border-color 0.2s ease, box-shadow 0.2s ease;
  box-sizing: border-box;
}

.form-input:focus {
  border-color: #1e45fb;
  box-shadow: 0 0 0 3px rgba(30, 69, 251, 0.12);
}

.form-hint {
  font-size: 0.75rem;
  color: #9a8f89;
  margin-top: 4px;
}

.form-group-image {
  grid-column: 1 / -1;
}

.file-input {
  padding: 8px;
  background-color: #f1facb;
  cursor: pointer;
}

.image-preview {
  margin-top: 10px;
  width: 120px;
  height: 120px;
  border: 1px solid #dfd6cb;
  border-radius: 12px;
  background-color: #f1facb;
  overflow: hidden;
}

.image-preview img {
  width: 100%;
  height: 100%;
  object-fit: contain;
  display: block;
}

.btn-submit-product {
  padding: 10px 20px;
  background-color: #1e45fb;
  color: #cdf22b;
  border: none;
  border-radius: 10px;
  font-family: 'Playfair Display', Georgia, serif;
  font-weight: 700;
  font-size: 0.9rem;
  cursor: pointer;
  white-space: nowrap;
  transition: background-color 0.15s ease;
}

.btn-submit-product:hover:not(:disabled) {
  background-color: #1736c9;
}

.btn-submit-product:disabled {
  background-color: #9a8f89;
  color: #f8f5f0;
  cursor: not-allowed;
}

/* Table Card */
.table-card-header {
  padding: 20px 24px;
  border-bottom: 1px solid #e5ddd3;
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 12px;
}

.search-input-small {
  padding: 8px 14px;
  font-family: 'Playfair Display', Georgia, serif;
  color: #1b1416;
  background-color: #ffffff;
  border: 1px solid #d0c6ba;
  border-radius: 10px;
  font-size: 0.875rem;
  width: 240px;
  outline: none;
}

.search-input-small::placeholder {
  color: #9a8f89;
}

.search-input-small:focus {
  border-color: #1e45fb;
}

.table-responsive {
  overflow-x: auto;
}

.product-table {
  width: 100%;
  border-collapse: collapse;
  text-align: left;
  font-size: 0.925rem;
}

.product-table th {
  background-color: #f1facb;
  padding: 12px 20px;
  font-size: 0.8rem;
  font-weight: 700;
  color: #1b1416;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  border-bottom: 1px solid #dfd6cb;
}

.product-table td {
  padding: 14px 20px;
  border-bottom: 1px solid #e8e0d6;
}

.actions-cell {
  display: flex;
  justify-content: center;
  gap: 8px;
  flex-wrap: wrap;
}

.btn-action {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  padding: 6px 12px;
  font-family: 'Playfair Display', Georgia, serif;
  font-size: 0.8rem;
  font-weight: 600;
  border-radius: 999px;
  cursor: pointer;
  border: 1px solid #d0c6ba;
  background-color: #f1facb;
  color: #1b1416;
  transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
}

.btn-image:hover,
.btn-edit:hover {
  border-color: #1e45fb;
  color: #1e45fb;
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

.btn-deactivate {
  background-color: #f1facb;
  border-color: #1e45fb;
  color: #1e45fb;
}

.btn-deactivate:hover {
  background-color: #1e45fb;
  border-color: #1e45fb;
  color: #cdf22b;
}

.stock-badge {
  display: inline-block;
  padding: 4px 10px;
  border-radius: 9999px;
  font-size: 0.8rem;
  font-weight: 700;
}

.badge-success {
  background-color: #1e45fb;
  color: #f8f5f0;
}

.badge-warning {
  background-color: #f1facb;
  color: #1e45fb;
  border: 1px solid #dfd6cb;
}

.badge-danger {
  background-color: #9a8f89;
  color: #f8f5f0;
}

.state-card {
  padding: 48px 24px;
  text-align: center;
  color: #9a8f89;
}

.error-state {
  background-color: #fdecee;
  color: #b42318;
}

.error-msg {
  color: #b42318;
  font-weight: 600;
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
  to { transform: rotate(360deg); }
}

.btn-retry {
  padding: 8px 18px;
  background-color: #1e45fb;
  color: #cdf22b;
  border: none;
  border-radius: 999px;
  font-family: 'Playfair Display', Georgia, serif;
  cursor: pointer;
  margin-top: 8px;
}

/* Modals */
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
}

.modal-card {
  background-color: #f8f5f0;
  color: #1b1416;
  border: 1px solid #dfd6cb;
  width: 100%;
  max-width: 480px;
  border-radius: 16px;
  padding: 24px;
  box-shadow: 0 20px 30px rgba(27, 20, 22, 0.2);
}

.modal-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 16px;
}

.modal-title {
  font-size: 1.2rem;
  font-weight: 700;
  color: #1e45fb;
  margin: 0;
}

.btn-close-modal {
  background: none;
  border: none;
  color: #9a8f89;
  cursor: pointer;
  padding: 4px;
  display: inline-flex;
  align-items: center;
}

.btn-close-modal:hover {
  color: #1e45fb;
}

.modal-body {
  margin-bottom: 20px;
}

.mb-3 { margin-bottom: 12px; }
.mb-4 { margin-bottom: 16px; }

.restock-product-info,
.image-product-info {
  background-color: #f1facb;
  border: 1px solid #dfd6cb;
  padding: 12px 14px;
  border-radius: 10px;
  margin-bottom: 16px;
}

.image-preview-modal {
  width: 160px;
  height: 160px;
  margin-bottom: 16px;
}

.image-empty-hint {
  font-size: 0.85rem;
  color: #9a8f89;
  margin: 0 0 16px;
}

.info-name {
  font-weight: 700;
  font-size: 0.95rem;
  color: #1b1416;
}

.info-stock {
  font-size: 0.85rem;
  color: #9a8f89;
  margin-top: 2px;
}

.restock-preview {
  background-color: #f1facb;
  border: 1px dashed #c9beb3;
  padding: 10px 14px;
  border-radius: 10px;
  font-size: 0.875rem;
  color: #1b1416;
}

.modal-footer {
  display: flex;
  justify-content: flex-end;
  gap: 12px;
}

.btn-secondary {
  padding: 10px 18px;
  background-color: #f1facb;
  border: 1px solid #d0c6ba;
  color: #1b1416;
  border-radius: 10px;
  font-family: 'Playfair Display', Georgia, serif;
  font-weight: 600;
  cursor: pointer;
}

.btn-primary,
.btn-danger-action {
  padding: 10px 20px;
  background-color: #1e45fb;
  color: #cdf22b;
  border: none;
  border-radius: 10px;
  font-family: 'Playfair Display', Georgia, serif;
  font-weight: 700;
  cursor: pointer;
  transition: background-color 0.15s ease;
}

.btn-primary:hover:not(:disabled),
.btn-danger-action:hover:not(:disabled) {
  background-color: #1736c9;
}

.btn-primary:disabled,
.btn-danger-action:disabled {
  background-color: #9a8f89;
  color: #f8f5f0;
  cursor: not-allowed;
}

.deactivate-confirm-text {
  font-size: 0.95rem;
  color: #1b1416;
  margin: 0 0 12px;
  line-height: 1.5;
}

.deactivate-info-box {
  background-color: #f1facb;
  border: 1px solid #dfd6cb;
  border-radius: 10px;
  padding: 12px;
  font-size: 0.825rem;
  color: #1b1416;
  line-height: 1.45;
}

.font-bold { font-weight: 700; }
.font-semibold { font-weight: 600; }
.text-muted { color: #9a8f89; }
.text-dark { color: #1b1416; }
.text-price { color: #1b1416; }
.text-maroon { color: #1e45fb; }
.text-center { text-align: center; }

@media (max-width: 800px) {
  .create-form {
    grid-template-columns: 1fr;
  }
  .invisible-label {
    display: none;
  }
}

@media (prefers-reduced-motion: reduce) {
  .btn-refresh,
  .form-input,
  .btn-submit-product,
  .btn-action,
  .btn-primary,
  .btn-danger-action {
    transition: none;
  }

  .spinning,
  .spinner {
    animation: none;
  }
}
</style>
