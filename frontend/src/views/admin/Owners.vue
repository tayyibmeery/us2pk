<template>
  <div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-wrap items-end justify-between gap-4">
      <div>
        <p class="text-xs font-medium tracking-wide text-amber-600 dark:text-amber-400">Finance</p>
        <h1 class="mt-1 text-2xl font-semibold tracking-tight text-[#0F1B3D] dark:text-white">Owners & Shareholders</h1>
        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Manage equity, profit sharing, and drawings.</p>
      </div>
      <div class="flex flex-wrap gap-2">
        <button @click="openDistribute" :disabled="!canDistribute"
          :title="!canDistribute ? 'Owners must total exactly 100% before distributing profit' : 'Distribute profit to all owners'"
          class="inline-flex items-center gap-2 rounded-lg border border-[#0F1B3D] px-4 py-2.5 text-sm font-semibold text-[#0F1B3D] hover:bg-[#0F1B3D] hover:text-white transition-colors disabled:cursor-not-allowed disabled:opacity-40 disabled:hover:bg-transparent disabled:hover:text-[#0F1B3D] dark:border-amber-400 dark:text-amber-300 dark:hover:bg-amber-400 dark:hover:text-[#0A1330] dark:disabled:hover:bg-transparent dark:disabled:hover:text-amber-300">
          <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
              d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v1m0 1v1m0 3v1m0-1c-1.11 0-2.08-.402-2.599-1" />
          </svg>
          Distribute Profit
        </button>
        <button @click="openForm()"
          class="inline-flex items-center gap-2 rounded-lg bg-[#0F1B3D] px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-[#16265A] dark:bg-amber-400 dark:text-[#0A1330] dark:hover:bg-amber-300 transition-colors">
          <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
          </svg>
          Add Owner
        </button>
      </div>
    </div>

    <!-- Share Validation Banner -->
    <div v-if="store.totalSharePercentage !== 100"
      class="rounded-xl border border-amber-200 bg-amber-50 p-4 dark:border-amber-400/20 dark:bg-amber-400/10">
      <div class="flex items-start gap-3">
        <svg class="h-5 w-5 text-amber-600 dark:text-amber-400 mt-0.5" fill="none" stroke="currentColor"
          viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
            d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        <div>
          <p class="text-sm font-semibold text-amber-800 dark:text-amber-200">
            Shareholders' equity does not equal 100%
          </p>
          <p class="text-sm text-amber-700 dark:text-amber-400">
            Current total is <strong>{{ store.totalSharePercentage }}%</strong>.
            Adjust percentages so they total exactly 100% before distributing profit.
          </p>
        </div>
      </div>
    </div>

    <!-- Distribution history (last 5) -->
    <div v-if="recentDistributions.length"
      class="rounded-xl border border-[#E7E3D6] bg-white p-4 shadow-sm dark:border-white/10 dark:bg-[#0F1B3D]">
      <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
        Recent profit distributions
      </p>
      <ul class="mt-2 divide-y divide-[#F3F0E6] dark:divide-white/5">
        <li v-for="d in recentDistributions" :key="d.id" class="flex items-center justify-between py-2 text-sm">
          <span class="text-slate-600 dark:text-slate-300">
            {{ d.owner_name }} — {{ formatDate(d.date) }}
          </span>
          <span class="font-semibold tabular-nums text-amber-600 dark:text-amber-400">
            {{ pkr(d.amount) }}
          </span>
        </li>
      </ul>
    </div>

    <!-- Owners Grid -->
    <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
      <div v-for="owner in store.items" :key="owner.id"
        class="flex flex-col rounded-2xl border border-[#E7E3D6] bg-white p-5 shadow-sm dark:border-white/10 dark:bg-[#0F1B3D]">
        <div class="flex items-start justify-between">
          <div class="flex items-center gap-3">
            <div
              class="flex h-11 w-11 items-center justify-center rounded-full bg-[#F1EEE4] text-lg font-bold text-[#0F1B3D] dark:bg-white/[0.08] dark:text-white">
              {{ owner.name.charAt(0).toUpperCase() }}
            </div>
            <div>
              <h3 class="text-base font-semibold text-[#0F1B3D] dark:text-white">{{ owner.name }}</h3>
              <p class="text-xs text-slate-500 dark:text-slate-400">
                {{ owner.email || owner.phone || 'No contact info' }}
              </p>
            </div>
          </div>
          <div class="text-right">
            <span
              class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2.5 py-0.5 text-sm font-bold text-amber-700 dark:bg-amber-400/10 dark:text-amber-400">
              {{ owner.share_percentage }}%
            </span>
          </div>
        </div>

        <div class="mt-6 grid grid-cols-2 gap-4 border-t border-[#EFEBDF] pt-4 dark:border-white/10">
          <div>
            <p class="text-xs text-slate-500 dark:text-slate-400">Capital Given</p>
            <p class="mt-0.5 text-sm font-semibold text-emerald-600 dark:text-emerald-400">
              {{ pkr(owner.total_capital || 0) }}
            </p>
          </div>
          <div>
            <p class="text-xs text-slate-500 dark:text-slate-400">Amount Taken</p>
            <p class="mt-0.5 text-sm font-semibold text-red-600 dark:text-red-400">
              {{ pkr(owner.total_drawings || 0) }}
            </p>
          </div>
        </div>

        <div class="mt-4 flex items-center justify-between rounded-xl bg-[#FBFAF6] px-4 py-3 dark:bg-white/[0.03]">
          <span class="text-xs font-medium text-slate-600 dark:text-slate-300">Net Balance</span>
          <span class="text-sm font-bold"
            :class="(owner.balance || 0) >= 0 ? 'text-[#0F1B3D] dark:text-white' : 'text-red-600 dark:text-red-400'">
            {{ pkr(owner.balance || 0) }}
          </span>
        </div>

        <div class="mt-5 flex gap-2">
          <button @click="openHistory(owner)"
            class="flex-1 rounded-lg border border-[#DEDACB] bg-white py-2 text-sm font-medium text-slate-700 hover:bg-[#F6F4EE] dark:border-white/10 dark:bg-transparent dark:text-slate-300 dark:hover:bg-white/[0.06]">
            View Ledger
          </button>
          <button @click="openForm(owner)"
            class="rounded-lg border border-[#DEDACB] p-2 text-slate-500 hover:bg-[#F6F4EE] hover:text-[#0F1B3D] dark:border-white/10 dark:text-slate-400 dark:hover:bg-white/[0.06]">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
            </svg>
          </button>
        </div>
      </div>
    </div>

    <!-- Modals -->
    <OwnerFormModal :isOpen="isFormOpen" :initialData="editingOwner" @close="isFormOpen = false" @saved="onSaved" />
    <OwnerHistoryModal :isOpen="isHistoryOpen" :owner="selectedOwner" @close="isHistoryOpen = false" />

    <!-- ══════════ Distribute Profit Modal ══════════ -->
    <div v-if="isDistributeOpen"
      class="fixed inset-0 z-[100001] flex items-center justify-center bg-[#0A1330]/60 p-4 backdrop-blur-sm"
      @click.self="closeDistribute">
      <div
        class="w-full max-w-2xl rounded-2xl bg-white p-6 shadow-2xl dark:bg-[#0F1B3D] dark:ring-1 dark:ring-white/10">
        <div class="mb-4 flex items-start justify-between gap-3">
          <div>
            <h3 class="text-base font-semibold text-[#0F1B3D] dark:text-white">Distribute Profit</h3>
            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
              Splits the profit across active owners by their share percentage and records a
              <em>profit_distribution</em> transaction for each.
            </p>
          </div>
          <button type="button" @click="closeDistribute" aria-label="Close"
            class="flex h-8 w-8 items-center justify-center rounded-full text-slate-400 hover:bg-[#F6F4EE] hover:text-[#0F1B3D] dark:hover:bg-white/[0.08] dark:hover:text-white">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
          </button>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
          <div class="sm:col-span-2">
            <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">
              Profit to distribute (PKR) <span class="text-red-500">*</span>
            </label>
            <input v-model.number="distributeForm.profit" type="number" step="0.01" min="0.01" placeholder="0.00"
              class="h-10 w-full rounded-lg border border-[#DEDACB] bg-white px-3 text-sm font-mono tabular-nums text-slate-800 outline-none focus:border-[#0F1B3D] focus:ring-4 focus:ring-[#0F1B3D]/10 dark:border-white/10 dark:bg-white/[0.04] dark:text-white dark:focus:border-amber-400" />
          </div>

          <div>
            <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">Date</label>
            <input v-model="distributeForm.date" type="date"
              class="h-10 w-full rounded-lg border border-[#DEDACB] bg-white px-3 text-sm text-slate-800 outline-none focus:border-[#0F1B3D] focus:ring-4 focus:ring-[#0F1B3D]/10 dark:border-white/10 dark:bg-white/[0.04] dark:text-white dark:focus:border-amber-400" />
          </div>

          <div>
            <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">Notes</label>
            <input v-model="distributeForm.notes" type="text" placeholder="e.g. Q4 2026 profit"
              class="h-10 w-full rounded-lg border border-[#DEDACB] bg-white px-3 text-sm text-slate-800 outline-none focus:border-[#0F1B3D] focus:ring-4 focus:ring-[#0F1B3D]/10 dark:border-white/10 dark:bg-white/[0.04] dark:text-white dark:focus:border-amber-400" />
          </div>
        </div>

        <!-- Preview distribution -->
        <div v-if="previewRows.length" class="mt-4 rounded-xl border border-[#E7E3D6] dark:border-white/10">
          <div
            class="border-b border-[#E7E3D6] bg-[#FBFAF6] px-4 py-2 text-xs font-semibold uppercase tracking-wider text-slate-500 dark:border-white/10 dark:bg-white/[0.03] dark:text-slate-400">
            Preview
          </div>
          <ul class="divide-y divide-[#F3F0E6] dark:divide-white/5">
            <li v-for="row in previewRows" :key="row.id" class="flex items-center justify-between px-4 py-2 text-sm">
              <span class="text-slate-700 dark:text-slate-300">
                {{ row.name }} <span class="text-xs text-slate-400">({{ row.share_percentage }}%)</span>
              </span>
              <span class="font-semibold tabular-nums text-amber-600 dark:text-amber-400">{{ pkr(row.amount) }}</span>
            </li>
            <li class="flex items-center justify-between bg-[#FBFAF6] px-4 py-2 text-sm font-bold dark:bg-white/[0.03]">
              <span>Total</span>
              <span class="tabular-nums text-emerald-600 dark:text-emerald-400">{{ pkr(previewTotal) }}</span>
            </li>
          </ul>
        </div>

        <div class="mt-5 flex justify-end gap-3">
          <button type="button" @click="closeDistribute" :disabled="distributing"
            class="rounded-lg border border-[#DEDACB] px-4 py-2 text-sm font-medium text-slate-700 hover:bg-[#F6F4EE] disabled:opacity-50 dark:border-white/10 dark:text-slate-300 dark:hover:bg-white/[0.06]">
            Cancel
          </button>
          <button type="button" @click="doDistribute"
            :disabled="distributing || !distributeForm.profit || distributeForm.profit <= 0"
            class="inline-flex items-center gap-2 rounded-lg bg-[#0F1B3D] px-5 py-2 text-sm font-semibold text-white hover:bg-[#16265A] disabled:cursor-not-allowed disabled:opacity-50 dark:bg-amber-400 dark:text-[#0A1330] dark:hover:bg-amber-300">
            <svg v-if="distributing" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z" />
            </svg>
            {{ distributing ? 'Distributing…' : 'Distribute' }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { useOwnerStore, type Owner } from '@/stores/ownerStore'
import { useToast } from '@/composables/useToast'
import { pkr } from '@/utils/chartFormat'
import api from '@/services/api'
import OwnerFormModal from '@/components/admin/OwnerFormModal.vue'
import OwnerHistoryModal from '@/components/admin/OwnerHistoryModal.vue'

const store = useOwnerStore()
const toast = useToast()

const isFormOpen = ref(false)
const editingOwner = ref<Owner | null>(null)

const isHistoryOpen = ref(false)
const selectedOwner = ref<Owner | null>(null)

// ─── Distribute Profit ────────────────────────────────────────────
const isDistributeOpen = ref(false)
const distributing = ref(false)
const distributeForm = ref({
  profit: null as number | null,
  date: new Date().toISOString().slice(0, 10),
  notes: '',
})

const recentDistributions = ref<{ id: number; owner_name: string; amount: number; date: string }[]>([])

const canDistribute = computed(() => {
  const active = store.items.filter((o: any) => o.is_active !== false)
  return active.length > 0 && Math.abs(store.totalSharePercentage - 100) < 0.01
})

// Preview rows
const previewRows = computed(() => {
  const profit = Number(distributeForm.value.profit) || 0
  if (profit <= 0) return []
  const active = store.items.filter((o: any) => o.is_active !== false)
  return active.map((o: any) => ({
    id: o.id,
    name: o.name,
    share_percentage: Number(o.share_percentage) || 0,
    amount: Math.round(profit * ((Number(o.share_percentage) || 0) / 100) * 100) / 100,
  }))
})
const previewTotal = computed(() => previewRows.value.reduce((s, r) => s + r.amount, 0))

const openForm = (owner: Owner | null = null) => {
  editingOwner.value = owner
  isFormOpen.value = true
}

const openHistory = (owner: Owner) => {
  selectedOwner.value = owner
  isHistoryOpen.value = true
}

const onSaved = async () => {
  isFormOpen.value = false
  await store.fetchItems()
}

const openDistribute = () => {
  if (!canDistribute.value) {
    toast.error("Owners' shares must total exactly 100% before distributing profit.")
    return
  }
  distributeForm.value = {
    profit: null,
    date: new Date().toISOString().slice(0, 10),
    notes: '',
  }
  isDistributeOpen.value = true
}

const closeDistribute = () => {
  if (distributing.value) return
  isDistributeOpen.value = false
}

const doDistribute = async () => {
  if (distributing.value) return
  const profit = Number(distributeForm.value.profit) || 0
  if (profit <= 0) {
    toast.error('Profit must be greater than 0.')
    return
  }

  distributing.value = true
  try {
    const res = await api.post('/admin/owners/distribute-profit', {
      profit,
      date: distributeForm.value.date,
      notes: distributeForm.value.notes || null,
    })

    const total = Number(res.data?.total || 0)
    const count = Object.keys(res.data?.distributed || {}).length
    toast.success(`✅ Distributed ${pkr(total)} across ${count} owner(s)`)
    isDistributeOpen.value = false
    await store.fetchItems()
    await loadRecentDistributions()
  } catch (err: any) {
    toast.error(err?.response?.data?.message || 'Failed to distribute profit')
  } finally {
    distributing.value = false
  }
}

const formatDate = (d: string) => (d ? new Date(d).toLocaleDateString('en-GB') : '—')

// Fetch the last few profit_distribution transactions to show as a mini history
async function loadRecentDistributions() {
  try {
    // Gather from every owner in parallel — pick the 5 most recent
    const results = await Promise.all(
      store.items.map(async (o: any) => {
        try {
          const res = await api.get(`/admin/owners/${o.id}/transactions`)
          const list: any[] = res.data || []
          return list
            .filter((t) => t.type === 'profit_distribution')
            .map((t) => ({
              id: t.id,
              owner_name: o.name,
              amount: Number(t.amount) || 0,
              date: t.date,
            }))
        } catch {
          return []
        }
      })
    )
    recentDistributions.value = results
      .flat()
      .sort((a, b) => new Date(b.date).getTime() - new Date(a.date).getTime())
      .slice(0, 5)
  } catch {
    recentDistributions.value = []
  }
}

onMounted(async () => {
  await store.fetchItems()
  await loadRecentDistributions()
})
</script>
