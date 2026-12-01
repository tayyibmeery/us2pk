<template>
  <div class="space-y-6">
    <PageBreadcrumb :pageTitle="'Users'" />
    <DataTable :store="userStore" :columns="columns" title="Users" addButtonLabel="Add User"
      :modalComponent="UserFormModal" hideDelete>
      <!-- Name -->
      <template #cell-name="{ item }">
        <div class="flex max-w-[200px] items-center gap-3">
          <TruncateTooltip :text="item.name" :limit="30" class="font-medium text-gray-800 dark:text-white" />
        </div>
      </template>

      <!-- Email -->
      <template #cell-email="{ item }">
        <TruncateTooltip :text="item.email" :limit="30" class="text-gray-600 dark:text-gray-300" />
      </template>

      <!-- Address -->
      <template #cell-address="{ item }">
        <TruncateTooltip :text="item.address" :limit="30" class="text-gray-600 dark:text-gray-300" />
      </template>

      <!-- Status -->
      <template #cell-status="{ item }">
        <div class="flex items-center gap-2">
          <span
            class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-medium capitalize"
            :class="statusStyles[item.status as keyof typeof statusStyles]?.badge">
            <span class="h-1.5 w-1.5 rounded-full"
              :class="statusStyles[item.status as keyof typeof statusStyles]?.dot"></span>
            {{ item.status }}
          </span>

          <select :value="item.status" @change="updateStatus(item.id, ($event.target as HTMLSelectElement).value)"
            class="h-7 cursor-pointer rounded-md border border-gray-200 bg-white px-1.5 text-xs text-gray-600 transition hover:border-gray-300 focus:border-brand-300 focus:outline-none focus:ring-2 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
            <option value="pending">Pending</option>
            <option value="verified">Verified</option>
            <option value="approved">Approved</option>
          </select>
        </div>
      </template>

      <!-- PCode -->
      <template #cell-pcode="{ item }">
        <span
          class="inline-flex items-center rounded-md bg-gray-100 px-2 py-0.5 font-mono text-xs text-gray-600 dark:bg-gray-800 dark:text-gray-300">
          {{ item.pcode || '—' }}
        </span>
      </template>

      <!-- City -->
      <template #cell-city="{ item }">
        <span class="text-sm text-gray-600 dark:text-gray-300">{{ item.city?.city_name || 'N/A' }}</span>
      </template>

      <!-- Phone (truncate in case of long numbers) -->
      <template #cell-phone="{ item }">
        <TruncateTooltip :text="item.phone" :limit="30" class="text-gray-600 dark:text-gray-300" />
      </template>
    </DataTable>
  </div>
</template>

<script setup lang="ts">
import { onMounted } from 'vue'
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'
import DataTable from '@/components/common/DataTable.vue'
import TruncateTooltip from '@/components/common/TruncateTooltip.vue'

import UserFormModal from '@/components/admin/UserFormModal.vue'
import { useUserStore } from '@/stores/userStore'
import type { ColumnDefinition } from '@/types/table'

const userStore = useUserStore()

const statusStyles = {
  pending: { badge: 'bg-yellow-50 text-yellow-700 dark:bg-yellow-500/10 dark:text-yellow-400', dot: 'bg-yellow-500' },
  verified: { badge: 'bg-blue-50 text-blue-700 dark:bg-blue-500/10 dark:text-blue-400', dot: 'bg-blue-500' },
  approved: { badge: 'bg-green-50 text-green-700 dark:bg-green-500/10 dark:text-green-400', dot: 'bg-green-500' },
}

const columns: ColumnDefinition[] = [
  { key: 'pcode', label: 'PCode' },
  { key: 'name', label: 'Name' },
  { key: 'email', label: 'Email' },
  { key: 'address', label: 'Address' },
  { key: 'city', label: 'City' },
  { key: 'phone', label: 'Phone #' },
  { key: 'status', label: 'Status' },
  {
    key: 'created_at',
    label: 'Dated',
    format: (value: string) =>
      new Date(value).toLocaleDateString('en-US', { day: '2-digit', month: 'short', year: 'numeric' }),
  },
]

const updateStatus = async (userId: number, status: string) => {
  try {
    await userStore.updateStatus(userId, status)
  } catch (error) {
    console.error('Status update failed:', error)
  }
}

onMounted(() => {
  userStore.fetchItems(1)
})
</script>
