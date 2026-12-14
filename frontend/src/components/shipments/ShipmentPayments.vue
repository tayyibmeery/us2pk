<!-- src/components/shipments/ShipmentPayments.vue -->
<template>
  <div class="@container">
    <h3 v-if="!compact" class="mb-3 text-base font-semibold text-[#0F1B3D] dark:text-white">Payments</h3>

    <!-- Summary tiles -->
    <div v-if="!compact" class="mb-5 grid grid-cols-2 gap-3 @3xl:grid-cols-4">
      <div class="rounded-xl border border-[#E7E3D6] bg-[#FBFAF6] px-4 py-3 dark:border-white/10 dark:bg-white/[0.03]">
        <p class="text-[11px] font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Amount due</p>
        <p class="mt-0.5 text-lg font-semibold tabular-nums text-[#0F1B3D] dark:text-white">{{ formatCurrency(totalPayable) }}</p>
      </div>
      <div class="rounded-xl border border-[#E7E3D6] bg-[#FBFAF6] px-4 py-3 dark:border-white/10 dark:bg-white/[0.03]">
        <p class="text-[11px] font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Amount paid</p>
        <p class="mt-0.5 text-lg font-semibold tabular-nums text-emerald-600 dark:text-emerald-400">{{ formatCurrency(totalReceived) }}</p>
      </div>
      <div class="rounded-xl border border-[#E7E3D6] bg-[#FBFAF6] px-4 py-3 dark:border-white/10 dark:bg-white/[0.03]">
        <p class="text-[11px] font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">COD amount</p>
        <p class="mt-0.5 text-lg font-semibold tabular-nums"
          :class="remaining > 0 ? 'text-[#C24A3E] dark:text-red-400' : 'text-emerald-600 dark:text-emerald-400'">
          {{ remaining > 0 ? formatCurrency(remaining) : 'Nil' }}
        </p>
      </div>
      <div class="rounded-xl border border-[#E7E3D6] bg-[#FBFAF6] px-4 py-3 dark:border-white/10 dark:bg-white/[0.03]">
        <p class="text-[11px] font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Payment status</p>
        <span class="mt-1.5 inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold" :class="isCleared
          ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400'
          : 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-400'">
          <span class="h-1.5 w-1.5 rounded-full" :class="isCleared ? 'bg-emerald-500' : 'bg-amber-500'"></span>
          {{ isCleared ? 'Cleared' : 'Partially paid' }}
        </span>
      </div>
    </div>

    <template v-if="!hideForm">
      <!-- ════════════════════════════════════════════════════════════════
           COD REMITTANCE  (only after Delivered)
           Pick courier + courier fee + real deposit account + gross COD
           ════════════════════════════════════════════════════════════════ -->
      <div v-if="canRecordCOD && !isCleared"
        class="mb-4 rounded-xl border border-amber-200 bg-amber-50/50 p-4 dark:border-amber-400/20 dark:bg-amber-400/5">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
          <h4 class="text-sm font-semibold text-[#0F1B3D] dark:text-white">
            Record COD Remittance
          </h4>
          <span v-if="hasDeliveryChargeVoucher"
            class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400">
            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
            Courier voucher posted
          </span>
        </div>

        <div class="grid grid-cols-1 gap-3 @md:grid-cols-2 @3xl:grid-cols-5">
          <!-- 1 · Courier service -->
          <div>
            <label :class="labelClass">Courier service <span class="text-red-500">*</span></label>
            <select v-model="courierForm.local_courier_id"
              :disabled="hasDeliveryChargeVoucher"
              :class="inputClass">
              <option value="">Select courier</option>
              <option v-for="c in localCouriers" :key="c.id" :value="c.id">{{ c.name }}</option>
            </select>
            <p v-if="!localCouriers.length" class="mt-1 text-[11px] text-amber-600 dark:text-amber-400">
              No couriers configured — add one under Admin → Local Couriers.
            </p>
          </div>

          <!-- 2 · Courier charges -->
          <div>
            <label :class="labelClass">
              Courier charges (PKR)
              <span class="text-[10px] text-slate-400">(fee deducted)</span>
            </label>
            <div class="relative">
              <span :class="moneyPrefixClass">Rs</span>
              <input v-model.number="courierForm.delivery_charges" type="number" step="0.01" min="0" placeholder="0.00"
                :disabled="hasDeliveryChargeVoucher"
                @keydown.enter.prevent
                :class="[inputClass, 'pl-9 font-mono tabular-nums']" />
            </div>
          </div>

          <!-- 3 · Deposit account (real account) -->
          <div>
            <label :class="labelClass">Deposit into <span class="text-red-500">*</span></label>
            <select v-model.number="codForm.account_id" :class="inputClass">
              <option :value="null">{{ assetAccounts.length ? 'Select account' : 'No asset accounts' }}</option>
              <option v-for="acc in assetAccounts" :key="acc.id" :value="acc.id">
                {{ acc.name }}<template v-if="acc.code"> ({{ acc.code }})</template>
              </option>
            </select>
            <p v-if="!assetAccounts.length" class="mt-1 text-[11px] text-amber-600 dark:text-amber-400">
              No asset accounts — create one under Admin → Accounts.
            </p>
          </div>

          <!-- 4 · Gross COD amount -->
          <div>
            <label :class="labelClass">Gross COD amount <span class="text-red-500">*</span></label>
            <div class="relative">
              <span :class="moneyPrefixClass">Rs</span>
              <input v-model.number="codForm.grossAmount" type="number" step="0.01" min="0" placeholder="0.00"
                @keydown.enter.prevent :class="[inputClass, 'pl-9 font-mono tabular-nums']" />
            </div>
            <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
              Full amount the customer paid the courier — not the net after fees.
            </p>
          </div>

          <!-- 5 · Record button -->
          <div class="flex items-end">
            <button type="button" @click="recordCOD" :disabled="!canSubmitCOD"
              class="inline-flex h-10 w-full items-center justify-center gap-2 rounded-lg bg-[#0F1B3D] px-4 text-sm font-semibold text-white shadow-sm transition hover:bg-[#16265A] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500/70 disabled:cursor-not-allowed disabled:opacity-50 dark:bg-amber-400 dark:text-[#0A1330] dark:hover:bg-amber-300">
              <svg v-if="codSubmitting" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z" />
              </svg>
              {{ codSubmitting ? 'Saving…' : 'Record COD' }}
            </button>
          </div>
        </div>

        <!-- Live preview -->
        <div v-if="codForm.grossAmount > 0"
          class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1 rounded-lg bg-white px-3 py-2 text-xs dark:bg-white/[0.04]">
          <span class="text-slate-500 dark:text-slate-400">Gross COD <strong class="tabular-nums">{{ formatCurrency(codForm.grossAmount) }}</strong></span>
          <span class="text-slate-400">−</span>
          <span class="text-slate-500 dark:text-slate-400">Courier fee <strong class="tabular-nums">{{ formatCurrency(currentCourierCharges) }}</strong></span>
          <span class="text-slate-400">=</span>
          <span class="font-semibold text-emerald-700 dark:text-emerald-400">Net deposit <strong class="tabular-nums">{{ formatCurrency(codNetDeposit) }}</strong></span>
        </div>

        <p v-if="hasDeliveryChargeVoucher" class="mt-2 text-[11px] text-slate-500 dark:text-slate-400">
          A courier-charge voucher has been posted. To change the fee, delete the COD payment first.
        </p>
      </div>

      <!-- Payment cleared banner -->
      <div v-if="isCleared"
        class="mb-4 flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 dark:border-emerald-400/20 dark:bg-emerald-400/10">
        <span class="mt-0.5 flex h-6 w-6 flex-shrink-0 items-center justify-center rounded-full bg-emerald-500 text-white">
          <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7" />
          </svg>
        </span>
        <div>
          <p class="text-sm font-semibold text-emerald-800 dark:text-emerald-300">Payment cleared</p>
          <p class="text-xs text-emerald-700/80 dark:text-emerald-300/80">
            This shipment is fully paid. You can still correct or remove a payment below.
          </p>
        </div>
      </div>

      <!-- ════════════════════════════════════════════════════════════════
           REGULAR PAYMENT (non-COD)
           Direct account picker — no payment method
           ════════════════════════════════════════════════════════════════ -->
      <div v-if="!isCleared && (!canRecordCOD || extraPaymentOpen)"
        class="mb-4 rounded-xl border border-[#E7E3D6] bg-white p-4 dark:border-white/10 dark:bg-white/[0.02]">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
          <h4 class="text-sm font-semibold text-[#0F1B3D] dark:text-white">
            {{ canRecordCOD ? 'Additional payment' : 'Record a payment' }}
          </h4>
          <span class="text-xs text-slate-500 dark:text-slate-400">
            Remaining <strong class="ml-1 font-semibold tabular-nums text-[#C24A3E] dark:text-red-400">{{ formatCurrency(remaining) }}</strong>
          </span>
        </div>

        <div class="grid grid-cols-1 gap-3 @md:grid-cols-2 @3xl:grid-cols-5">
          <div>
            <label :class="labelClass">Amount (PKR) <span class="text-red-500">*</span></label>
            <input v-model.number="newPayment.amount" type="number" step="0.01" min="0" placeholder="0.00"
              @keydown.enter.prevent :class="[inputClass, 'font-mono tabular-nums']" />
          </div>

          <div>
            <label :class="labelClass">Date <span class="text-red-500">*</span></label>
            <div class="relative">
              <input :ref="el => { if (el) datePickerRefs.new_payment_date = el }"
                v-model="newPayment.payment_date" type="text" readonly placeholder="Select date"
                :class="[inputClass, 'cursor-pointer pr-9']" />
              <svg class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none"
                stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                  d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" />
              </svg>
            </div>
          </div>

          <div>
            <label :class="labelClass">Paid into <span class="text-red-500">*</span></label>
            <select v-model.number="newPayment.account_id" required
              :class="[inputClass, !newPayment.account_id && newPayment.amount ? 'border-amber-400 dark:border-amber-400/60' : '']">
              <option :value="null">Select account</option>
              <option v-for="acc in assetAccounts" :key="acc.id" :value="acc.id">
                {{ acc.name }}<template v-if="acc.code"> ({{ acc.code }})</template>
              </option>
            </select>
          </div>

          <div>
            <label :class="labelClass">Reference</label>
            <input v-model="newPayment.reference_number" placeholder="e.g. TXN12345"
              @keydown.enter.prevent :class="inputClass" />
          </div>

          <div class="flex items-end">
            <button type="button" @click="addPayment" :disabled="!canAddPayment"
              class="inline-flex h-10 w-full items-center justify-center gap-2 rounded-lg bg-[#0F1B3D] px-4 text-sm font-semibold text-white shadow-sm transition hover:bg-[#16265A] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500/70 disabled:cursor-not-allowed disabled:opacity-50 dark:bg-amber-400 dark:text-[#0A1330] dark:hover:bg-amber-300">
              <svg v-if="submitting" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z" />
              </svg>
              {{ submitting ? 'Saving…' : 'Add payment' }}
            </button>
          </div>
        </div>

        <p v-if="!newPayment.account_id && newPayment.amount" class="mt-2 text-xs text-amber-600 dark:text-amber-400">
          Select which account received this payment.
        </p>
        <p v-if="overRemaining" class="mt-2 text-xs text-amber-600 dark:text-amber-400">
          More than the remaining balance of {{ formatCurrency(remaining) }}.
        </p>
      </div>

      <!-- On delivered + COD but user wants to add a partial bank/cash payment too -->
      <div v-if="!isCleared && canRecordCOD && !extraPaymentOpen"
        class="mb-4 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 dark:border-white/10 dark:bg-white/[0.02]">
        <button type="button" @click="extraPaymentOpen = true"
          class="text-sm font-medium text-slate-700 hover:text-[#0F1B3D] dark:text-slate-300 dark:hover:text-white">
          Customer paid part of the balance another way? Record a non-COD payment →
        </button>
      </div>
    </template>

    <!-- Payments table -->
    <div class="overflow-hidden rounded-xl border border-[#E7E3D6] dark:border-white/10">
      <div :class="['overflow-auto', compact ? 'max-h-56' : '']">
        <table class="min-w-full text-xs">
          <thead class="sticky top-0 z-10 bg-[#FBFAF6] dark:bg-[#16265A]">
            <tr>
              <th :class="[thClass, 'text-left']">Date</th>
              <th :class="[thClass, 'text-right']">Amount (PKR)</th>
              <th :class="[thClass, 'text-left']">Method</th>
              <th :class="[thClass, 'text-left']">Account</th>
              <th :class="[thClass, 'text-left']">Reference</th>
              <th :class="[thClass, 'text-left']">Notes</th>
              <th v-if="!hideActions" :class="[thClass, 'text-right']">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-[#F3F0E6] bg-white dark:divide-white/5 dark:bg-transparent">
            <tr v-for="payment in payments" :key="payment.id"
              class="transition-colors hover:bg-[#FBFAF6] dark:hover:bg-white/[0.03]">
              <td class="whitespace-nowrap px-4 py-2.5 text-slate-700 dark:text-slate-300">{{ formatDate(payment.payment_date) }}</td>
              <td class="px-4 py-2.5 text-right font-medium tabular-nums text-[#0F1B3D] dark:text-white">{{ formatNumber(payment.amount) }}</td>
              <td class="px-4 py-2.5">
                <span v-if="payment.payment_method"
                  :class="['inline-flex whitespace-nowrap rounded-full px-2 py-0.5 text-[11px] font-medium', methodBadge(payment.payment_method)]">
                  {{ payment.payment_method }}
                </span>
                <span v-else class="text-slate-400">—</span>
              </td>
              <td class="px-4 py-2.5 text-slate-600 dark:text-slate-400">
                {{ accountName(payment.account_id) || '—' }}
              </td>
              <td class="px-4 py-2.5 text-slate-600 dark:text-slate-400">
                <TruncateTooltip :text="payment.reference_number" :limit="18" placeholder="—" />
              </td>
              <td class="px-4 py-2.5 text-slate-600 dark:text-slate-400">
                <TruncateTooltip :text="payment.notes" :limit="26" placeholder="—" />
              </td>
              <td v-if="!hideActions" class="whitespace-nowrap px-4 py-2 text-right">
                <button type="button" @click="openDeleteModal(payment.id)" aria-label="Delete payment" title="Delete"
                  class="inline-flex h-7 w-7 items-center justify-center rounded-lg text-slate-400 transition hover:bg-red-50 hover:text-[#C24A3E] dark:hover:bg-red-400/10 dark:hover:text-red-400">
                  <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                      d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                  </svg>
                </button>
              </td>
            </tr>
            <tr v-if="!payments.length && !store.loading">
              <td :colspan="hideActions ? 6 : 7" class="px-4 py-6 text-center text-slate-400 dark:text-slate-500">No payments recorded yet.</td>
            </tr>
            <tr v-if="store.loading">
              <td :colspan="hideActions ? 6 : 7" class="px-4 py-6 text-center text-slate-400 dark:text-slate-500">Loading payments…</td>
            </tr>
          </tbody>
        </table>
      </div>

      <div class="flex flex-wrap items-center justify-between gap-2 border-t border-[#E7E3D6] bg-[#FBFAF6] px-4 py-2.5 text-xs dark:border-white/10 dark:bg-white/[0.03]">
        <span class="text-slate-500 dark:text-slate-400">
          Amount paid
          <strong class="ml-1 text-sm font-semibold tabular-nums text-[#0F1B3D] dark:text-white">{{ formatNumber(totalReceived) }}</strong>
        </span>
        <span v-if="isCleared" class="inline-flex items-center gap-1.5 font-semibold text-emerald-600 dark:text-emerald-400">
          <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
          </svg>
          COD settled
        </span>
        <span v-else class="font-semibold tabular-nums text-[#C24A3E] dark:text-red-400">{{ formatNumber(remaining) }} due</span>
      </div>
    </div>

    <!-- Delete confirmation -->
    <teleport to="body">
      <div v-if="deleteModalOpen"
        class="fixed inset-0 z-[100002] flex items-center justify-center bg-[#0A1330]/60 p-4 backdrop-blur-sm">
        <div class="w-full max-w-sm rounded-2xl bg-white p-6 shadow-2xl dark:bg-[#0F1B3D] dark:ring-1 dark:ring-white/10">
          <h3 class="mb-1.5 text-base font-semibold text-[#0F1B3D] dark:text-white">Delete payment</h3>
          <p class="mb-5 text-sm text-slate-600 dark:text-slate-400">
            Are you sure you want to delete this payment record? This action cannot be undone.
          </p>
          <div class="flex justify-end gap-2.5">
            <button type="button" @click="cancelDelete" :disabled="deleting"
              class="rounded-lg border border-[#DEDACB] px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-[#F6F4EE] disabled:opacity-50 dark:border-white/10 dark:text-slate-300 dark:hover:bg-white/[0.06]">
              Cancel
            </button>
            <button type="button" @click="confirmDelete" :disabled="deleting"
              class="rounded-lg bg-[#C24A3E] px-4 py-2 text-sm font-semibold text-white transition hover:bg-[#a83e34] disabled:opacity-50">
              {{ deleting ? 'Deleting…' : 'Delete' }}
            </button>
          </div>
        </div>
      </div>
    </teleport>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, watch, onMounted, onBeforeUnmount, nextTick } from 'vue'
