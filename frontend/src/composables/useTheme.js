import { ref } from 'vue'

export const THEME_STORAGE_KEY = 'koperasi.catalog.theme'
export const DEFAULT_THEME = 'biru-lime'

export const THEMES = [
  {
    id: 'biru-lime',
    name: 'Biru Lime',
    swatches: ['#1E45FB', '#CDF22B', '#F1FACB'],
  },
  {
    id: 'marun-krem',
    name: 'Marun Krem',
    swatches: ['#6E1F2F', '#EDE6DD', '#EDE6DD'],
  },
  {
    id: 'aegean-scarlet',
    name: 'Aegean Scarlet',
    swatches: ['#1664B0', '#D21624', '#EFE8DE'],
  },
  {
    id: 'abu-slate',
    name: 'Abu Slate',
    swatches: ['#C4C4C4', '#7A86A8', '#EDEDED'],
  },
]

function normalizeTheme(id) {
  return THEMES.some((theme) => theme.id === id) ? id : DEFAULT_THEME
}

function readStoredTheme() {
  try {
    return normalizeTheme(window.localStorage.getItem(THEME_STORAGE_KEY))
  } catch {
    return DEFAULT_THEME
  }
}

export const activeTheme = ref(readStoredTheme())

export function setTheme(id) {
  const themeId = normalizeTheme(id)
  activeTheme.value = themeId

  try {
    window.localStorage.setItem(THEME_STORAGE_KEY, themeId)
  } catch {
    // localStorage bisa tidak tersedia; tema tetap berlaku di halaman ini.
  }

  return themeId
}

export function useTheme() {
  return {
    THEMES,
    activeTheme,
    setTheme,
  }
}
