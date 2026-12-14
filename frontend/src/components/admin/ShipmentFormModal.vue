<!-- src/components/admin/ShipmentFormModal.vue -->
<template>
  <FormModal :isOpen="isOpen" :title="isEdit ? 'Edit shipment' : 'New shipment'" :subtitle="subtitle"
    :saveLabel="isEdit ? 'Update' : 'Create'" :loading="saving" @close="close" @save="save">

    <template #top>
      <div v-if="isEdit && initialData?.id" class="mb-2">
        <div
          class="flex flex-wrap items-center justify-between gap-x-6 gap-y-2 rounded-xl bg-[#0F1B3D] px-4 py-2.5 text-white dark:bg-white/[0.06]">
          <div class="flex items-center gap-2.5">
            <span class="text-sm font-semibold tracking-wide">{{ formData.shipment_code || '—' }}</span>
            <span v-if="selectedStatusName"
              :class="['inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset', statusTone(selectedStatusName).badge]">
              <span
                :class="['h-1.5 w-1.5 rounded-full', statusTone(selectedStatusName).dot]"></span>{{ selectedStatusName }}
            </span>
          </div>
          <dl class="flex flex-wrap items-center gap-x-6 gap-y-1 text-sm tabular-nums">
            <div class="flex gap-1.5">
              <dt class="text-slate-300">Total</dt>
              <dd class="font-semibold">{{ formatCurrency(paymentStats.totalPayable) }}</dd>
            </div>
            <div class="flex gap-1.5">
              <dt class="text-slate-300">Paid</dt>
              <dd class="font-semibold text-emerald-300">{{ formatCurrency(paymentStats.totalReceived) }}</dd>
            </div>
            <div class="flex gap-1.5">
              <dt class="text-slate-300">COD</dt>
              <dd class="font-semibold" :class="paymentRemaining > 0 ? 'text-amber-300' : 'text-emerald-300'">
                {{ paymentRemaining > 0 ? formatCurrency(paymentRemaining) : 'Nil' }}</dd>
            </div>
            <span class="rounded-full px-2 py-0.5 text-xs font-semibold"
              :class="isPaymentCleared ? 'bg-emerald-400/20 text-emerald-200' : 'bg-amber-400/20 text-amber-200'">
              {{ isPaymentCleared ? 'Cleared' : 'Partially paid' }}
            </span>
          </dl>
        </div>

        <div role="tablist" class="mt-2 inline-flex rounded-lg bg-[#F1EEE4] p-0.5 dark:bg-white/[0.06]">
          <button v-for="tab in tabs" :key="tab.key" type="button" role="tab" :aria-selected="activeTab === tab.key"
            @click="activeTab = tab.key"
            :class="['inline-flex items-center gap-2 rounded-md px-4 py-1.5 text-sm font-medium transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500/70',
              activeTab === tab.key ? 'bg-white text-[#0F1B3D] shadow-sm dark:bg-amber-400 dark:text-[#0A1330]' : 'text-slate-600 hover:text-[#0F1B3D] dark:text-slate-300 dark:hover:text-white']">
            {{ tab.label }}
            <span v-if="tab.key === 'payments'"
              :class="['min-w-5 rounded-full px-1.5 text-[11px] font-semibold', isPaymentCleared ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-700']">{{ paymentCount }}</span>
          </button>
        </div>

        <div v-show="activeTab === 'payments'" class="pt-3" role="tabpanel">
          <ShipmentPayments :shipment-id="initialData.id" :total-payable="paymentStats.totalPayable"
            :total-received="paymentStats.totalReceived" :receivable-cod="paymentStats.receivableCod"
            :delivery-charges="formData.delivery_charges || paymentStats.deliveryCharges"
            :is-delivered="paymentStats.isDelivered" :local-courier-id="formData.local_courier_id || null"
            :has-delivery-charge-voucher="paymentStats.hasDeliveryChargeVoucher" :compact="true"
            @paymentChanged="handlePaymentChanged" @courierUpdated="handleCourierUpdated" />
        </div>
      </div>
    </template>

    <template #footer-start>
      <div v-if="!isEdit" class="flex flex-wrap items-center gap-x-5 gap-y-1">
        <span>Total payable <strong
            class="ml-1 font-semibold tabular-nums text-[#0F1B3D] dark:text-white">{{ formatCurrency(totalAmount) }}</strong></span>
        <span>COD <strong class="ml-1 font-semibold tabular-nums"
            :class="receivableCod > 0 ? 'text-[#C24A3E] dark:text-red-400' : 'text-emerald-600 dark:text-emerald-400'">{{ formatCurrency(receivableCod) }}</strong></span>
      </div>
    </template>

    <template #fields>
      <div v-show="!isEdit || activeTab === 'details'" class="sf @container space-y-3">

        <section class="sf-card">
          <header class="sf-head">
            <span class="sf-icon"><svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                  d="M21 8l-9-5-9 5 9 5 9-5zM3 8v8l9 5 9-5V8M12 13v8" />
              </svg></span>
            <h3>Shipment details</h3>
            <p>Who it is for and what is coming</p>
          </header>
          <div :class="gridClass">
            <div>
              <label :class="labelClass">Customer <span class="text-red-500">*</span></label>
              <div ref="userPickerRef" class="relative">
                <input v-model="userSearch" type="text"
                  :placeholder="usersLoading ? 'Loading users…' : 'Search by name, email or code…'"
                  :disabled="usersLoading" autocomplete="off" :title="userSearch" @input="onUserSearch"
                  @focus="onUserSearchFocus" @keydown.enter.prevent :class="[inputClass, 'truncate pr-8']" />
                <span v-if="formData.user_id && selectedUser"
                  class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 font-bold text-emerald-500">✓</span>
                <div v-if="showUserDropdown && filteredUsers.length"
                  class="absolute left-0 z-50 mt-1 max-h-52 w-[20rem] max-w-[80vw] overflow-auto rounded-xl border border-[#E7E3D6] bg-white p-1 shadow-xl dark:border-white/10 dark:bg-[#16265A]">
                  <button v-for="u in filteredUsers" :key="u.id" type="button" @click="selectUser(u)"
                    :class="['flex w-full items-center gap-2.5 rounded-lg px-2.5 py-1.5 text-left hover:bg-[#F6F4EE] dark:hover:bg-white/[0.06]', formData.user_id === u.id ? 'bg-[#F1EEE4] dark:bg-white/[0.08]' : '']">
                    <span
                      class="flex h-7 w-7 flex-shrink-0 items-center justify-center rounded-full bg-[#0F1B3D] text-xs font-semibold text-amber-300">{{ (u.name || '?').charAt(0).toUpperCase() }}</span>
                    <span class="min-w-0 flex-1">
                      <span
                        class="block truncate text-sm font-medium text-[#0F1B3D] dark:text-white">{{ u.name }}</span>
                      <span class="block truncate text-xs text-slate-500 dark:text-slate-400">{{ u.email }}</span>
                    </span>
                    <span
                      class="rounded bg-[#F1EEE4] px-1.5 py-0.5 text-[11px] text-[#0F1B3D] dark:bg-white/[0.08] dark:text-slate-200">{{ u.pcode || 'N/A' }}</span>
                  </button>
                </div>
              </div>
            </div>
            <div>
              <label :class="labelClass">Shipment code</label>
              <div :class="readonlyClass">{{ formData.shipment_code || 'Auto-generated' }}</div>
            </div>
            <div>
              <label :class="labelClass">Seller tracker ID</label>
              <input v-model="formData.seller_tracker_id" type="text" placeholder="e.g. 1Z999…" @keydown.enter.prevent
                :class="inputClass" />
            </div>
            <div>
              <label :class="labelClass">Site</label>
              <select v-model="formData.site_id" :disabled="sitesLoading" :class="inputClass">
                <option value="">{{ sitesLoading ? 'Loading…' : 'Select site' }}</option>
                <option v-for="site in sites" :key="site.id" :value="site.id">{{ site.name }}</option>
              </select>
            </div>
            <div>
              <label :class="labelClass">Weight and unit <span class="text-red-500">*</span></label>
              <div class="flex gap-1.5">
                <input v-model.number="formData.weight" type="number" step="0.01" min="0" placeholder="1.5" required
                  @keydown.enter.prevent :class="[inputClass, 'min-w-0 flex-1 tabular-nums']" />
                <select v-model="formData.weight_unit" required aria-label="Weight unit"
                  :class="[inputClass, '!w-20 !px-1.5']">
                  <option value="ounce">oz</option>
                  <option value="gram">g</option>
                  <option value="kg">kg</option>
                  <option value="pound">lb</option>
                </select>
              </div>
            </div>
            <div>
              <label :class="labelClass">Bought by <span class="text-red-500">*</span></label>
              <div role="radiogroup" class="flex h-10 rounded-lg bg-[#F1EEE4] p-0.5 dark:bg-white/[0.06]">
                <button v-for="opt in boughtByOptions" :key="opt.value" type="button" role="radio"
                  :aria-checked="formData.bought_by === opt.value" @click="setBoughtBy(opt.value)"
                  :class="['flex-1 rounded-md px-2 text-sm font-medium transition', formData.bought_by === opt.value ? 'bg-white text-[#0F1B3D] shadow-sm dark:bg-amber-400 dark:text-[#0A1330]' : 'text-slate-600 dark:text-slate-300']">
                  {{ opt.label }}
                </button>
              </div>
            </div>
            <div>
              <label :class="labelClass">Expected delivery</label>
              <input ref="expectedDeliveryDateInput" v-model="formData.expected_delivery_date" type="text" readonly
                placeholder="Select date" :class="[inputClass, 'cursor-pointer']" />
            </div>
            <div class="min-w-0">
              <span :class="labelClass">Images</span>
              <div class="flex items-center gap-2 overflow-x-auto pr-1 pt-1.5 -mt-1.5">
                <label for="shipment-images"
                  class="flex h-10 min-w-20 flex-1 cursor-pointer items-center justify-center gap-1.5 rounded-lg border border-dashed border-[#DEDACB] px-3 text-sm font-medium text-slate-600 hover:border-[#0F1B3D] hover:text-[#0F1B3D] dark:border-white/15 dark:text-slate-300">
                  + Add
                  <span v-if="existingImages.length + newImagePreviews.length"
                    class="rounded-full bg-[#0F1B3D] px-1.5 text-[11px] text-white">{{ existingImages.length + newImagePreviews.length }}</span>
                </label>
                <input id="shipment-images" type="file" multiple accept="image/*" class="sr-only"
                  @change="handleNewImageUpload" />
                <div v-for="img in existingImages" :key="'e-' + img.id" class="relative h-10 w-10 flex-shrink-0">
                  <img :src="getImageUrl(img.image_path)" alt="Shipment image"
                    class="h-full w-full rounded-lg border border-[#E7E3D6] object-cover" />
                  <button type="button" @click="removeExistingImage(img.id)" aria-label="Remove image"
                    :class="removeImgBtnClass">×</button>
                </div>
                <div v-for="(preview, index) in newImagePreviews" :key="'n-' + index"
                  class="relative h-10 w-10 flex-shrink-0">
                  <img :src="preview" alt="New image"
                    class="h-full w-full rounded-lg border-2 border-amber-300 object-cover" />
                  <button type="button" @click="removeNewImage(index)" aria-label="Remove image"
                    :class="removeImgBtnClass">×</button>
                </div>
              </div>
            </div>
          </div>
        </section>

        <section class="sf-card">
          <header class="sf-head">
            <span class="sf-icon"><svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                  d="M3 7h18v10H3zM12 14a2 2 0 100-4 2 2 0 000 4z" />
              </svg></span>
            <h3>Payment and courier</h3>
            <p>Enter any two amounts to calculate the third</p>
          </header>
          <div :class="gridClass">
            <div>
              <label :class="labelClass"
                title="Enter any two of Total, Item value and Company charges. The third is calculated for you.">
                Total payable (PKR) <span v-if="autoField === 'total'" :class="autoBadgeClass">auto</span>
              </label>
              <div class="relative">
                <span :class="moneyPrefixClass">Rs</span>
                <input :value="totalDisplay" type="number" step="0.01" min="0" placeholder="0.00"
                  :disabled="autoField === 'total'" @input="onTotalInput" @keydown.enter.prevent
                  :class="[inputClass, 'pl-9 tabular-nums']" />
              </div>
              <p v-if="calcWarning" class="mt-1 text-[11px] text-amber-600 dark:text-amber-400">Total is lower than the
                other amount, so the calculated value is 0.</p>
            </div>
            <div>
              <label :class="labelClass">Item value (PKR) <span class="text-red-500">*</span> <span
                  v-if="autoField === 'item'" :class="autoBadgeClass">auto</span></label>
              <div class="relative">
                <span :class="moneyPrefixClass">Rs</span>
                <input v-model.number="formData.item_value_pkr" type="number" step="0.01" min="0" placeholder="0.00"
                  :disabled="isItemValueDisabled" required @input="onAmountInput('item', $event)" @keydown.enter.prevent
                  :class="[inputClass, 'pl-9 tabular-nums']" />
              </div>
            </div>
            <div>
              <label :class="labelClass">Company charges (PKR) <span class="text-red-500">*</span> <span
                  v-if="autoField === 'company'" :class="autoBadgeClass">auto</span></label>
              <div class="relative">
                <span :class="moneyPrefixClass">Rs</span>
                <input v-model.number="formData.company_charges" type="number" step="0.01" min="0" placeholder="0.00"
                  :disabled="autoField === 'company'" required @input="onAmountInput('company', $event)"
                  @keydown.enter.prevent :class="[inputClass, 'pl-9 tabular-nums']" />
              </div>
            </div>
            <div>
              <label :class="labelClass" title="Advance paid now. The rest will be COD.">Advance received (PKR)</label>
              <div class="relative">
                <span :class="moneyPrefixClass">Rs</span>
                <input v-model.number="formData.received_amount" :disabled="isEdit" type="number" step="0.01" min="0"
                  placeholder="0.00" @keydown.enter.prevent :class="[inputClass, 'pl-9 tabular-nums']"
                  :title="isEdit ? 'Managed in the Payments tab' : ''" />
              </div>
            </div>

            <div v-if="Number(formData.received_amount) > 0">
              <label :class="labelClass">Advance received into <span class="text-red-500">*</span></label>
              <select v-model.number="formData.payment_account_id" :class="inputClass"
                title="Where the customer advance was actually received">
                <option :value="null">{{ assetAccounts.length ? 'Select asset account' : 'No asset accounts found' }}
                </option>
                <option v-for="acc in assetAccounts" :key="acc.id" :value="acc.id">{{ acc.name }}<template
                    v-if="acc.code"> ({{ acc.code }})</template>
                </option>
              </select>
              <p v-if="!assetAccounts.length" class="mt-1 text-[11px] text-amber-600 dark:text-amber-400">No Asset-class
                accounts
                found. Create one under Admin → Accounts.</p>
            </div>
            <div v-else>
              <span :class="labelClass">Payment type</span>
              <div :class="[readonlyClass, '!text-amber-700 dark:!text-amber-300']"
                title="No advance received. If the customer pays one later, add it in the Payments tab.">Full COD (no
                advance)</div>
            </div>
            <div>
              <span :class="labelClass">Receivable COD</span>
              <div
                :class="[readonlyClass, 'font-semibold', receivableCod > 0 ? '!text-[#C24A3E] dark:!text-red-400' : '!text-emerald-600 dark:!text-emerald-400']">
                {{ formatCurrency(receivableCod) }}
              </div>
            </div>
            <div>
              <label :class="labelClass">Local courier</label>
              <select v-model="formData.local_courier_id"
                :disabled="localCouriersLoading || paymentStats.hasDeliveryChargeVoucher" :class="inputClass">
                <option value="">{{ localCouriersLoading ? 'Loading…' : 'Select courier' }}</option>
                <option v-for="courier in localCouriers" :key="courier.id" :value="courier.id">{{ courier.name }}
                </option>
              </select>
              <p v-if="paymentStats.hasDeliveryChargeVoucher" class="mt-1 text-[11px] text-slate-400">Locked: a
                courier-charge
                voucher has been posted.</p>
            </div>
            <div>
              <label :class="labelClass">Delivery charges (PKR)</label>
              <div class="relative">
                <span :class="moneyPrefixClass">Rs</span>
                <input v-model.number="formData.delivery_charges" type="number" step="0.01" min="0" placeholder="0.00"
                  :disabled="paymentStats.hasDeliveryChargeVoucher" @keydown.enter.prevent
                  :class="[inputClass, 'pl-9 tabular-nums']" />
              </div>
            </div>
          </div>
        </section>

        <section class="sf-card">
          <header class="sf-head">
            <span class="sf-icon"><svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                  d="M7 3h7l5 5v13H7zM14 3v5h5M10 13h6M10 17h6" />
              </svg></span>
            <h3>Notes</h3>
            <p>Description and internal comments</p>
          </header>
          <div :class="gridClass">
            <div class="@md:col-span-1 @3xl:col-span-2">
              <label :class="labelClass">Description</label>
              <textarea v-model="formData.description" rows="1" placeholder="Brief description"
                :class="[inputClass, 'block resize-y py-2 leading-5']"></textarea>
            </div>
            <div class="@md:col-span-1 @3xl:col-span-2">
              <label :class="labelClass">Comments</label>
              <textarea v-model="formData.comments" rows="1" placeholder="Internal comments"
                :class="[inputClass, 'block resize-y py-2 leading-5']"></textarea>
            </div>
          </div>
        </section>
      </div>
    </template>
  </FormModal>
