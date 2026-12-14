<template>
  <div class="space-y-6">
    <PageBreadcrumb :pageTitle="'Shipments'" />

    <!-- Filter Bar -->
    <div
      class="flex flex-wrap items-center gap-3 p-4 bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700">
      <div class="flex items-center gap-2">
        <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Status:</label>
        <select v-model="statusFilter" @change="onStatusChange"
          class="h-9 rounded-lg border border-gray-300 bg-white px-3 py-1 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200">
          <option value="">All</option>
          <option v-for="status in statusOptions" :key="status.id" :value="status.id">
            {{ status.name }}
          </option>
        </select>
      </div>
      <button @click="clearFilters" class="text-sm text-brand-600 hover:text-brand-700 dark:text-brand-400">
        Clear
      </button>

      <!-- ✅ Resync all vouchers -->
      <button type="button" @click="resyncAll" :disabled="resyncing"
        class="text-sm font-medium px-4 py-1.5 rounded-lg border border-amber-300 bg-amber-50 text-amber-700 hover:bg-amber-100 disabled:opacity-50 dark:border-amber-400/30 dark:bg-amber-400/10 dark:text-amber-300 dark:hover:bg-amber-400/20 transition-colors">
        <span v-if="resyncing" class="inline-block animate-spin mr-1">⟳</span>
        {{ resyncing ? 'Resyncing…' : 'Resync all vouchers' }}
      </button>

      <!-- ✅ Toggle Trashed Button -->
      <button @click="toggleTrashed" class="ml-auto text-sm font-medium px-4 py-1.5 rounded-lg border transition-colors"
        :class="showTrashed
          ? 'bg-red-50 text-red-600 border-red-200 hover:bg-red-100 dark:bg-red-900/20 dark:text-red-400 dark:border-red-800'
          : 'bg-gray-50 text-gray-600 border-gray-200 hover:bg-gray-100 dark:bg-gray-800 dark:text-gray-300 dark:border-gray-700'">
        {{ showTrashed ? '← View Active Shipments' : 'View Deleted Shipments →' }}
      </button>
    </div>

    <!-- Bulk Actions Bar -->
    <div v-if="selectedIds.length > 0"
      class="flex flex-wrap items-center gap-3 p-4 bg-brand-50 dark:bg-brand-900/20 rounded-xl border border-brand-200 dark:border-brand-800">
      <span class="text-sm font-medium text-brand-700 dark:text-brand-300">
        {{ selectedIds.length }} shipment(s) selected
      </span>
      <div class="flex items-center gap-2">
        <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Change Status:</label>
        <select v-model="bulkStatusId"
          class="h-9 rounded-lg border border-gray-300 bg-white px-3 py-1 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200">
          <option value="">Select status</option>
          <option v-for="status in statusOptions" :key="status.id" :value="status.id">
            {{ status.name }}
          </option>
        </select>
        <button @click="applyBulkStatus" :disabled="!bulkStatusId || bulkUpdating"
          class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-brand-600 px-4 text-sm font-medium text-white shadow-sm transition hover:bg-brand-700 active:scale-[0.98] disabled:opacity-50 disabled:cursor-not-allowed">
          <span v-if="bulkUpdating" class="inline-block animate-spin mr-1">⟳</span>
          Apply
        </button>
        <button @click="clearSelection"
          class="text-sm text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200">
          Clear Selection
        </button>
      </div>
    </div>

    <DataTable :store="shipmentStore" :columns="columns" title="All Shipments" addButtonLabel="New Shipment"
      :modalComponent="ShipmentFormModal" :selfSaving="true" @saved="handleSaved">

      <template #header-start>
        <th class="border-b border-gray-100 px-5 py-3 text-left dark:border-white/[0.06]">
          <input type="checkbox" :checked="isAllSelected" @change="toggleSelectAll"
            class="h-4 w-4 rounded border-gray-300 text-brand-600 focus:ring-brand-500 dark:border-gray-600 dark:bg-gray-700" />
        </th>
      </template>

      <template #row-start="{ item }">
        <td class="px-5 py-3.5">
          <input type="checkbox" :checked="isSelected(item.id)" @change="toggleSelect(item.id)"
            class="h-4 w-4 rounded border-gray-300 text-brand-600 focus:ring-brand-500 dark:border-gray-600 dark:bg-gray-700" />
        </td>
      </template>

      <template #actions="{ item, edit }">
        <div class="flex items-center justify-end gap-0.5">
          <router-link :to="`/admin/shipments/${item.id}`"
            class="flex h-8 w-8 items-center justify-center rounded-lg text-gray-400 transition hover:bg-blue-50 hover:text-blue-600 dark:hover:bg-blue-500/10 dark:hover:text-blue-400"
            title="View Details">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" />
              <circle cx="12" cy="12" r="3" />
            </svg>
          </router-link>

          <button v-if="!showTrashed" @click="edit(item)"
            class="flex h-8 w-8 items-center justify-center rounded-lg text-gray-400 transition hover:bg-brand-50 hover:text-brand-600 dark:hover:bg-brand-500/10 dark:hover:text-brand-400"
            title="Edit">
            <svg width="16" height="16" viewBox="0 0 21 21" fill="none">
              <path fill-rule="evenodd" clip-rule="evenodd"
                d="M17.0911 3.53206C16.2124 2.65338 14.7878 2.65338 13.9091 3.53206L5.6074 11.8337C5.29899 12.1421 5.08687 12.5335 4.99684 12.9603L4.26177 16.445C4.20943 16.6931 4.286 16.9508 4.46529 17.1301C4.64458 17.3094 4.90232 17.3859 5.15042 17.3336L8.63507 16.5985C9.06184 16.5085 9.45324 16.2964 9.76165 15.988L18.0633 7.68631C18.942 6.80763 18.942 5.38301 18.0633 4.50433L17.0911 3.53206ZM14.9697 4.59272C15.2626 4.29982 15.7375 4.29982 16.0304 4.59272L17.0027 5.56499C17.2956 5.85788 17.2956 6.33276 17.0027 6.62565L16.1043 7.52402L14.0714 5.49109L14.9697 4.59272ZM13.0107 6.55175L6.66806 12.8944C6.56526 12.9972 6.49455 13.1277 6.46454 13.2699L5.96704 15.6283L8.32547 15.1308C8.46772 15.1008 8.59819 15.0301 8.70099 14.9273L15.0436 8.58468L13.0107 6.55175Z"
                fill="currentColor" />
            </svg>
          </button>

          <button v-if="!showTrashed" @click="handleDelete(item.id)"
            class="flex h-8 w-8 items-center justify-center rounded-lg text-gray-400 transition hover:bg-red-50 hover:text-red-500 dark:hover:bg-red-500/10 dark:hover:text-red-400"
            title="Delete">
            <svg width="16" height="16" viewBox="0 0 21 21" fill="none">
              <path fill-rule="evenodd" clip-rule="evenodd"
                d="M7.04142 4.29199C7.04142 3.04935 8.04878 2.04199 9.29142 2.04199H11.7081C12.9507 2.04199 13.9581 3.04935 13.9581 4.29199V4.54199H16.1252H17.166C17.5802 4.54199 17.916 4.87778 17.916 5.29199C17.916 5.70621 17.5802 6.04199 17.166 6.04199H16.8752V8.74687V13.7469V16.7087C16.8752 17.9513 15.8678 18.9587 14.6252 18.9587H6.37516C5.13252 18.9587 4.12516 17.9513 4.12516 16.7087V13.7469V8.74687V6.04199H3.8335C3.41928 6.04199 3.0835 5.70621 3.0835 5.29199C3.0835 4.87778 3.41928 4.54199 3.8335 4.54199H4.87516H7.04142V4.29199ZM15.3752 13.7469V8.74687V6.04199H13.9581H13.2081H7.79142H7.04142H5.62516V8.74687V13.7469V16.7087C5.62516 17.1229 5.96095 17.4587 6.37516 17.4587H14.6252C15.0394 17.4587 15.3752 17.1229 15.3752 16.7087V13.7469ZM8.54142 4.54199H12.4581V4.29199C12.4581 3.87778 12.1223 3.54199 11.7081 3.54199H9.29142C8.87721 3.54199 8.54142 3.87778 8.54142 4.29199V4.54199ZM8.8335 8.50033C9.24771 8.50033 9.5835 8.83611 9.5835 9.25033V14.2503C9.5835 14.6645 9.24771 15.0003 8.8335 15.0003C8.41928 15.0003 8.0835 14.6645 8.0835 14.2503V9.25033C8.0835 8.83611 8.41928 8.50033 8.8335 8.50033ZM12.9168 9.25033C12.9168 8.83611 12.581 8.50033 12.1668 8.50033C11.7526 8.50033 11.4168 8.83611 11.4168 9.25033V14.2503C11.4168 14.6645 11.7526 15.0003 12.1668 15.0003C12.581 15.0003 12.9168 14.6645 12.9168 14.2503V9.25033Z"
                fill="currentColor" />
            </svg>
          </button>

          <button v-if="showTrashed" @click="handleRestore(item.id)"
            class="flex h-8 w-8 items-center justify-center rounded-lg text-emerald-500 transition hover:bg-emerald-50 dark:hover:bg-emerald-500/10 dark:hover:text-emerald-400"
            title="Restore">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round"
                d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
            </svg>
          </button>
        </div>
      </template>

      <template #cell-status="{ item }">
        <div v-if="!showTrashed"
          class="relative inline-flex items-center max-w-[120px] rounded-full transition-colors focus-within:ring-2 focus-within:ring-brand-500 focus-within:ring-offset-1 dark:focus-within:ring-offset-gray-900"
          :class="statusBadgeClass(item.shipment_status?.name || '')">
          <select :value="item.shipment_status_id"
            @change="updateStatus(item, Number(($event.target as HTMLSelectElement).value))"
            class="w-full cursor-pointer appearance-none truncate bg-transparent border-0 pl-2.5 pr-6 py-1 text-xs font-medium text-inherit focus:outline-none">
            <option v-for="status in statusOptions" :key="status.id" :value="status.id"
              class="bg-white text-gray-800 dark:bg-gray-800 dark:text-white">
              {{ status.name }}
            </option>
          </select>

          <svg class="pointer-events-none absolute right-1.5 top-1/2 -translate-y-1/2 w-3 h-3 opacity-70"
            viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd"
              d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"
              clip-rule="evenodd" />
          </svg>
        </div>

        <span v-else
          class="inline-flex items-center gap-1.5 max-w-[120px] truncate rounded-full px-2.5 py-0.5 text-xs font-medium"
          :class="statusBadgeClass(item.shipment_status?.name || '')">
          <span class="h-1.5 w-1.5 flex-shrink-0 rounded-full"
            :class="statusDotClass(item.shipment_status?.name || '')"></span>
          <span class="truncate">{{ item.shipment_status?.name || 'Unknown' }}</span>
        </span>
      </template>

      <template #cell-total="{ item }">
        <span class="font-mono">{{ formatCurrency(item.total) }}</span>
      </template>
      <template #cell-cod="{ item }">
        <span class="font-mono text-sm font-medium" :class="Number(item.receivable_cod) > 0
          ? 'text-red-600 dark:text-red-400'
          : 'text-green-600 dark:text-green-400'">
          {{ formatCurrency(item.receivable_cod) }}
        </span>
      </template>

      <template #cell-user="{ item }">
        {{ item.user?.name || 'N/A' }}
      </template>
    </DataTable>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted, computed } from 'vue'