import { useShipmentPaymentStore } from '@/stores/shipmentPaymentStore'
import { useLocalCourierStore } from '@/stores/localCourierStore'
import { useShipmentStore } from '@/stores/shipmentStore'
import { useAccountStore } from '@/stores/accountStore'
import { useToast } from '@/composables/useToast'
import TruncateTooltip from '@/components/common/TruncateTooltip.vue'
import flatpickr from 'flatpickr'
import 'flatpickr/dist/flatpickr.css'

const props = defineProps<{
  shipmentId: number
  totalPayable?: number
  totalReceived?: number
  receivableCod?: number
  deliveryCharges?: number
  localCourierId?: number | string | null
  isDelivered?: boolean
  hasDeliveryChargeVoucher?: boolean
  hideForm?: boolean
  hideActions?: boolean
  compact?: boolean
}>()

const emit = defineEmits<{
  (e: 'paymentChanged'): void
  (e: 'courierUpdated'): void
}>()

// ─── Style tokens ─────────────────────────────────────────────────
const labelClass = 'mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400'
const inputClass =
  'h-10 w-full rounded-lg border border-[#DEDACB] bg-white px-3 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-[#0F1B3D] focus:ring-4 focus:ring-[#0F1B3D]/10 disabled:cursor-not-allowed disabled:bg-[#F6F4EE] dark:border-white/10 dark:bg-white/[0.04] dark:text-white dark:placeholder:text-slate-500 dark:focus:border-amber-400 dark:focus:ring-amber-400/15'
