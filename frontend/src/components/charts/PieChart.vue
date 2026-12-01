<template>
  <ApexChartWrapper type="pie" :height="height" :options="options" :series="series" :hasData="hasData"
    :emptyText="emptyText" />
</template>

<script setup lang="ts">
import { computed } from 'vue'
import ApexChartWrapper from './ApexChartWrapper.vue'
import { tooltipFormatter, type ValueFormat } from '@/utils/chartFormat'

const props = defineProps({
  chartData: {
    type: Object,
    required: true,
    default: () => ({ labels: [], series: [] }),
  },
  colors: {
    type: Array as () => string[],
    default: () => ['#465FFF', '#9CB9FF', '#FF9F9F', '#FFD966'],
  },
  height: { type: [String, Number], default: 300 },
  format: { type: String as () => ValueFormat, default: 'number' },
  showLegend: { type: Boolean, default: true },
  emptyText: { type: String, default: 'No data available' },
})

const hasData = computed(() => {
  const labels = props.chartData?.labels || []
  const series = props.chartData?.series || []
  return labels.length > 0 && series.length > 0 && series.some((v: number) => v > 0)
})

const series = computed(() => props.chartData?.series || [])

const options = computed(() => ({
  labels: props.chartData?.labels || [],
  colors: props.colors?.length ? props.colors : undefined,
  legend: { show: props.showLegend, position: 'bottom', fontSize: '12px' },
  stroke: { show: false },
  tooltip: { y: { formatter: tooltipFormatter(props.format) } },
}))
</script>
