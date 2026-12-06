<script setup>
import { ref, onMounted } from 'vue'
import { transactionApi } from '@/api'

const transactions = ref([])
const loading = ref(false)
const error = ref(null)

// State Modal Detail Transaksi
const selectedTransaction = ref(null)
const loadingDetail = ref(false)
const detailError = ref(null)

const fetchTransactions = async () => {
  loading.value = true
  error.value = null
  try {
    const data = await transactionApi.getTransactions()
    transactions.value = Array.isArray(data) ? data : (data?.data || [])
  } catch (err) {
    error.value = err.message || 'Gagal memuat riwayat transaksi.'
  } finally {
    loading.value = false
  }
}

/**
 * Mengambil detail transaksi berdasarkan ID dari GET /api/transactions/{id}
 */
const openTransactionDetail = async (id) => {
  loadingDetail.value = true
  detailError.value = null
  selectedTransaction.value = { id } // Buka modal dengan ID sementara loading

  try {
    const data = await transactionApi.getTransactionById(id)
    selectedTransaction.value = data?.data || data
  } catch (err) {
    detailError.value = err.message || 'Gagal mengambil detail transaksi.'
  } finally {
    loadingDetail.value = false
  }
}

const closeDetailModal = () => {
  selectedTransaction.value = null
  detailError.value = null
}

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
  if (!dateStr) return '-'
  return new Date(dateStr).toLocaleString('id-ID', {
    dateStyle: 'medium',
    timeStyle: 'short',
  })
}

onMounted(() => {
  fetchTransactions()
})
</script>

