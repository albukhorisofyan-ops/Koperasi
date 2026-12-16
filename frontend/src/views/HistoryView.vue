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
  color: var(--ink);
  font-family: var(--font-display);
}

.history-layout {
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
  margin-bottom: 22px;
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
.btn-detail:focus-visible,
.btn-retry:focus-visible,
.btn-retry-detail:focus-visible,
.btn-close-modal:focus-visible,
.btn-modal-close:focus-visible {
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

/* State Loading, Error, Kosong */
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

.error-state {
  border-color: var(--danger);
}

.error-msg {
  margin: 0 0 14px;
  color: var(--danger);
  font-weight: 700;
}

.btn-retry,
.btn-retry-detail {
  padding: 9px 20px;
  background-color: var(--accent);
  color: var(--on-accent);
  border: 2px solid var(--ink);
  border-radius: 999px;
  font-family: var(--font-display);
  font-size: 0.85rem;
  font-weight: 700;
  cursor: pointer;
  box-shadow: 0 3px 0 var(--ink);
  transition: transform 0.15s ease, box-shadow 0.15s ease;
}

.btn-retry:hover,
.btn-retry-detail:hover {
  transform: translateY(-1px);
}

.btn-retry:active,
.btn-retry-detail:active {
  transform: translateY(2px);
  box-shadow: 0 1px 0 var(--ink);
}

.empty-title {
  margin: 0 0 6px;
  color: var(--ink);
  font-family: var(--font-display);
  font-size: 1.08rem;
  font-weight: 700;
}

.empty-desc {
  margin: 0;
  color: var(--muted);
  font-size: 0.86rem;
  line-height: 1.45;
}

/* Daftar Kartu Transaksi */
.transaction-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(270px, 1fr));
  gap: 18px;
  align-items: stretch;
}

.transaction-card {
  display: flex;
  flex-direction: column;
  gap: 12px;
  min-width: 0;
  padding: 18px;
  background-color: var(--card);
  border: 2px solid var(--ink);
  border-radius: 22px;
  box-shadow: 0 8px 20px color-mix(in srgb, var(--ink) 12%, transparent);
  cursor: pointer;
  transition: transform 0.2s ease, box-shadow 0.2s ease;
}

.transaction-card:hover {
  transform: translateY(-3px);
  box-shadow: 0 14px 26px color-mix(in srgb, var(--ink) 18%, transparent);
}

.transaction-top {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 10px;
}

.transaction-identity {
  display: flex;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
}

.transaction-label {
  color: var(--muted);
  font-size: 0.72rem;
  font-weight: 700;
  letter-spacing: 0.03em;
  text-transform: uppercase;
}

.transaction-id {
  color: var(--ink);
  font-family: var(--font-display);
  font-size: 1.5rem;
  font-weight: 700;
  line-height: 1;
}

.badge-item-count {
  flex-shrink: 0;
  padding: 4px 10px;
  background-color: var(--accent);
  color: var(--on-accent);
  border: 2px solid var(--ink);
  border-radius: 999px;
  font-family: var(--font-display);
  font-size: 0.72rem;
  font-weight: 700;
  line-height: 1.2;
  white-space: nowrap;
}

.transaction-time {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  color: var(--ink);
  font-family: var(--font-display);
  font-size: 0.86rem;
  font-weight: 700;
  line-height: 1.35;
}

.transaction-time .icon-svg-sm {
  color: var(--ink);
}

.transaction-total-row {
  display: flex;
  flex-direction: column;
  gap: 2px;
  margin-top: 2px;
  padding-top: 12px;
  border-top: 2px dashed color-mix(in srgb, var(--ink) 22%, transparent);
}

.transaction-total-label {
  color: var(--muted);
  font-size: 0.72rem;
  font-weight: 700;
  letter-spacing: 0.03em;
  text-transform: uppercase;
}

.transaction-total {
  color: var(--ink);
  font-family: var(--font-display);
  font-size: 1.28rem;
  font-weight: 700;
  line-height: 1.15;
  font-variant-numeric: lining-nums tabular-nums;
}

.transaction-actions {
  margin-top: auto;
  padding-top: 4px;
}

.btn-detail {
  width: 100%;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  padding: 8px 14px;
  box-sizing: border-box;
  background-color: transparent;
  color: var(--ink);
  border: 2px solid var(--ink);
  border-radius: 999px;
  font-family: var(--font-display);
  font-size: 0.82rem;
  font-weight: 700;
  cursor: pointer;
  transition: background-color 0.15s ease, color 0.15s ease, transform 0.15s ease;
}

.btn-detail:hover {
  background-color: var(--ink);
  color: var(--card);
}

.btn-detail:active {
  transform: translateY(1px);
}

/* Modal Detail Transaksi Gaya Nota */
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

.detail-card {
  position: relative;
  width: 100%;
  max-width: 620px;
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

.detail-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 12px;
}

.detail-heading {
  min-width: 0;
  padding-top: 4px;
}

.detail-badge {
  display: inline-flex;
  align-items: center;
  margin-bottom: 8px;
  padding: 3px 10px;
  background-color: var(--tint);
  color: var(--ink);
  border: 2px solid var(--ink);
  border-radius: 999px;
  font-family: var(--font-display);
  font-size: 0.72rem;
  font-weight: 700;
  line-height: 1.2;
}