const moneyPrefixClass = 'pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs font-medium text-slate-400'
const thClass = 'whitespace-nowrap px-4 py-2.5 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400'

const methodBadge = (name: string) => {
  const n = (name || '').toLowerCase()
  if (n.includes('cash on delivery') || n.includes('cod')) return 'bg-amber-50 text-amber-700 dark:bg-amber-400/10 dark:text-amber-300'
  if (n.includes('bank') || n.includes('ibft') || n.includes('cheque') || n.includes('card')) return 'bg-sky-50 text-sky-700 dark:bg-sky-400/10 dark:text-sky-300'
  if (n.includes('cash')) return 'bg-emerald-50 text-emerald-700 dark:bg-emerald-400/10 dark:text-emerald-300'
  if (n.includes('jazz') || n.includes('easy')) return 'bg-violet-50 text-violet-700 dark:bg-violet-400/10 dark:text-violet-300'
  return 'bg-slate-100 text-slate-700 dark:bg-white/[0.06] dark:text-slate-300'
}

// ─── Computed totals ──────────────────────────────────────────────
const totalPayable  = computed(() => props.totalPayable ?? 0)
const totalReceived = computed(() => props.totalReceived ?? 0)
const remaining     = computed(() => totalPayable.value - totalReceived.value)
const canRecordCOD  = computed(() => !!props.isDelivered)
const isCleared     = computed(() => remaining.value <= 0)
const hasDeliveryChargeVoucher = computed(() => !!props.hasDeliveryChargeVoucher)

