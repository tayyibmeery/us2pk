<template>
  <div class="mt-2">
    <h3 class="text-lg font-semibold mb-3">Payments</h3>

    <!-- ✅ COMPACT summary (edit-modal mode) — inline row, one line on wide screens -->
    <div v-if="compact"
      class="flex flex-wrap items-center gap-x-5 gap-y-2 mb-5 pb-3 text-sm border-b border-gray-200 dark:border-gray-700">
      <div class="flex items-center gap-1.5">
        <span class="text-gray-500 dark:text-gray-400">Amount Due:</span>
        <span class="font-semibold text-gray-800 dark:text-white/90">{{ formatCurrency(totalPayable) }}</span>
      </div>

      <span class="hidden sm:inline text-gray-300 dark:text-gray-600">|</span>

      <div class="flex items-center gap-1.5">
        <span class="text-gray-500 dark:text-gray-400">Amount Paid:</span>
        <span class="font-semibold text-gray-800 dark:text-white/90">{{ formatCurrency(totalReceived) }}</span>
      </div>

      <span class="hidden sm:inline text-gray-300 dark:text-gray-600">|</span>

      <div class="flex items-center gap-1.5">
        <span class="text-gray-500 dark:text-gray-400">COD Amount:</span>
        <span class="font-semibold"
          :class="remaining > 0 ? 'text-red-600 dark:text-red-400' : 'text-green-600 dark:text-green-400'">
          {{ remaining > 0 ? formatCurrency(remaining) : 'Nil' }}
        </span>
      </div>

      <span class="hidden sm:inline text-gray-300 dark:text-gray-600">|</span>

      <div class="flex items-center gap-1.5">
        <span class="text-gray-500 dark:text-gray-400">Payment Status:</span>
        <span v-if="remaining <= 0"
          class="inline-flex items-center gap-1 rounded-full bg-green-50 dark:bg-green-500/10 px-2 py-0.5 text-xs font-medium text-green-700 dark:text-green-400">
          <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
          </svg>
          Cleared
        </span>
        <span v-else
          class="inline-flex items-center gap-1 rounded-full bg-amber-50 dark:bg-amber-500/10 px-2 py-0.5 text-xs font-medium text-amber-700 dark:text-amber-400">
          <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
              d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
          </svg>
          Partially Paid
        </span>
      </div>
    </div>

    <!-- Default summary cards (non-compact) -->
    <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
      <div class="bg-gray-50 dark:bg-gray-800/50 rounded-xl border border-gray-200 dark:border-gray-700 p-4">
        <p class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wide">Amount Due</p>
        <p class="text-xl font-bold text-gray-800 dark:text-white/90">{{ formatCurrency(totalPayable) }}</p>
      </div>
      <div class="bg-gray-50 dark:bg-gray-800/50 rounded-xl border border-gray-200 dark:border-gray-700 p-4">
        <p class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wide">Amount Paid</p>
        <p class="text-xl font-bold text-gray-800 dark:text-white/90">{{ formatCurrency(totalReceived) }}</p>
      </div>
      <div class="bg-gray-50 dark:bg-gray-800/50 rounded-xl border border-gray-200 dark:border-gray-700 p-4">
        <p class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wide">COD Amount</p>
        <p class="text-xl font-bold"
          :class="remaining > 0 ? 'text-red-600 dark:text-red-400' : 'text-green-600 dark:text-green-400'">
          {{ remaining > 0 ? formatCurrency(remaining) : 'Nil' }}
        </p>
      </div>
      <div class="bg-gray-50 dark:bg-gray-800/50 rounded-xl border border-gray-200 dark:border-gray-700 p-4">
        <p class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wide">Payment Status</p>
        <p class="mt-1">
          <span v-if="remaining <= 0"
            class="inline-flex items-center gap-1.5 rounded-full bg-green-50 dark:bg-green-500/10 px-2.5 py-1 text-sm font-medium text-green-700 dark:text-green-400">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
            </svg>
            Cleared
          </span>
          <span v-else
            class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 dark:bg-amber-500/10 px-2.5 py-1 text-sm font-medium text-amber-700 dark:text-amber-400">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            Partially Paid
          </span>
        </p>
      </div>
    </div>

    <!-- Add Payment Form (hidden on view page) -->
    <div v-if="!hideForm"
      class="mb-6 p-5 border border-gray-200 dark:border-gray-700 rounded-xl bg-white dark:bg-gray-800/30 shadow-sm">
      <h4 class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-4">Add a Payment</h4>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">

        <div>
          <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Amount (PKR)</label>
          <input v-model.number="newPayment.amount" type="number" step="0.01" placeholder="0.00"
            class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2 text-sm focus:ring-2 focus:ring-brand-500 focus:border-transparent" />
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Payment Date</label>
          <div class="relative">
            <input :ref="el => { if (el) datePickerRefs.new_payment_date = el }" v-model="newPayment.payment_date"
              type="text"
              class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2 pr-10 text-sm focus:ring-2 focus:ring-brand-500 focus:border-transparent"
              placeholder="Select date" readonly />
            <span class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 pointer-events-none">
              <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd"
                  d="M6 2a1 1 0 00-1 1v1H4a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2h-1V3a1 1 0 10-2 0v1H7V3a1 1 0 00-1-1zm0 5a1 1 0 000 2h8a1 1 0 100-2H6z"
                  clip-rule="evenodd" />
              </svg>
            </span>
          </div>
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Payment Method</label>
          <select v-model="newPayment.payment_method"
            class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2 text-sm focus:ring-2 focus:ring-brand-500 focus:border-transparent">
            <option value="">Select a method</option>
            <option v-for="method in paymentMethods" :key="method.id" :value="method.name"
              :disabled="method.name === 'Cash on Delivery' && !canRecordCOD">
              {{ method.name }}
              <template v-if="method.name === 'Cash on Delivery' && !canRecordCOD"> (available after
                delivery)</template>
            </option>
          </select>
          <p v-if="!canRecordCOD" class="text-xs text-gray-400 mt-1">
            COD can be recorded only after the shipment is marked Delivered.
          </p>
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Reference Number</label>
          <input v-model="newPayment.reference_number" placeholder="e.g. TXN12345"
            class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2 text-sm focus:ring-2 focus:ring-brand-500 focus:border-transparent" />
        </div>

        <!-- Actual Courier Charges Field -->
        <div v-if="newPayment.payment_method === 'Cash on Delivery' && canRecordCOD"
          class="sm:col-span-2 p-4 bg-gray-50 dark:bg-gray-900/50 rounded-lg border border-gray-200 dark:border-gray-700">
          <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
            Actual Courier Charges (PKR)
          </label>
          <input v-model.number="newPayment.actual_courier_charges" type="number" step="0.01" min="0"
            class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2 text-sm focus:ring-2 focus:ring-brand-500 focus:border-transparent" />
          <p class="text-xs text-gray-500 mt-2">
            This will update the shipment's courier fee and deduct it from the COD remittance.
          </p>

          <div
            class="mt-3 pt-3 border-t border-gray-200 dark:border-gray-700 flex justify-between font-bold text-brand-600 dark:text-brand-400">
            <span>Net Amount to be Deposited in Bank:</span>
            <span>{{ formatCurrency(netRemittance) }}</span>
          </div>
        </div>

        <div class="sm:col-span-2">
          <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Notes</label>
          <textarea v-model="newPayment.notes" rows="2" placeholder="Optional notes"
            class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2 text-sm focus:ring-2 focus:ring-brand-500 focus:border-transparent"></textarea>
        </div>
      </div>
      <button type="button" @click="addPayment" :disabled="submitting || !newPayment.amount || !newPayment.payment_date"
        class="mt-4 bg-brand-500 text-white px-5 py-2 rounded-lg hover:bg-brand-600 transition disabled:opacity-50 disabled:cursor-not-allowed text-sm font-medium">
        <span v-if="submitting">Saving…</span>
        <span v-else>Add Payment</span>
      </button>
    </div>

    <!-- Payment Table (smaller font) -->
    <div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800/30">
      <table class="min-w-full text-xs">
        <thead class="bg-gray-100 dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700">
          <tr>
            <th
              class="px-4 py-3 text-left text-[11px] font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
              Date</th>
            <th
              class="px-4 py-3 text-right text-[11px] font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
              Amount (PKR)</th>
            <th
              class="px-4 py-3 text-left text-[11px] font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
              Method</th>
            <th
              class="px-4 py-3 text-left text-[11px] font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
              Reference</th>
            <th
              class="px-4 py-3 text-left text-[11px] font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
              Notes</th>
            <th v-if="!hideActions"
              class="px-4 py-3 text-center text-[11px] font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
              Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="payment in payments" :key="payment.id"
            class="border-b border-gray-100 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition">
            <td class="px-4 py-3 text-gray-700 dark:text-gray-300">{{ formatDate(payment.payment_date) }}</td>
            <td class="px-4 py-3 text-right font-medium text-gray-800 dark:text-white/90">
              {{ formatNumber(payment.amount) }}
            </td>
            <td class="px-4 py-3 text-gray-600 dark:text-gray-400">{{ payment.payment_method || '—' }}</td>
            <td class="px-4 py-3 text-gray-600 dark:text-gray-400">{{ payment.reference_number || '—' }}</td>
            <td class="px-4 py-3 max-w-xs truncate text-gray-600 dark:text-gray-400" :title="payment.notes">
              {{ payment.notes || '—' }}
            </td>
            <td v-if="!hideActions" class="px-4 py-3 text-center">
              <button @click="editPayment(payment)"
                class="text-blue-600 hover:text-blue-800 dark:text-blue-400 dark:hover:text-blue-300 mr-3 transition">Edit</button>
              <button @click="openDeleteModal(payment.id)"
                class="text-red-600 hover:text-red-800 dark:text-red-400 dark:hover:text-red-300 transition">Delete</button>
            </td>
          </tr>
          <tr v-if="!payments.length && !store.loading">
            <td :colspan="hideActions ? 5 : 6" class="py-6 text-center text-gray-400 dark:text-gray-500">
              No payments recorded yet.
            </td>
          </tr>
          <tr v-if="store.loading">
            <td :colspan="hideActions ? 5 : 6" class="py-6 text-center text-gray-400 dark:text-gray-500">
              Loading payments…
            </td>
          </tr>
        </tbody>
        <tfoot class="bg-gray-50 dark:bg-gray-800/80 border-t border-gray-200 dark:border-gray-700">
          <tr>
            <td class="px-4 py-3 text-right font-medium text-gray-700 dark:text-gray-300" colspan="1">Amount Paid</td>
            <td class="px-4 py-3 text-right font-semibold text-gray-800 dark:text-white/90">
              {{ formatNumber(totalReceived) }}
            </td>
            <td :colspan="hideActions ? 3 : 4"></td>
          </tr>
          <tr class="border-t border-gray-200 dark:border-gray-700">
            <td class="px-4 py-3 text-right font-medium text-gray-700 dark:text-gray-300" colspan="1">COD Balance</td>
            <td class="px-4 py-3 text-right">
              <span v-if="remaining <= 0"
                class="inline-flex items-center gap-1.5 font-semibold text-green-600 dark:text-green-400">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                </svg>
                Settled
              </span>
              <span v-else class="font-semibold text-red-600 dark:text-red-400">{{ formatNumber(remaining) }} due</span>
            </td>
            <td :colspan="hideActions ? 3 : 4"></td>
          </tr>
        </tfoot>
      </table>
    </div>

    <!-- Edit Payment Modal (teleported so it floats above the shipment modal) -->
    <teleport to="body">
      <div v-if="editing" class="fixed inset-0 z-[100001] flex items-center justify-center bg-black/50 p-4">
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-xl max-w-md w-full p-6 max-h-[90vh] overflow-y-auto">
          <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-semibold">Edit Payment</h3>
            <button @click="editing = false" class="text-gray-500 hover:text-gray-700 text-2xl leading-none">×</button>
          </div>
          <div class="space-y-4">
            <div>
              <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Amount (PKR)</label>
              <input v-model.number="editForm.amount" type="number" step="0.01" placeholder="0.00"
                class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2 text-sm focus:ring-2 focus:ring-brand-500 focus:border-transparent" />
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Payment Date</label>
              <div class="relative">
                <input :ref="el => { if (el) datePickerRefs.edit_payment_date = el }" v-model="editForm.payment_date"
                  type="text"
                  class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2 pr-10 text-sm focus:ring-2 focus:ring-brand-500 focus:border-transparent"
                  placeholder="Select date" readonly />
                <span class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 pointer-events-none">
                  <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd"
                      d="M6 2a1 1 0 00-1 1v1H4a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2h-1V3a1 1 0 10-2 0v1H7V3a1 1 0 00-1-1zm0 5a1 1 0 000 2h8a1 1 0 100-2H6z"
                      clip-rule="evenodd" />
                  </svg>
                </span>
              </div>
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Payment Method</label>
              <select v-model="editForm.payment_method"
                class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2 text-sm focus:ring-2 focus:ring-brand-500 focus:border-transparent">
                <option value="">Select a method</option>
                <option v-for="method in paymentMethods" :key="method.id" :value="method.name"
                  :disabled="method.name === 'Cash on Delivery' && !canRecordCOD && editForm.payment_method !== 'Cash on Delivery'">
                  {{ method.name }}
                </option>
              </select>
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Reference Number</label>
              <input v-model="editForm.reference_number" placeholder="e.g. TXN12345"
                class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2 text-sm focus:ring-2 focus:ring-brand-500 focus:border-transparent" />
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Notes</label>
              <textarea v-model="editForm.notes" rows="2" placeholder="Optional notes"
                class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2 text-sm focus:ring-2 focus:ring-brand-500 focus:border-transparent"></textarea>
            </div>
            <div class="flex justify-end gap-2">
              <button @click="editing = false"
                class="border px-4 py-2 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition">Cancel</button>
              <button @click="updatePayment"
                class="bg-brand-500 text-white px-4 py-2 rounded-lg hover:bg-brand-600 transition">Save Changes</button>
            </div>
          </div>
        </div>
      </div>
    </teleport>

    <!-- Delete Confirmation Modal -->
    <teleport to="body">
      <div v-if="deleteModalOpen" class="fixed inset-0 z-[100002] flex items-center justify-center bg-black/50 p-4">
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-xl max-w-sm w-full p-6">
          <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-2">Delete Payment</h3>
          <p class="text-sm text-gray-600 dark:text-gray-400 mb-5">
            Are you sure you want to delete this payment record? This action cannot be undone.
          </p>
          <div class="flex justify-end gap-2">
            <button @click="cancelDelete" :disabled="deleting"
              class="px-4 py-2 border rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition disabled:opacity-50">
              Cancel
            </button>
            <button @click="confirmDelete" :disabled="deleting"
              class="px-4 py-2 bg-red-500 text-white rounded-lg hover:bg-red-600 transition disabled:opacity-50">
              {{ deleting ? 'Deleting...' : 'Delete' }}
            </button>
          </div>
        </div>
      </div>
    </teleport>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, watch, onMounted, onBeforeUnmount, nextTick } from 'vue';