import api from '@/services/api'
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'
import DataTable from '@/components/common/DataTable.vue'
import ShipmentFormModal from '@/components/admin/ShipmentFormModal.vue'
import { useShipmentStore } from '@/stores/shipmentStore'
import { useShipmentStatusStore } from '@/stores/shipmentStatusStore'
import type { ColumnDefinition } from '@/types/table'
import { useToastStore } from '@/stores/toastStore'

const shipmentStore = useShipmentStore()
const statusStore = useShipmentStatusStore()
const toastStore = useToastStore()

const statusOptions = ref<{ id: number; name: string }[]>([])
const statusFilter = ref('')
const showTrashed = ref(false)

// Selection state
const selectedIds = ref<number[]>([])
const bulkStatusId = ref<number | string>('')
const bulkUpdating = ref(false)

// ✅ Resync all state
const resyncing = ref(false)

const columns: ColumnDefinition[] = [
  { key: 'shipment_code', label: 'Shipment Code' },
  { key: 'user', label: 'User' },
  { key: 'total', label: 'Total' },
  { key: 'status', label: 'Status' },
  { key: 'cod', label: 'COD Amount' },
]

// ✅ Resync all vouchers — one-click fix for missing COGS, revenue, purchase vouchers
const resyncAll = async () => {
  if (resyncing.value) return
  if (!confirm(
    'Recreate any missing vouchers for every shipment?\n\nThis will:\n' +
    '• Fill in missing COGS / revenue / purchase vouchers\n' +
    '• Recalculate receivable_cod for every shipment\n\n' +
    'Safe to run multiple times — no duplicates.'
  )) return

  resyncing.value = true
  try {
    const res = await api.post('/admin/shipments/resync-all')
    const { fixed = 0, errors = 0 } = res.data || {}
    if (errors === 0) {
      toastStore.success(res.data.message || `All ${fixed} shipment(s) resynced`)
    } else {
      toastStore.error(`Fixed ${fixed}, failed ${errors}. Check logs.`)
    }
    // Reload the list
    await shipmentStore.fetchItems(shipmentStore.pagination?.current_page || 1, { trashed: showTrashed.value })
  } catch (err: any) {
    toastStore.error(err?.response?.data?.message || 'Resync failed')
  } finally {
    resyncing.value = false
  }
}

