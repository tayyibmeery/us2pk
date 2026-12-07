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
      <!-- ══════════ Courier & delivery charges (Delivered shipments only) ══════════ -->
      <div v-if="canRecordCOD"
        class="mb-4 rounded-xl border border-[#E7E3D6] bg-[#FBFAF6] p-4 dark:border-white/10 dark:bg-white/[0.03]">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
          <h4 class="text-sm font-semibold text-[#0F1B3D] dark:text-white">Courier &amp; delivery charges</h4>
          <span v-if="hasDeliveryChargeVoucher"
            class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400">
            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
            Voucher generated — locked
          </span>
        </div>

        <!-- Read-only once the delivery-charge voucher exists -->
        <div v-if="hasDeliveryChargeVoucher" class="grid grid-cols-1 gap-3 @md:grid-cols-2 @3xl:grid-cols-4">
          <div>
            <label :class="labelClass">Local courier</label>
            <div class="flex h-10 w-full items-center truncate rounded-lg border border-[#E7E3D6] bg-white px-3 text-sm text-slate-700 dark:border-white/10 dark:bg-white/[0.03] dark:text-slate-300">
              {{ localCourierName || '—' }}
            </div>
          </div>
          <div>
            <label :class="labelClass">Delivery charges (PKR)</label>
            <div class="flex h-10 w-full items-center truncate rounded-lg border border-[#E7E3D6] bg-white px-3 text-sm font-mono tabular-nums text-slate-700 dark:border-white/10 dark:bg-white/[0.03] dark:text-slate-300">
              {{ formatCurrency(deliveryCharges) }}
            </div>
          </div>
        </div>

        <!-- Editable while no voucher exists -->
        <div v-else class="grid grid-cols-1 gap-3 @md:grid-cols-2 @3xl:grid-cols-4">
          <div>
            <label :class="labelClass">Local courier</label>
            <select v-model="courierForm.local_courier_id" :class="inputClass">
              <option value="">Select courier</option>
              <option v-for="courier in localCouriers" :key="courier.id" :value="courier.id">{{ courier.name }}</option>
            </select>
          </div>

          <div>
            <label :class="labelClass">Delivery charges (PKR)</label>
            <div class="relative">
              <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs font-medium text-slate-400">Rs</span>
              <input v-model.number="courierForm.delivery_charges" type="number" step="0.01" min="0" placeholder="0.00"
                @keydown.enter.prevent :class="[inputClass, 'pl-9 font-mono tabular-nums']" />
            </div>
          </div>

          <div class="flex items-end @md:col-span-2 @3xl:col-span-1">
            <button type="button" @click="saveCourier" :disabled="courierSaving || !courierChanged"
              class="inline-flex h-10 w-full items-center justify-center gap-2 rounded-lg border border-[#0F1B3D] px-4 text-sm font-semibold text-[#0F1B3D] transition hover:bg-[#0F1B3D] hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500/70 disabled:cursor-not-allowed disabled:opacity-50 dark:border-amber-400 dark:text-amber-300 dark:hover:bg-amber-400 dark:hover:text-[#0A1330]">
              <svg v-if="courierSaving" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z" />
              </svg>
              {{ courierSaving ? 'Saving…' : 'Update courier' }}
            </button>
          </div>
        </div>

        <!-- PRE-VOUCHER: show the planning math (fee will be deducted from 1st COD) -->
        <div v-if="remaining > 0 && !hasDeliveryChargeVoucher"
          class="mt-3 grid grid-cols-1 items-center gap-2 rounded-lg border border-amber-200 bg-amber-50/60 px-4 py-3 dark:border-amber-400/20 dark:bg-amber-400/5 @md:grid-cols-[1fr_auto_1fr_auto_1fr]">
          <div>
            <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">COD amount</p>
            <p class="text-sm font-semibold tabular-nums text-[#0F1B3D] dark:text-white">{{ formatCurrency(codAmount) }}</p>
          </div>
          <span class="hidden text-lg font-semibold text-slate-400 @md:block">−</span>
          <div>
            <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Courier charges</p>
            <p class="text-sm font-semibold tabular-nums text-[#C24A3E] dark:text-red-400">{{ formatCurrency(currentCourierCharges) }}</p>
          </div>
          <span class="hidden text-lg font-semibold text-slate-400 @md:block">=</span>
          <div>
            <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Expected from courier</p>
            <p class="text-base font-semibold tabular-nums text-emerald-600 dark:text-emerald-400">{{ formatCurrency(netFromCourier) }}</p>
          </div>
        </div>

        <!-- POST-VOUCHER: full remaining will be remitted (fee already applied) -->
        <div v-else-if="remaining > 0 && hasDeliveryChargeVoucher"
          class="mt-3 rounded-lg border border-emerald-200 bg-emerald-50/60 px-4 py-3 dark:border-emerald-400/20 dark:bg-emerald-400/5">
          <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
              <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Awaiting courier remittance</p>
              <p class="text-base font-semibold tabular-nums text-[#0F1B3D] dark:text-white">{{ formatCurrency(remaining) }}</p>
            </div>
            <p class="max-w-md text-xs text-slate-600 dark:text-slate-400">
              Courier fees of
              <strong class="text-[#C24A3E] dark:text-red-400">{{ formatCurrency(deliveryCharges) }}</strong>
              have already been deducted from the first COD remittance — the courier will remit the
              <strong class="text-emerald-600 dark:text-emerald-400">full {{ formatCurrency(remaining) }}</strong>.
            </p>
          </div>
        </div>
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
            This shipment is fully paid, so no more payments can be added. You can still correct or remove a payment below.
          </p>
        </div>
      </div>

      <!-- Record a payment -->
      <div v-else class="mb-4 rounded-xl border border-[#E7E3D6] bg-white p-4 dark:border-white/10 dark:bg-white/[0.02]">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
          <h4 class="text-sm font-semibold text-[#0F1B3D] dark:text-white">Record a payment</h4>
          <span class="text-xs text-slate-500 dark:text-slate-400">
            Remaining
            <strong class="ml-1 font-semibold tabular-nums text-[#C24A3E] dark:text-red-400">{{ formatCurrency(remaining) }}</strong>
          </span>
        </div>

        <div class="grid grid-cols-1 gap-3 @md:grid-cols-2 @3xl:grid-cols-6">
          <div>
            <label :class="labelClass">Amount (PKR) <span class="text-red-500">*</span></label>
            <input v-model.number="newPayment.amount" type="number" step="0.01" min="0" placeholder="0.00"
              @keydown.enter.prevent :class="[inputClass, 'font-mono tabular-nums']" />
            <p v-if="canRecordCOD" class="mt-1 text-[11px] text-amber-600 dark:text-amber-400">
              Put the total COD amount the customer pays the courier here —
              <strong>not</strong> the net remitted after courier deductions.
            </p>
          </div>

          <div>
            <label :class="labelClass">Date <span class="text-red-500">*</span></label>
            <div class="relative">
              <input :ref="el => { if (el) datePickerRefs.new_payment_date = el }" v-model="newPayment.payment_date"
                type="text" readonly placeholder="Select date" :class="[inputClass, 'cursor-pointer pr-9']" />
              <svg class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none"
                stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                  d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" />
              </svg>
            </div>
          </div>

          <div>
            <label :class="labelClass">Method <span class="text-red-500">*</span></label>
            <select v-model="newPayment.payment_method" required
              :class="[inputClass, !newPayment.payment_method && newPayment.amount ? 'border-amber-400 dark:border-amber-400/60' : '']">
              <option value="">Select method</option>
              <option v-for="method in paymentMethods" :key="method.id" :value="method.name"
                :disabled="method.name === 'Cash on Delivery' && !canRecordCOD">
                {{ method.name }}{{ method.name === 'Cash on Delivery' && !canRecordCOD ? ' (after delivery)' : '' }}
              </option>
            </select>
          </div>

          <div>
            <label :class="labelClass">Reference</label>
            <input v-model="newPayment.reference_number" placeholder="e.g. TXN12345" @keydown.enter.prevent
              :class="inputClass" />
          </div>

          <div>
            <label :class="labelClass">Notes</label>
            <input v-model="newPayment.notes" placeholder="Optional" @keydown.enter.prevent :class="inputClass" />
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

        <p v-if="!newPayment.payment_method" class="mt-2 text-xs text-amber-600 dark:text-amber-400">
          Select a payment method to add a payment.
        </p>
        <p v-if="overRemaining" class="mt-2 text-xs text-amber-600 dark:text-amber-400">
          This is more than the remaining balance of {{ formatCurrency(remaining) }}.
        </p>
        <p v-if="!canRecordCOD" class="mt-2 text-xs text-slate-400 dark:text-slate-500">
          Cash on Delivery can be recorded once the shipment is marked Delivered.
        </p>

        <!-- COD-only extra: courier fee input shown ONLY when no voucher exists yet -->
        <div v-if="newPayment.payment_method === 'Cash on Delivery' && canRecordCOD"
          class="mt-3 rounded-lg border border-amber-200 bg-amber-50/60 px-4 py-3 dark:border-amber-400/20 dark:bg-amber-400/5">
          <div :class="['grid items-end gap-3', hasDeliveryChargeVoucher ? 'grid-cols-1' : 'grid-cols-1 @md:grid-cols-2']">
            <div v-if="!hasDeliveryChargeVoucher">
              <label :class="labelClass">Actual courier charges (PKR)</label>
              <input v-model.number="newPayment.actual_courier_charges" type="number" step="0.01" min="0"
                @keydown.enter.prevent :class="[inputClass, 'font-mono tabular-nums']" />
            </div>
            <div class="text-sm">
              <span class="text-xs text-slate-500 dark:text-slate-400">
                {{ hasDeliveryChargeVoucher
                  ? 'Will be remitted in full (fees already deducted on first COD)'
                  : 'Net to be deposited in bank' }}
              </span>
              <p class="text-lg font-semibold tabular-nums text-[#0F1B3D] dark:text-amber-300">{{ formatCurrency(netRemittance) }}</p>
            </div>
          </div>
        </div>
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
                <TruncateTooltip :text="payment.reference_number" :limit="18" placeholder="—" />
              </td>
              <td class="px-4 py-2.5 text-slate-600 dark:text-slate-400">
                <TruncateTooltip :text="payment.notes" :limit="26" placeholder="—" />
              </td>
              <td v-if="!hideActions" class="whitespace-nowrap px-4 py-2 text-right">
                <button type="button" @click="editPayment(payment)" aria-label="Edit payment" title="Edit"
                  class="inline-flex h-7 w-7 items-center justify-center rounded-lg text-slate-400 transition hover:bg-[#F1EEE4] hover:text-[#0F1B3D] dark:hover:bg-white/[0.08] dark:hover:text-white">
                  <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                      d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125" />
                  </svg>
                </button>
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
              <td :colspan="hideActions ? 5 : 6" class="px-4 py-6 text-center text-slate-400 dark:text-slate-500">No payments recorded yet.</td>
            </tr>
            <tr v-if="store.loading">
              <td :colspan="hideActions ? 5 : 6" class="px-4 py-6 text-center text-slate-400 dark:text-slate-500">Loading payments…</td>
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

    <!-- Edit payment modal -->
    <teleport to="body">
      <div v-if="editing"
        class="fixed inset-0 z-[100001] flex items-center justify-center bg-[#0A1330]/60 p-4 backdrop-blur-sm">
        <div class="max-h-[90vh] w-full max-w-md overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl dark:bg-[#0F1B3D] dark:ring-1 dark:ring-white/10">
          <div class="mb-4 flex items-center justify-between">
            <h3 class="text-base font-semibold text-[#0F1B3D] dark:text-white">Edit payment</h3>
            <button type="button" @click="editing = false" aria-label="Close"
              class="flex h-8 w-8 items-center justify-center rounded-full text-slate-400 transition hover:bg-[#F6F4EE] hover:text-[#0F1B3D] dark:hover:bg-white/[0.08] dark:hover:text-white">
              <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
              </svg>
            </button>
          </div>

          <div class="space-y-3">
            <div>
              <label :class="labelClass">Amount (PKR)</label>
              <input v-model.number="editForm.amount" type="number" step="0.01" placeholder="0.00"
                @keydown.enter.prevent :class="[inputClass, 'font-mono tabular-nums']" />
            </div>
            <div>
              <label :class="labelClass">Payment date</label>
              <input :ref="el => { if (el) datePickerRefs.edit_payment_date = el }" v-model="editForm.payment_date"
                type="text" readonly placeholder="Select date" :class="[inputClass, 'cursor-pointer']" />
            </div>
            <div>
              <label :class="labelClass">Method <span class="text-red-500">*</span></label>
              <select v-model="editForm.payment_method" required :class="inputClass">
                <option value="">Select method</option>
                <option v-for="method in paymentMethods" :key="method.id" :value="method.name"
                  :disabled="method.name === 'Cash on Delivery' && !canRecordCOD && editForm.payment_method !== 'Cash on Delivery'">
                  {{ method.name }}
                </option>
              </select>
            </div>
            <div>
              <label :class="labelClass">Reference</label>
              <input v-model="editForm.reference_number" placeholder="e.g. TXN12345" @keydown.enter.prevent
                :class="inputClass" />
            </div>
            <div>
              <label :class="labelClass">Notes</label>
              <textarea v-model="editForm.notes" rows="2" placeholder="Optional notes"
                :class="[inputClass, 'h-auto py-2']"></textarea>
            </div>
            <div class="flex justify-end gap-2.5 pt-2">
              <button type="button" @click="editing = false"
                class="rounded-lg border border-[#DEDACB] px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-[#F6F4EE] dark:border-white/10 dark:text-slate-300 dark:hover:bg-white/[0.06]">
                Cancel
              </button>
              <button type="button" @click="updatePayment" :disabled="!editForm.payment_method"
                class="rounded-lg bg-[#0F1B3D] px-5 py-2 text-sm font-semibold text-white transition hover:bg-[#16265A] disabled:cursor-not-allowed disabled:opacity-50 dark:bg-amber-400 dark:text-[#0A1330] dark:hover:bg-amber-300">
                Save changes
              </button>
            </div>
          </div>
        </div>
      </div>
    </teleport>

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
import { usePaymentMethodStore } from '@/stores/paymentMethodStore'
import { useLocalCourierStore } from '@/stores/localCourierStore'
import { useShipmentStore } from '@/stores/shipmentStore'
import { useToast } from '@/composables/useToast'
import TruncateTooltip from '@/components/common/TruncateTooltip.vue'
import flatpickr from 'flatpickr'
import 'flatpickr/dist/flatpickr.css'

