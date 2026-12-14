<template>
  <FormModal :isOpen="isOpen" title="Transfer between accounts"
    subtitle="Move money between two Asset accounts. This creates a balanced, auto-approved voucher."
    saveLabel="Transfer" :loading="saving" size="md" @close="close" @save="save">
    <template #fields>
      <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <!-- From -->
        <div class="sm:col-span-1">
          <label :class="labelClass">
            From account <span class="text-red-500">*</span>
          </label>
          <select v-model.number="form.from_account_id" :class="inputClass" :disabled="loadingAccounts">
            <option :value="null">{{ loadingAccounts ? 'Loading…' : '— Select account —' }}</option>
            <option v-for="acc in fromOptions" :key="acc.id" :value="acc.id">
              {{ acc.name }}<template v-if="acc.code"> ({{ acc.code }})</template>
            </option>
          </select>
        </div>

        <!-- To -->
        <div class="sm:col-span-1">
          <label :class="labelClass">
            To account <span class="text-red-500">*</span>
          </label>
          <select v-model.number="form.to_account_id" :class="inputClass" :disabled="loadingAccounts">
            <option :value="null">{{ loadingAccounts ? 'Loading…' : '— Select account —' }}</option>
            <option v-for="acc in toOptions" :key="acc.id" :value="acc.id">
              {{ acc.name }}<template v-if="acc.code"> ({{ acc.code }})</template>
            </option>
          </select>
        </div>

        <!-- Amount -->
        <div>
          <label :class="labelClass">
            Amount (PKR) <span class="text-red-500">*</span>
          </label>
          <div class="relative">
            <span :class="moneyPrefixClass">Rs</span>
            <input v-model.number="form.amount" type="number" step="0.01" min="0.01" placeholder="0.00"
              :class="[inputClass, 'pl-9 font-mono tabular-nums']" />
          </div>
        </div>

        <!-- Date -->
        <div>
          <label :class="labelClass">
            Date <span class="text-red-500">*</span>
          </label>
          <input v-model="form.date" type="date" :class="inputClass" />
        </div>

        <!-- Reference -->
        <div class="sm:col-span-2">
          <label :class="labelClass">Reference / notes</label>
          <input v-model="form.reference" type="text" placeholder="e.g. Fund JazzCash for supplier payment"
            :class="inputClass" />
        </div>
      </div>

      <!-- No asset accounts configured -->
      <div v-if="!loadingAccounts && !accounts.length"
        class="mt-4 rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-700 dark:border-amber-400/20 dark:bg-amber-400/10 dark:text-amber-300">
        No active Asset-class accounts found. Create one under <strong>Admin → Accounts</strong> first.
      </div>

      <!-- Voucher preview -->
      <div v-if="canPreview" class="mt-5 overflow-hidden rounded-xl border border-[#E7E3D6] dark:border-white/10">
        <div
          class="border-b border-[#E7E3D6] bg-[#FBFAF6] px-4 py-2 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:border-white/10 dark:bg-white/[0.03] dark:text-slate-400">
          Voucher preview
        </div>
        <table class="min-w-full text-xs">
          <tbody class="divide-y divide-[#F3F0E6] dark:divide-white/5">
            <tr>
              <td class="px-4 py-2 text-emerald-600 dark:text-emerald-400 font-semibold">Dr</td>
              <td class="px-4 py-2 text-slate-700 dark:text-slate-200">
                {{ selectedTo?.name }}
                <span class="text-xs text-slate-400">(money in)</span>
              </td>
              <td class="px-4 py-2 text-right font-mono tabular-nums text-[#0F1B3D] dark:text-white">
                {{ formatCurrency(form.amount) }}
              </td>
            </tr>
            <tr>
              <td class="px-4 py-2 text-red-600 dark:text-red-400 font-semibold">Cr</td>
              <td class="px-4 py-2 text-slate-700 dark:text-slate-200">
                {{ selectedFrom?.name }}
                <span class="text-xs text-slate-400">(money out)</span>
              </td>
              <td class="px-4 py-2 text-right font-mono tabular-nums text-[#0F1B3D] dark:text-white">
                {{ formatCurrency(form.amount) }}
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Same-account warning -->
      <p v-if="form.from_account_id && form.to_account_id && form.from_account_id === form.to_account_id"
        class="mt-3 text-xs text-red-600 dark:text-red-400">
        From and To must be different accounts.
      </p>
    </template>
  </FormModal>
</template>

