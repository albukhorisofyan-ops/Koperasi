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
  <div class="history-page">
    <div class="history-layout">
      <header class="page-header">
        <div class="page-heading">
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
      </header>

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

      <!-- Daftar Kartu Transaksi -->
      <section v-else class="transaction-grid" aria-label="Daftar riwayat transaksi">
        <article
          v-for="trx in transactions"
          :key="trx.id"
          class="transaction-card"
          @click="openTransactionDetail(trx.id)"
        >
          <div class="transaction-top">
            <div class="transaction-identity">
              <span class="transaction-label">ID Transaksi</span>
              <span class="transaction-id num">#{{ trx.id }}</span>
            </div>
            <span class="badge-item-count num">
              {{ trx.items ? trx.items.length : 0 }} jenis barang
            </span>
          </div>

          <div class="transaction-time num">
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
              <polyline points="12 6 12 12 16 14" />
            </svg>
            <span>{{ formatDate(trx.created_at) }}</span>
          </div>

          <div class="transaction-total-row">
            <span class="transaction-total-label">Total Transaksi</span>
            <span class="transaction-total num">{{ formatRupiah(trx.total) }}</span>
          </div>

          <div class="transaction-actions">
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
          </div>
        </article>
      </section>

      <!-- Panel Detail Transaksi (GET /api/transactions/{id}) -->
      <div
        v-if="selectedTransaction"
        class="modal-backdrop"
        @click.self="closeDetailModal"
      >
        <div class="detail-card">
          <div class="detail-header">
            <div class="detail-heading">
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
  </div>
</template>

<style scoped>
.history-page {
  min-height: calc(100vh - 65px);
  /* Latar transparan agar tema global dan dekorasi admin terlihat. */
  background-color: transparent;
  color: #1b1416;
  font-family: 'Playfair Display', Georgia, serif;
}

.history-layout {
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

/* State Loading / Error / Kosong */
.state-card {
  padding: 56px 24px;
  text-align: center;
  background-color: #f8f5f0;
  border: 1px dashed #c9beb3;
  border-radius: 20px;
  box-shadow: 0 6px 22px rgba(27, 20, 22, 0.06);
  color: #9a8f89;
}

.state-card p {
  margin: 0;
}

.empty-title {
  margin: 0 0 6px;
  color: #1b1416;
  font-size: 1.15rem;
  font-weight: 700;
}

.empty-desc {
  margin: 0;
  color: #9a8f89;
  font-size: 0.875rem;
  line-height: 1.5;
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
  margin: 0 0 12px;
  color: #b42318;
  font-size: 0.9rem;
  font-weight: 600;
}

.btn-retry {
  padding: 9px 18px;
  background-color: #1e45fb;
  border: 1px solid #1e45fb;
  border-radius: 999px;
  color: #cdf22b;
  font-family: 'Playfair Display', Georgia, serif;
  font-size: 0.85rem;
  font-weight: 600;
  cursor: pointer;
  transition: background-color 0.15s ease, border-color 0.15s ease;
}

.btn-retry:hover {
  background-color: #1736c9;
  border-color: #1736c9;
}

/* Kartu Transaksi */
.transaction-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
  gap: 18px;
}

.transaction-card {
  display: flex;
  flex-direction: column;
  gap: 14px;
  padding: 20px;
  background-color: #f8f5f0;
  border: 1px solid #dfd6cb;
  border-radius: 20px;
  box-shadow: 0 4px 16px rgba(27, 20, 22, 0.06);
  cursor: pointer;
  transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
}

.transaction-card:hover {
  transform: translateY(-2px);
  border-color: #1e45fb;
  box-shadow: 0 10px 24px rgba(30, 69, 251, 0.1);
}

.transaction-top {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 12px;
}

.transaction-identity {
  display: flex;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
}

.transaction-label {
  color: #9a8f89;
  font-size: 0.72rem;
  font-weight: 600;
  letter-spacing: 0.04em;
  text-transform: uppercase;
}

.transaction-id {
  color: #1e45fb;
  font-size: 1.1rem;
  font-weight: 700;
  line-height: 1.2;
}

.badge-item-count {
  display: inline-flex;
  align-items: center;
  padding: 4px 10px;
  background-color: #cdf22b;
  border-radius: 999px;
  color: #1e45fb;
  font-size: 0.75rem;
  font-weight: 700;
  white-space: nowrap;
}

.transaction-time {
  display: flex;
  align-items: center;
  gap: 6px;
  color: #9a8f89;
  font-size: 0.82rem;
  line-height: 1.4;
}

.transaction-time .icon-svg-sm {
  color: #1e45fb;
}

.transaction-total-row {
  display: flex;
  flex-direction: column;
  gap: 3px;
  padding-top: 12px;
  border-top: 1px dashed #c9beb3;
}

.transaction-total-label {
  color: #9a8f89;
  font-size: 0.78rem;
  font-weight: 600;
}

.transaction-total {
  color: #1e45fb;
  font-size: 1.4rem;
  font-weight: 700;
  line-height: 1.15;
}