<template>
  <div class="history-container">
    <div class="header-row">
      <div>
        <h1 class="page-title">Riwayat Transaksi</h1>
        <p class="page-subtitle">Daftar penjualan barang koperasi yang telah tersimpan di database</p>
      </div>
      <div class="header-actions">
        <button type="button" class="btn-refresh" :disabled="loading" @click="fetchTransactions">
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

    <!-- State Loading -->
    <div v-if="loading && transactions.length === 0" class="state-card loading-state">
      <div class="spinner"></div>
      <p>Mengambil data riwayat transaksi dari server...</p>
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
      <button type="button" class="btn-retry" @click="fetchTransactions">Coba Lagi</button>
    </div>

    <!-- State Kosong -->
    <div v-else-if="transactions.length === 0" class="state-card empty-state">
      <p class="empty-title">Belum ada riwayat transaksi</p>
      <p class="empty-desc">Transaksi yang berhasil di-checkout kasir akan tercatat di sini.</p>
    </div>

    <!-- Tabel Riwayat Transaksi -->
    <div v-else class="table-card">
      <table class="history-table">
        <thead>
          <tr>
            <th>ID Transaksi</th>
            <th>Waktu Transaksi</th>
            <th>Jumlah Item</th>
            <th class="text-right">Total Transaksi</th>
            <th class="text-center">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <tr
            v-for="trx in transactions"
            :key="trx.id"
            class="history-row"
            @click="openTransactionDetail(trx.id)"
          >
            <td class="font-bold text-primary num">#{{ trx.id }}</td>
            <td class="text-muted num">{{ formatDate(trx.created_at) }}</td>
            <td>
              <span class="badge-item-count num">
                {{ trx.items ? trx.items.length : 0 }} jenis barang
              </span>
            </td>
            <td class="text-right font-bold text-accent num">
              {{ formatRupiah(trx.total) }}
            </td>
            <td class="text-center">
              <button
                type="button"
                class="btn-detail"
                title="Lihat Rincian Barang"
                @click.stop="openTransactionDetail(trx.id)"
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
                  <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" />
                  <circle cx="12" cy="12" r="3" />
                </svg>
                <span>Detail</span>
              </button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Modal Detail Transaksi (GET /api/transactions/{id}) -->
    <div
      v-if="selectedTransaction"
      class="modal-backdrop"
      @click.self="closeDetailModal"
    >
      <div class="detail-card">
        <div class="detail-header">
          <div>
            <span class="detail-badge">Detail Penjualan</span>
            <h2 class="detail-title num">Transaksi #{{ selectedTransaction.id }}</h2>
            <div class="detail-time num">{{ formatDate(selectedTransaction.created_at) }}</div>
          </div>
          <button
            type="button"
            class="btn-close-modal"
            title="Tutup"
            aria-label="Tutup"
            @click="closeDetailModal"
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
              <line x1="18" y1="6" x2="6" y2="18" />
              <line x1="6" y1="6" x2="18" y2="18" />
            </svg>
          </button>
        </div>

        <div class="divider"></div>

        <!-- Loading State saat mengambil detail dari API -->
        <div v-if="loadingDetail" class="detail-loading">
          <div class="spinner"></div>
          <p>Memuat rincian barang dari server...</p>
        </div>

        <!-- Error State Detail -->
        <div v-else-if="detailError" class="detail-error">
          <p>{{ detailError }}</p>
          <button
            type="button"
            class="btn-retry-detail"
            @click="openTransactionDetail(selectedTransaction.id)"
          >
            Coba Lagi
          </button>
        </div>

        <!-- Konten Detail Barang -->
        <div v-else class="detail-content">
          <div class="items-table-wrapper">
            <table class="items-table">
              <thead>
                <tr>
                  <th>Nama Barang</th>
                  <th class="text-center">Kuantitas</th>
                  <th class="text-right">Harga Saat Beli</th>
                  <th class="text-right">Subtotal</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="item in selectedTransaction.items" :key="item.id">
                  <td class="font-semibold">
                    {{ item.product ? item.product.name : `Barang #${item.product_id}` }}
                  </td>
                  <td class="text-center text-muted num">{{ item.quantity }} pcs</td>
                  <td class="text-right text-muted num">{{ formatRupiah(item.price_at_purchase) }}</td>
                  <td class="text-right font-bold num">{{ formatRupiah(item.subtotal) }}</td>
                </tr>
              </tbody>
            </table>
          </div>

          <div class="divider"></div>

          <div class="detail-total-row">
            <span class="total-label">TOTAL AKHIR:</span>
            <span class="total-amount num">{{ formatRupiah(selectedTransaction.total) }}</span>
          </div>

          <div class="detail-actions">
            <button type="button" class="btn-modal-close" @click="closeDetailModal">Tutup</button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.history-container {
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
  color: #6e1f2f;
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
  border-color: #6e1f2f;
  color: #6e1f2f;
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

.state-card {
  padding: 56px 24px;
  text-align: center;
  border-radius: 16px;
  background-color: #f8f5f0;
  border: 1px dashed #c9beb3;
  color: #9a8f89;
}

.empty-title {
  font-size: 1.15rem;
  font-weight: 700;
  color: #1b1416;
  margin: 0 0 6px;
}

.empty-desc {
  font-size: 0.875rem;
  color: #9a8f89;
  margin: 0;
}

.spinner {
  width: 32px;
  height: 32px;
  margin: 0 auto 12px;
  border: 3px solid #dfd6cb;
  border-top-color: #6e1f2f;
  border-radius: 50%;
  animation: spin 0.8s linear infinite;
}

@keyframes spin {
  to { transform: rotate(360deg); }
}

.error-state {
  background-color: #f5e9ec;
  border-color: #d8b4bc;
}

.error-msg {
  color: #6e1f2f;
  font-weight: 600;
  margin: 0 0 12px;
}

.btn-retry {
  padding: 8px 18px;
  background-color: #6e1f2f;
  color: #f8f5f0;
  border: none;
  border-radius: 999px;
  font-family: 'Playfair Display', Georgia, serif;
  font-weight: 600;
  cursor: pointer;
}

/* Tabel Riwayat */
.table-card {
  background-color: #f8f5f0;
  border: 1px solid #dfd6cb;
  border-radius: 16px;
  overflow: hidden;
  box-shadow: 0 2px 10px rgba(27, 20, 22, 0.05);
}

.history-table {
  width: 100%;
  border-collapse: collapse;
  text-align: left;
  font-size: 0.95rem;
}

.history-table th {
  background-color: #ede6dd;
  padding: 14px 18px;
  font-size: 0.8rem;
  font-weight: 700;
  color: #1b1416;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  border-bottom: 1px solid #dfd6cb;
}

.history-table td {
  padding: 16px 18px;
  border-bottom: 1px solid #e8e0d6;
  color: #1b1416;
}

.history-row {
  cursor: pointer;
  transition: background-color 0.15s ease;
}

.history-row:hover {
  background-color: #ede6dd;
}

.font-bold { font-weight: 700; }
.font-semibold { font-weight: 600; }
.text-primary { color: #6e1f2f; }
.text-accent { color: #1b1416; }
.text-muted { color: #9a8f89; }
.text-right { text-align: right; }
.text-center { text-align: center; }

.badge-item-count {
  display: inline-block;
  background-color: #ede6dd;
  color: #1b1416;
  font-size: 0.8rem;
  font-weight: 600;
  padding: 3px 10px;
  border-radius: 9999px;
}

.btn-detail {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 6px 14px;
  background-color: #ede6dd;
  border: 1px solid #d0c6ba;
  color: #6e1f2f;
  border-radius: 999px;
  font-family: 'Playfair Display', Georgia, serif;
  font-size: 0.825rem;
  font-weight: 700;
  cursor: pointer;
  transition: background-color 0.15s ease, color 0.15s ease, border-color 0.15s ease;
}

.btn-detail:hover {
  background-color: #6e1f2f;
  border-color: #6e1f2f;
  color: #f8f5f0;
}

/* Modal Backdrop */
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

.detail-card {
  background-color: #f8f5f0;
  color: #1b1416;
  border: 1px solid #dfd6cb;
  width: 100%;
  max-width: 600px;
  border-radius: 16px;
  padding: 24px;
  box-shadow: 0 20px 30px rgba(27, 20, 22, 0.2);
  animation: scaleUp 0.2s ease-out;
}

@keyframes scaleUp {
  from { transform: scale(0.95); opacity: 0; }
  to { transform: scale(1); opacity: 1; }
}

.detail-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
}

.detail-badge {
  display: inline-block;
  background-color: #ede6dd;
  color: #6e1f2f;
  font-size: 0.775rem;
  font-weight: 700;
  padding: 3px 10px;
  border-radius: 9999px;
  margin-bottom: 6px;
}

.detail-title {
  font-size: 1.35rem;
  font-weight: 700;
  color: #6e1f2f;
  margin: 0;
}

.detail-time {
  font-size: 0.825rem;
  color: #9a8f89;
  margin-top: 4px;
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
  color: #6e1f2f;
}

.divider {
  border-top: 1px solid #e5ddd3;
  margin: 18px 0;
}

.detail-loading,
.detail-error {
  padding: 32px 16px;
  text-align: center;
  color: #9a8f89;
}

.detail-error p {
  color: #6e1f2f;
  font-weight: 600;
}

.btn-retry-detail {
  margin-top: 8px;
  padding: 6px 14px;
  background-color: #6e1f2f;
  color: #f8f5f0;
  border: none;
  border-radius: 999px;
  font-family: 'Playfair Display', Georgia, serif;
  cursor: pointer;
}

.items-table-wrapper {
  max-height: 280px;
  overflow-y: auto;
}

.items-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 0.9rem;
}

.items-table th {
  padding: 8px 12px;
  font-size: 0.775rem;
  font-weight: 700;
  color: #9a8f89;
  text-transform: uppercase;
  border-bottom: 1px solid #dfd6cb;
}

.items-table td {
  padding: 10px 12px;
  border-bottom: 1px solid #ede6dd;
}

.detail-total-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  font-size: 1.1rem;
  margin-bottom: 20px;
}

.total-label {
  font-weight: 700;
  color: #1b1416;
}

.total-amount {
  font-weight: 700;
  color: #6e1f2f;
  font-size: 1.35rem;
}

.detail-actions {
  display: flex;
  justify-content: flex-end;
}

.btn-modal-close {
  padding: 10px 24px;
  background-color: #6e1f2f;
  color: #f8f5f0;
  border: none;
  border-radius: 10px;
  font-family: 'Playfair Display', Georgia, serif;
  font-weight: 700;
  cursor: pointer;
  transition: background-color 0.15s ease;
}

.btn-modal-close:hover {
  background-color: #561624;
}

@media (max-width: 640px) {
  .history-table {
    font-size: 0.85rem;
  }
  .history-table th,
  .history-table td {
    padding: 10px 12px;
  }
}

@media (prefers-reduced-motion: reduce) {
  .btn-refresh,
  .history-row,
  .btn-detail,
  .btn-modal-close {
    transition: none;
  }

  .spinning,
  .spinner,
  .modal-backdrop,
  .detail-card {
    animation: none;
  }
}
</style>