.detail-title {
  position: absolute;
  top: -20px;
  left: -10px;
  z-index: 3;
  margin: 0;
  padding: 3px 20px 5px;
  max-width: calc(100% + 4px);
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

.detail-time {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  color: var(--ink);
  font-family: var(--font-display);
  font-size: 0.82rem;
  font-weight: 700;
  line-height: 1.35;
}

.btn-close-modal {
  flex-shrink: 0;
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

.divider {
  margin: 14px 0;
  border-top: 2px dashed color-mix(in srgb, var(--ink) 20%, transparent);
}

.detail-loading {
  padding: 34px 12px;
  color: var(--muted);
  font-family: var(--font-display);
  font-size: 0.86rem;
  font-weight: 600;
  text-align: center;
}

.detail-loading p {
  margin: 0;
}

.detail-error {
  padding: 28px 12px;
  color: var(--danger);
  font-family: var(--font-display);
  font-size: 0.88rem;
  font-weight: 700;
  text-align: center;
}

.detail-error p {
  margin: 0 0 12px;
}

.detail-content {
  min-width: 0;
}

.items-table-wrapper {
  overflow-x: auto;
  background-color: var(--card);
  border: 2px solid var(--ink);
  border-radius: 14px;
  -webkit-overflow-scrolling: touch;
}

.items-table {
  width: 100%;
  min-width: 520px;
  border-collapse: collapse;
  font-family: var(--font-display);
  font-size: 0.84rem;
  font-variant-numeric: lining-nums tabular-nums;
}

.items-table th {
  padding: 10px 12px;
  background-color: var(--tint);
  color: var(--ink);
  border-bottom: 2px solid var(--ink);
  font-family: var(--font-display);
  font-size: 0.76rem;
  font-weight: 700;
  text-align: left;
  white-space: nowrap;
}

.items-table td {
  padding: 10px 12px;
  color: var(--ink);
  border-bottom: 1px solid color-mix(in srgb, var(--ink) 16%, transparent);
  vertical-align: middle;
}

.items-table tbody tr:last-child td {
  border-bottom: 0;
}

.items-table .text-center {
  text-align: center;
}

.items-table .text-right {
  text-align: right;
}

.items-table .text-muted {
  color: var(--muted);
}

.items-table .font-semibold,
.items-table .font-bold {
  font-weight: 700;
}

.detail-total-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 10px;
  padding: 12px 14px;
  background-color: var(--tint);
  border: 2px solid var(--ink);
  border-radius: 14px;
  font-variant-numeric: lining-nums tabular-nums;
}

.total-label {
  color: var(--ink);
  font-family: var(--font-display);
  font-size: 0.82rem;
  font-weight: 700;
  letter-spacing: 0.02em;
}

.total-amount {
  color: var(--ink);
  font-family: var(--font-display);
  font-size: 1.3rem;
  font-weight: 700;
  white-space: nowrap;
}

.detail-actions {
  margin-top: 16px;
}

.btn-modal-close {
  width: 100%;
  padding: 12px 16px;
  box-sizing: border-box;
  background-color: var(--accent);
  color: var(--on-accent);
  border: 2px solid var(--ink);
  border-radius: 999px;
  font-family: var(--font-display);
  font-size: 0.94rem;
  font-weight: 700;
  cursor: pointer;
  box-shadow: 0 4px 0 var(--ink);
  transition: transform 0.15s ease, box-shadow 0.15s ease;
}

.btn-modal-close:hover {
  transform: translateY(-1px);
  box-shadow: 0 5px 0 var(--ink);
}

.btn-modal-close:active {
  transform: translateY(3px);
  box-shadow: 0 1px 0 var(--ink);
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
  .transaction-grid {
    grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
  }
}

@media (max-width: 760px) {
  .history-layout {
    padding: 24px 16px 44px;
  }

  .page-title {
    font-size: 1.5rem;
  }

  .state-card {
    padding: 44px 18px;
  }

  .transaction-grid {
    grid-template-columns: 1fr;
    gap: 14px;
  }

  .transaction-card {
    padding: 16px;
  }

  .modal-backdrop {
    padding: 34px 14px;
  }

  .detail-card {
    padding: 32px 16px 18px;
  }

  .detail-title {
    left: -6px;
    padding: 3px 15px 5px;
    font-size: 1.05rem;
  }

  .items-table {
    min-width: 500px;
  }

  .detail-total-row {
    flex-wrap: wrap;
  }
}

@media (max-width: 480px) {
  .detail-total-row {
    flex-direction: column;
    align-items: flex-start;
  }
}

@media (prefers-reduced-motion: reduce) {
  .btn-refresh,
  .btn-retry,
  .btn-retry-detail,
  .transaction-card,
  .btn-detail,
  .btn-close-modal,
  .btn-modal-close {
    transition: none;
  }

  .btn-refresh:hover,
  .btn-retry:hover,
  .btn-retry-detail:hover,
  .transaction-card:hover,
  .btn-detail:hover,
  .btn-modal-close:hover {
    transform: none;
  }

  .spinning,
  .spinner,
  .modal-backdrop,
  .detail-card {
    animation: none;
  }
}
</style>