</template>

<style scoped>
.sf-card {
  border: 1px solid #e7e3d6;
  border-radius: 14px;
  background: #fff;
  box-shadow: 0 1px 2px rgb(15 27 61 / 0.05);
}

.sf-head {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 8px 14px;
  border-bottom: 1px solid #efebdf;
  border-radius: 13px 13px 0 0;
  background: #faf9f5;
}

.sf-head h3 {
  font-size: 14px;
  font-weight: 600;
  color: #0f1b3d;
}

.sf-head p {
  margin-left: auto;
  font-size: 12px;
  color: #64748b;
}

.sf-icon {
  display: grid;
  place-items: center;
  width: 26px;
  height: 26px;
  border-radius: 8px;
  background: #0f1b3d;
  color: #fcd34d;
}

.sf-card>div {
  padding: 12px 14px 14px;
}

.sf select {
  appearance: none;
  padding-right: 30px;
  background-repeat: no-repeat;
  background-position: right 10px center;
  background-size: 14px;
  background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%2364748b' stroke-width='2'%3E%3Cpath d='M6 9l6 6 6-6'/%3E%3C/svg%3E");
}

@media (max-width: 640px) {
  .sf-head p {
    display: none;
  }
}

:global(.dark .sf-card) {
  border-color: rgb(255 255 255 / 0.1);
  background: transparent;
}