const props = defineProps<{
  shipmentId: number
  totalPayable?: number
  totalReceived?: number
  amountDue?: number
  receivableCod?: number
  deliveryCharges?: number
  localCourierId?: number | string | null
  isDelivered?: boolean
  /** True once the shipment has an active shipment_delivery_charge voucher */
  hasDeliveryChargeVoucher?: boolean
  hideForm?: boolean
  hideActions?: boolean
  compact?: boolean
}>()

const emit = defineEmits<{
  (e: 'paymentChanged'): void
  (e: 'courierUpdated'): void
}>()

const labelClass = 'mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400'
const inputClass =
  'h-10 w-full rounded-lg border border-[#DEDACB] bg-white px-3 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-[#0F1B3D] focus:ring-4 focus:ring-[#0F1B3D]/10 disabled:cursor-not-allowed disabled:bg-[#F6F4EE] dark:border-white/10 dark:bg-white/[0.04] dark:text-white dark:placeholder:text-slate-500 dark:focus:border-amber-400 dark:focus:ring-amber-400/15'
const thClass = 'whitespace-nowrap px-4 py-2.5 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400'

const methodBadge = (name: string) => {
  const n = (name || '').toLowerCase()
  if (n.includes('cash on delivery') || n.includes('cod')) return 'bg-amber-50 text-amber-700 dark:bg-amber-400/10 dark:text-amber-300'
  if (n.includes('bank') || n.includes('ibft') || n.includes('cheque') || n.includes('card')) return 'bg-sky-50 text-sky-700 dark:bg-sky-400/10 dark:text-sky-300'
  if (n.includes('cash')) return 'bg-emerald-50 text-emerald-700 dark:bg-emerald-400/10 dark:text-emerald-300'
  if (n.includes('jazz') || n.includes('easy')) return 'bg-violet-50 text-violet-700 dark:bg-violet-400/10 dark:text-violet-300'
  return 'bg-slate-100 text-slate-700 dark:bg-white/[0.06] dark:text-slate-300'
}

