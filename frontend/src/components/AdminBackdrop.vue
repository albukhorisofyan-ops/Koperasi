<template>
  <div class="admin-backdrop" aria-hidden="true">
    <div class="backdrop-burst backdrop-burst--categories">
      <svg viewBox="0 0 100 100">
        <polygon
          points="50.00,2.00 55.12,27.58 70.83,6.75 64.34,32.02 87.53,20.07 70.72,40.02 96.80,39.32 73.00,50.00 96.80,60.68 70.72,59.98 87.53,79.93 64.34,67.98 70.83,93.25 55.12,72.42 50.00,98.00 44.88,72.42 29.17,93.25 35.66,67.98 12.47,79.93 29.28,59.98 3.20,60.68 27.00,50.00 3.20,39.32 29.28,40.02 12.47,20.07 35.66,32.02 29.17,6.75 44.88,27.58"
        />
      </svg>
    </div>

    <div class="backdrop-burst backdrop-burst--corner">
      <svg viewBox="0 0 100 100">
        <polygon
          points="50.00,2.00 55.12,27.58 70.83,6.75 64.34,32.02 87.53,20.07 70.72,40.02 96.80,39.32 73.00,50.00 96.80,60.68 70.72,59.98 87.53,79.93 64.34,67.98 70.83,93.25 55.12,72.42 50.00,98.00 44.88,72.42 29.17,93.25 35.66,67.98 12.47,79.93 29.28,59.98 3.20,60.68 27.00,50.00 3.20,39.32 29.28,40.02 12.47,20.07 35.66,32.02 29.17,6.75 44.88,27.58"
        />
      </svg>
    </div>

    <div class="backdrop-burst backdrop-burst--bottom">
      <svg viewBox="0 0 100 100">
        <polygon
          points="50.00,2.00 55.12,27.58 70.83,6.75 64.34,32.02 87.53,20.07 70.72,40.02 96.80,39.32 73.00,50.00 96.80,60.68 70.72,59.98 87.53,79.93 64.34,67.98 70.83,93.25 55.12,72.42 50.00,98.00 44.88,72.42 29.17,93.25 35.66,67.98 12.47,79.93 29.28,59.98 3.20,60.68 27.00,50.00 3.20,39.32 29.28,40.02 12.47,20.07 35.66,32.02 29.17,6.75 44.88,27.58"
        />
      </svg>
    </div>
  </div>
</template>

<style scoped>
.admin-backdrop {
  position: absolute;
  inset: 0;
  z-index: 0;
  overflow: hidden;
  pointer-events: none;
}

.backdrop-burst {
  position: absolute;
  aspect-ratio: 1;
}

.backdrop-burst svg {
  width: 100%;
  height: 100%;
  display: block;
  transform-origin: center;
  animation: admin-burst-spin 90s linear infinite;
  will-change: transform;
}

.backdrop-burst polygon {
  fill: var(--decor);
}

.backdrop-burst--categories {
  top: 12%;
  left: 25%;
  width: clamp(240px, 33vw, 470px);
  transform: translate(-50%, -50%);
}

.backdrop-burst--categories svg {
  animation-duration: 96s;
}

.backdrop-burst--corner {
  top: -120px;
  right: -110px;
  width: clamp(220px, 28vw, 390px);
}

.backdrop-burst--corner svg {
  animation-duration: 118s;
  animation-direction: reverse;
}

.backdrop-burst--bottom {
  left: 68%;
  bottom: -140px;
  width: clamp(210px, 26vw, 360px);
  transform: translateX(-50%);
}

.backdrop-burst--bottom svg {
  animation-duration: 74s;
}

@keyframes admin-burst-spin {
  from {
    transform: rotate(0deg);
  }

  to {
    transform: rotate(360deg);
  }
}

@media (max-width: 760px) {
  .backdrop-burst--corner,
  .backdrop-burst--bottom {
    display: none;
  }

  .backdrop-burst--categories {
    top: 10%;
    left: 38%;
    width: clamp(220px, 62vw, 320px);
  }
}

@media (prefers-reduced-motion: reduce) {
  .backdrop-burst svg {
    animation: none;
  }
}
</style>