:global(.dark .sf-head) {
  border-color: rgb(255 255 255 / 0.1);
  background: rgb(255 255 255 / 0.04);
}

:global(.dark .sf-head h3) {
  color: #fff;
}

:global(.dark .sf-head p) {
  color: #94a3b8;
}

:global(.dark .sf-icon) {
  background: rgb(251 191 36 / 0.15);
}
</style>

<script setup lang="ts">
import { ref, watch, nextTick, computed, onMounted, onUnmounted } from 'vue'
import flatpickr from 'flatpickr'
import 'flatpickr/dist/flatpickr.css'
import FormModal from '@/components/common/FormModal.vue'
import ShipmentPayments from '@/components/shipments/ShipmentPayments.vue'
import api from '@/services/api'
import { useSiteStore } from '@/stores/siteStore'
import { useShipmentStatusStore } from '@/stores/shipmentStatusStore'
import { useLocalCourierStore } from '@/stores/localCourierStore'
import { useShipmentPaymentStore } from '@/stores/shipmentPaymentStore'
import { useAccountStore } from '@/stores/accountStore'
import type { Shipment } from '@/types'
import { useShipmentStore } from '@/stores/shipmentStore'

const props = defineProps<{ isOpen: boolean; initialData?: Shipment | null }>()

type FormShipment = Partial<Shipment> & {
  is_cod?: boolean
  payment_account_id?: number | null
}

