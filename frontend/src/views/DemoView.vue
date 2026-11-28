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

      <button class="btn-run" :disabled="loading" @click="runDemo">
        <span v-if="loading" class="btn-loading">
          <span class="spinner-small"></span> Menjalankan...
        </span>
        <span v-else>{{ result ? '🔁 Jalankan Ulang Demo' : '▶ Jalankan Demo' }}</span>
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
      <span class="alert-icon">⚠️</span>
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
      <div class="empty-icon">🧪</div>
      <p class="empty-title">Demo belum dijalankan</p>
      <p class="empty-desc">
        Klik tombol "Jalankan Demo" untuk memicu skenario konflik stok.
      </p>
    </div>

    <!-- Hasil demo -->
    <template v-else-if="result">
      <div class="alert" :class="result.rollback.success ? 'alert-success' : 'alert-error'">
        <span class="alert-icon">{{ result.rollback.success ? '✅' : '❌' }}</span>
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
          <span class="summary-sub">
            Posisi ke-{{ result.failure ? result.failure.position : '-' }}
          </span>
        </div>

        <div class="summary-card">
          <span class="summary-label">Pembelian online</span>
          <span class="summary-value">
            {{ result.online_purchase ? result.online_purchase.quantity : 0 }} pcs
          </span>
          <span class="summary-sub">
            {{ result.online_purchase ? result.online_purchase.name : '-' }}:
            {{ result.online_purchase ? result.online_purchase.stock_before : '-' }}
            →
            {{ result.online_purchase ? result.online_purchase.stock_after : '-' }}
          </span>
        </div>

        <div class="summary-card">
          <span class="summary-label">Transaksi kasir tersimpan</span>
          <span class="summary-value">{{ result.rollback.transactions_created }}</span>
          <span class="summary-sub">Harus 0 karena rollback</span>
        </div>

        <div class="summary-card">
          <span class="summary-label">Durasi demo</span>
          <span class="summary-value">{{ formatMs(result.duration_ms) }}</span>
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
                  <span class="timeline-step">Langkah {{ step.step }}</span>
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
                  <td>{{ item.position }}</td>
                  <td>{{ item.name }}</td>
                  <td class="text-right">{{ item.initial_stock }}</td>
                  <td class="text-right">{{ item.final_stock }}</td>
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
  max-width: 1100px;
  margin: 0 auto;
  padding: 24px 16px 48px;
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
  font-size: 1.5rem;
  font-weight: 700;
  color: #1f2937;
  margin: 0;
}

.page-subtitle {
  font-size: 0.875rem;
  color: #6b7280;
  margin: 4px 0 0;
}

.btn-run {
  padding: 11px 20px;
  background-color: #2563eb;
  color: #ffffff;
  border: none;
  border-radius: 9px;
  font-size: 0.925rem;
  font-weight: 700;
  cursor: pointer;
  transition: background-color 0.15s, box-shadow 0.15s;
  box-shadow: 0 2px 4px rgba(37, 99, 235, 0.25);
}

.btn-run:hover:not(:disabled) {
  background-color: #1d4ed8;
  box-shadow: 0 4px 8px rgba(37, 99, 235, 0.3);
}

.btn-run:disabled {
  background-color: #9ca3af;
  box-shadow: none;
  cursor: not-allowed;
}

.btn-loading {
  display: inline-flex;
  align-items: center;
  gap: 8px;
}

.spinner-small {
  width: 15px;
  height: 15px;
  border: 2px solid #ffffff;
  border-top-color: transparent;
  border-radius: 50%;
  animation: spin 0.6s linear infinite;
}

.spinner {
  width: 32px;
  height: 32px;
  margin: 0 auto 12px;
  border: 3px solid #e5e7eb;
  border-top-color: #3b82f6;
  border-radius: 50%;
  animation: spin 0.8s linear infinite;
}

@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}

.scenario-card {
  background-color: #ffffff;
  border: 1px solid #e5e7eb;
  border-left: 4px solid #2563eb;
  border-radius: 12px;
  padding: 18px 20px;
  margin-bottom: 20px;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
}

.scenario-title {
  font-size: 1rem;
  font-weight: 700;
  color: #1f2937;
  margin: 0 0 10px;
}

.scenario-steps {
  margin: 0;
  padding-left: 22px;
  color: #4b5563;
  font-size: 0.875rem;
  line-height: 1.7;
}

.scenario-note {
  margin: 12px 0 0;
  padding-top: 10px;
  border-top: 1px dashed #e5e7eb;
  color: #6b7280;
  font-size: 0.8rem;
}

