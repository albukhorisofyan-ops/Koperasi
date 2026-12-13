<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue'

const props = defineProps({
  progress: {
    type: Number,
    default: 0,
  },
})

const viewportWidth = ref(typeof window !== 'undefined' ? window.innerWidth : 1280)

function handleResize() {
  viewportWidth.value = window.innerWidth
}

onMounted(() => {
  window.addEventListener('resize', handleResize)
})

onUnmounted(() => {
  window.removeEventListener('resize', handleResize)
})

const clampedProgress = computed(() => {
  const value = Number(props.progress)
  if (!Number.isFinite(value)) return 0
  return Math.min(1, Math.max(0, value))
})

const backdropStyle = computed(() => {
  // Di layar kecil gerak diperlambat seperti versi sebelumnya (0.5x).
  const motionScale = viewportWidth.value < 760 ? 0.5 : 1
  const p = clampedProgress.value * motionScale

  // Jarak tempuh maksimum tiap layer (vw) = (lebar layer - 100vw) * faktor.
  // Nilai sudah berupa panjang (vw), jadi transform tidak perlu perkalian calc().
  return {
    '--shift-back': `${-140 * 0.35 * p}vw`,
    '--shift-mid': `${-180 * 0.6 * p}vw`,
    '--shift-front': `${-220 * 0.9 * p}vw`,
  }
})
</script>

