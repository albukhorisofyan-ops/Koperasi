/**
 * Base API Client wrapper using Fetch API.
 */
const BASE_URL = import.meta.env.VITE_API_URL || '/api';
const TOKEN_KEY = 'koperasi_token';

export function getToken() {
  try {
    return localStorage.getItem(TOKEN_KEY);
  } catch {
    return null;
  }
}

export function setToken(token) {
  try {
    localStorage.setItem(TOKEN_KEY, token);
  } catch {
    // abaikan jika penyimpanan browser tidak tersedia
  }
}

export function clearToken() {
  try {
    localStorage.removeItem(TOKEN_KEY);
  } catch {
    // abaikan
  }
}

// Dipanggil saat server menjawab 401 (token tidak ada atau kedaluwarsa).
let unauthorizedHandler = null;
export function setUnauthorizedHandler(handler) {
  unauthorizedHandler = handler;
}

export async function apiClient(endpoint, options = {}) {
  const cleanEndpoint = endpoint.startsWith('/') ? endpoint : `/${endpoint}`;
  const url = `${BASE_URL}${cleanEndpoint}`;

  const defaultHeaders = {
    'Accept': 'application/json',
  };

  // Biarkan browser menentukan Content-Type multipart beserta boundary untuk FormData.
  if (!(options.body instanceof FormData)) {
    defaultHeaders['Content-Type'] = 'application/json';
  }

  const token = getToken();
  if (token) {
    defaultHeaders['Authorization'] = `Bearer ${token}`;
  }

  const response = await fetch(url, {
    ...options,
    headers: {
      ...defaultHeaders,
      ...options.headers,
    },
  });

  const data = await response.json().catch(() => null);

  if (!response.ok) {
    // Sesi habis: hapus token dan arahkan ke halaman login.
    // Endpoint login sendiri dikecualikan agar tidak berputar.
    if (response.status === 401 && cleanEndpoint !== '/login') {
      clearToken();
      if (unauthorizedHandler) unauthorizedHandler();
    }

    let errorMessage = data?.message || `Request gagal dengan status ${response.status}`;
    // Jika terdapat detail validasi (Laravel 422 errors)
    if (data?.errors && typeof data.errors === 'object') {
      const details = Object.values(data.errors).flat().join(', ');
      if (details) {
        errorMessage = details;
      }
    }
    const error = new Error(errorMessage);
    error.status = response.status;
    error.data = data;
    throw error;
  }

  return data;
}