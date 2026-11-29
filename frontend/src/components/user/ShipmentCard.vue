<template>
  <article
    class="group overflow-hidden rounded-2xl border border-[#E7E3D6] bg-white transition-shadow hover:shadow-md dark:border-white/5 dark:bg-[#0A1330]">
    <!-- Header -->
    <header class="flex flex-wrap items-start justify-between gap-3 border-b border-[#E7E3D6] p-5 dark:border-white/5">
      <div class="min-w-0">
        <div class="flex items-center gap-2">
          <h3 class="truncate font-semibold text-[#0F1B3D] dark:text-white">{{ shipment.shipment_code }}</h3>
          <span :class="[
            'inline-flex rounded-full px-2 py-0.5 text-xs font-medium',
            statusBadgeClass(shipment.shipment_status?.name),
          ]">
            {{ shipment.shipment_status?.name || 'Pending' }}
          </span>
        </div>
        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
          {{ shipment.description || 'No description' }}
        </p>
      </div>
      <router-link :to="`/user/my-shipments/${shipment.id}`"
        class="inline-flex items-center gap-1 rounded-lg border border-[#E7E3D6] px-3 py-1.5 text-xs font-medium text-[#0F1B3D] transition hover:bg-[#F6F4EE] dark:border-white/10 dark:text-white dark:hover:bg-white/[0.06]">
        Details
        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
        </svg>
      </router-link>
    </header>

    <!-- 7-step tracker -->
    <div class="px-5 py-5">
      <div class="flex items-center justify-between">
        <div v-for="(step, i) in steps" :key="step.key" class="flex flex-1 items-center">
          <div class="flex flex-col items-center">
            <div :class="[
              'flex h-7 w-7 items-center justify-center rounded-full border-2 text-xs font-bold transition-colors',
              i <= currentStep
                ? 'border-amber-400 bg-amber-400 text-[#0F1B3D]'
                : 'border-[#E7E3D6] bg-white text-slate-400 dark:border-white/10 dark:bg-[#0A1330]',
            ]">
              <svg v-if="i < currentStep" class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7" />
              </svg>
              <span v-else>{{ i + 1 }}</span>
            </div>
            <span :class="[
              'mt-1.5 hidden whitespace-nowrap text-[10px] font-medium sm:block',
              i <= currentStep ? 'text-[#0F1B3D] dark:text-white' : 'text-slate-400 dark:text-slate-500',
            ]">
              {{ step.label }}
            </span>
          </div>
          <div v-if="i < steps.length - 1" :class="[
            'mx-1 h-0.5 flex-1 rounded',
            i < currentStep ? 'bg-amber-400' : 'bg-[#E7E3D6] dark:bg-white/10',
          ]" />
        </div>
      </div>
    </div>

    <!-- Footer -->
    <footer
      class="grid grid-cols-2 gap-4 border-t border-[#E7E3D6] bg-[#FBFAF6] px-5 py-4 dark:border-white/5 dark:bg-white/[0.02] sm:grid-cols-4">
      <div>
        <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
          Weight
        </p>
        <p class="mt-0.5 text-sm font-medium text-[#0F1B3D] dark:text-white">
          {{ shipment.weight || 0 }} {{ shipment.weight_unit || 'kg' }}
        </p>
      </div>
      <div>
        <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
          Total
        </p>
        <p class="mt-0.5 text-sm font-medium text-[#0F1B3D] dark:text-white">
          {{ formatMoney(shipment.total) }}
        </p>
      </div>
      <div>
        <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
          Paid
        </p>
        <p class="mt-0.5 text-sm font-medium text-emerald-600 dark:text-emerald-400">
          {{ formatMoney(shipment.received_amount) }}
        </p>
      </div>
      <div>
        <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
          Balance
        </p>
        <p :class="[
          'mt-0.5 text-sm font-semibold',
          balanceDue > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-600 dark:text-emerald-400',
        ]">
          {{ balanceDue > 0 ? formatMoney(balanceDue) : 'Paid in full' }}
        </p>
      </div>
    </footer>
  </article>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import type { Shipment } from '@/stores/userShipmentStore'

const props = defineProps<{ shipment: Shipment }>()

const steps = [
  { key: 'ordered', label: 'Ordered' },
  { key: 'warehouse', label: 'US Warehouse' },
  { key: 'transit', label: 'In Transit' },
  { key: 'customs', label: 'Customs' },
  { key: 'reached', label: 'Lahore' },
  { key: 'out', label: 'Out' },
  { key: 'delivered', label: 'Delivered' },
]

const statusStepMap: Record<string, number> = {
  Pending: 0,
  'Bought by Customer': 0,
  'Bought by Company': 0,
  'Reached Shipment in USA facility': 1,
  'Departed Operations Facility - In Transit': 2,
  'In Transit': 2,
  'Custom Office at Lahore Airport': 3,
  'Reached Lahore Company Office': 4,
  'Out for Delivery': 5,
  Delivered: 6,
}

const currentStep = computed(() => statusStepMap[props.shipment.shipment_status?.name || 'Pending'] ?? 0)
const balanceDue = computed(() => Math.max(0, (props.shipment.total || 0) - (props.shipment.received_amount || 0)))

const formatMoney = (v?: number | null) => {
  const n = Number(v || 0)
  return `PKR ${n.toLocaleString('en-PK', { maximumFractionDigits: 0 })}`
}

const statusBadgeClass = (status?: string) => {
  const s = status || ''
  if (s === 'Delivered') return 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400'
  if (s === 'Out for Delivery') return 'bg-blue-50 text-blue-700 dark:bg-blue-500/10 dark:text-blue-400'
  if (s.includes('Transit') || s.includes('Departed'))
    return 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-400'
  if (s.includes('Customs')) return 'bg-purple-50 text-purple-700 dark:bg-purple-500/10 dark:text-purple-400'
  return 'bg-slate-100 text-slate-600 dark:bg-white/[0.06] dark:text-slate-300'
}
</script>
