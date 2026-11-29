import { apiClient, setToken, clearToken } from './client';

export async function login(email, password) {
  const data = await apiClient('/login', {
    method: 'POST',
    body: JSON.stringify({ email, password }),
  });

  // Nama field token menyesuaikan respons backend.
  const token = data?.token ?? data?.access_token ?? data?.data?.token;
  if (!token) {
    throw new Error('Login berhasil tetapi token tidak ditemukan');
  }

  setToken(token);
  return data;
}

export async function logout() {
  try {
    await apiClient('/logout', { method: 'POST' });
  } catch {
    // tetap lanjut keluar walaupun server menolak
  } finally {
    clearToken();
  }
}