<template>
  <div class="catalog-backdrop" :style="backdropStyle" aria-hidden="true">
    <!-- Layer 1 (Belakang, lebar 240vw, faktor 0.35): gelombang & blob biru -->
    <div class="backdrop-layer layer-back">
      <svg class="layer-svg" viewBox="0 0 2400 900" preserveAspectRatio="none">
        <!-- Gelombang atas yang landai dan terpotong tepi -->
        <path
          fill="#1536C9"
          d="M -80 125 C 120 35, 290 155, 510 105 C 720 58, 860 155, 1080 95 C 1300 35, 1480 150, 1710 92 C 1940 35, 2140 135, 2460 78 L 2460 -30 L -80 -30 Z"
        />

        <!-- Blob besar di area tengah (hanya biru tua & biru terang) -->
        <path
          fill="#4C6BFF"
          fill-opacity="0.45"
          d="M -120 340 C 10 240, 185 265, 255 395 C 325 525, 245 685, 95 730 C -55 775, -180 675, -190 520 C -198 415, -175 385, -120 340 Z"
        />
        <path
          fill="#1536C9"
          d="M 465 280 C 610 195, 815 235, 885 385 C 955 535, 875 705, 705 745 C 535 785, 385 675, 365 515 C 350 385, 385 325, 465 280 Z"
        />
        <path
          class="deco-mobile-trim"
          fill="#4C6BFF"
          fill-opacity="0.38"
          d="M 1030 330 C 1155 245, 1345 275, 1405 405 C 1465 535, 1385 685, 1235 725 C 1085 765, 955 660, 945 515 C 938 410, 965 375, 1030 330 Z"
        />
        <path
          fill="#1536C9"
          d="M 1560 270 C 1710 185, 1925 235, 1995 390 C 2065 545, 1970 720, 1795 755 C 1620 790, 1475 665, 1460 505 C 1448 375, 1480 315, 1560 270 Z"
        />
        <path
          class="deco-mobile-trim"
          fill="#4C6BFF"
          fill-opacity="0.4"
          d="M 2095 315 C 2215 235, 2395 270, 2465 400 C 2535 530, 2465 685, 2315 725 C 2165 765, 2030 665, 2015 520 C 2002 405, 2025 365, 2095 315 Z"
        />

        <!-- Gelombang dasar bawah -->
        <path
          fill="#1536C9"
          d="M -60 785 C 140 730, 320 835, 540 780 C 760 725, 960 835, 1185 782 C 1410 730, 1620 835, 1850 778 C 2080 722, 2260 820, 2460 772 L 2460 940 L -60 940 Z"
        />
      </svg>
    </div>

    <!-- Layer 2 (Tengah, lebar 280vw, faktor 0.6): blob biru -->
    <div class="backdrop-layer layer-mid">
      <svg class="layer-svg" viewBox="0 0 2800 900" preserveAspectRatio="none">
        <path
          class="deco-mobile-trim"
          fill="#4C6BFF"
          fill-opacity="0.52"
          d="M 215 375 C 315 305, 455 335, 495 445 C 535 555, 465 675, 345 695 C 225 715, 140 620, 145 505 C 148 425, 165 410, 215 375 Z"
        />
        <path
          fill="#1536C9"
          d="M 1215 305 C 1335 230, 1505 265, 1555 395 C 1605 525, 1515 670, 1375 695 C 1235 720, 1130 610, 1130 475 C 1130 375, 1155 340, 1215 305 Z"
        />
        <path
          class="deco-mobile-trim"
          fill="#4C6BFF"
          fill-opacity="0.45"
          d="M 1810 355 C 1920 285, 2075 315, 2125 435 C 2175 555, 2095 685, 1965 710 C 1835 735, 1730 635, 1730 505 C 1730 410, 1750 385, 1810 355 Z"
        />
        <path
          fill="#1536C9"
          d="M 2375 290 C 2500 220, 2685 260, 2745 395 C 2805 530, 2720 690, 2575 725 C 2430 760, 2300 650, 2295 505 C 2290 390, 2310 325, 2375 290 Z"
        />
      </svg>
    </div>

    <!-- Layer 3 (Depan, lebar 320vw, faktor 0.9): blob biru & aksen kecil -->
    <div class="backdrop-layer layer-front">
      <svg class="layer-svg" viewBox="0 0 3200 900" preserveAspectRatio="none">
        <path
          class="deco-mobile-trim"
          fill="#4C6BFF"
          fill-opacity="0.72"
          d="M 1015 340 C 1095 290, 1205 325, 1230 425 C 1255 525, 1185 635, 1085 650 C 995 665, 935 580, 945 475 C 952 405, 965 370, 1015 340 Z"
        />
        <path
          fill="#1536C9"
          fill-opacity="0.85"
          d="M 1390 365 C 1480 295, 1625 320, 1675 430 C 1725 540, 1655 665, 1535 695 C 1415 725, 1320 630, 1320 505 C 1320 415, 1335 405, 1390 365 Z"
        />
        <path
          class="deco-mobile-trim"
          fill="#4C6BFF"
          fill-opacity="0.55"
          d="M 2120 385 C 2210 315, 2350 340, 2400 445 C 2450 550, 2385 665, 2270 690 C 2155 715, 2065 625, 2065 510 C 2065 425, 2075 415, 2120 385 Z"
        />
        <path
          fill="#1536C9"
          fill-opacity="0.82"
          d="M 2785 350 C 2890 275, 3055 305, 3115 425 C 3175 545, 3100 685, 2965 715 C 2830 745, 2720 645, 2715 510 C 2710 405, 2725 390, 2785 350 Z"
        />
      </svg>

      <!-- Aksen lingkaran & pil kecil di tepi, bebas dari area tengah kartu -->
      <span class="deco-dot dot-lime deco-mobile-trim" style="left: 18vw; bottom: 44px; width: 22px; height: 22px;"></span>
      <span class="deco-pill pill-blue deco-mobile-trim" style="left: 20.5vw; bottom: 46px; width: 64px; height: 18px;"></span>
      <span class="deco-ring deco-mobile-trim" style="left: 5vw; top: 225px; width: 22px; height: 22px;"></span>

      <span class="deco-dot dot-lime deco-mobile-trim" style="left: 122vw; bottom: 38px; width: 20px; height: 20px;"></span>
      <span class="deco-pill pill-white deco-mobile-trim" style="left: 125vw; bottom: 40px; width: 56px; height: 16px;"></span>
      <span class="deco-ring deco-mobile-trim" style="left: 146vw; bottom: 54px; width: 26px; height: 26px;"></span>

      <span class="deco-dot dot-white deco-mobile-trim" style="left: 222vw; bottom: 46px; width: 18px; height: 18px;"></span>
      <span class="deco-pill pill-lime deco-mobile-trim" style="left: 292vw; top: 56px; width: 66px; height: 18px;"></span>
      <span class="deco-dot dot-lime deco-mobile-trim" style="left: 306vw; bottom: 42px; width: 24px; height: 24px;"></span>
    </div>

    <!-- Starburst lime 16 duri di sudut kiri atas, rotasi 70 detik -->
    <svg class="starburst-box starburst-top-left" viewBox="-150 -150 300 300">
      <g class="starburst-spin">
        <path
          fill="#CDF22B"
          d="M 0 -134 L 22 -74 L 78 -120 L 60 -54 L 128 -68 L 76 -16 L 138 14 L 72 28 L 116 86 L 50 60 L 66 130 L 16 74 L -22 134 L -34 66 L -98 106 L -62 42 L -134 44 L -70 2 L -126 -46 L -58 -36 L -88 -104 L -26 -66 Z"
        />
      </g>
    </svg>

    <!-- Scribble lime satu garis, kecil, menempel di margin kanan dan terpotong tepi -->
    <svg
      class="scribble-box"
      viewBox="0 0 200 200"
      preserveAspectRatio="xMidYMid meet"
    >
      <path
        class="scribble-path"
        pathLength="1"
        fill="none"
        stroke="#CDF22B"
        stroke-width="12"
        stroke-linecap="round"
        stroke-linejoin="round"
        d="M 34 150 C 8 112, 30 48, 82 46 C 132 44, 154 100, 116 132 C 78 164, 26 132, 42 88 C 58 44, 120 28, 158 62 C 196 96, 184 158, 138 174 C 94 189, 60 150, 84 118 C 106 88, 150 90, 166 120"
      />
    </svg>

    <!-- Liquid splat lime kecil di sudut kanan bawah, tanpa tetesan lingkaran -->
    <svg
      class="splat-box"
      viewBox="-200 -130 380 240"
      preserveAspectRatio="xMidYMid meet"
    >
      <g class="splat-pulse">
        <path
          fill="#CDF22B"
          d="M -145 55 C -172 -5, -108 -52, -52 -36 C -10 -24, 12 -82, 62 -74 C 112 -66, 98 -10, 140 12 C 178 32, 170 95, 115 110 L -162 110 Z"
        />
      </g>
    </svg>
  </div>
