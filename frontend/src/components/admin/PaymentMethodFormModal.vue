<template>
  <FormModal :isOpen="isOpen" :title="formData.id ? 'Edit Payment Method' : 'Add Payment Method'"
    :subtitle="formData.id ? 'Update the payment method details below.' : 'Link a payment method to a real asset account.'"
    :saveLabel="formData.id ? 'Update' : 'Create'" @close="close" @save="save">
    <template #fields>
      <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <!-- Name -->
        <div class="sm:col-span-2">
          <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
            Name <span class="text-red-500">*</span>
          </label>
          <input v-model="formData.name" type="text" placeholder="e.g. MCB Bank Transfer, Petty Cash"
            class="dark:bg-dark-900 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90" />
        </div>

        <!-- Linked asset account (required) -->
        <div class="sm:col-span-2">
          <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
            Linked Asset Account <span class="text-red-500">*</span>
            <span class="text-xs text-gray-400">(money lands here in vouchers and the ledger)</span>
          </label>
          <select v-model="formData.account_id" required
            class="dark:bg-dark-900 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
            :disabled="accountsLoading">
            <option :value="null">{{ accountsLoading ? 'Loading…' : '— Select an asset account —' }}</option>
            <option v-for="account in accounts" :key="account.id" :value="account.id">
              {{ account.name }}<template v-if="account.code"> ({{ account.code }})</template>
            </option>
          </select>
          <p v-if="!accounts.length && !accountsLoading" class="mt-1 text-xs text-amber-600 dark:text-amber-400">
            No asset accounts exist. Create one under Admin → Accounts first.
          </p>
        </div>

        <!-- Status -->
        <div>
          <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Status</label>
          <select v-model="formData.status"
            class="dark:bg-dark-900 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
            <option :value="true">Active</option>
            <option :value="false">Inactive</option>
          </select>
        </div>
      </div>
    </template>
  </FormModal>
</template>

<script setup lang="ts">
import { ref, watch, onMounted } from 'vue'
import FormModal from '@/components/common/FormModal.vue'
import type { PaymentMethod } from '@/stores/paymentMethodStore'
import { useAccountStore } from '@/stores/accountStore'

const props = defineProps<{ isOpen: boolean; initialData?: PaymentMethod | null }>()
const emit = defineEmits<{
  (e: 'close'): void
  (e: 'save', data: Partial<PaymentMethod>): void
}>()

const accountStore = useAccountStore()
const accounts = ref<any[]>([])
const accountsLoading = ref(false)

const formData = ref<Partial<PaymentMethod>>({ name: '', account_id: null, status: true })

const emptyForm = (): Partial<PaymentMethod> => ({ name: '', account_id: null, status: true })

// Load ASSET accounts only
async function fetchAssetAccounts() {
  accountsLoading.value = true
  try {
    await accountStore.fetchItems(1, { per_page: 500 })
    accounts.value = accountStore.items.filter(
      (a: any) => String(a.acc_class || '').toLowerCase() === 'assets'
    )
  } catch (err) {
    console.error('Failed to fetch accounts:', err)
  } finally {
    accountsLoading.value = false
  }
}

watch(
  () => props.initialData,
  (newVal) => {
    formData.value = newVal
      ? { ...newVal, status: !!newVal.status, account_id: newVal.account_id ?? null }
      : emptyForm()
  },
  { immediate: true }
)

watch(
  () => props.isOpen,
  (open) => {
    if (!open) formData.value = emptyForm()
    else fetchAssetAccounts()
  }
)

const close = () => emit('close')
const save = () => {
  if (!formData.value.name?.trim()) {
    alert('Name is required.')
    return
  }
  if (!formData.value.account_id) {
    alert('Linked asset account is required — vouchers cannot post without it.')
    return
  }
  emit('save', formData.value)
}

onMounted(fetchAssetAccounts)
</script>
