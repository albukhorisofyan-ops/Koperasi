export const CATEGORIES = [
  { label: 'Semua Produk', slug: 'semua-produk' },
  { label: 'Alat Belajar', slug: 'alat-belajar' },
  { label: 'Minuman', slug: 'minuman' },
  { label: 'Makanan', slug: 'makanan' },
  { label: 'DIY', slug: 'diy' },
]

/**
 * Pemetaan nama barang ke kategori. Dipakai hanya jika API tidak menyertakan
 * field category pada produk.
 */
export const PRODUCT_CATEGORIES = {
  'Roti Cokelat': 'Makanan',
  'Keripik Singkong': 'Makanan',
  'Mi Cup': 'Makanan',
  'Air Mineral 600ml': 'Minuman',
  'Kopi Kemasan 200ml': 'Minuman',
  'Teh Botol': 'Minuman',
  'Pulpen Gel 0.5mm': 'Alat Belajar',
  'Buku Tulis 38 Lembar': 'Alat Belajar',
  'Map Kancing Folio': 'Alat Belajar',
  'Stabilo': 'Alat Belajar',
  'Flashdisk 32GB': 'Alat Belajar',
  'Lem Tembak Kecil': 'DIY',
  'Karton Manila': 'DIY',
  'Cat Air 12 Warna': 'DIY',
  'Es Teh Botol': 'Minuman',
  'Donat Kampus': 'Makanan',
}

function matchCategory(value) {
  if (typeof value !== 'string') return ''

  const normalized = value.trim().toLowerCase()
  const category = CATEGORIES.find(
    (item) => item.label.toLowerCase() === normalized || item.slug === normalized,
  )

  return category ? category.label : ''
}

/**
 * Kategori produk: gunakan field category dari API bila ada, lalu fallback ke
 * pemetaan nama barang. Produk tanpa kategori hanya tampil di "Semua Produk".
 */
export function resolveProductCategory(product) {
  const apiCategory = product?.category

  if (typeof apiCategory === 'string' && apiCategory.trim()) {
    return matchCategory(apiCategory)
  }

  if (apiCategory && typeof apiCategory === 'object') {
    return matchCategory(apiCategory.name ?? apiCategory.label ?? apiCategory.slug ?? '')
  }

  return PRODUCT_CATEGORIES[product?.name] ?? ''
}