const shipmentStore = useShipmentStore()
const emit = defineEmits<{ (e: 'close'): void; (e: 'saved'): void }>()

const accountStore = useAccountStore()
const assetAccounts = ref<any[]>([])

async function loadAssetAccounts() {
  try {
    await accountStore.fetchItems(1, { per_page: 500 })
    assetAccounts.value = accountStore.items.filter(
      (a: any) => String(a.acc_class).toLowerCase() === 'assets' && a.is_active !== false
    )
  } catch (e) { console.warn('Failed to load asset accounts', e) }
}

const gridClass = 'grid grid-cols-1 gap-x-3 gap-y-3 @md:grid-cols-2 @3xl:grid-cols-4'
const labelClass = 'mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400'
const inputClass =
  'h-10 w-full rounded-lg border border-[#DEDACB] bg-white px-3 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-[#0F1B3D] focus:ring-4 focus:ring-[#0F1B3D]/10 disabled:cursor-not-allowed disabled:bg-[#F6F4EE] disabled:text-slate-500 dark:border-white/10 dark:bg-white/[0.04] dark:text-white dark:placeholder:text-slate-500 dark:focus:border-amber-400 dark:focus:ring-amber-400/15 dark:disabled:bg-white/[0.03] dark:disabled:text-slate-500'
