<template>
  <div v-if="hasData" class="apex-chart-wrapper">
    <VueApexCharts :key="isDark ? 'dark' : 'light'" :type="type" :height="height" :options="mergedOptions"
      :series="series" />
  </div>
  <div v-else class="flex flex-col items-center justify-center gap-2 text-center" :style="{ height: heightPx }">
    <span
      class="flex h-10 w-10 items-center justify-center rounded-full bg-[#F1EEE4] text-slate-400 dark:bg-white/[0.06] dark:text-slate-500">
      <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
          d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />
      </svg>
    </span>
    <p class="text-sm text-slate-400 dark:text-slate-500">{{ emptyText }}</p>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import VueApexCharts from 'vue3-apexcharts'
import { useChartTheme } from '@/composables/useChartTheme'

const props = defineProps({
  type: { type: String, default: 'line' },
  height: { type: [String, Number], default: 300 },
  options: { type: Object, default: () => ({}) },
  series: { type: Array, default: () => [] },
  hasData: { type: Boolean, default: true },
  emptyText: { type: String, default: 'No data available' },
})

const { isDark } = useChartTheme()

const heightPx = computed(() => (typeof props.height === 'number' ? `${props.height}px` : props.height))

const isObject = (v: any) => v && typeof v === 'object' && !Array.isArray(v)

function deepMerge(base: any, extra: any): any {
  const out: any = { ...base }
  for (const key of Object.keys(extra || {})) {
    out[key] = isObject(out[key]) && isObject(extra[key]) ? deepMerge(out[key], extra[key]) : extra[key]
  }
  return out
}

// Theme-aware defaults shared by every chart; each chart component overrides what it needs.
const baseOptions = computed(() => ({
  chart: {
    fontFamily: "Inter, 'Outfit', ui-sans-serif, system-ui, sans-serif",
    foreColor: isDark.value ? '#94A3B8' : '#64748B',
    background: 'transparent',
    toolbar: { show: false },
    zoom: { enabled: false },
    animations: { enabled: true, speed: 350 },
  },
  grid: {
    borderColor: isDark.value ? 'rgba(255,255,255,0.08)' : '#EFEBDF',
    strokeDashArray: 4,
  },
  tooltip: { theme: isDark.value ? 'dark' : 'light' },
  legend: {
    labels: { colors: isDark.value ? '#CBD5E1' : '#475569' },
    markers: { radius: 99 },
  },
  dataLabels: { enabled: false },
}))

const mergedOptions = computed(() => deepMerge(baseOptions.value, props.options))
</script>

<style scoped>
.apex-chart-wrapper {
  touch-action: auto;
}

.apex-chart-wrapper :deep(.apexcharts-canvas) {
  touch-action: auto !important;
}
</style>
