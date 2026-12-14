<template>
  <div class="space-y-6">
    <PageBreadcrumb :pageTitle="'Chart of Accounts'" />

    <!-- Toolbar -->
    <div class="flex flex-wrap items-center justify-end gap-2">
      <button type="button" @click="isTransferOpen = true"
        class="inline-flex items-center gap-2 rounded-lg border border-[#0F1B3D] px-4 py-2 text-sm font-semibold text-[#0F1B3D] transition hover:bg-[#0F1B3D] hover:text-white dark:border-amber-400 dark:text-amber-300 dark:hover:bg-amber-400 dark:hover:text-[#0A1330]">
        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
          <path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
        </svg>
        Transfer Between Accounts
      </button>
    </div>

    <DataTable :store="accountStore" :columns="columns" title="Accounts" addButtonLabel="Add Account"
      :modalComponent="AccountFormModal" />

    <AccountTransferModal :is-open="isTransferOpen" @close="isTransferOpen = false" @saved="onTransferSaved" />
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'
import DataTable from '@/components/common/DataTable.vue'
import AccountFormModal from '@/components/admin/AccountFormModal.vue'
import AccountTransferModal from '@/components/admin/AccountTransferModal.vue'
import { useAccountStore } from '@/stores/accountStore'
import { useToast } from '@/composables/useToast'
import type { ColumnDefinition } from '@/types/table'

const accountStore = useAccountStore()
const toast = useToast()

const isTransferOpen = ref(false)

const columns: ColumnDefinition[] = [
  { key: 'code', label: 'Code' },
  { key: 'name', label: 'Name' },
  { key: 'acc_class', label: 'Class' },
  { key: 'nature', label: 'Nature' },
  { key: 'ownership', label: 'Ownership' },
  { key: 'pandlcategory', label: 'P&L Category' },
  {
    key: 'is_active',
    label: 'Status',
    format: (value: boolean) => (value ? 'Active' : 'Inactive'),
  },
]

function onTransferSaved(payload: { voucher_no?: string }) {
  // Account list doesn't display balances, but refresh defensively in case
  // a future column is added. The voucher itself is already in the ledger.
  accountStore.fetchItems(1)
  if (payload?.voucher_no) {
    toast.success(`Transfer recorded · Voucher ${payload.voucher_no}`)
  } else {
    toast.success('Transfer recorded')
  }
}

onMounted(() => {
  accountStore.fetchItems(1)
})
</script>
