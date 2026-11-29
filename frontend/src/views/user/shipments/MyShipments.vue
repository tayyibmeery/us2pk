<template>
  <div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-wrap items-center justify-between gap-4">
      <div>
        <h1 class="text-2xl font-semibold text-[#0F1B3D] dark:text-white">My Shipments</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400">Track and manage all your shipments</p>
      </div>
    </div>

    <!-- Filters -->
    <div
      class="flex flex-col gap-3 rounded-2xl border border-[#E7E3D6] bg-white p-4 dark:border-white/5 dark:bg-[#0A1330] sm:flex-row sm:items-center">
      <div class="relative flex-1">
        <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none"
          stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
            d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z" />
        </svg>
        <input v-model="search" type="text" placeholder="Search by code or description…"
          class="w-full rounded-lg border border-[#E7E3D6] bg-white py-2.5 pl-9 pr-3 text-sm text-[#0F1B3D] outline-none transition focus:border-amber-400 focus:ring-2 focus:ring-amber-400/20 dark:border-white/10 dark:bg-white/[0.03] dark:text-white dark:placeholder:text-slate-500" />
      </div>

      <select v-model="statusFilter"
        class="rounded-lg border border-[#E7E3D6] bg-white px-3 py-2.5 text-sm text-[#0F1B3D] outline-none focus:border-amber-400 focus:ring-2 focus:ring-amber-400/20 dark:border-white/10 dark:bg-[#0A1330] dark:text-white">
        <option value="">All statuses</option>
        <option v-for="s in statusOptions" :key="s" :value="s">{{ s }}</option>
      </select>

      <button v-if="search || statusFilter" type="button"
        class="rounded-lg px-3 py-2 text-sm font-medium text-slate-500 transition hover:bg-[#F6F4EE] hover:text-[#0F1B3D] dark:text-slate-400 dark:hover:bg-white/[0.06] dark:hover:text-white"
        @click="clearFilters">
        Clear
      </button>
    </div>

    <!-- Loading skeletons -->
    <div v-if="loading" class="space-y-4">
      <div v-for="i in 3" :key="i"
        class="animate-pulse rounded-2xl border border-[#E7E3D6] bg-white p-6 dark:border-white/5 dark:bg-[#0A1330]">
        <div class="h-4 w-1/3 rounded bg-[#F6F4EE] dark:bg-white/[0.04]" />
        <div class="mt-3 h-3 w-2/3 rounded bg-[#F6F4EE] dark:bg-white/[0.04]" />
        <div class="mt-6 h-8 rounded bg-[#F6F4EE] dark:bg-white/[0.04]" />
      </div>
    </div>

    <!-- Empty (no shipments at all) -->
    <div v-else-if="!shipments.length && !search && !statusFilter"
      class="flex flex-col items-center justify-center rounded-2xl border border-[#E7E3D6] bg-white px-6 py-16 text-center dark:border-white/5 dark:bg-[#0A1330]">
      <div
        class="mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-[#F6F4EE] text-slate-400 dark:bg-white/[0.04]">
        <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
            d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
        </svg>
      </div>
      <h3 class="text-base font-semibold text-[#0F1B3D] dark:text-white">No shipments yet</h3>
      <p class="mt-1 max-w-sm text-sm text-slate-500 dark:text-slate-400">
        Once your first shipment arrives at our US warehouse, it will appear here.
      </p>
      <a href="https://wa.me/923015579810" target="_blank" rel="noopener"
        class="mt-5 inline-flex items-center gap-2 rounded-lg bg-amber-400 px-4 py-2.5 text-sm font-semibold text-[#0A1330] transition hover:bg-amber-300">
        Contact support
      </a>
    </div>

    <!-- Empty (no results for filters) -->
    <div v-else-if="!shipments.length"
      class="flex flex-col items-center justify-center rounded-2xl border border-[#E7E3D6] bg-white px-6 py-12 text-center dark:border-white/5 dark:bg-[#0A1330]">
      <p class="text-sm font-medium text-[#0F1B3D] dark:text-white">No shipments match your filters</p>
      <button type="button" class="mt-3 text-sm font-medium text-amber-600 hover:text-amber-700 dark:text-amber-400"
        @click="clearFilters">
        Clear filters
      </button>
    </div>

    <!-- List -->
    <div v-else class="space-y-4">
      <ShipmentCard v-for="s in shipments" :key="s.id" :shipment="s" />
    </div>

    <!-- Pagination -->
    <div v-if="pagination.total > pagination.per_page"
      class="flex items-center justify-between border-t border-[#E7E3D6] pt-4 text-sm text-slate-500 dark:border-white/5 dark:text-slate-400">
      <p>
        Showing {{ pagination.from || 0 }}–{{ pagination.to || 0 }} of {{ pagination.total || 0 }}
      </p>
      <div class="flex gap-2">
        <button type="button" :disabled="pagination.current_page <= 1"
          class="rounded-lg border border-[#E7E3D6] px-3 py-1.5 text-sm font-medium text-[#0F1B3D] transition hover:bg-[#F6F4EE] disabled:opacity-40 dark:border-white/10 dark:text-white dark:hover:bg-white/[0.06]"
          @click="goToPage(pagination.current_page - 1)">
          ← Prev
        </button>
        <button type="button" :disabled="pagination.current_page >= pagination.last_page"
          class="rounded-lg border border-[#E7E3D6] px-3 py-1.5 text-sm font-medium text-[#0F1B3D] transition hover:bg-[#F6F4EE] disabled:opacity-40 dark:border-white/10 dark:text-white dark:hover:bg-white/[0.06]"
          @click="goToPage(pagination.current_page + 1)">
          Next →
        </button>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref, watch } from 'vue'
import api from '@/services/api'
import ShipmentCard from '@/components/user/ShipmentCard.vue'

const loading = ref(false)
const search = ref('')
const statusFilter = ref('')
const shipments = ref<any[]>([])
const pagination = ref({
  current_page: 1,
  last_page: 1,
  per_page: 10,
  total: 0,
  from: 0,
  to: 0,
})

const statusOptions = ['Pending', 'In Transit', 'Out for Delivery', 'Delivered', 'Cancelled']

let debounce: ReturnType<typeof setTimeout> | null = null

const fetchShipments = async (page = 1) => {
  loading.value = true
  try {
    const params: any = { page, per_page: 10 }
    if (search.value.trim()) params.search = search.value.trim()
    if (statusFilter.value) params.status = statusFilter.value

    const res = await api.get('/user/shipments', { params })
    shipments.value = res.data.data
    pagination.value = {
      current_page: res.data.current_page || 1,
      last_page: res.data.last_page || 1,
      per_page: res.data.per_page || 10,
      total: res.data.total || 0,
      from: res.data.from || 0,
      to: res.data.to || 0,
    }
  } catch (error) {
    console.error('Failed to fetch shipments:', error)
  } finally {
    loading.value = false
  }
}

const clearFilters = () => {
  search.value = ''
  statusFilter.value = ''
}

const goToPage = (p: number) => {
  if (p < 1 || p > pagination.value.last_page) return
  fetchShipments(p)
}

// 350 ms debounced search — matches the suggestion in your notes
watch(search, () => {
  if (debounce) clearTimeout(debounce)
  debounce = setTimeout(() => fetchShipments(1), 350)
})

watch(statusFilter, () => fetchShipments(1))

onMounted(() => fetchShipments(1))
onBeforeUnmount(() => {
  if (debounce) clearTimeout(debounce)
})
</script>