.alert {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  padding: 14px 16px;
  border-radius: 10px;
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
  background-color: #ecfdf5;
  border-color: #a7f3d0;
  color: #065f46;
}

.alert-error {
  background-color: #fef2f2;
  border-color: #fecaca;
  color: #991b1b;
}

.alert-icon {
  font-size: 1.3rem;
  line-height: 1.2;
}

.alert-text {
  margin: 4px 0 0;
  font-size: 0.875rem;
  line-height: 1.5;
}

.alert-detail {
  margin: 8px 0 0;
  font-size: 0.825rem;
  color: #7f1d1d;
}

.alert-detail code {
  background-color: rgba(127, 29, 29, 0.08);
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
  background-color: #ffffff;
  border: 1px solid #e5e7eb;
  border-radius: 10px;
  padding: 14px 16px;
  display: flex;
  flex-direction: column;
  gap: 4px;
  box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03);
}

.summary-label {
  font-size: 0.75rem;
  color: #6b7280;
  text-transform: uppercase;
  letter-spacing: 0.03em;
  font-weight: 600;
}

.summary-value {
  font-size: 1.05rem;
  font-weight: 700;
  color: #111827;
  line-height: 1.3;
}

.summary-sub {
  font-size: 0.75rem;
  color: #9ca3af;
}

.content-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 16px;
  align-items: start;
}

.panel {
  background-color: #ffffff;
  border: 1px solid #e5e7eb;
  border-radius: 12px;
  padding: 18px;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
}

.panel-title {
  font-size: 1rem;
  font-weight: 700;
  color: #1f2937;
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
  background-color: #e5e7eb;
}

.timeline-dot {
  width: 14px;
  height: 14px;
  border-radius: 50%;
  margin-top: 3px;
  flex-shrink: 0;
  border: 2px solid #ffffff;
  box-shadow: 0 0 0 2px #e5e7eb;
  background-color: #9ca3af;
  position: relative;
  z-index: 1;
}

.phase-neutral {
  background-color: #9ca3af;
}

.phase-online {
  background-color: #2563eb;
  box-shadow: 0 0 0 2px #bfdbfe;
}

.phase-failed {
  background-color: #dc2626;
  box-shadow: 0 0 0 2px #fecaca;
}

.phase-success {
  background-color: #059669;
  box-shadow: 0 0 0 2px #a7f3d0;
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
  color: #374151;
}

.timeline-phase {
  font-size: 0.7rem;
  font-weight: 700;
  padding: 2px 7px;
  border-radius: 9999px;
  background-color: #f3f4f6;
  color: #4b5563;
}

.timeline-phase.phase-online {
  background-color: #eff6ff;
  color: #1d4ed8;
}

.timeline-phase.phase-failed {
  background-color: #fef2f2;
  color: #b91c1c;
}

.timeline-phase.phase-success {
  background-color: #ecfdf5;
  color: #047857;
}

.timeline-message {
  margin: 0;
  font-size: 0.825rem;
  color: #4b5563;
  line-height: 1.5;
}

.table-scroll {
  overflow-x: auto;
}

.stock-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 0.825rem;
}

.stock-table th {
  text-align: left;
  padding: 8px 10px;
  background-color: #f9fafb;
  color: #6b7280;
  font-weight: 600;
  border-bottom: 1px solid #e5e7eb;
  white-space: nowrap;
}

.stock-table td {
  padding: 9px 10px;
  border-bottom: 1px solid #f3f4f6;
  color: #374151;
  vertical-align: middle;
}

.stock-table tbody tr:last-child td {
  border-bottom: none;
}

.stock-table tr.row-target {
  background-color: #fffbeb;
}

.text-right {
  text-align: right;
}

.status-badge {
  display: inline-block;
  padding: 3px 8px;
  border-radius: 9999px;
  font-size: 0.7rem;
  font-weight: 700;
  white-space: nowrap;
}

.status-ok {
  background-color: #d1fae5;
  color: #065f46;
}

.status-online {
  background-color: #dbeafe;
  color: #1e40af;
}

.table-note {
  margin: 12px 0 0;
  padding-top: 10px;
  border-top: 1px dashed #e5e7eb;
  font-size: 0.775rem;
  color: #6b7280;
  line-height: 1.5;
}

.state-card {
  padding: 44px 24px;
  text-align: center;
  border-radius: 12px;
  background-color: #f9fafb;
  border: 1px dashed #d1d5db;
  color: #6b7280;
}

.empty-icon {
  font-size: 2.25rem;
  margin-bottom: 8px;
}

.empty-title {
  font-weight: 700;
  color: #374151;
  margin: 0 0 4px;
}

.empty-desc {
  font-size: 0.85rem;
  color: #9ca3af;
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
</style>