const toggleTrashed = () => {
  showTrashed.value = !showTrashed.value
  shipmentStore.fetchItems(1, { trashed: showTrashed.value })
  clearSelection()
}

const handleDelete = async (id: number) => {
  const password = window.prompt(
    '⚠️ WARNING: This will soft-delete the shipment and all its payments/vouchers.\n\nPlease enter the Admin Password to confirm:'
  )
  if (password === null) return
  if (!password.trim()) {
    alert('Password is required to delete.')
    return
  }

  try {
    await shipmentStore.delete(id, password)
    toastStore.success('Shipment deleted successfully')
    await shipmentStore.fetchItems(shipmentStore.pagination?.current_page || 1, { trashed: showTrashed.value })
  } catch (error: any) {
    alert(error.response?.data?.message || 'Failed to delete shipment')
  }
}

const handleRestore = async (id: number) => {
  try {
    await shipmentStore.restore(id)
    toastStore.success('Shipment restored successfully')
    await shipmentStore.fetchItems(shipmentStore.pagination?.current_page || 1, { trashed: showTrashed.value })
  } catch (error: any) {
    alert(error.response?.data?.message || 'Failed to restore shipment')
  }
}

const handleSaved = async () => {
  await shipmentStore.fetchItems(shipmentStore.pagination?.current_page || 1, { trashed: showTrashed.value })
}

