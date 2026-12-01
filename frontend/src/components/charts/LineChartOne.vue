<template>
  <ApexChartWrapper type="area" :height="height" :options="chartOptions" :series="series" :hasData="hasData"
    :emptyText="emptyText" />
</template>

<script setup lang="ts">
import { computed } from 'vue'
import ApexChartWrapper from './ApexChartWrapper.vue'
import { axisFormatter, tooltipFormatter, type ValueFormat } from '@/utils/chartFormat'

const props = defineProps({
  chartData: {
    type: Object,
    required: true,
    default: () => ({ categories: [], series: [] }),
  },
  colors: {
    type: Array as () => string[],
    default: () => ['#465FFF', '#9CB9FF'],
  },
  height: { type: [String, Number], default: 310 },
  format: { type: String as () => ValueFormat, default: 'number' },
  showLegend: { type: Boolean, default: false },
  // Treat "all values are zero" as empty (shows the empty state instead of a flat line)
  hideZeros: { type: Boolean, default: false },
  emptyText: { type: String, default: 'No data available' },
})

const hasData = computed(() => {
  const categories = props.chartData?.categories || []
  const series = props.chartData?.series || []
  if (!categories.length || !series.length) return false
  return series.some((s: any) =>
    props.hideZeros ? (s.data || []).some((v: any) => Number(v) !== 0) : s.data?.length > 0
  )
})

const series = computed(() => props.chartData?.series || [])

const chartOptions = computed(() => ({
  colors: props.colors?.length ? props.colors : ['#465FFF', '#9CB9FF'],
  chart: { type: 'area' },
  stroke: { curve: 'smooth', width: 2.5 },
  fill: {
    type: 'gradient',
    gradient: { shadeIntensity: 1, opacityFrom: 0.28, opacityTo: 0.02, stops: [0, 95, 100] },
  },
  markers: { size: 0, strokeWidth: 2, hover: { size: 5 } },
  legend: {
    show: props.showLegend,
    position: 'top',
    horizontalAlign: 'right',
    fontSize: '12px',
  },
  grid: {
    xaxis: { lines: { show: false } },
    yaxis: { lines: { show: true } },
  },
  xaxis: {
    categories: props.chartData?.categories || [],
    axisBorder: { show: false },
    axisTicks: { show: false },
    tooltip: { enabled: false },
    labels: { style: { fontSize: '12px' } },
  },
  yaxis: {
    labels: { formatter: axisFormatter(props.format), style: { fontSize: '12px' } },
  },
  tooltip: {
    shared: true,
    intersect: false,
    y: { formatter: tooltipFormatter(props.format) },
  },
}))
</script>
