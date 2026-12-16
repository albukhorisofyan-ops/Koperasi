<script setup>
import { ref } from 'vue'
import { demoApi } from '@/api'

const loading = ref(false)
const error = ref(null)
const result = ref(null)

const runDemo = async () => {
  if (loading.value) return

  loading.value = true
  error.value = null

  try {
    const response = await demoApi.runEdgeCase()
    result.value = response?.data || response
  } catch (err) {
    error.value = err.message || 'Gagal menjalankan demo.'
    result.value = null
  } finally {
    loading.value = false
  }
}

const phaseLabel = (phase) => {
  const labels = {
    setup: 'Persiapan',
    checkout_start: 'Checkout Dimulai',
    items_locked: 'Barang 1-3 Diproses',
    online_purchase: 'Pembeli Online',
    checkout_failed: 'Checkout Gagal',
    rollback: 'Rollback',
    verification: 'Verifikasi',
  }

  return labels[phase] || phase
}

const phaseClass = (phase) => {
  if (phase === 'online_purchase') return 'phase-online'
  if (phase === 'checkout_failed') return 'phase-failed'
  if (phase === 'rollback' || phase === 'verification') return 'phase-success'
  return 'phase-neutral'
}

const formatMs = (value) => `${Number(value || 0).toFixed(2)} ms`
</script>

