// src/composables/useChartTheme.ts
// Tracks the app's light/dark mode by watching the `dark` class that ThemeProvider
// toggles on <html>. No coupling to ThemeProvider itself, so charts work anywhere.
import { ref, onMounted, onBeforeUnmount } from 'vue'

export function useChartTheme() {
  const read = () => typeof document !== 'undefined' && document.documentElement.classList.contains('dark')
  const isDark = ref(read())
  let observer: MutationObserver | null = null

  onMounted(() => {
    isDark.value = read()
    observer = new MutationObserver(() => {
      isDark.value = read()
    })
    observer.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] })
  })

  onBeforeUnmount(() => observer?.disconnect())

  return { isDark }
}