import { useShipmentPaymentStore } from '@/stores/shipmentPaymentStore';
import { usePaymentMethodStore } from '@/stores/paymentMethodStore';
import { useToast } from '@/composables/useToast';
import flatpickr from 'flatpickr';
import 'flatpickr/dist/flatpickr.css';

const props = defineProps<{
  shipmentId: number;
  totalPayable?: number;
  totalReceived?: number;
  amountDue?: number;
  receivableCod?: number;
  deliveryCharges?: number;
  isDelivered?: boolean;
  /** Hide the "Add a Payment" form (read-only view mode) */
  hideForm?: boolean;
  /** Hide the Edit/Delete action buttons from the history table */
  hideActions?: boolean;
  /** Render the 4 summary fields as one compact inline row */
  compact?: boolean;
}>();

const totalPayable = computed(() => props.totalPayable ?? 0);
const totalReceived = computed(() => props.totalReceived ?? 0);
const amountDue = computed(() => props.amountDue ?? 0);
const receivableCod = computed(() => props.receivableCod ?? 0);
const remaining = computed(() => totalPayable.value - totalReceived.value);

const canRecordCOD = computed(() => !!props.isDelivered);

const paymentMethodStore = usePaymentMethodStore();
const store = useShipmentPaymentStore();
const toast = useToast();