// ─── Stores ───────────────────────────────────────────────────────
const localCourierStore = useLocalCourierStore()
const accountStore      = useAccountStore()
const shipmentStore     = useShipmentStore()
const store             = useShipmentPaymentStore()
const toast             = useToast()

const payments       = computed(() => store.items)
const localCouriers  = computed(() => localCourierStore.items)
const assetAccounts  = computed(() =>
  accountStore.items.filter(
    (a: any) => String(a.acc_class).toLowerCase() === 'assets' && a.is_active !== false
  )
)

// ─── Payment account name lookup ──────────────────────────────────
function accountName(id: number | string | null | undefined) {
  if (!id) return ''
  return accountStore.items.find((a: any) => a.id === id)?.name ?? ''
}

// ─── COD form ─────────────────────────────────────────────────────
const codForm = ref({
  account_id: null as number | null,
  grossAmount: null as number | null,
})
const codSubmitting = ref(false)

const courierForm = ref<{ local_courier_id: number | string; delivery_charges: number }>({
  local_courier_id: props.localCourierId ?? '',
  delivery_charges: Number(props.deliveryCharges) || 0,
})

watch(
  () => [props.localCourierId, props.deliveryCharges],
  () => {
    courierForm.value = {
      local_courier_id: props.localCourierId ?? '',
      delivery_charges: Number(props.deliveryCharges) || 0,
    }
  }
)