<template>
  <div class="demo-container">
    <div class="header-row">
      <div>
        <h1 class="page-title">Demo Edge Case: The 30% Hard Problem</h1>
        <p class="page-subtitle">
          Checkout 5 barang, lalu pembeli online menghabiskan stok barang ke-4 di tengah proses.
        </p>
      </div>

      <button type="button" class="btn-run" :disabled="loading" @click="runDemo">
        <span v-if="loading" class="btn-loading">
          <span class="spinner-small"></span> Menjalankan...
        </span>
        <span v-else class="btn-loading">
          <svg
            v-if="result"
            class="icon-svg"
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
          <svg
            v-else
            class="icon-svg"
            viewBox="0 0 24 24"
            fill="currentColor"
            aria-hidden="true"
          >
            <polygon points="6 4 20 12 6 20 6 4" />
          </svg>
          <span>{{ result ? 'Jalankan Ulang Demo' : 'Jalankan Demo' }}</span>
        </span>
      </button>
    </div>

    <!-- Penjelasan skenario -->
    <section class="scenario-card">
      <h2 class="scenario-title">Skenario yang Diuji</h2>
      <ol class="scenario-steps">
        <li>Kasir menambahkan 5 jenis barang ke keranjang dan menekan Checkout.</li>
        <li>Backend memproses barang 1-3 di dalam satu transaksi database.</li>
        <li>
          Di tengah proses, pembeli online membeli seluruh stok barang ke-4 melalui
          koneksi database terpisah.
        </li>
        <li>
          Checkout kasir mencoba memproses barang ke-4, mendapati stok habis, lalu
          melempar error.
        </li>
        <li>
          Seluruh transaksi kasir di-rollback. Stok barang 1, 2, 3, dan 5 kembali
          seperti semula.
        </li>
      </ol>
      <p class="scenario-note">
        Demo dapat diulang. Setiap kali dijalankan, stok 5 barang demo di-reset ke 10 pcs.
      </p>
    </section>

    <!-- Error saat menjalankan demo -->
    <div v-if="error" class="alert alert-error">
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
        <path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z" />
        <line x1="12" y1="9" x2="12" y2="13" />
        <line x1="12" y1="17" x2="12.01" y2="17" />
      </svg>
      <div>
        <strong>Demo gagal dijalankan.</strong>
        <p class="alert-text">{{ error }}</p>
      </div>
    </div>

    <!-- State loading -->
    <div v-if="loading" class="state-card">
      <div class="spinner"></div>
      <p>Menjalankan skenario checkout dan pembelian online...</p>
    </div>

    <!-- State awal -->
    <div v-else-if="!result && !error" class="state-card empty-state">
      <p class="empty-title">Demo belum dijalankan</p>
      <p class="empty-desc">
        Klik tombol "Jalankan Demo" untuk memicu skenario konflik stok.
      </p>
    </div>

    <!-- Hasil demo -->
    <template v-else-if="result">
      <div class="alert" :class="result.rollback.success ? 'alert-success' : 'alert-error'">
        <svg
          v-if="result.rollback.success"
          class="alert-icon-svg"
          viewBox="0 0 24 24"
          fill="none"
          stroke="currentColor"
          stroke-width="2.2"
          stroke-linecap="round"
          stroke-linejoin="round"
          aria-hidden="true"
        >
          <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
          <polyline points="22 4 12 14.01 9 11.01" />
        </svg>
        <svg
          v-else
          class="alert-icon-svg"
          viewBox="0 0 24 24"
          fill="none"
          stroke="currentColor"
          stroke-width="2.2"
          stroke-linecap="round"
          stroke-linejoin="round"
          aria-hidden="true"
        >
          <circle cx="12" cy="12" r="10" />
          <line x1="15" y1="9" x2="9" y2="15" />
          <line x1="9" y1="9" x2="15" y2="15" />
        </svg>
        <div>
          <strong>
            {{ result.rollback.success ? 'Rollback Berhasil' : 'Rollback Tidak Terverifikasi' }}
          </strong>
          <p class="alert-text">{{ result.rollback.message }}</p>
          <p v-if="result.failure" class="alert-detail">
            Pesan error checkout:
            <code>{{ result.failure.message }}</code>
            (HTTP {{ result.failure.http_status }})
          </p>
        </div>
      </div>

      <div class="summary-grid">
        <div class="summary-card">
          <span class="summary-label">Barang yang gagal</span>
          <span class="summary-value">{{ result.failure ? result.failure.name : '-' }}</span>
          <span class="summary-sub num">
            Posisi ke-{{ result.failure ? result.failure.position : '-' }}
          </span>
        </div>

        <div class="summary-card">
          <span class="summary-label">Pembelian online</span>
          <span class="summary-value num">
            {{ result.online_purchase ? result.online_purchase.quantity : 0 }} pcs
          </span>
          <span class="summary-sub num">
            {{ result.online_purchase ? result.online_purchase.name : '-' }}:
            {{ result.online_purchase ? result.online_purchase.stock_before : '-' }}
            ke
            {{ result.online_purchase ? result.online_purchase.stock_after : '-' }}
          </span>
        </div>

        <div class="summary-card">
          <span class="summary-label">Transaksi kasir tersimpan</span>
          <span class="summary-value num">{{ result.rollback.transactions_created }}</span>
          <span class="summary-sub">Harus 0 karena rollback</span>
        </div>

        <div class="summary-card">
          <span class="summary-label">Durasi demo</span>
          <span class="summary-value num">{{ formatMs(result.duration_ms) }}</span>
          <span class="summary-sub">Satu request HTTP</span>
        </div>
      </div>

      <div class="content-grid">
        <section class="panel">
          <h2 class="panel-title">Timeline Proses</h2>

          <ol class="timeline">
            <li v-for="step in result.timeline" :key="step.step" class="timeline-item">
              <span class="timeline-dot" :class="phaseClass(step.phase)"></span>
              <div class="timeline-body">
                <div class="timeline-head">
                  <span class="timeline-step num">Langkah {{ step.step }}</span>
                  <span class="timeline-phase" :class="phaseClass(step.phase)">
                    {{ phaseLabel(step.phase) }}
                  </span>
                </div>
                <p class="timeline-message">{{ step.message }}</p>
              </div>
            </li>
          </ol>
        </section>

        <section class="panel">
          <h2 class="panel-title">Perbandingan Stok</h2>

          <div class="table-scroll">
            <table class="stock-table">
              <thead>
                <tr>
                  <th>#</th>
                  <th>Barang</th>
                  <th class="text-right">Awal</th>
                  <th class="text-right">Akhir</th>
                  <th>Status</th>
                </tr>
              </thead>
              <tbody>
                <tr
                  v-for="item in result.items"
                  :key="item.product_id"
                  :class="{ 'row-target': item.position === 4 }"
                >
                  <td class="num">{{ item.position }}</td>
                  <td>{{ item.name }}</td>
                  <td class="text-right num">{{ item.initial_stock }}</td>
                  <td class="text-right num">{{ item.final_stock }}</td>
                  <td>
                    <span
                      class="status-badge"
                      :class="item.restored ? 'status-ok' : 'status-online'"
                    >
                      {{ item.restored ? 'Utuh (rollback)' : 'Terjual online' }}
                    </span>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <p class="table-note">
            Barang ke-4 memang berkurang karena pembelian online yang sah. Yang
            di-rollback adalah perubahan stok akibat checkout kasir pada barang
            1, 2, 3, dan 5.
          </p>
        </section>
      </div>
    </template>
  </div>
