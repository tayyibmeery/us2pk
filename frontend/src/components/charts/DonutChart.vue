<template>
  <ApexChartWrapper type="donut" :height="height" :options="options" :series="series" :hasData="hasData"
    :emptyText="emptyText" />
</template>

<script setup lang="ts">
import { computed } from 'vue'
import ApexChartWrapper from './ApexChartWrapper.vue'
import { useChartTheme } from '@/composables/useChartTheme'
import { compact, compactPKR, number, tooltipFormatter, type ValueFormat } from '@/utils/chartFormat'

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
  showTotal: { type: Boolean, default: true },
  totalLabel: { type: String, default: 'Total' },
  emptyText: { type: String, default: 'No data available' },
})

const { isDark } = useChartTheme()

const hasData = computed(() => {
  const labels = props.chartData?.labels || []
  const series = props.chartData?.series || []
  return labels.length > 0 && series.length > 0 && series.some((v: number) => v > 0)
})

const series = computed(() => props.chartData?.series || [])

const centerValue = (total: number) => {
  if (props.format === 'currency') return compactPKR(total)
  if (props.format === 'compact') return compact(total)
  return number(total)
}

const options = computed(() => ({
  labels: props.chartData?.labels || [],
  colors: props.colors?.length ? props.colors : undefined,
  legend: { show: props.showLegend, position: 'bottom', fontSize: '12px' },
  stroke: { show: false },
  plotOptions: {
    pie: {
      donut: {
        size: '74%',
        labels: {
          show: props.showTotal,
          name: { show: true, fontSize: '12px', offsetY: 18, color: isDark.value ? '#94A3B8' : '#64748B' },
          value: {
            show: true,
            fontSize: '24px',
            fontWeight: 600,
            offsetY: -14,
            color: isDark.value ? '#FFFFFF' : '#0F1B3D',
            formatter: (val: string) => centerValue(Number(val)),
          },
          total: {
            show: props.showTotal,
            showAlways: true,
            label: props.totalLabel,
            fontSize: '12px',
            color: isDark.value ? '#94A3B8' : '#64748B',
            formatter: (w: any) =>
              centerValue(w.globals.seriesTotals.reduce((a: number, b: number) => a + b, 0)),
          },
        },
      },
    },
  },
  tooltip: { y: { formatter: tooltipFormatter(props.format) } },
}))
</script>
