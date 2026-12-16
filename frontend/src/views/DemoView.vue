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
  padding: 30px 20px 60px;
  box-sizing: border-box;
  background-color: transparent;
  color: var(--ink);
  font-family: var(--font-display);
}

.num {
  font-variant-numeric: lining-nums tabular-nums;
}

/* Header Halaman */
.header-row {
  display: flex;
  justify-content: space-between;
  align-items: flex-end;
  flex-wrap: wrap;
  gap: 16px;
  margin-bottom: 16px;
}

.header-row > div {
  min-width: 0;
}

.page-title {
  margin: 0;
  color: var(--header-text);
  font-family: var(--font-display);
  font-size: clamp(1.5rem, 2.6vw, 2rem);
  font-weight: 700;
  line-height: 1.12;
  transition: color 300ms ease;
}

.page-subtitle {
  margin: 6px 0 0;
  color: color-mix(in srgb, var(--header-text) 78%, transparent);
  font-size: 0.9rem;
  line-height: 1.45;
  transition: color 300ms ease;
}

.btn-run {
  flex-shrink: 0;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 10px 18px;
  box-sizing: border-box;
  background-color: var(--accent);
  color: var(--on-accent);
  border: 2px solid var(--ink);
  border-radius: 999px;
  font-family: var(--font-display);
  font-size: 0.88rem;
  font-weight: 700;
  line-height: 1.2;
  white-space: nowrap;
  cursor: pointer;
  box-shadow: 0 4px 0 var(--ink);
  transition: transform 0.15s ease, box-shadow 0.15s ease, opacity 0.15s ease;
}

.btn-run:hover:not(:disabled) {
  transform: translateY(-1px);
  box-shadow: 0 5px 0 var(--ink);
}

.btn-run:active:not(:disabled) {
  transform: translateY(3px);
  box-shadow: 0 1px 0 var(--ink);
}

.btn-run:disabled {
  opacity: 0.55;
  cursor: not-allowed;
  box-shadow: 0 4px 0 color-mix(in srgb, var(--ink) 45%, transparent);
}

.btn-run:focus-visible,
.btn-retry:focus-visible {
  outline: 2px solid var(--accent);
  outline-offset: 2px;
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
  width: 16px;
  height: 16px;
  border: 2px solid var(--on-accent);
  border-top-color: transparent;
  border-radius: 50%;
  animation: spin 0.6s linear infinite;
}

/* Panel Skenario */
.scenario-card {
  position: relative;
  margin-top: 46px;
  padding: 32px 22px 20px;
  background-color: var(--card);
  border: 2px solid var(--ink);
  border-radius: 22px;
  box-shadow: 0 10px 26px color-mix(in srgb, var(--ink) 14%, transparent);
}