</template>

<style scoped>
.demo-container {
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
  gap: 16px;
  flex-wrap: wrap;
  margin-bottom: 20px;
}

.page-title {
  font-size: 1.6rem;
  font-weight: 700;
  color: var(--header-text);
  margin: 0;
  transition: color 300ms ease;
}

.page-subtitle {
  font-size: 0.9rem;
  color: color-mix(in srgb, var(--header-text) 78%, transparent);
  margin: 4px 0 0;
  transition: color 300ms ease;
}

.btn-run {
  padding: 11px 20px;
  background-color: var(--accent);
  color: var(--on-accent);
  border: none;
  border-radius: 999px;
  font-family: 'Playfair Display', Georgia, serif;
  font-size: 0.925rem;
  font-weight: 700;
  cursor: pointer;
  transition:
    background-color 300ms ease,
    color 300ms ease,
    filter 0.15s ease;
}

.btn-run:hover:not(:disabled) {
  filter: brightness(0.95);
}

.btn-run:disabled {
  background-color: #9a8f89;
  color: #f8f5f0;
  cursor: not-allowed;
}

.btn-loading {
  display: inline-flex;
  align-items: center;
  gap: 8px;
}

.icon-svg {
  width: 16px;
  height: 16px;
  flex-shrink: 0;
}

