<template>
  <div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-wrap items-end justify-between gap-4">
      <div>
        <p class="text-xs font-medium tracking-wide text-amber-600 dark:text-amber-400">Finance</p>
        <h1 class="mt-1 text-2xl font-semibold tracking-tight text-[#0F1B3D] dark:text-white">Owners & Shareholders</h1>
        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Manage equity, profit sharing, and drawings.</p>
      </div>
      <button @click="openForm()"
        class="inline-flex items-center gap-2 rounded-lg bg-[#0F1B3D] px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-[#16265A] dark:bg-amber-400 dark:text-[#0A1330] dark:hover:bg-amber-300 transition-colors">
        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
        </svg>
        Add Owner
      </button>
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
          <p class="text-sm font-semibold text-amber-800 dark:text-amber-200">Shareholders' equity does not equal 100%
          </p>
          <p class="text-sm text-amber-700 dark:text-amber-400">Current total is {{ store.totalSharePercentage }}%.
            Please adjust the percentages so they equal exactly 100% for accurate profit distribution.</p>
        </div>
      </div>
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
                {{ owner.email || owner.phone || 'No contact info' }}</p>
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
              {{ pkr(owner.total_capital || 0) }}</p>
          </div>
          <div>
            <p class="text-xs text-slate-500 dark:text-slate-400">Amount Taken</p>
            <p class="mt-0.5 text-sm font-semibold text-red-600 dark:text-red-400">{{ pkr(owner.total_drawings || 0) }}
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

    <!-- Modals will go here -->
    <OwnerFormModal :isOpen="isFormOpen" :initialData="editingOwner" @close="isFormOpen = false" @saved="onSaved" />
    <OwnerHistoryModal :isOpen="isHistoryOpen" :owner="selectedOwner" @close="isHistoryOpen = false" />
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useOwnerStore, type Owner } from '@/stores/ownerStore'
import { pkr } from '@/utils/chartFormat'
import OwnerFormModal from '@/components/admin/OwnerFormModal.vue'
import OwnerHistoryModal from '@/components/admin/OwnerHistoryModal.vue'

const store = useOwnerStore()

const isFormOpen = ref(false)
const editingOwner = ref<Owner | null>(null)

const isHistoryOpen = ref(false)
const selectedOwner = ref<Owner | null>(null)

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

onMounted(() => {
  store.fetchItems()
})
</script>