const currentCourierCharges = computed(() =>
  hasDeliveryChargeVoucher.value
    ? Number(props.deliveryCharges) || 0
    : Number(courierForm.value.delivery_charges) || 0
)

const codNetDeposit = computed(() =>
  Math.max(0, (Number(codForm.value.grossAmount) || 0) - currentCourierCharges.value)
)

const canSubmitCOD = computed(() =>
  !codSubmitting.value &&
  !!codForm.value.grossAmount && codForm.value.grossAmount > 0 &&
  !!codForm.value.account_id &&
  !!courierForm.value.local_courier_id
)

async function persistCourierIfChanged(): Promise<boolean> {
  const sameCourier = String(courierForm.value.local_courier_id ?? '') === String(props.localCourierId ?? '')
  const sameCharges = Math.abs((Number(courierForm.value.delivery_charges) || 0) - (Number(props.deliveryCharges) || 0)) < 0.01
  if (sameCourier && sameCharges) return true

  try {
    await shipmentStore.update(
      props.shipmentId,
      {
        local_courier_id: courierForm.value.local_courier_id || null,
        delivery_charges: Number(courierForm.value.delivery_charges) || 0,
      } as any,
      [],
      []
    )
    return true
  } catch (err: any) {
    toast.error('❌ ' + (err?.response?.data?.message || 'Failed to update courier details.'))
    return false
  }
}