.transaction-actions {
  display: flex;
  justify-content: flex-end;
}

.btn-detail {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  padding: 7px 14px;
  background-color: transparent;
  border: 1px solid #1e45fb;
  border-radius: 999px;
  color: #1e45fb;
  font-family: 'Playfair Display', Georgia, serif;
  font-size: 0.8rem;
  font-weight: 600;
  cursor: pointer;
  transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
}

.btn-detail:hover {
  background-color: #1e45fb;
  border-color: #1e45fb;
  color: #cdf22b;
}

/* Panel Detail Bergaya Nota */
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

.detail-card {
  width: 100%;
  max-width: 640px;
  max-height: calc(100vh - 32px);
  padding: 26px;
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

.detail-header {
  position: relative;
  padding: 0 36px;
  text-align: center;
}

.detail-heading {
  display: flex;
  flex-direction: column;
  align-items: center;
}

.detail-badge {
  display: inline-flex;
  align-items: center;
  padding: 5px 14px;
  background-color: #cdf22b;
  border-radius: 999px;
  color: #1e45fb;
  font-size: 0.78rem;
  font-weight: 700;
}

.detail-title {
  margin: 10px 0 4px;
  color: #1e45fb;
  font-family: 'Playfair Display', Georgia, serif;
  font-size: 1.35rem;
  font-weight: 700;
  line-height: 1.25;
}

.detail-time {
  color: #9a8f89;
  font-size: 0.82rem;
}

.btn-close-modal {
  position: absolute;
  top: 0;
  right: 0;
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

.divider {
  border-top: 1px dashed #c9beb3;
  margin: 18px 0;
}

.detail-loading,
.detail-error {
  padding: 32px 16px;
  text-align: center;
  color: #9a8f89;
}

.detail-loading p {
  margin: 0;
}

.detail-error p {
  margin: 0 0 10px;
  color: #b42318;
  font-weight: 600;
}

.btn-retry-detail {
  padding: 8px 16px;
  background-color: #1e45fb;
  border: 1px solid #1e45fb;
  border-radius: 999px;
  color: #cdf22b;
  font-family: 'Playfair Display', Georgia, serif;
  font-size: 0.82rem;
  font-weight: 600;
  cursor: pointer;
}

.items-table-wrapper {
  max-height: 300px;
  overflow: auto;
}

.items-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 0.88rem;
}

.items-table th {
  padding: 8px 10px;
  border-bottom: 1px solid #dfd6cb;
  color: #9a8f89;
  font-size: 0.72rem;
  font-weight: 700;
  letter-spacing: 0.04em;
  text-align: left;
  text-transform: uppercase;
  white-space: nowrap;
}

.items-table td {
  padding: 11px 10px;
  border-bottom: 1px dashed #e5ddd3;
  vertical-align: top;
}

.items-table tbody tr:last-child td {
  border-bottom: none;
}

.detail-total-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  margin-bottom: 20px;
  font-size: 1.05rem;
}

.total-label {
  color: #1b1416;
  font-weight: 700;
}

.total-amount {
  color: #1e45fb;
  font-size: 1.35rem;
  font-weight: 700;
}

.detail-actions {
  display: flex;
  justify-content: flex-end;
}

.btn-modal-close {
  padding: 11px 24px;
  background-color: #1e45fb;
  border: 1px solid #1e45fb;
  border-radius: 999px;
  color: #cdf22b;
  font-family: 'Playfair Display', Georgia, serif;
  font-size: 0.9rem;
  font-weight: 700;
  cursor: pointer;
  transition: background-color 0.15s ease, border-color 0.15s ease;
}

.btn-modal-close:hover {
  background-color: #1736c9;
  border-color: #1736c9;
}

/* Utilitas */
.font-bold {
  font-weight: 700;
}

.font-semibold {
  font-weight: 600;
}

.text-muted {
  color: #9a8f89;
}

.text-primary {
  color: #1e45fb;
}

.text-accent {
  color: #1b1416;
}

.text-right {
  text-align: right;
}

.text-center {
  text-align: center;
}

/* Responsif Tablet */
@media (max-width: 960px) {
  .transaction-grid {
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
  }
}

/* Responsif HP */
@media (max-width: 760px) {
  .history-layout {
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

  .transaction-grid {
    grid-template-columns: 1fr;
  }

  .transaction-card {
    padding: 18px;
  }
}

@media (max-width: 560px) {
  .detail-card {
    padding: 20px;
  }

  .detail-header {
    padding: 0 28px;
  }

  .detail-title {
    font-size: 1.2rem;
  }

  .items-table {
    min-width: 460px;
  }

  .detail-total-row {
    flex-wrap: wrap;
    font-size: 1rem;
  }

  .total-amount {
    font-size: 1.25rem;
  }

  .detail-actions {
    display: block;
  }

  .btn-modal-close {
    width: 100%;
  }
}

@media (prefers-reduced-motion: reduce) {
  .btn-refresh,
  .btn-retry,
  .transaction-card,
  .btn-detail,
  .btn-close-modal,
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