const textareaClass = inputClass.replace('h-8 ', 'min-h-[4.5rem] resize-y py-2 leading-5 ')
const readonlyClass =
  'flex h-10 w-full items-center truncate rounded-lg border border-[#E7E3D6] bg-[#F6F4EE] px-3 text-sm tabular-nums text-slate-600 dark:border-white/10 dark:bg-white/[0.04] dark:text-slate-300'
const moneyPrefixClass = 'pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs font-medium text-slate-400'
const autoBadgeClass = 'ml-1 rounded bg-amber-50 px-1 py-px text-[10px] font-semibold text-amber-700 dark:bg-amber-400/10 dark:text-amber-300'
const removeImgBtnClass =
  'absolute -right-1.5 -top-1.5 flex h-5 w-5 items-center justify-center rounded-full bg-[#C24A3E] text-xs leading-none text-white shadow transition hover:bg-red-600'

const statusTone = (name: string) => {
  const n = (name || '').toLowerCase()
  if (n.includes('damaged') || n.includes('returned') || n.includes('cancel')) return { badge: 'bg-red-50 text-red-700 ring-red-600/20 dark:bg-red-400/10 dark:text-red-300 dark:ring-red-400/20', dot: 'bg-red-500' }
  if (n.includes('delivered')) return { badge: 'bg-emerald-50 text-emerald-700 ring-emerald-600/20 dark:bg-emerald-400/10 dark:text-emerald-300 dark:ring-emerald-400/20', dot: 'bg-emerald-500' }
  return { badge: 'bg-slate-100 text-slate-700 ring-slate-500/20 dark:bg-white/[0.06] dark:text-slate-300 dark:ring-white/10', dot: 'bg-slate-400' }
}

const saving = ref(false)
const existingImages = ref<{ id: number; image_path: string }[]>([])
const imagesToDelete = ref<number[]>([])
const newImages = ref<File[]>([])
const newImagePreviews = ref<string[]>([])

const getImageUrl = (path: string) => {
  if (!path) return ''
  if (path.startsWith('http://') || path.startsWith('https://')) return path
  const baseUrl = import.meta.env.VITE_BASE_URL || 'https://us2pk.com'
  return `${baseUrl}/storage/${path}`
}

const siteStore = useSiteStore()
const shipmentStatusStore = useShipmentStatusStore()
const localCourierStore = useLocalCourierStore()
const shipmentPaymentStore = useShipmentPaymentStore()

const userSearch = ref('')
const showUserDropdown = ref(false)
const allUsers = ref<any[]>([])
const filteredUsers = ref<any[]>([])
const userSearchTimeout = ref<number | null>(null)
const usersLoading = ref(false)
const userPickerRef = ref<HTMLElement | null>(null)

const sites = ref<any[]>([])
const sitesLoading = ref(false)
const statuses = ref<any[]>([])
const statusesLoading = ref(false)
const localCouriers = ref<any[]>([])
const localCouriersLoading = ref(false)

const activeTab = ref<'details' | 'payments'>('details')
const tabs = [
  { key: 'details' as const, label: 'Details' },
  { key: 'payments' as const, label: 'Payments' },
]
const paymentCount = computed(() => shipmentPaymentStore.items.length)

const paymentStats = ref({
  totalPayable: 0, totalReceived: 0, receivableCod: 0, deliveryCharges: 0,
  isDelivered: false, hasDeliveryChargeVoucher: false,
})
const paymentRemaining = computed(() => paymentStats.value.totalPayable - paymentStats.value.totalReceived)
const isPaymentCleared = computed(() => paymentRemaining.value <= 0)

const consolidationDateReached = ref<string | null>(null)

async function fetchConsolidationDateReached(consolidationId: number) {
  try {
    const res = await api.get(`/admin/consolidations/${consolidationId}`)
    consolidationDateReached.value = res.data?.date_reached || null
  } catch (e) { consolidationDateReached.value = null }
}

const expectedDeliveryDateInput = ref<HTMLInputElement | null>(null)
let flatpickrInstance: any = null

const syncDatePickerValue = () => {
  const val = formData.value.expected_delivery_date
  if (flatpickrInstance && val) {
    const clean = typeof val === 'string' && val.includes('T') ? val.split('T')[0] : val
    flatpickrInstance.setDate(clean, false)
  }
}

const initDatePicker = (el: HTMLInputElement) => {
  flatpickrInstance = flatpickr(el, {
    dateFormat: 'Y-m-d', allowInput: true, appendTo: document.body,
    onChange: (_dates: any, dateStr: string) => { formData.value.expected_delivery_date = dateStr },
  })
  syncDatePickerValue()
}

