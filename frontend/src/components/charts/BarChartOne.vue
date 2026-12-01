<template>
  <ApexChartWrapper type="bar" :height="height" :options="chartOptions" :series="series" :hasData="hasData"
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
  // single colour (kept for existing usages) or a list for multi-series charts
  color: { type: String, default: '#465FFF' },
  colors: { type: Array as () => string[], default: () => [] },
  height: { type: [String, Number], default: 180 },
  format: { type: String as () => ValueFormat, default: 'number' },
  horizontal: { type: Boolean, default: false },
  stacked: { type: Boolean, default: false },
  showLegend: { type: Boolean, default: true },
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

const chartOptions = computed(() => {
  const axis = { formatter: axisFormatter(props.format), style: { fontSize: '12px' } }

  return {
    colors: props.colors?.length ? props.colors : [props.color || '#465FFF'],
    chart: { type: 'bar', stacked: props.stacked },
    plotOptions: {
      bar: {
        horizontal: props.horizontal,
        columnWidth: props.stacked ? '38%' : '52%',
        barHeight: '58%',
        borderRadius: 6,
        borderRadiusApplication: 'end',
      },
    },
    stroke: { show: true, width: 2, colors: ['transparent'] },
    xaxis: {
      categories: props.chartData?.categories || [],
      axisBorder: { show: false },
      axisTicks: { show: false },
      labels: props.horizontal ? axis : { style: { fontSize: '12px' } },
    },
    yaxis: {
      labels: props.horizontal ? { style: { fontSize: '12px' } } : axis,
    },
    legend: {
      show: props.showLegend,
      position: 'top',
      horizontalAlign: props.horizontal ? 'right' : 'left',
      fontSize: '12px',
    },
    grid: {
      xaxis: { lines: { show: props.horizontal } },
      yaxis: { lines: { show: !props.horizontal } },
    },
    fill: { opacity: 1 },
    tooltip: {
      shared: !props.horizontal,
      intersect: props.horizontal,
      y: { formatter: tooltipFormatter(props.format) },
    },
  }
})
</script>