.scenario-title,
.panel-title {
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
  font-size: 1.12rem;
  font-weight: 700;
  line-height: 1.08;
  transform: rotate(-6deg);
  transform-origin: left center;
  box-shadow: 0 4px 0 color-mix(in srgb, var(--ink) 18%, transparent);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.scenario-steps {
  margin: 0 0 14px;
  padding: 0;
  list-style: none;
  counter-reset: scenario-step;
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.scenario-steps li {
  position: relative;
  padding-left: 36px;
  color: var(--ink);
  font-size: 0.88rem;
  line-height: 1.45;
  counter-increment: scenario-step;
}

.scenario-steps li::before {
  content: counter(scenario-step);
  position: absolute;
  left: 0;
  top: 0;
  width: 24px;
  height: 24px;
  display: grid;
  place-items: center;
  background-color: var(--accent);
  color: var(--on-accent);
  border: 2px solid var(--ink);
  border-radius: 50%;
  font-family: var(--font-display);
  font-size: 0.76rem;
  font-weight: 700;
  line-height: 1;
  box-sizing: border-box;
}

.scenario-note {
  margin: 0;
  padding: 10px 12px;
  background-color: var(--tint);
  border: 2px dashed var(--muted);
  border-radius: 12px;
  color: var(--ink);
  font-size: 0.8rem;
  line-height: 1.45;
}

/* Banner Alert */
.alert {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  margin-bottom: 18px;
  padding: 14px 16px;
  border-radius: 16px;
  font-size: 0.86rem;
  line-height: 1.45;
  animation: slideDown 0.2s ease-out;
}

.alert-error {
  background-color: var(--card);
  border: 2px solid var(--danger);
  color: var(--danger);
}

.alert-success {
  background-color: var(--tint);
  border: 2px solid var(--ink);
  color: var(--ink);
}

.alert-icon-svg {
  width: 20px;
  height: 20px;
  flex-shrink: 0;
  margin-top: 1px;
  color: currentColor;
}

.alert strong {
  display: block;
  font-family: var(--font-display);
  font-size: 0.92rem;
  font-weight: 700;
}

.alert-text {
  margin: 2px 0 0;
  font-weight: 600;
}

.alert-detail {
  margin: 6px 0 0;
  color: var(--ink);
}

.alert code {
  display: inline-block;
  padding: 1px 6px;
  background-color: var(--card);
  border: 2px solid var(--ink);
  border-radius: 6px;
  color: var(--ink);
  font-family: var(--font-display);
  font-size: 0.78rem;
  font-weight: 700;
  overflow-wrap: anywhere;
}

/* State Loading & Awal */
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

/* Ringkasan Hasil Demo */
.summary-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 16px;
  margin-bottom: 22px;
}

.summary-card {
  display: flex;
  flex-direction: column;
  gap: 4px;
  min-width: 0;
  padding: 16px;
  background-color: var(--card);
  border: 2px solid var(--ink);
  border-radius: 18px;
  box-shadow: 0 4px 0 color-mix(in srgb, var(--ink) 14%, transparent);
}

.summary-label {
  color: var(--muted);
  font-size: 0.74rem;
  font-weight: 700;
  letter-spacing: 0.03em;
  text-transform: uppercase;
}

.summary-value {
  color: var(--ink);
  font-family: var(--font-display);
  font-size: 1.14rem;
  font-weight: 700;
  line-height: 1.2;
  overflow-wrap: anywhere;
}

.summary-sub {
  margin-top: 2px;
  color: var(--muted);
  font-size: 0.76rem;
  line-height: 1.35;
}

/* Grid Konten: Timeline & Tabel Stok */
.content-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 28px;
  align-items: start;
  margin-top: 48px;
}

.panel {
  position: relative;
  min-width: 0;
  padding: 32px 20px 20px;
  background-color: var(--card);
  border: 2px solid var(--ink);
  border-radius: 22px;
  box-shadow: 0 10px 26px color-mix(in srgb, var(--ink) 14%, transparent);
}

/* Timeline Proses */
.timeline {
  margin: 0;
  padding: 0;
  list-style: none;
}

.timeline-item {
  position: relative;
  display: flex;
  align-items: flex-start;
  gap: 12px;
  padding-bottom: 16px;
}

.timeline-item:last-child {
  padding-bottom: 0;
}

.timeline-item::before {
  content: '';
  position: absolute;
  left: 6px;
  top: 18px;
  bottom: 0;
  border-left: 2px dashed color-mix(in srgb, var(--ink) 24%, transparent);
}

.timeline-item:last-child::before {
  display: none;
}

.timeline-dot {
  position: relative;
  z-index: 1;
  flex-shrink: 0;
  width: 14px;
  height: 14px;
  margin-top: 4px;
  background-color: var(--muted);
  border: 2px solid var(--ink);
  border-radius: 50%;
  box-sizing: border-box;
}

.timeline-dot.phase-online {
  background-color: var(--ink);
}

.timeline-dot.phase-failed {
  background-color: var(--danger);
}

.timeline-dot.phase-success {
  background-color: var(--accent);
}

.timeline-body {
  flex: 1;
  min-width: 0;
}

.timeline-head {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 8px;
  margin-bottom: 4px;
}

