<template>
  <div class="space-y-6">
    <PageBreadcrumb :pageTitle="'Business Settings'" />

    <div class="rounded-2xl border border-[#E7E3D6] bg-white p-6 shadow-sm dark:border-white/10 dark:bg-[#0F1B3D]">
      <div class="mb-5">
        <h2 class="text-lg font-semibold text-[#0F1B3D] dark:text-white">Item Purchase Account</h2>
        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
          This is the bank / cash account the company pays the supplier from when buying items.
          All new "By Company" purchase vouchers will credit this account.
          Changing it here affects every future purchase — no need to touch each shipment.
        </p>
      </div>

      <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
        <div>
          <label class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-300">
            Purchase account
          </label>
          <select v-model.number="form.item_purchase_account_id"
            class="h-11 w-full rounded-lg border border-[#DEDACB] bg-white px-3 text-sm outline-none focus:border-[#0F1B3D] focus:ring-4 focus:ring-[#0F1B3D]/10 dark:border-white/10 dark:bg-white/[0.04] dark:text-white dark:focus:border-amber-400">
            <option :value="null">— No account selected —</option>
            <option v-for="acc in assetAccounts" :key="acc.id" :value="acc.id">
              {{ acc.name }}<template v-if="acc.code"> ({{ acc.code }})</template>
            </option>
          </select>
          <p v-if="!assetAccounts.length" class="mt-1 text-xs text-amber-600 dark:text-amber-400">
            No asset accounts found. Create one under Admin → Accounts first.
          </p>
        </div>
      </div>

      <div class="mt-6 flex justify-end gap-3">
        <button type="button" @click="reset" :disabled="saving"
          class="rounded-lg border border-[#DEDACB] px-4 py-2 text-sm font-medium text-slate-700 hover:bg-[#F6F4EE] disabled:opacity-50 dark:border-white/10 dark:text-slate-300 dark:hover:bg-white/[0.06]">
          Reset
        </button>
        <button type="button" @click="save" :disabled="saving"
          class="inline-flex items-center gap-2 rounded-lg bg-[#0F1B3D] px-5 py-2 text-sm font-semibold text-white hover:bg-[#16265A] disabled:opacity-50 dark:bg-amber-400 dark:text-[#0A1330] dark:hover:bg-amber-300">
          <svg v-if="saving" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z" />
          </svg>
          {{ saving ? 'Saving…' : 'Save Settings' }}
        </button>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'
import { useAccountStore } from '@/stores/accountStore'
import { useToast } from '@/composables/useToast'
import api from '@/services/api'

const accountStore = useAccountStore()
const toast = useToast()

const assetAccounts = ref<any[]>([])
const form = ref({
  item_purchase_account_id: null as number | null,
})
const saving = ref(false)

async function load() {
  await accountStore.fetchItems(1, { per_page: 500 })
  assetAccounts.value = accountStore.items.filter(
    (a: any) => String(a.acc_class).toLowerCase() === 'assets' && a.is_active
  )

  try {
    const res = await api.get('/admin/settings')
    form.value.item_purchase_account_id =
      res.data?.item_purchase_account_id ? Number(res.data.item_purchase_account_id) : null
  } catch (e) {
    console.warn('Failed to load settings', e)
  }
}

function reset() {
  form.value.item_purchase_account_id = null
}

async function save() {
  if (saving.value) return
  saving.value = true
  try {
    await api.put('/admin/settings', {
      item_purchase_account_id: form.value.item_purchase_account_id,
    })
    toast.success('Settings saved')
  } catch (err: any) {
    toast.error(err?.response?.data?.message || 'Failed to save settings')
  } finally {
    saving.value = false
  }
}

onMounted(load)
</script>
