import { computed, h, ref, watch } from 'vue'

const IMAGE_EXTENSIONS = ['webp', 'png', 'jpg']
const IMAGE_BASE_PATH = '/images/products'

/**
 * Mengubah nama barang menjadi slug nama file gambar.
 * Contoh: "Pulpen Gel 0.5mm" -> "pulpen-gel-0-5mm".
 */
export function slugifyProductName(name) {
  return String(name ?? '')
    .toLowerCase()
    .replace(/[^a-z0-9]+/g, '-')
    .replace(/^-+|-+$/g, '')
}

/**
 * Daftar URL gambar yang dicoba berurutan: .webp, .png, lalu .jpg.
 */
export function productImageCandidates(name) {
  const slug = slugifyProductName(name)

  if (!slug) return []

  return IMAGE_EXTENSIONS.map((extension) => `${IMAGE_BASE_PATH}/${slug}.${extension}`)
}

/**
 * Daftar URL gambar: gambar unggahan lebih dulu, lalu file statis berdasarkan nama.
 */
export function productImageUrls(name, imageUrl = '') {
  const uploaded = String(imageUrl ?? '').trim()
  const staticUrls = productImageCandidates(name)

  return uploaded ? [uploaded, ...staticUrls] : staticUrls
}

/**
 * Huruf awal nama barang untuk placeholder.
 */
export function productInitial(name) {
  const trimmed = String(name ?? '').trim()

  return trimmed ? trimmed.charAt(0).toUpperCase() : '?'
}

/**
 * Komponen gambar barang dengan fallback ekstensi dan placeholder lingkaran.
 * Pemakaian: <ProductImage :name="product.name" />
 */
const ProductImage = {
  name: 'ProductImage',
  props: {
    name: {
      type: String,
      default: '',
    },
    alt: {
      type: String,
      default: '',
    },
    imageUrl: {
      type: String,
      default: '',
    },
  },
  setup(props) {
    const candidates = computed(() => productImageUrls(props.name, props.imageUrl))
    const candidateIndex = ref(0)
    const failed = ref(false)

    watch(
      () => [props.name, props.imageUrl],
      () => {
        candidateIndex.value = 0
        failed.value = false
      },
    )

    function handleError() {
      if (candidateIndex.value < candidates.value.length - 1) {
        candidateIndex.value += 1
        return
      }

      failed.value = true
    }

    return () => {
      if (failed.value || candidates.value.length === 0) {
        return h('div', { class: 'product-image' }, [
          h(
            'span',
            {
              class: 'product-image-placeholder',
              role: 'img',
              'aria-label': `Gambar ${props.name || 'barang'} tidak tersedia`,
            },
            productInitial(props.name),
          ),
        ])
      }

      return h('div', { class: 'product-image' }, [
        h('img', {
          class: 'product-image-file',
          src: candidates.value[candidateIndex.value],
          alt: props.alt || props.name,
          loading: 'lazy',
          onError: handleError,
        }),
      ])
    }
  },
}

export default ProductImage