watch(expectedDeliveryDateInput, (el) => {
  if (el) {
    if (flatpickrInstance) { flatpickrInstance.destroy(); flatpickrInstance = null }
    initDatePicker(el)
  } else if (flatpickrInstance) {
    flatpickrInstance.destroy(); flatpickrInstance = null
  }
})

const defaultForm = (): FormShipment => ({
  user_id: undefined, shipment_code: '', description: '', weight: 0, weight_unit: 'kg',
  seller_tracker_id: '', site_id: null,
  purchase_date: new Date().toISOString().split('T')[0],
  shipment_status_id: null, expected_delivery_date: '', item_value_pkr: 0, company_charges: 0,
  received_amount: 0, bought_by: 'By Customer', payment_account_id: null, is_cod: false,
  receivable_cod: 0, local_courier_id: null, delivery_charges: 0, comments: '',
})

const formData = ref<FormShipment>(defaultForm())

type AmountField = 'total' | 'item' | 'company'
const enteredRaw = ref<AmountField[]>([])
const totalInput = ref<number | ''>('')
const calcWarning = ref(false)

const num = (v: any) => { const n = parseFloat(v); return Number.isNaN(n) ? 0 : n }
const round2 = (n: number) => Math.round(n * 100) / 100

const isCustomer = computed(() => formData.value.bought_by === 'By Customer')

const drivers = computed<AmountField[]>(() => {
  const list = enteredRaw.value.filter(f => !(isCustomer.value && f === 'item'))
  const kept = list.slice(isCustomer.value ? -1 : -2)
  return isCustomer.value ? ['item', ...kept] : kept
})

const autoField = computed<AmountField | null>(() => {
  if (drivers.value.length < 2) return null
  return (['total', 'item', 'company'] as AmountField[]).find(f => !drivers.value.includes(f)) ?? null
})

const markEntered = (field: AmountField, hasValue: boolean) => {
  enteredRaw.value = enteredRaw.value.filter(f => f !== field)
  if (hasValue) enteredRaw.value.push(field)
}

const onAmountInput = (field: 'item' | 'company', e: Event) => {
  markEntered(field, (e.target as HTMLInputElement).value !== '')
}

const onTotalInput = (e: Event) => {
  const raw = (e.target as HTMLInputElement).value
  totalInput.value = raw === '' ? '' : Number(raw)
  markEntered('total', raw !== '')
}

watch(
  [autoField, () => formData.value.item_value_pkr, () => formData.value.company_charges, totalInput],
  () => {
    const a = autoField.value
    calcWarning.value = false
    if (!a || a === 'total') return

    const total = num(totalInput.value)
    const item = num(formData.value.item_value_pkr)
    const company = num(formData.value.company_charges)
    const raw = a === 'company' ? total - item : total - company
    if (raw < 0) calcWarning.value = true
    const value = Math.max(0, round2(raw))

    if (a === 'company' && formData.value.company_charges !== value) formData.value.company_charges = value
    if (a === 'item' && formData.value.item_value_pkr !== value) formData.value.item_value_pkr = value
  }
)

const totalAmount = computed(() => round2(num(formData.value.item_value_pkr) + num(formData.value.company_charges)))
const totalDisplay = computed(() => (drivers.value.includes('total') ? totalInput.value : totalAmount.value))

const resetAmountState = (seed: 'create' | { bought_by?: string | null }) => {
  totalInput.value = ''; calcWarning.value = false
  if (seed === 'create') enteredRaw.value = []
  else enteredRaw.value = seed.bought_by === 'By Customer' ? [] : ['item', 'company']
}

const receivableCod = computed(() => {
  const total = totalAmount.value
  const received = parseFloat(formData.value.received_amount as any) || 0
  return Math.max(0, total - received)
})

const isItemValueDisabled = computed(() => isCustomer.value || autoField.value === 'item')
const selectedUser = computed(() => allUsers.value.find(u => u.id === formData.value.user_id))

const selectedStatusName = computed(() => {
  const id = formData.value.shipment_status_id
  if (!id) return ''
  return statuses.value.find(s => s.id === id)?.name || (props.initialData as any)?.shipment_status?.name || ''
})

const isEdit = computed(() => !!props.initialData?.id)
const subtitle = computed(() =>
  isEdit.value ? 'Update the details here and manage payments in the Payments tab.' : 'Fill in the details to add a new shipment.'
)
const formatCurrency = (v: any) =>
  `PKR ${(Number(v) || 0).toLocaleString('en-PK', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`

const boughtByOptions = [
  { value: 'By Customer', label: 'Customer' },
  { value: 'By Company', label: 'Company' },
]

const setBoughtBy = (value: string) => {
  formData.value.bought_by = value as any
  onBoughtByChange()
}

const onBoughtByChange = () => {
  if (!isEdit.value) {
    const paidBy = formData.value.bought_by
    const statusName = paidBy === 'By Company' ? 'Bought by Company' : 'Bought by Customer'
    const status = statuses.value.find(s => s.name === statusName)
    if (status) formData.value.shipment_status_id = status.id
  }
  if (formData.value.bought_by === 'By Customer') {
    formData.value.item_value_pkr = 0
    enteredRaw.value = enteredRaw.value.filter(f => f !== 'item')
  }
}