const payments = computed(() => store.items);
const paymentMethods = computed(() => paymentMethodStore.items);

// Delete confirmation modal
const deleteModalOpen = ref(false);
const deleting = ref(false);
const deleteId = ref<number | null>(null);
let isDeleting = false;

// Currency formatting
const formatNumber = (value: number | string | null | undefined) => {
  const n = Number(value ?? 0);
  return n.toLocaleString('en-PK', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
};

const formatCurrency = (value: number | string | null | undefined) => {
  return `PKR ${formatNumber(value)}`;
};

// Date pickers
const datePickerRefs = ref<Record<string, any>>({});
const flatpickrInstances: Record<string, any> = {};

function initDatePickers() {
  const fields = ['new_payment_date', 'edit_payment_date'];
  fields.forEach(field => {
    const el = datePickerRefs.value[field];
    if (el) {
      if (flatpickrInstances[field]) flatpickrInstances[field].destroy();
      flatpickrInstances[field] = flatpickr(el, {
        dateFormat: 'Y-m-d',
        allowInput: true,
        onChange: (_dates: any, dateStr: string) => {
          if (field === 'new_payment_date') {
            newPayment.value.payment_date = dateStr;
          } else if (field === 'edit_payment_date') {
            editForm.value.payment_date = dateStr;
          }
        },
      });
      const val = field === 'new_payment_date' ? newPayment.value.payment_date : editForm.value.payment_date;
      if (val) {
        const clean = typeof val === 'string' && val.includes('T') ? val.split('T')[0] : val;
        flatpickrInstances[field].setDate(clean);
      }
    }
  });
}

function updateDatePickers() {
  Object.keys(flatpickrInstances).forEach(field => {
    const inst = flatpickrInstances[field];
    const val = field === 'new_payment_date' ? newPayment.value.payment_date : editForm.value.payment_date;
    if (inst && val) {
      const clean = typeof val === 'string' && val.includes('T') ? val.split('T')[0] : val;
      inst.setDate(clean);
    }
  });
}

const newPayment = ref({
  amount: null as number | null,
  payment_date: new Date().toISOString().split('T')[0],
  payment_method: '',
  reference_number: '',
  notes: '',
  actual_courier_charges: 0,
});

const submitting = ref(false);
const editing = ref(false);
const editForm = ref<any>({});
const editId = ref<number | null>(null);

// Live calculation for Net Remittance
const netRemittance = computed(() => {
  const gross = newPayment.value.amount || 0;
  const charges = newPayment.value.actual_courier_charges || 0;
  return Math.max(0, gross - charges);
});

// Reset courier charges when opening form to match shipment defaults
watch(() => newPayment.value.payment_method, (val) => {
  if (val === 'Cash on Delivery') {
    newPayment.value.actual_courier_charges = props.deliveryCharges || 0;
    newPayment.value.amount = remaining.value;
  }
});

// Delete functions
const openDeleteModal = (id: number) => {
  deleteId.value = id;
  deleteModalOpen.value = true;
};

const cancelDelete = () => {
  deleteModalOpen.value = false;
  deleteId.value = null;
};

const confirmDelete = async () => {
  if (!deleteId.value || isDeleting) return;

  isDeleting = true;
  deleting.value = true;
  deleteModalOpen.value = false;

  try {
    await store.deletePayment(deleteId.value);
    await nextTick();
    setTimeout(() => {
      toast.success('🗑️ Payment deleted successfully!');
    }, 100);
    emit('paymentChanged');
  } catch (err: any) {
    const msg = err?.response?.data?.message || err?.message || 'Delete failed';
    await nextTick();
    setTimeout(() => {
      toast.error('❌ ' + msg);
    }, 100);
  } finally {
    deleting.value = false;
    isDeleting = false;
    deleteId.value = null;
  }
};

async function addPayment() {
  if (!newPayment.value.amount || !newPayment.value.payment_date) return;
  submitting.value = true;
  try {
    await store.createPayment(props.shipmentId, newPayment.value);
    newPayment.value = {
      amount: null,
      payment_date: new Date().toISOString().split('T')[0],
      payment_method: '',
      reference_number: '',
      notes: '',
      actual_courier_charges: 0,
    };
    await nextTick();
    updateDatePickers();
    toast.success('💰 Payment recorded successfully!');
    emit('paymentChanged');
  } catch (err: any) {
    console.error(err);
    toast.error('❌ ' + (err?.response?.data?.message || 'Failed to record payment.'));
  } finally {
    submitting.value = false;
  }
}

function editPayment(payment: any) {
  editId.value = payment.id;
  editForm.value = { ...payment };
  editing.value = true;
  nextTick(() => initDatePickers());
}

async function updatePayment() {
  if (!editId.value) return;
  try {
    await store.updatePayment(editId.value, editForm.value);
    editing.value = false;
    toast.success('✅ Payment updated successfully!');
    emit('paymentChanged');
  } catch (err: any) {
    console.error(err);
    toast.error('❌ ' + (err?.response?.data?.message || 'Failed to update payment.'));
  }
}

const emit = defineEmits<{
  (e: 'paymentChanged'): void;
}>();

const formatDate = (date: string | null | undefined) => {
  if (!date) return '—';
  return new Date(date).toLocaleDateString('en-GB');
};

onMounted(async () => {
  await paymentMethodStore.fetchItems(1, { per_page: 100 });
  store.fetchPayments(props.shipmentId);
  await nextTick();
  initDatePickers();
});

watch(() => props.shipmentId, async (newId) => {
  if (newId) {
    store.fetchPayments(newId);
    await nextTick();
    initDatePickers();
  }
});

onBeforeUnmount(() => {
  Object.values(flatpickrInstances).forEach(inst => {
    if (inst) inst.destroy();
  });
});

watch(editing, (newVal) => {
  if (newVal) {
    nextTick(() => {
      const el = datePickerRefs.value.edit_payment_date;
      if (el && flatpickrInstances.edit_payment_date) {
        flatpickrInstances.edit_payment_date.destroy();
        flatpickrInstances.edit_payment_date = flatpickr(el, {
          dateFormat: 'Y-m-d',
          allowInput: true,
          onChange: (_dates: any, dateStr: string) => {
            editForm.value.payment_date = dateStr;
          },
        });
        if (editForm.value.payment_date) {
          const clean = typeof editForm.value.payment_date === 'string' && editForm.value.payment_date.includes('T')
            ? editForm.value.payment_date.split('T')[0]
            : editForm.value.payment_date;
          flatpickrInstances.edit_payment_date.setDate(clean);
        }
      }
    });
  }
});
</script>
