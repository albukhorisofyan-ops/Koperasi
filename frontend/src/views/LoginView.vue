<script setup>
import { ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { login } from '@/api/auth'
import AdminBackdrop from '@/components/AdminBackdrop.vue'

const route = useRoute()
const router = useRouter()

const email = ref('')
const password = ref('')
const loading = ref(false)
const errorMessage = ref('')

async function submit() {
  if (loading.value) return
  errorMessage.value = ''
  loading.value = true

  try {
    await login(email.value, password.value)
    const target = typeof route.query.redirect === 'string' ? route.query.redirect : '/'
    router.push(target)
  } catch (error) {
    errorMessage.value = error.message || 'Login gagal'
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div class="login-page">
    <AdminBackdrop />
    <form class="login-card" @submit.prevent="submit">
      <h1 class="brand-title">KOPERASI</h1>
      <p class="subtitle">Masuk sebagai Admin/Kasir</p>

      <label for="email">Email</label>
      <input id="email" v-model="email" type="email" autocomplete="username" required />

      <label for="password">Password</label>
      <input id="password" v-model="password" type="password" autocomplete="current-password" required />

      <p v-if="errorMessage" class="error">{{ errorMessage }}</p>

      <button type="submit" :disabled="loading">
        {{ loading ? 'Memproses...' : 'Masuk' }}
      </button>
    </form>
  </div>
</template>

<style scoped>
.login-page {
  position: relative;
  isolation: isolate;
  overflow: hidden;
  min-height: 100vh;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 32px 16px;
  box-sizing: border-box;
  background-color: var(--page-bg);
  color: var(--ink);
  font-family: var(--font-display);
  transition: background-color 300ms ease;
}

.login-card {
  position: relative;
  z-index: 1;
  width: 100%;
  max-width: 400px;
  margin-top: 14px;
  display: flex;
  flex-direction: column;
  padding: 38px 26px 26px;
  box-sizing: border-box;
  background-color: var(--card);
  border: 2px solid var(--ink);
  border-radius: 22px;
  box-shadow: 0 16px 34px color-mix(in srgb, var(--ink) 24%, transparent);
}

.brand-title {
  position: absolute;
  top: -22px;
  left: -10px;
  z-index: 2;
  margin: 0;
  padding: 4px 22px 6px;
  background-color: var(--accent);
  color: var(--on-accent);
  border: 2px solid var(--ink);
  border-radius: 10px;
  font-family: var(--font-display);
  font-size: 1.5rem;
  font-weight: 700;
  line-height: 1.05;
  letter-spacing: 0.02em;
  transform: rotate(-6deg);
  transform-origin: left center;
  box-shadow: 0 4px 0 color-mix(in srgb, var(--ink) 18%, transparent);
}

.subtitle {
  margin: 0 0 12px;
  color: var(--muted);
  font-size: 0.9rem;
  font-weight: 600;
  line-height: 1.4;
}

label {
  margin-top: 8px;
  margin-bottom: 6px;
  color: var(--ink);
  font-family: var(--font-display);
  font-size: 0.82rem;
  font-weight: 700;
}

input {
  width: 100%;
  padding: 11px 16px;
  box-sizing: border-box;
  background-color: var(--tint);
  color: var(--ink);
  border: 2px solid var(--ink);
  border-radius: 999px;
  font-family: var(--font-display);
  font-size: 0.92rem;
  outline: none;
  transition: border-color 0.2s ease, box-shadow 0.2s ease;
}

input:focus {
  border-color: var(--accent);
  box-shadow: 0 0 0 3px color-mix(in srgb, var(--accent) 35%, transparent);
}

.error {
  margin: 10px 0 0;
  padding: 10px 12px;
  background-color: var(--card);
  border: 2px solid var(--danger);
  color: var(--danger);
  border-radius: 12px;
  font-size: 0.84rem;
  font-weight: 700;
  line-height: 1.35;
}

button {
  margin-top: 16px;
  padding: 12px 16px;
  box-sizing: border-box;
  background-color: var(--accent);
  color: var(--on-accent);
  border: 2px solid var(--ink);
  border-radius: 999px;
  font-family: var(--font-display);
  font-size: 0.98rem;
  font-weight: 700;
  cursor: pointer;
  box-shadow: 0 4px 0 var(--ink);
  transition: transform 0.15s ease, box-shadow 0.15s ease, opacity 0.15s ease;
}

button:hover:not(:disabled) {
  transform: translateY(-1px);
  box-shadow: 0 5px 0 var(--ink);
}

button:active:not(:disabled) {
  transform: translateY(3px);
  box-shadow: 0 1px 0 var(--ink);
}

button:disabled {
  opacity: 0.55;
  cursor: not-allowed;
  box-shadow: 0 4px 0 color-mix(in srgb, var(--ink) 45%, transparent);
}

button:focus-visible,
input:focus-visible {
  outline: 2px solid var(--accent);
  outline-offset: 2px;
}

@media (max-width: 420px) {
  .login-page {
    padding: 28px 14px 20px;
  }

  .login-card {
    padding: 34px 18px 20px;
  }

  .brand-title {
    left: -6px;
    padding: 4px 18px 5px;
    font-size: 1.3rem;
  }
}

@media (prefers-reduced-motion: reduce) {
  .login-page,
  input,
  button {
    transition: none;
  }

  button:hover,
  button:active {
    transform: none;
  }
}
</style>