async function recordCOD() {
  if (!canSubmitCOD.value) return

  codSubmitting.value = true
  try {
    // 1) Save courier / charges first — triggers delivery charge voucher generation
    if (!hasDeliveryChargeVoucher.value) {
      const ok = await persistCourierIfChanged()
      if (!ok) return
    }

    // 2) Record the COD remittance
    await store.createPayment(props.shipmentId, {
      amount: codForm.value.grossAmount,
      payment_date: new Date().toISOString().slice(0, 10),
      payment_method: 'Cash on Delivery',
      account_id: codForm.value.account_id,
      reference_number: '',
      notes: '',
      ...(hasDeliveryChargeVoucher.value ? {} : {
        actual_courier_charges: Number(courierForm.value.delivery_charges) || 0,
      }),
    } as any)

    codForm.value.grossAmount = null
    codForm.value.account_id = null
    toast.success('💰 COD remittance recorded')
    emit('paymentChanged')
    emit('courierUpdated')
  } catch (err: any) {
    toast.error('❌ ' + (err?.response?.data?.message || 'Failed to record COD.'))
  } finally {
    codSubmitting.value = false
  }
}

// ─── Regular payment form ─────────────────────────────────────────
const datePickerRefs = ref<Record<string, any>>({})
const flatpickrInstances: Record<string, any> = {}

const newPayment = ref({
  amount: null as number | null,
  payment_date: new Date().toISOString().split('T')[0],
  account_id: null as number | null,
  reference_number: '',
  notes: '',
})

const submitting = ref(false)
const extraPaymentOpen = ref(false)

const overRemaining = computed(() => {
  const a = Number(newPayment.value.amount) || 0
  return a > 0 && remaining.value > 0 && a > remaining.value + 0.005
})

const canAddPayment = computed(
  () =>
    !submitting.value &&
    !isCleared.value &&
    !!newPayment.value.amount &&
    !!newPayment.value.payment_date &&
    !!newPayment.value.account_id
)