<script setup lang="ts">
import { ref, computed, watch } from 'vue'
import FormModal from '@/components/common/FormModal.vue'
import api from '@/services/api'
import { useAccountStore } from '@/stores/accountStore'
import { useToast } from '@/composables/useToast'

const props = defineProps<{ isOpen: boolean }>()
const emit = defineEmits<{
  (e: 'close'): void
  (e: 'saved', payload: { voucher_no?: string }): void
}>()

const accountStore = useAccountStore()
const toast = useToast()

// ─── Styling ─────────────────────────────────────────────────────
const labelClass = 'mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400'
const inputClass =
  'h-10 w-full rounded-lg border border-[#DEDACB] bg-white px-3 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-[#0F1B3D] focus:ring-4 focus:ring-[#0F1B3D]/10 disabled:cursor-not-allowed disabled:bg-[#F6F4EE] dark:border-white/10 dark:bg-white/[0.04] dark:text-white dark:placeholder:text-slate-500 dark:focus:border-amber-400 dark:focus:ring-amber-400/15'
const moneyPrefixClass =
  'pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs font-medium text-slate-400'

// ─── State ───────────────────────────────────────────────────────
const accounts = ref<any[]>([])
const loadingAccounts = ref(false)
const saving = ref(false)

const defaultForm = () => ({
  from_account_id: null as number | null,
  to_account_id: null as number | null,
  amount: null as number | null,
  date: new Date().toISOString().split('T')[0],
  reference: '',
})

const form = ref(defaultForm())

const selectedFrom = computed(() =>
  accounts.value.find((a) => a.id === form.value.from_account_id)
)
const selectedTo = computed(() =>
  accounts.value.find((a) => a.id === form.value.to_account_id)
)

// Filter out the opposite side so the same account can't be picked twice
const fromOptions = computed(() =>
  accounts.value.filter((a) => a.id !== form.value.to_account_id)
)
const toOptions = computed(() =>
  accounts.value.filter((a) => a.id !== form.value.from_account_id)
)

const canPreview = computed(
  () =>
    !!selectedFrom.value &&
    !!selectedTo.value &&
    selectedFrom.value.id !== selectedTo.value.id &&
    Number(form.value.amount) > 0
)

// ─── Load Asset accounts ────────────────────────────────────────
async function loadAssetAccounts() {
  loadingAccounts.value = true
  try {
    // Use a dedicated call with a big page size so we always see every
    // asset account — regardless of the store's per-page setting.
    const res = await api.get('/admin/accounts', {
      params: { class: 'Assets', per_page: 500 },
    })
    const rows = res.data.data || res.data || []
    accounts.value = rows
      .filter((a: any) => String(a.acc_class).toLowerCase() === 'assets')
      .filter((a: any) => a.is_active !== false)
  } catch (e) {
    console.error('Failed to load asset accounts', e)
    toast.error('Failed to load accounts')
  } finally {
    loadingAccounts.value = false
  }
}

// Reload accounts and reset the form whenever the modal opens
watch(
  () => props.isOpen,
  async (open) => {
    if (open) {
      form.value = defaultForm()
      await loadAssetAccounts()
    }
  }
)

// ─── Submit ─────────────────────────────────────────────────────
const close = () => {
  if (saving.value) return
  emit('close')
}

async function save() {
  if (saving.value) return

  if (!form.value.from_account_id || !form.value.to_account_id) {
    toast.error('Select both a From account and a To account')
    return
  }
  if (form.value.from_account_id === form.value.to_account_id) {
    toast.error('From and To must be different accounts')
    return
  }
  if (!form.value.amount || form.value.amount <= 0) {
    toast.error('Enter an amount greater than 0')
    return
  }
  if (!form.value.date) {
    toast.error('Select a date')
    return
  }

  saving.value = true
  try {
    const res = await accountStore.transfer({
      from_account_id: form.value.from_account_id,
      to_account_id: form.value.to_account_id,
      amount: form.value.amount,
      date: form.value.date,
      reference: form.value.reference || null,
      notes: null,
    })

    emit('saved', { voucher_no: res?.voucher?.voucher_no })
    emit('close')
  } catch (err: any) {
    const msg =
      err?.response?.data?.message ||
      err?.message ||
      'Failed to record transfer'
    toast.error(msg)
  } finally {
    saving.value = false
  }
}

// ─── Helpers ────────────────────────────────────────────────────
function formatCurrency(v: any) {
  return `PKR ${(Number(v) || 0).toLocaleString('en-PK', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  })}`
}
</script>