const totalPayable = computed(() => props.totalPayable ?? 0)
const totalReceived = computed(() => props.totalReceived ?? 0)
const remaining = computed(() => totalPayable.value - totalReceived.value)
const canRecordCOD = computed(() => !!props.isDelivered)
const isCleared = computed(() => remaining.value <= 0)
const hasDeliveryChargeVoucher = computed(() => !!props.hasDeliveryChargeVoucher)

const paymentMethodStore = usePaymentMethodStore()
const localCourierStore = useLocalCourierStore()
const shipmentStore = useShipmentStore()
const store = useShipmentPaymentStore()
const toast = useToast()

const payments = computed(() => store.items)
const paymentMethods = computed(() => paymentMethodStore.items)
const localCouriers = computed(() => localCourierStore.items)

const localCourierName = computed(() => {
  const id = props.localCourierId
  if (id === null || id === undefined || id === '') return ''
  const c = localCouriers.value.find((c: any) => String(c.id) === String(id))
  return c?.name || ''
})

// Delete
const deleteModalOpen = ref(false)
const deleting = ref(false)
const deleteId = ref<number | null>(null)
let isDeleting = false

const formatNumber = (value: number | string | null | undefined) =>
  Number(value ?? 0).toLocaleString('en-PK', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
const formatCurrency = (value: number | string | null | undefined) => `PKR ${formatNumber(value)}`
const formatDate = (date: string | null | undefined) => {
  if (!date) return '—'
  return new Date(date).toLocaleDateString('en-GB')
}

// Courier form
const courierForm = ref<{ local_courier_id: number | string; delivery_charges: number }>({
  local_courier_id: props.localCourierId ?? '',
  delivery_charges: Number(props.deliveryCharges) || 0,
})
const courierSaving = ref(false)

watch(
  () => [props.localCourierId, props.deliveryCharges],
  () => {
    courierForm.value = {
      local_courier_id: props.localCourierId ?? '',
      delivery_charges: Number(props.deliveryCharges) || 0,
    }
  }
)

const courierChanged = computed(
  () =>
    String(courierForm.value.local_courier_id ?? '') !== String(props.localCourierId ?? '') ||
    (Number(courierForm.value.delivery_charges) || 0) !== (Number(props.deliveryCharges) || 0)
)

const codAmount = computed(() => Math.max(0, remaining.value))
const currentCourierCharges = computed(() => Number(courierForm.value.delivery_charges) || 0)

/**
 * Net expected from the courier:
 *  - No voucher yet → cod − courier fees (fee will be deducted on first COD)
 *  - Voucher exists → full cod (fee already deducted on first COD)
 */
const netFromCourier = computed(() => {
  if (hasDeliveryChargeVoucher.value) return codAmount.value
  return Math.max(0, codAmount.value - currentCourierCharges.value)
})

async function saveCourier() {
  if (courierSaving.value || !courierChanged.value) return
  courierSaving.value = true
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
    toast.success('🚚 Courier details updated!')
    emit('courierUpdated')
  } catch (err: any) {
    console.error(err)
    toast.error('❌ ' + (err?.response?.data?.message || 'Failed to update courier details.'))
  } finally {
    courierSaving.value = false
  }
}

