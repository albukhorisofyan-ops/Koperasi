<script setup>
import { ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { login } from '@/api/auth'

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
  min-height: 100vh;
  display: flex;
  align-items: center;
  justify-content: center;
  background-color: #f1facb;
  color: #1b1416;
  font-family: 'Playfair Display', Georgia, serif;
  padding: 16px;
}

.login-card {
  width: 100%;
  max-width: 380px;
  background-color: #f8f5f0;
  border: 1px solid #dfd6cb;
  border-radius: 16px;
  padding: 32px 28px;
  display: flex;
  flex-direction: column;
  gap: 8px;
  box-shadow: 0 8px 24px rgba(27, 20, 22, 0.08);
}

.brand-title {
  margin: 0;
  font-family: 'Caprasimo', 'Playfair Display', Georgia, serif;
  font-size: 2rem;
  font-weight: 400;
  letter-spacing: 0.02em;
  color: #1e45fb;
  line-height: 1.05;
}

.subtitle {
  margin: 0 0 12px;
  color: #9a8f89;
  font-size: 0.95rem;
}

label {
  font-size: 0.875rem;
  font-weight: 600;
  color: #1b1416;
  margin-top: 8px;
}

input {
  padding: 10px 12px;
  background-color: #ffffff;
  color: #1b1416;
  border: 1px solid #d0c6ba;
  border-radius: 10px;
  font-family: 'Playfair Display', Georgia, serif;
  font-size: 0.95rem;
  outline: none;
  transition: border-color 0.2s ease, box-shadow 0.2s ease;
}

input:focus {
  border-color: #1e45fb;
  box-shadow: 0 0 0 3px rgba(30, 69, 251, 0.14);
}

.error {
  margin: 8px 0 0;
  padding: 10px 12px;
  background-color: #fdecee;
  border: 1px solid #f2b8be;
  color: #b42318;
  border-radius: 10px;
  font-size: 0.875rem;
  font-weight: 600;
}

button {
  margin-top: 16px;
  padding: 12px;
  border: none;
  border-radius: 10px;
  background-color: #1e45fb;
  color: #cdf22b;
  font-family: 'Playfair Display', Georgia, serif;
  font-size: 1rem;
  font-weight: 700;
  cursor: pointer;
  transition: background-color 0.2s ease;
}

button:hover:not(:disabled) {
  background-color: #1736c9;
}

button:disabled {
  background-color: #9a8f89;
  color: #f8f5f0;
  opacity: 0.75;
  cursor: not-allowed;
}

@media (prefers-reduced-motion: reduce) {
  input,
  button {
    transition: none;
  }
}
</style>