.timeline-step {
  color: var(--muted);
  font-size: 0.72rem;
  font-weight: 700;
  letter-spacing: 0.04em;
  text-transform: uppercase;
}

.timeline-phase {
  display: inline-flex;
  align-items: center;
  padding: 2px 9px;
  background-color: transparent;
  color: var(--ink);
  border: 2px solid var(--ink);
  border-radius: 999px;
  font-family: var(--font-display);
  font-size: 0.72rem;
  font-weight: 700;
  line-height: 1.2;
  white-space: nowrap;
}

.timeline-phase.phase-online {
  background-color: var(--tint);
  color: var(--ink);
}

.timeline-phase.phase-failed {
  background-color: var(--danger);
  color: var(--card);
}

.timeline-phase.phase-success {
  background-color: var(--accent);
  color: var(--on-accent);
}

.timeline-message {
  margin: 0;
  color: var(--ink);
  font-size: 0.86rem;
  line-height: 1.45;
  overflow-wrap: anywhere;
}

/* Tabel Perbandingan Stok */
.table-scroll {
  overflow-x: auto;
  background-color: var(--card);
  border: 2px solid var(--ink);
  border-radius: 14px;
  -webkit-overflow-scrolling: touch;
}

.stock-table {
  width: 100%;
  min-width: 500px;
  border-collapse: collapse;
  font-family: var(--font-display);
  font-size: 0.84rem;
  font-variant-numeric: lining-nums tabular-nums;
}

.stock-table th {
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

.stock-table td {
  padding: 10px 12px;
  color: var(--ink);
  border-bottom: 1px solid color-mix(in srgb, var(--ink) 16%, transparent);
  vertical-align: middle;
}

.stock-table tbody tr:last-child td {
  border-bottom: 0;
}

.stock-table .text-right {
  text-align: right;
}

.stock-table tr.row-target {
  background-color: color-mix(in srgb, var(--accent) 26%, var(--card));
}

.status-badge {
  display: inline-flex;
  align-items: center;
  padding: 3px 10px;
  border: 2px solid var(--ink);
  border-radius: 999px;
  font-family: var(--font-display);
  font-size: 0.72rem;
  font-weight: 700;
  line-height: 1.2;
  white-space: nowrap;
}

.status-ok {
  background-color: var(--accent);
  color: var(--on-accent);
}

.status-online {
  background-color: var(--tint);
  color: var(--ink);
}

.table-note {
  margin: 12px 0 0;
  padding-left: 10px;
  border-left: 3px solid var(--accent);
  color: var(--muted);
  font-size: 0.78rem;
  line-height: 1.5;
}

@keyframes spin {
  to {
    transform: rotate(360deg);
  }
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

/* Responsif Tablet & HP */
@media (max-width: 1020px) {
  .summary-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .content-grid {
    grid-template-columns: 1fr;
    gap: 50px;
  }
}

@media (max-width: 760px) {
  .demo-container {
    padding: 24px 16px 44px;
  }

  .page-title {
    font-size: 1.45rem;
  }

  .btn-run {
    padding: 9px 15px;
    font-size: 0.82rem;
  }

  .scenario-card {
    margin-top: 42px;
    padding: 30px 16px 16px;
  }

  .scenario-title,
  .panel-title {
    left: -6px;
    padding: 3px 16px 5px;
    font-size: 1.04rem;
  }

  .state-card {
    padding: 44px 18px;
  }

  .summary-card {
    padding: 14px;
  }

  .content-grid {
    margin-top: 44px;
  }

  .panel {
    padding: 30px 14px 16px;
  }

  .stock-table {
    min-width: 470px;
  }
}

@media (max-width: 560px) {
  .summary-grid {
    grid-template-columns: 1fr;
  }
}

@media (prefers-reduced-motion: reduce) {
  .page-title,
  .page-subtitle,
  .btn-run {
    transition: none;
  }

  .btn-run:hover {
    transform: none;
  }

  .spinner,
  .spinner-small,
  .alert {
    animation: none;
  }
}
</style>