async function addPayment() {
  if (!newPayment.value.account_id) {
    toast.warning('Select the account the customer paid into.')
    return
  }
  if (!newPayment.value.amount || !newPayment.value.payment_date) return

  submitting.value = true
  try {
    await store.createPayment(props.shipmentId, {
      amount: newPayment.value.amount,
      payment_date: newPayment.value.payment_date,
      payment_method: null,
      account_id: newPayment.value.account_id,
      reference_number: newPayment.value.reference_number,
      notes: newPayment.value.notes,
    } as any)

    newPayment.value = {
      amount: null,
      payment_date: new Date().toISOString().split('T')[0],
      account_id: null,
      reference_number: '',
      notes: '',
    }
    extraPaymentOpen.value = false
    await nextTick()
    updateDatePickers()
    toast.success('💰 Payment recorded')
    emit('paymentChanged')
  } catch (err: any) {
    toast.error('❌ ' + (err?.response?.data?.message || 'Failed to record payment.'))
  } finally {
    submitting.value = false
  }
}

// ─── Date pickers ─────────────────────────────────────────────────
function initDatePickers() {
  const fields = ['new_payment_date']
  fields.forEach(field => {
    const el = datePickerRefs.value[field]
    if (el) {
      if (flatpickrInstances[field]) flatpickrInstances[field].destroy()
      flatpickrInstances[field] = flatpickr(el, {
        dateFormat: 'Y-m-d',
        allowInput: true,
        onChange: (_dates: any, dateStr: string) => {
          if (field === 'new_payment_date') newPayment.value.payment_date = dateStr
        },
      })
      const val = newPayment.value.payment_date
      if (val) {
        const clean = typeof val === 'string' && val.includes('T') ? val.split('T')[0] : val
        flatpickrInstances[field].setDate(clean)
      }
    }
  })
}

function updateDatePickers() {
  Object.keys(flatpickrInstances).forEach(field => {
    const inst = flatpickrInstances[field]
    const val = newPayment.value.payment_date
    if (inst && val) {
      const clean = typeof val === 'string' && val.includes('T') ? val.split('T')[0] : val
      inst.setDate(clean)
    }
  })
}

// ─── Delete ───────────────────────────────────────────────────────
const deleteModalOpen = ref(false)
const deleting = ref(false)
const deleteId = ref<number | null>(null)
let isDeleting = false

const openDeleteModal = (id: number) => {
  deleteId.value = id
  deleteModalOpen.value = true
}
const cancelDelete = () => {
  deleteModalOpen.value = false
  deleteId.value = null
}

const confirmDelete = async () => {
  if (!deleteId.value || isDeleting) return
  isDeleting = true
  deleting.value = true
  deleteModalOpen.value = false

  try {
    await store.deletePayment(deleteId.value)
    await nextTick()
    setTimeout(() => toast.success('🗑️ Payment deleted successfully!'), 100)
    emit('paymentChanged')
  } catch (err: any) {
    const msg = err?.response?.data?.message || err?.message || 'Delete failed'
    await nextTick()
    setTimeout(() => toast.error('❌ ' + msg), 100)
  } finally {
    deleting.value = false
    isDeleting = false
    deleteId.value = null
  }
}

// ─── Helpers ──────────────────────────────────────────────────────
const formatNumber = (v: any) =>
  Number(v ?? 0).toLocaleString('en-PK', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
const formatCurrency = (v: any) => `PKR ${formatNumber(v)}`
const formatDate = (d: any) => (d ? new Date(d).toLocaleDateString('en-GB') : '—')

// ─── Mount ────────────────────────────────────────────────────────
onMounted(async () => {
  await Promise.all([
    localCourierStore.fetchItems(1, { per_page: 100 }),
    accountStore.fetchItems(1, { per_page: 500 }),
  ])
  store.fetchPayments(props.shipmentId)
  await nextTick()
  initDatePickers()
})

watch(isCleared, async (cleared) => {
  if (!cleared) {
    await nextTick()
    initDatePickers()
  }
})

onBeforeUnmount(() => {
  Object.values(flatpickrInstances).forEach(inst => inst?.destroy())
})
</script>