</template>

<style scoped>
.catalog-backdrop {
  position: absolute;
  inset: 0;
  overflow: hidden;
  z-index: 0;
  pointer-events: none;
  background-color: #1e45fb;
}

.backdrop-layer {
  position: absolute;
  top: 0;
  left: 0;
  height: 100%;
  will-change: transform;
  transition: transform 700ms cubic-bezier(0.22, 1, 0.36, 1);
}

.layer-svg {
  width: 100%;
  height: 100%;
  display: block;
}

/* Lebar layer & jarak geser proporsional terhadap (lebar layer - lebar viewport).
   Nilai --shift-* sudah berupa panjang (vw) dari komponen agar kompatibel
   dengan browser yang tidak mendukung perkalian di dalam calc(). */
.layer-back {
  width: 240vw;
  transform: translate3d(var(--shift-back, 0vw), 0, 0);
}

.layer-mid {
  width: 280vw;
  transform: translate3d(var(--shift-mid, 0vw), 0, 0);
}

.layer-front {
  width: 320vw;
  transform: translate3d(var(--shift-front, 0vw), 0, 0);
}

/* Scribble lime kecil di margin kanan, sebagian terpotong layar */
.scribble-box {
  position: absolute;
  top: 30%;
  right: -76px;
  width: clamp(120px, 13vw, 190px);
  height: auto;
  overflow: visible;
}

.scribble-path {
  stroke-dasharray: 1;
  stroke-dashoffset: 1;
  animation: drawScribble 1.6s ease-out forwards;
}

@keyframes drawScribble {
  to {
    stroke-dashoffset: 0;
  }
}

/* Starburst lime (1:1, terpotong tepi) */
.starburst-box {
  position: absolute;
  overflow: visible;
}

.starburst-top-left {
  top: -54px;
  left: -58px;
  width: clamp(190px, 19vw, 270px);
  height: clamp(190px, 19vw, 270px);
}

.starburst-spin {
  transform-origin: 0 0;
  animation: starburstSpin 70s linear infinite;
}

@keyframes starburstSpin {
  from {
    transform: rotate(0deg);
  }
  to {
    transform: rotate(360deg);
  }
}

/* Liquid splat kecil di sudut kanan bawah (terpotong tepi) */
.splat-box {
  position: absolute;
  bottom: -10px;
  right: -40px;
  width: clamp(150px, 15vw, 210px);
  height: auto;
  overflow: visible;
}

.splat-pulse {
  transform-origin: 0 0;
  animation: splatPulse 5s ease-in-out infinite alternate;
}

@keyframes splatPulse {
  from {
    transform: scale(1);
  }
  to {
    transform: scale(1.04);
  }
}

/* Aksen lingkaran, ring, dan pil HTML murni (selalu 100% bulat/tajam) */
.deco-dot,
.deco-ring {
  position: absolute;
  border-radius: 50%;
}

.deco-pill {
  position: absolute;
  border-radius: 999px;
}

.dot-lime,
.pill-lime {
  background-color: #cdf22b;
}

.pill-blue {
  background-color: #4c6bff;
}

.dot-white,
.pill-white {
  background-color: rgba(255, 255, 255, 0.28);
}

.deco-ring {
  border: 3px solid rgba(255, 255, 255, 0.32);
  box-sizing: border-box;
}

/* Di bawah 900px margin kanan terlalu sempit untuk scribble. */
@media (max-width: 899.98px) {
  .scribble-box {
    display: none;
  }
}

/* Layar < 760px: kurangi blob & aksen, perkecil dekorasi sudut */
@media (max-width: 759.98px) {
  .deco-mobile-trim {
    display: none;
  }

  .starburst-top-left {
    top: -48px;
    left: -60px;
    width: 150px;
    height: 150px;
  }

  .splat-box {
    right: -50px;
    bottom: -8px;
    width: 150px;
  }
}

@media (prefers-reduced-motion: reduce) {
  .backdrop-layer {
    transition: none;
  }

  .starburst-spin,
  .splat-pulse {
    animation: none;
  }

  .scribble-path {
    animation: none;
    stroke-dashoffset: 0;
  }
}
</style>