const onStatusChange = () => {
  shipmentStore.fetchItems(1, {
    status_id: statusFilter.value || undefined,
    trashed: showTrashed.value,
  })
}

const clearFilters = () => {
  statusFilter.value = ''
  shipmentStore.fetchItems(1, { trashed: showTrashed.value })
}

const isSelected = (id: number) => selectedIds.value.includes(id)

const toggleSelect = (id: number) => {
  const i = selectedIds.value.indexOf(id)
  if (i === -1) selectedIds.value.push(id)
  else selectedIds.value.splice(i, 1)
}

const isAllSelected = computed(() =>
  shipmentStore.items.length > 0 && selectedIds.value.length === shipmentStore.items.length
)

const toggleSelectAll = () => {
  if (isAllSelected.value) selectedIds.value = []
  else selectedIds.value = shipmentStore.items.map((i: any) => i.id)
}

const clearSelection = () => { selectedIds.value = [] }

const updateStatus = async (item: any, statusId: number) => {
  if (!statusId) return
  if (statusId === item.shipment_status_id) return

  const previousId = item.shipment_status_id
  const previousStatus = item.shipment_status

  const statusObj = statusOptions.value.find(s => s.id === statusId)
  item.shipment_status_id = statusId
  if (statusObj) item.shipment_status = { ...(item.shipment_status || {}), ...statusObj }

  try {
    await shipmentStore.update(item.id, { shipment_status_id: statusId } as any, [], [])
    toastStore.success('Status updated')
  } catch (error: any) {
    item.shipment_status_id = previousId
    item.shipment_status = previousStatus
    alert(error.response?.data?.message || 'Failed to update status')
  }
}

const applyBulkStatus = async () => {
  if (!bulkStatusId.value || !selectedIds.value.length) return
  bulkUpdating.value = true
  try {
    await Promise.all(
      selectedIds.value.map(id =>
        shipmentStore.update(id, { shipment_status_id: Number(bulkStatusId.value) } as any, [], [])
      )
    )
    toastStore.success(`${selectedIds.value.length} shipment(s) updated`)
    clearSelection()
    bulkStatusId.value = ''
    await shipmentStore.fetchItems(1, { trashed: showTrashed.value })
  } catch (error: any) {
    alert(error.response?.data?.message || 'Failed to update statuses')
  } finally {
    bulkUpdating.value = false
  }
}

const formatCurrency = (val: any) =>
  `PKR ${Number(val || 0).toLocaleString('en-PK', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`

const statusBadgeClass = (name: string) => {
  const n = (name || '').toLowerCase()
  if (n.includes('delivered')) return 'bg-green-50 text-green-700 dark:bg-green-500/10 dark:text-green-400'
  if (n.includes('cancel')) return 'bg-red-50 text-red-700 dark:bg-red-500/10 dark:text-red-400'
  if (n.includes('transit') || n.includes('shipped')) return 'bg-blue-50 text-blue-700 dark:bg-blue-500/10 dark:text-blue-400'
  if (n.includes('pending')) return 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-400'
  return 'bg-gray-100 text-gray-700 dark:bg-gray-700/50 dark:text-gray-300'
}

const statusDotClass = (name: string) => {
  const n = (name || '').toLowerCase()
  if (n.includes('delivered')) return 'bg-green-500'
  if (n.includes('cancel')) return 'bg-red-500'
  if (n.includes('transit') || n.includes('shipped')) return 'bg-blue-500'
  if (n.includes('pending')) return 'bg-amber-500'
  return 'bg-gray-500'
}

onMounted(async () => {
  await statusStore.fetchItems(1, { per_page: 100 })
  statusOptions.value = statusStore.items
  await shipmentStore.fetchItems(1, { trashed: showTrashed.value })
})
</script>