// Date pickers
const datePickerRefs = ref<Record<string, any>>({})
const flatpickrInstances: Record<string, any> = {}

function initDatePickers() {
  const fields = ['new_payment_date', 'edit_payment_date']
  fields.forEach(field => {
    const el = datePickerRefs.value[field]
    if (el) {
      if (flatpickrInstances[field]) flatpickrInstances[field].destroy()
      flatpickrInstances[field] = flatpickr(el, {
        dateFormat: 'Y-m-d',
        allowInput: true,
        onChange: (_dates: any, dateStr: string) => {
          if (field === 'new_payment_date') newPayment.value.payment_date = dateStr
          else if (field === 'edit_payment_date') editForm.value.payment_date = dateStr
        },
      })
      const val = field === 'new_payment_date' ? newPayment.value.payment_date : editForm.value.payment_date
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
    const val = field === 'new_payment_date' ? newPayment.value.payment_date : editForm.value.payment_date
    if (inst && val) {
      const clean = typeof val === 'string' && val.includes('T') ? val.split('T')[0] : val
      inst.setDate(clean)
    }
  })
}

const newPayment = ref({
  amount: null as number | null,
  payment_date: new Date().toISOString().split('T')[0],
  payment_method: '',
  reference_number: '',
  notes: '',
  actual_courier_charges: 0,
})

const submitting = ref(false)
const editing = ref(false)
const editForm = ref<any>({})
const editId = ref<number | null>(null)

const canAddPayment = computed(
  () =>
    !submitting.value &&
    !isCleared.value &&
    !!newPayment.value.amount &&
    !!newPayment.value.payment_date &&
    !!newPayment.value.payment_method
)

/**
 * Net that will actually hit the bank / cash drawer:
 *  - If a delivery-charge voucher already exists → courier fees were already
 *    deducted on the first COD remittance, so remit in full.
 *  - Otherwise → subtract the "actual courier charges" being entered now.
 */
const netRemittance = computed(() => {
  const gross = Number(newPayment.value.amount) || 0
  if (hasDeliveryChargeVoucher.value) return gross
  const charges = Number(newPayment.value.actual_courier_charges) || 0
  return Math.max(0, gross - charges)
})

const overRemaining = computed(() => {
  const amount = Number(newPayment.value.amount) || 0
  return amount > 0 && remaining.value > 0 && amount > remaining.value + 0.005
})

// When user picks COD, prefill courier charges (only if no voucher yet) & amount (only if blank)
watch(() => newPayment.value.payment_method, (val) => {
  if (val === 'Cash on Delivery') {
    if (!hasDeliveryChargeVoucher.value) {
      newPayment.value.actual_courier_charges = props.deliveryCharges || 0
    } else {
      newPayment.value.actual_courier_charges = 0
    }
    if (!newPayment.value.amount) {
      newPayment.value.amount = remaining.value
    }
  }
})
watch(
  () => props.deliveryCharges,
  (newVal) => {
    if (
      newPayment.value.payment_method === 'Cash on Delivery' &&
      !hasDeliveryChargeVoucher.value
    ) {
      newPayment.value.actual_courier_charges = Number(newVal) || 0
    }
  }
)
// On Delivered + COD due → auto-select COD and pre-fill amount
watch(
  [() => props.isDelivered, remaining],
  ([delivered, rem]) => {
    if (delivered && rem > 0) {
      if (!newPayment.value.payment_method) {
        newPayment.value.payment_method = 'Cash on Delivery'
      }
      if (!newPayment.value.amount) {
        newPayment.value.amount = rem
      }
    }
  },
  { immediate: true }
)

// Delete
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

async function addPayment() {
  if (isCleared.value) {
    toast.warning('This shipment is already fully paid.')
    return
  }
  if (!newPayment.value.payment_method) {
    toast.warning('Please select a payment method.')
    return
  }
  if (!newPayment.value.amount || !newPayment.value.payment_date) return

  submitting.value = true
  try {
    // Only send actual_courier_charges when we're the FIRST COD payment
    // (i.e. no delivery-charge voucher exists yet). Otherwise the backend
    // would receive 0 and overwrite the shipment's delivery_charges.
    const payload: any = {
      amount: newPayment.value.amount,
      payment_date: newPayment.value.payment_date,
      payment_method: newPayment.value.payment_method,
      reference_number: newPayment.value.reference_number,
      notes: newPayment.value.notes,
    }
    if (!hasDeliveryChargeVoucher.value) {
      payload.actual_courier_charges = Number(newPayment.value.actual_courier_charges) || 0
    }

    await store.createPayment(props.shipmentId, payload)

    newPayment.value = {
      amount: null,
      payment_date: new Date().toISOString().split('T')[0],
      payment_method: '',
      reference_number: '',
      notes: '',
      actual_courier_charges: 0,
    }
    await nextTick()
    updateDatePickers()
    toast.success('💰 Payment recorded successfully!')
    emit('paymentChanged')
  } catch (err: any) {
    console.error(err)
    toast.error('❌ ' + (err?.response?.data?.message || 'Failed to record payment.'))
  } finally {
    submitting.value = false
  }
}

function editPayment(payment: any) {
  editId.value = payment.id
  editForm.value = { ...payment }
  editing.value = true
  nextTick(() => initDatePickers())
}

async function updatePayment() {
  if (!editId.value) return
  if (!editForm.value.payment_method) {
    toast.warning('Please select a payment method.')
    return
  }
  try {
    await store.updatePayment(editId.value, editForm.value)
    editing.value = false
    toast.success('✅ Payment updated successfully!')
    emit('paymentChanged')
  } catch (err: any) {
    console.error(err)
    toast.error('❌ ' + (err?.response?.data?.message || 'Failed to update payment.'))
  }
}

onMounted(async () => {
  await Promise.all([
    paymentMethodStore.fetchItems(1, { per_page: 100 }),
    localCourierStore.fetchItems(1, { per_page: 100 }),
  ])
  store.fetchPayments(props.shipmentId)
  await nextTick()
  initDatePickers()
})

watch(() => props.shipmentId, async (newId) => {
  if (newId) {
    store.fetchPayments(newId)
    await nextTick()
    initDatePickers()
  }
})

watch(isCleared, async (cleared) => {
  if (!cleared) {
    await nextTick()
    initDatePickers()
  }
})

onBeforeUnmount(() => {
  Object.values(flatpickrInstances).forEach(inst => {
    if (inst) inst.destroy()
  })
})

watch(editing, (newVal) => {
  if (newVal) {
    nextTick(() => {
      const el = datePickerRefs.value.edit_payment_date
      if (el && flatpickrInstances.edit_payment_date) {
        flatpickrInstances.edit_payment_date.destroy()
        flatpickrInstances.edit_payment_date = flatpickr(el, {
          dateFormat: 'Y-m-d',
          allowInput: true,
          onChange: (_dates: any, dateStr: string) => {
            editForm.value.payment_date = dateStr
          },
        })
        if (editForm.value.payment_date) {
          const clean = typeof editForm.value.payment_date === 'string' && editForm.value.payment_date.includes('T')
            ? editForm.value.payment_date.split('T')[0]
            : editForm.value.payment_date
          flatpickrInstances.edit_payment_date.setDate(clean)
        }
      }
    })
  }
})
</script>