const resetForm = () => {
  formData.value = defaultForm()
  existingImages.value = []; imagesToDelete.value = []; newImages.value = []; newImagePreviews.value = []
  userSearch.value = ''; showUserDropdown.value = false; consolidationDateReached.value = null
  resetAmountState('create')
  allUsers.value = []; filteredUsers.value = []
  paymentStats.value = {
    totalPayable: 0, totalReceived: 0, receivableCod: 0, deliveryCharges: 0,
    isDelivered: false, hasDeliveryChargeVoucher: false,
  }
}

const onUserSearch = () => {
  if (userSearchTimeout.value) clearTimeout(userSearchTimeout.value)
  userSearchTimeout.value = setTimeout(() => { searchUsers(userSearch.value) }, 300) as unknown as number
}

const onUserSearchFocus = () => {
  if (allUsers.value.length === 0) fetchAllUsers()
  else { showUserDropdown.value = true; filterUsers(userSearch.value) }
}

const searchUsers = async (query: string) => {
  if (!query || query.length < 1) {
    if (allUsers.value.length === 0) await fetchAllUsers()
    else filterUsers('')
    return
  }
  try {
    usersLoading.value = true
    const response = await api.get('/admin/users/search', { params: { search: query, per_page: 20 } })
    filteredUsers.value = response.data.data || response.data || []
    showUserDropdown.value = true
  } catch (error) { filterUsers(query) } finally { usersLoading.value = false }
}

const filterUsers = (query: string) => {
  if (!query || query.trim() === '') { filteredUsers.value = allUsers.value }
  else {
    const s = query.toLowerCase().trim()
    filteredUsers.value = allUsers.value.filter(user =>
      user.name?.toLowerCase().includes(s) || user.email?.toLowerCase().includes(s) || user.pcode?.toLowerCase().includes(s)
    )
  }
  showUserDropdown.value = true
}

const fetchAllUsers = async () => {
  if (allUsers.value.length > 0) { filteredUsers.value = allUsers.value; showUserDropdown.value = true; return }
  usersLoading.value = true
  try {
    const response = await api.get('/admin/users', { params: { per_page: 1000 } })
    const raw = response.data.data || response.data || []
    allUsers.value = raw.filter((u: any) => ['verified', 'approved'].includes(u.status))
    filteredUsers.value = allUsers.value; showUserDropdown.value = true
  } catch (error) { console.error('Failed to fetch users:', error) } finally { usersLoading.value = false }
}

const selectUser = (user: any) => {
  formData.value.user_id = user.id
  userSearch.value = `${user.name} (${user.email})`
  showUserDropdown.value = false
  generateShipmentCode(user.id)
}

const generateShipmentCode = async (userId: number) => {
  try {
    const res = await api.get('/admin/shipments/generate-shipment-code', { params: { user_id: userId } })
    formData.value.shipment_code = res.data.shipment_code
  } catch (e) { console.error(e) }
}

const closeUserDropdown = (event: Event) => {
  if (!userPickerRef.value?.contains(event.target as Node)) showUserDropdown.value = false
}

const fetchLookupData = async () => {
  await loadAssetAccounts()
  sitesLoading.value = true
  try { await siteStore.fetchItems(1, { per_page: 100 }); sites.value = siteStore.items } catch (e) {} finally { sitesLoading.value = false }
  statusesLoading.value = true
  try {
    await shipmentStatusStore.fetchItems(1, { per_page: 100 })
    statuses.value = shipmentStatusStore.items
    if (!isEdit.value && formData.value.bought_by) {
      const statusName = formData.value.bought_by === 'By Company' ? 'Bought by Company' : 'Bought by Customer'
      const status = statuses.value.find(s => s.name === statusName)
      if (status) formData.value.shipment_status_id = status.id
    }
  } catch (e) {} finally { statusesLoading.value = false }
  localCouriersLoading.value = true
  try { await localCourierStore.fetchItems(1, { per_page: 100 }); localCouriers.value = localCourierStore.items } catch (e) {} finally { localCouriersLoading.value = false }
}

async function refreshShipmentStats(syncCourier = false) {
  if (!props.initialData?.id) return
  try {
    const res = await api.get(`/admin/shipments/${props.initialData.id}`)
    const s: any = res.data?.data ?? res.data ?? {}
    paymentStats.value = {
      totalPayable: Number(s.total) || 0,
      totalReceived: Number(s.received_amount) || 0,
      receivableCod: Number(s.receivable_cod) || 0,
      deliveryCharges: Number(s.delivery_charges) || 0,
      isDelivered: !!s.date_delivered,
      hasDeliveryChargeVoucher: !!s.has_delivery_charge_voucher,
    }
    if (s.received_amount !== undefined) formData.value.received_amount = Number(s.received_amount) || 0
    if (syncCourier) {
      if (s.delivery_charges !== undefined) formData.value.delivery_charges = Number(s.delivery_charges) || 0
      if (s.local_courier_id !== undefined) formData.value.local_courier_id = s.local_courier_id
    }
  } catch (e) {}
}

async function handlePaymentChanged() { await refreshShipmentStats(); emit('saved') }
async function handleCourierUpdated() { await refreshShipmentStats(true); emit('saved') }

watch(() => props.isOpen, async (open) => {
  if (open) {
    activeTab.value = 'details'
    await fetchAllUsers()
    await fetchLookupData()
    await nextTick()
    syncDatePickerValue()
    if (props.initialData?.id) await refreshShipmentStats()
  } else { showUserDropdown.value = false }
})

