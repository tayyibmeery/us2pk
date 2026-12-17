<template>
  <FormModal :isOpen="isOpen" :title="`${owner?.name || 'Owner'}'s Ledger`"
    subtitle="Capital, profit allocations and drawings." saveLabel="Add Transaction" cancelLabel="Close"
    :loading="savingTx" @close="close" @save="submitTransaction">

    <template #fields>
      <!-- Summary cards -->
      <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div v-for="card in summaryCards" :key="card.label"
          class="rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-gray-700 dark:bg-gray-800/50">
          <p class="text-xs uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ card.label }}</p>
          <p :class="['text-xl font-bold', card.tone]">{{ card.value }}</p>
        </div>
      </div>

      <!-- Add Transaction -->
      <div
        class="mb-6 rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800/30">
        <h4 class="mb-4 text-sm font-medium text-gray-700 dark:text-gray-300">Add a Transaction</h4>
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
          <div>
            <label :class="labelClass">Type <span class="text-red-500">*</span></label>
            <select v-model="newTx.type" :class="selectClass">
              <option value="capital_in">Capital Given (In)</option>
              <option value="drawing">Cash Withdrawal (Out)</option>
            </select>
          </div>

          <div>
            <label :class="labelClass">Amount (PKR) <span class="text-red-500">*</span></label>
            <input v-model.number="newTx.amount" type="number" step="0.01" min="0" placeholder="0.00"
              :class="inputClass" />
          </div>

          <div>
            <label :class="labelClass">
              {{ newTx.type === 'capital_in' ? 'Received into account' : 'Paid from account' }}
              <span class="text-red-500">*</span>
            </label>
            <select v-model.number="newTx.account_id" :class="selectClass">
              <option :value="null">{{ assetAccounts.length ? '— Select a real account —' : 'No asset accounts found' }}
              </option>
              <option v-for="acc in assetAccounts" :key="acc.id" :value="acc.id">
                {{ acc.name }}<template v-if="acc.code"> ({{ acc.code }})</template>
              </option>
            </select>
            <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
              {{ newTx.type === 'capital_in'
                ? 'Where the owner transferred the money in (bank, cash).'
                : 'Where the money was paid out from.' }}
            </p>
          </div>

          <div>
            <label :class="labelClass">Date <span class="text-red-500">*</span></label>
            <div class="relative">
              <input ref="txDateInput" v-model="newTx.date" type="text" placeholder="Select date" readonly
                :class="[inputClass, 'appearance-none bg-none pr-11']" />
              <span
                class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-gray-500 dark:text-gray-400">
                <svg class="fill-current" width="20" height="20" viewBox="0 0 20 20" fill="none">
                  <path fill-rule="evenodd" clip-rule="evenodd"
                    d="M6.66659 1.5415C7.0808 1.5415 7.41658 1.87729 7.41658 2.2915V2.99984H12.5833V2.2915C12.5833 1.87729 12.919 1.5415 13.3333 1.5415C13.7475 1.5415 14.0833 1.87729 14.0833 2.2915V2.99984L15.4166 2.99984C16.5212 2.99984 17.4166 3.89527 17.4166 4.99984V7.49984V15.8332C17.4166 16.9377 16.5212 17.8332 15.4166 17.8332H4.58325C3.47868 17.8332 2.58325 16.9377 2.58325 15.8332V7.49984V4.99984C2.58325 3.89527 3.47868 2.99984 4.58325 2.99984L5.91659 2.99984V2.2915C5.91659 1.87729 6.25237 1.5415 6.66659 1.5415ZM6.66659 4.49984H4.58325C4.30711 4.49984 4.08325 4.7237 4.08325 4.99984V6.74984H15.9166V4.99984C15.9166 4.7237 15.6927 4.49984 15.4166 4.49984H13.3333H6.66659ZM15.9166 8.24984H4.08325V15.8332C4.08325 16.1093 4.30711 16.3332 4.58325 16.3332H15.4166C15.6927 16.3332 15.9166 16.1093 15.9166 15.8332V8.24984Z"
                    fill="currentColor" />
                </svg>
              </span>
            </div>
          </div>

          <div class="sm:col-span-2">
            <label :class="labelClass">Notes / Reference</label>
            <input v-model="newTx.notes" type="text" placeholder="Optional note" :class="inputClass" />
          </div>
        </div>

        <p class="mt-3 text-[11px] text-slate-500 dark:text-slate-400">
          💡 Profit distributions are recorded automatically from <strong>Owners → Distribute Profit</strong>
          (Retained Earnings → Owner's Equity). When owners actually withdraw cash, use a
          <em>Cash Withdrawal</em> here to pick the account.
        </p>
      </div>

      <!-- History -->
      <h4 class="mb-3 text-sm font-medium text-gray-700 dark:text-gray-300">Transaction History</h4>
      <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-800/30">
        <table class="min-w-full text-sm">
          <thead class="border-b border-gray-200 bg-gray-100 dark:border-gray-700 dark:bg-gray-800">
            <tr>
              <th :class="[thClass, 'text-left']">Date</th>
              <th :class="[thClass, 'text-left']">Type</th>
              <th :class="[thClass, 'text-left']">Account</th>
              <th :class="[thClass, 'text-left']">Notes</th>
              <th :class="[thClass, 'text-right']">Amount (PKR)</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="tx in transactions" :key="tx.id"
              class="border-b border-gray-100 transition hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-800/50">
              <td class="px-4 py-3 text-gray-700 dark:text-gray-300">{{ formatDate(tx.date) }}</td>
              <td class="px-4 py-3">
                <span
                  :class="['inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium', typeMeta(tx.type).badge]">
                  <span :class="['h-1.5 w-1.5 rounded-full', typeMeta(tx.type).dot]"></span>
                  {{ typeMeta(tx.type).label }}
                </span>
              </td>
              <td class="px-4 py-3 text-gray-600 dark:text-gray-400">
                {{ tx.account?.name || (tx.type === 'profit_distribution' ? '— (equity)' : '—') }}
              </td>
              <td class="max-w-xs truncate px-4 py-3 text-gray-600 dark:text-gray-400" :title="tx.notes || ''">
                {{ tx.notes || '—' }}
              </td>
              <td
                :class="['px-4 py-3 text-right font-medium', isPositiveType(tx.type) ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400']">
                {{ isPositiveType(tx.type) ? '+' : '-' }} {{ pkr(tx.amount) }}
              </td>
            </tr>
            <tr v-if="loadingTx">
              <td colspan="5" class="py-6 text-center text-gray-400 dark:text-gray-500">Loading transactions…</td>
            </tr>
            <tr v-else-if="!transactions.length">
              <td colspan="5" class="py-6 text-center text-gray-400 dark:text-gray-500">No transactions recorded yet.
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </template>
  </FormModal>
</template>

<script setup lang="ts">
import { ref, computed, watch, onUnmounted } from 'vue'
import flatpickr from 'flatpickr'
import 'flatpickr/dist/flatpickr.css'
import FormModal from '@/components/common/FormModal.vue'
import { useOwnerStore, type Owner, type OwnerTransaction } from '@/stores/ownerStore'
import { useAccountStore } from '@/stores/accountStore'
import { pkr } from '@/utils/chartFormat'
import { useToast } from '@/composables/useToast'

const props = defineProps<{ isOpen: boolean; owner: Owner | null }>()
const emit = defineEmits<{ (e: 'close'): void }>()

const store = useOwnerStore()
const accountStore = useAccountStore()
const toast = useToast()

const labelClass = 'mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400'
const inputClass =
  'dark:bg-dark-900 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30'
const selectClass =
  'dark:bg-dark-900 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90'
const thClass = 'px-4 py-3 text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400'

const today = () => new Date().toISOString().split('T')[0]

const transactions = ref<OwnerTransaction[]>([])
const loadingTx = ref(false)
const savingTx = ref(false)
const assetAccounts = ref<any[]>([])

const newTx = ref({
  type: 'capital_in' as 'capital_in' | 'drawing',
  amount: 0 as number | null,
  account_id: null as number | null,
  date: today(),
  notes: '',
})

// Summary
const totals = computed(() => {
  let capitalIn = 0, drawings = 0, profitCredited = 0
  for (const tx of transactions.value) {
    const amount = Number(tx.amount) || 0
    if (tx.type === 'capital_in') capitalIn += amount
    else if (tx.type === 'drawing') drawings += amount
    else if (tx.type === 'profit_distribution') profitCredited += amount
  }
  // ✅ New balance model: profit ADDS, drawing SUBTRACTS
  const net = capitalIn + profitCredited - drawings
  return { capitalIn, drawings, profitCredited, net }
})

const summaryCards = computed(() => [
  { label: 'Capital In', value: pkr(totals.value.capitalIn), tone: 'text-emerald-600 dark:text-emerald-400' },
  { label: 'Profit Credited', value: pkr(totals.value.profitCredited), tone: 'text-amber-600 dark:text-amber-400' },
  { label: 'Withdrawn', value: pkr(totals.value.drawings), tone: 'text-red-600 dark:text-red-400' },
  {
    label: 'Net Balance',
    value: pkr(totals.value.net),
    tone: totals.value.net >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400',
  },
])

const typeMeta = (type: string) => {
  if (type === 'capital_in') return { label: 'Capital In', badge: 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400', dot: 'bg-emerald-500' }
  if (type === 'drawing') return { label: 'Withdrawal', badge: 'bg-red-50 text-red-700 dark:bg-red-500/10 dark:text-red-400', dot: 'bg-red-500' }
  return { label: 'Profit Credited', badge: 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-400', dot: 'bg-amber-500' }
}

// Positive types add to owner's balance
const isPositiveType = (type: string) => type === 'capital_in' || type === 'profit_distribution'

const formatDate = (d: string) => (d ? new Date(d).toLocaleDateString('en-GB') : '—')

// Date picker
const txDateInput = ref<HTMLInputElement | null>(null)
let flatpickrInstance: any = null

const initDatePicker = (el: HTMLInputElement) => {
  flatpickrInstance = flatpickr(el, {
    dateFormat: 'Y-m-d', allowInput: true, appendTo: document.body, defaultDate: newTx.value.date,
    onChange: (_dates: any, dateStr: string) => { newTx.value.date = dateStr },
  })
}

watch(txDateInput, (el) => {
  if (flatpickrInstance) { flatpickrInstance.destroy(); flatpickrInstance = null }
  if (el) initDatePicker(el)
})

const resetForm = () => {
  newTx.value = {
    type: 'capital_in',
    amount: 0,
    account_id: null,
    date: today(),
    notes: '',
  }
  flatpickrInstance?.setDate(newTx.value.date, false)
}

const loadTransactions = async () => {
  if (!props.owner) return
  loadingTx.value = true
  try {
    transactions.value = await store.fetchTransactions(props.owner.id)
  } catch {
    toast.error('Failed to load transactions')
  } finally {
    loadingTx.value = false
  }
}

const loadAssetAccounts = async () => {
  try {
    await accountStore.fetchItems(1, { per_page: 500 })
    assetAccounts.value = accountStore.items.filter(
      (a: any) => String(a.acc_class).toLowerCase() === 'assets' && a.is_active !== false
    )
  } catch (e) {
    console.warn('Failed to load accounts', e)
  }
}

watch(
  () => props.isOpen,
  async (open) => {
    if (open && props.owner) {
      transactions.value = []
      resetForm()
      await loadAssetAccounts()
      await loadTransactions()
    }
  }
)

const close = () => {
  if (savingTx.value) return
  emit('close')
}

const submitTransaction = async () => {
  if (savingTx.value) return
  if (!props.owner || !newTx.value.amount || newTx.value.amount <= 0) {
    toast.error('Please enter a valid amount')
    return
  }
  if (!newTx.value.account_id) {
    toast.error('Select the account the money went through')
    return
  }
  if (!newTx.value.date) {
    toast.error('Please select a date')
    return
  }

  savingTx.value = true
  try {
    await store.addTransaction(props.owner.id, {
      type: newTx.value.type,
      amount: newTx.value.amount,
      account_id: newTx.value.account_id,
      date: newTx.value.date,
      notes: newTx.value.notes,
    } as any)
    await loadTransactions()
    toast.success('Transaction recorded')
    resetForm()
  } catch (e: any) {
    toast.error(e?.response?.data?.message || 'Failed to save transaction')
  } finally {
    savingTx.value = false
  }
}

onUnmounted(() => {
  if (flatpickrInstance) { flatpickrInstance.destroy(); flatpickrInstance = null }
})
</script>