.spinner-small {
  width: 15px;
  height: 15px;
  border: 2px solid #f8f5f0;
  border-top-color: transparent;
  border-radius: 50%;
  animation: spin 0.6s linear infinite;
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

.scenario-card {
  background-color: #f8f5f0;
  border: 1px solid #dfd6cb;
  border-left: 4px solid #1e45fb;
  border-radius: 16px;
  padding: 18px 20px;
  margin-bottom: 20px;
}

.scenario-title {
  font-size: 1.05rem;
  font-weight: 700;
  color: #1e45fb;
  margin: 0 0 10px;
}

.scenario-steps {
  margin: 0;
  padding-left: 22px;
  color: #1b1416;
  font-size: 0.9rem;
  line-height: 1.7;
}

.scenario-note {
  margin: 12px 0 0;
  padding-top: 10px;
  border-top: 1px dashed #c9beb3;
  color: #9a8f89;
  font-size: 0.825rem;
}

.alert {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  padding: 14px 16px;
  border-radius: 12px;
  margin-bottom: 18px;
  border: 1px solid transparent;
  animation: slideDown 0.2s ease-out;
}

@keyframes slideDown {
  from {
    opacity: 0;
    transform: translateY(-6px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

.alert-success {
  background-color: #f8f5f0;
  border-color: #1e45fb;
  color: #1b1416;
}

.alert-error {
  background-color: #fdecee;
  border-color: #f2b8be;
  color: #b42318;
}

.alert-icon-svg {
  width: 20px;
  height: 20px;
  color: #1e45fb;
  flex-shrink: 0;
  margin-top: 2px;
}

.alert-error .alert-icon-svg {
  color: #b42318;
}

.alert-text {
  margin: 4px 0 0;
  font-size: 0.875rem;
  line-height: 1.5;
}

.alert-detail {
  margin: 8px 0 0;
  font-size: 0.825rem;
  color: #b42318;
}

.alert-detail code {
  background-color: #f1facb;
  padding: 2px 6px;
  border-radius: 4px;
  font-weight: 600;
}

.summary-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 12px;
  margin-bottom: 20px;
}

.summary-card {
  background-color: #f8f5f0;
  border: 1px solid #dfd6cb;
  border-radius: 14px;
  padding: 14px 16px;
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.summary-label {
  font-size: 0.75rem;
  color: #9a8f89;
  text-transform: uppercase;
  letter-spacing: 0.03em;
  font-weight: 600;
}

.summary-value {
  font-size: 1.05rem;
  font-weight: 700;
  color: #1b1416;
  line-height: 1.3;
}

.summary-sub {
  font-size: 0.75rem;
  color: #9a8f89;
}

.content-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 16px;
  align-items: start;
}

.panel {
  background-color: #f8f5f0;
  border: 1px solid #dfd6cb;
  border-radius: 16px;
  padding: 18px;
}

.panel-title {
  font-size: 1.05rem;
  font-weight: 700;
  color: #1e45fb;
  margin: 0 0 14px;
}

.timeline {
  list-style: none;
  margin: 0;
  padding: 0;
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.timeline-item {
  display: flex;
  gap: 12px;
  position: relative;
}

.timeline-item:not(:last-child)::before {
  content: '';
  position: absolute;
  left: 6px;
  top: 16px;
  bottom: -14px;
  width: 2px;
  background-color: #dfd6cb;
}

.timeline-dot {
  width: 14px;
  height: 14px;
  border-radius: 50%;
  margin-top: 3px;
  flex-shrink: 0;
  border: 2px solid #f8f5f0;
  box-shadow: 0 0 0 2px #dfd6cb;
  background-color: #9a8f89;
  position: relative;
  z-index: 1;
}

.phase-neutral {
  background-color: #9a8f89;
}

.phase-online {
  background-color: #1b1416;
  box-shadow: 0 0 0 2px #d0c6ba;
}

.phase-failed {
  background-color: #b42318;
  box-shadow: 0 0 0 2px #f2b8be;
}

.phase-success {
  background-color: #1e45fb;
  box-shadow: 0 0 0 2px #f1facb;
}

.timeline-body {
  min-width: 0;
}

.timeline-head {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
  margin-bottom: 2px;
}

.timeline-step {
  font-size: 0.75rem;
  font-weight: 700;
  color: #1b1416;
}

.timeline-phase {
  font-size: 0.7rem;
  font-weight: 700;
  padding: 2px 8px;
  border-radius: 9999px;
  background-color: #f1facb;
  color: #1b1416;
}

.timeline-phase.phase-online {
  background-color: #1b1416;
  color: #f8f5f0;
}

.timeline-phase.phase-failed {
  background-color: #fdecee;
  color: #b42318;
}

.timeline-phase.phase-success {
  background-color: #1e45fb;
  color: #f8f5f0;
}

.timeline-message {
  margin: 0;
  font-size: 0.85rem;
  color: #1b1416;
  line-height: 1.5;
}

.table-scroll {
  overflow-x: auto;
}

.stock-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 0.85rem;
}

.stock-table th {
  text-align: left;
  padding: 8px 10px;
  background-color: #f1facb;
  color: #1b1416;
  font-weight: 700;
  border-bottom: 1px solid #dfd6cb;
  white-space: nowrap;
}

.stock-table td {
  padding: 9px 10px;
  border-bottom: 1px solid #e8e0d6;
  color: #1b1416;
  vertical-align: middle;
}

.stock-table tbody tr:last-child td {
  border-bottom: none;
}

.stock-table tr.row-target {
  background-color: #fdecee;
}

.text-right {
  text-align: right;
}

.status-badge {
  display: inline-block;
  padding: 3px 9px;
  border-radius: 9999px;
  font-size: 0.72rem;
  font-weight: 700;
  white-space: nowrap;
}

.status-ok {
  background-color: #f1facb;
  color: #1e45fb;
}

.status-online {
  background-color: #1b1416;
  color: #f8f5f0;
}

.table-note {
  margin: 12px 0 0;
  padding-top: 10px;
  border-top: 1px dashed #c9beb3;
  font-size: 0.78rem;
  color: #9a8f89;
  line-height: 1.5;
}

.state-card {
  padding: 44px 24px;
  text-align: center;
  border-radius: 16px;
  background-color: #f8f5f0;
  border: 1px dashed #c9beb3;
  color: #9a8f89;
}

.empty-title {
  font-weight: 700;
  color: #1b1416;
  margin: 0 0 4px;
}

.empty-desc {
  font-size: 0.85rem;
  color: #9a8f89;
  margin: 0;
}

@media (max-width: 900px) {
  .summary-grid {
    grid-template-columns: repeat(2, 1fr);
  }

  .content-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 520px) {
  .summary-grid {
    grid-template-columns: 1fr;
  }

  .btn-run {
    width: 100%;
  }
}

@media (prefers-reduced-motion: reduce) {
  .btn-run {
    transition: none;
  }

  .spinner-small,
  .spinner,
  .alert {
    animation: none;
  }
}
</style>