watch(() => props.initialData, (newVal) => {
  if (newVal) {
    const cleaned: FormShipment = {}
    for (const key of Object.keys(newVal)) {
      const val = (newVal as any)[key]
      if (val !== null && val !== undefined && typeof val !== 'object') (cleaned as any)[key] = val
      else if (val === null) (cleaned as any)[key] = null
    }
    if (!cleaned.purchase_date) cleaned.purchase_date = new Date().toISOString().split('T')[0]
    formData.value = cleaned
    resetAmountState({ bought_by: cleaned.bought_by as any })
    if (newVal.user) {
      userSearch.value = `${newVal.user.name} (${newVal.user.email})`
      if (!allUsers.value.find(u => u.id === newVal.user?.id)) allUsers.value.push(newVal.user)
    }
    if (formData.value.bought_by === 'By Customer') formData.value.item_value_pkr = 0
    existingImages.value = Array.isArray(newVal.images)
      ? newVal.images.map((img: any) => ({ id: img.id, image_path: img.image_path })) : []
    newImages.value = []; newImagePreviews.value = []; imagesToDelete.value = []
    if ((newVal as any).consolidation_id) fetchConsolidationDateReached((newVal as any).consolidation_id)
    else consolidationDateReached.value = null
    const anyNew: any = newVal
    paymentStats.value = {
      totalPayable: Number(anyNew.total) || 0,
      totalReceived: Number(anyNew.received_amount) || 0,
      receivableCod: Number(anyNew.receivable_cod) || 0,
      deliveryCharges: Number(newVal.delivery_charges) || 0,
      isDelivered: !!anyNew.date_delivered,
      hasDeliveryChargeVoucher: !!anyNew.has_delivery_charge_voucher,
    }
    nextTick(() => syncDatePickerValue())
  } else { resetForm() }
}, { immediate: true })

const removeExistingImage = (imageId: number) => {
  imagesToDelete.value.push(imageId)
  existingImages.value = existingImages.value.filter(img => img.id !== imageId)
}

const handleNewImageUpload = (event: Event) => {
  const target = event.target as HTMLInputElement
  if (target.files) {
    Array.from(target.files).forEach(file => {
      newImages.value.push(file)
      const reader = new FileReader()
      reader.onload = (e) => { if (e.target?.result) newImagePreviews.value.push(e.target.result as string) }
      reader.readAsDataURL(file)
    })
  }
  target.value = ''
}

const removeNewImage = (index: number) => {
  newImages.value.splice(index, 1); newImagePreviews.value.splice(index, 1)
}

const close = () => { if (saving.value) return; emit('close') }

const save = async () => {
  if (saving.value) return
  if (isEdit.value && activeTab.value !== 'details') activeTab.value = 'details'
  if (!formData.value.user_id) { alert('Please select a user'); return }

  const cleanData: FormShipment = {
    user_id: formData.value.user_id,
    shipment_code: formData.value.shipment_code,
    description: formData.value.description,
    comments: formData.value.comments,
    weight: formData.value.weight,
    weight_unit: formData.value.weight_unit,
    seller_tracker_id: formData.value.seller_tracker_id,
    site_id: formData.value.site_id,
    purchase_date: formData.value.purchase_date,
    shipment_status_id: formData.value.shipment_status_id,
    expected_delivery_date: formData.value.expected_delivery_date,
    payment_account_id: formData.value.payment_account_id,
    bought_by: formData.value.bought_by,
    item_value_pkr: formData.value.item_value_pkr,
    company_charges: formData.value.company_charges,
    received_amount: formData.value.received_amount,
    local_courier_id: formData.value.local_courier_id,
    delivery_charges: formData.value.delivery_charges,
  }

  const requiredFields: string[] = ['user_id', 'weight', 'weight_unit', 'item_value_pkr', 'company_charges', 'bought_by']
  if (Number(formData.value.received_amount) > 0) requiredFields.push('payment_account_id')

  const missing = requiredFields.filter((field: string) => {
    const val = (cleanData as any)[field]
    return val === undefined || val === null || val === ''
  })
  if (missing.length) { alert(`Please fill in: ${missing.join(', ')}`); return }

  if (Math.abs(num(totalDisplay.value) - totalAmount.value) > 0.005) {
    alert('Total payable must equal item value + company charges.'); return
  }

  saving.value = true
  try {
    let result: any
    if (props.initialData?.id) {
      result = await shipmentStore.update(props.initialData.id, cleanData, newImages.value, imagesToDelete.value)
    } else {
      result = await shipmentStore.create(cleanData, newImages.value)
    }
    existingImages.value = Array.isArray(result?.images)
      ? result.images.map((img: any) => ({ id: img.id, image_path: img.image_path })) : []
    newImages.value = []; newImagePreviews.value = []; imagesToDelete.value = []
    emit('saved'); emit('close')
  } catch (error: any) {
    alert('Save failed: ' + (error?.response?.data?.message || error?.message || String(error)))
  } finally { saving.value = false }
}

onMounted(() => { document.addEventListener('click', closeUserDropdown) })
onUnmounted(() => {
  document.removeEventListener('click', closeUserDropdown)
  if (userSearchTimeout.value) clearTimeout(userSearchTimeout.value)
  if (flatpickrInstance) { flatpickrInstance.destroy(); flatpickrInstance = null }
})
</script>
