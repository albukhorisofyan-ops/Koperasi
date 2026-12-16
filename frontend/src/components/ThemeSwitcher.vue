<script setup>
import { onMounted, onUnmounted, ref } from 'vue'
import { useTheme } from '@/composables/useTheme'

const { THEMES, activeTheme, setTheme } = useTheme()

const themePanelOpen = ref(false)
const themeControls = ref(null)
const themeTrigger = ref(null)

function toggleThemePanel() {
  themePanelOpen.value = !themePanelOpen.value
}

function selectTheme(theme) {
  setTheme(theme.id)
  themePanelOpen.value = false
}

function handleOutsidePointer(event) {
  if (!themePanelOpen.value) return

  if (themeControls.value && !themeControls.value.contains(event.target)) {
    themePanelOpen.value = false
  }
}

function handleEscape(event) {
  if (event.key !== 'Escape' || !themePanelOpen.value) return

  themePanelOpen.value = false
  themeTrigger.value?.focus()
}

onMounted(() => {
  document.addEventListener('pointerdown', handleOutsidePointer)
  document.addEventListener('keydown', handleEscape)
})

onUnmounted(() => {
  document.removeEventListener('pointerdown', handleOutsidePointer)
  document.removeEventListener('keydown', handleEscape)
})
</script>

<template>
  <div ref="themeControls" class="theme-switcher">
    <button
      ref="themeTrigger"
      type="button"
      class="theme-toggle"
      aria-label="Pengaturan warna"
      aria-haspopup="dialog"
      aria-controls="admin-theme-panel"
      :aria-expanded="themePanelOpen"
      @click="toggleThemePanel"
    >
      <svg
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        stroke-width="1.8"
        stroke-linecap="round"
        stroke-linejoin="round"
        aria-hidden="true"
      >
        <circle cx="12" cy="12" r="3" />
        <path
          d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1Z"
        />
      </svg>
    </button>

    <Transition name="theme-pop">
      <div
        v-if="themePanelOpen"
        id="admin-theme-panel"
        class="theme-panel"
        role="dialog"
        aria-label="Pengaturan warna"
      >
        <p class="theme-panel-title">Warna Halaman</p>
        <div class="theme-options">
          <button
            v-for="theme in THEMES"
            :key="theme.id"
            type="button"
            class="theme-option"
            :class="{ active: activeTheme === theme.id }"
            :aria-pressed="activeTheme === theme.id"
            @click="selectTheme(theme)"
          >
            <span class="theme-swatches" aria-hidden="true">
              <span
                v-for="(color, swatchIndex) in theme.swatches"
                :key="`${theme.id}-${swatchIndex}`"
                class="theme-swatch"
                :style="{ backgroundColor: color }"
              ></span>
            </span>
            <span class="theme-name">{{ theme.name }}</span>
            <svg
              v-if="activeTheme === theme.id"
              class="theme-check"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2.4"
              stroke-linecap="round"
              stroke-linejoin="round"
              aria-hidden="true"
            >
              <path d="m5 12 4.5 4.5L19 7" />
            </svg>
          </button>
        </div>
      </div>
    </Transition>
  </div>
</template>

<style scoped>
.theme-switcher {
  position: relative;
  display: inline-flex;
  flex: 0 0 auto;
}

.theme-toggle {
  width: 42px;
  height: 42px;
  padding: 0;
  border: 1.5px solid color-mix(in srgb, var(--header-text) 48%, transparent);
  border-radius: 50%;
  background: color-mix(in srgb, var(--header-text) 12%, transparent);
  color: var(--header-text);
  display: grid;
  place-items: center;
  cursor: pointer;
  transition:
    background-color 300ms ease,
    color 300ms ease,
    border-color 300ms ease,
    transform 180ms ease;
}

.theme-toggle:hover {
  background: color-mix(in srgb, var(--header-text) 20%, transparent);
  transform: translateY(-1px);
}

.theme-toggle:focus-visible,
.theme-option:focus-visible {
  outline: 2px solid var(--accent);
  outline-offset: 2px;
}

.theme-toggle svg {
  width: 20px;
  height: 20px;
}

.theme-panel {
  position: absolute;
  top: calc(100% + 12px);
  right: 0;
  z-index: 50;
  width: min(264px, calc(100vw - 32px));
  padding: 14px;
  box-sizing: border-box;
  border: 1px solid #ded5ca;
  border-radius: 16px;
  background: var(--card);
  box-shadow: 0 20px 44px rgba(27, 20, 22, 0.24);
}

.theme-panel-title {
  margin: 0 0 9px;
  color: var(--muted);
  font-family: 'Playfair Display', Georgia, serif;
  font-size: 0.68rem;
  font-weight: 700;
  letter-spacing: 0.13em;
  text-transform: uppercase;
}

.theme-options {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.theme-option {
  width: 100%;
  padding: 10px;
  border: 0;
  border-radius: 10px;
  background: transparent;
  color: var(--ink);
  display: flex;
  align-items: center;
  gap: 10px;
  font-family: 'Playfair Display', Georgia, serif;
  font-size: 0.92rem;
  font-weight: 600;
  text-align: left;
  cursor: pointer;
  transition:
    background-color 300ms ease,
    color 300ms ease;
}

.theme-option:hover {
  background: #f1ece5;
}

.theme-option.active {
  background: var(--tint);
}

.theme-swatches {
  flex: 0 0 auto;
  display: flex;
  align-items: center;
}

.theme-swatch {
  width: 15px;
  height: 15px;
  margin-left: -4px;
  border: 1px solid rgba(27, 20, 22, 0.28);
  border-radius: 50%;
}

.theme-swatch:first-child {
  margin-left: 0;
}

.theme-name {
  flex: 1;
}

.theme-check {
  width: 18px;
  height: 18px;
  flex: 0 0 auto;
  color: var(--ink);
  transition: color 300ms ease;
}

.theme-pop-enter-active,
.theme-pop-leave-active {
  transition:
    opacity 180ms ease,
    transform 180ms ease;
}

.theme-pop-enter-from,
.theme-pop-leave-to {
  opacity: 0;
  transform: translateY(-6px) scale(0.98);
}

@media (prefers-reduced-motion: reduce) {
  .theme-toggle,
  .theme-option,
  .theme-check {
    transition: none;
  }

  .theme-toggle:hover {
    transform: none;
  }

  .theme-pop-enter-active,
  .theme-pop-leave-active {
    transition: none;
  }
}
</style>
