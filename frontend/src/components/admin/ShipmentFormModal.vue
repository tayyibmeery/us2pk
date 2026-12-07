<!-- src/components/admin/ShipmentFormModal.vue -->
<template>
  <FormModal :isOpen="isOpen" :title="isEdit ? 'Edit shipment' : 'New shipment'" :subtitle="subtitle"
    :saveLabel="isEdit ? 'Update' : 'Create'" :loading="saving" @close="close" @save="save">

    <!-- ══════════ EDIT ONLY: summary strip + tabs + payments (outside the form) ══════════ -->
    <template #top>
      <div v-if="isEdit && initialData?.id" class="mb-4">
        <!-- Summary strip -->
        <div
          class="mb-3 flex flex-wrap items-center gap-x-5 gap-y-1.5 rounded-xl bg-[#F6F4EE] px-4 py-2.5 text-sm dark:bg-white/[0.04]">
          <span class="font-mono text-sm font-semibold text-[#0F1B3D] dark:text-white">{{ formData.shipment_code || '—' }}</span>
          <span v-if="selectedStatusName"
            :class="['inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset', statusTone(selectedStatusName).badge]">
            <span :class="['h-1.5 w-1.5 rounded-full', statusTone(selectedStatusName).dot]"></span>
            {{ selectedStatusName }}
          </span>
          <span class="ml-auto flex flex-wrap items-center gap-x-5 gap-y-1">
            <span class="text-slate-500 dark:text-slate-400">Total
              <strong class="ml-1 font-semibold tabular-nums text-[#0F1B3D] dark:text-white">{{ formatCurrency(paymentStats.totalPayable) }}</strong>
            </span>
            <span class="text-slate-500 dark:text-slate-400">Paid
              <strong class="ml-1 font-semibold tabular-nums text-emerald-600 dark:text-emerald-400">{{ formatCurrency(paymentStats.totalReceived) }}</strong>
            </span>
            <span class="text-slate-500 dark:text-slate-400">COD
              <strong class="ml-1 font-semibold tabular-nums"
                :class="paymentRemaining > 0 ? 'text-[#C24A3E] dark:text-red-400' : 'text-emerald-600 dark:text-emerald-400'">
                {{ paymentRemaining > 0 ? formatCurrency(paymentRemaining) : 'Nil' }}
              </strong>
            </span>
            <span class="inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-xs font-semibold" :class="isPaymentCleared
              ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400'
              : 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-400'">
              <span class="h-1.5 w-1.5 rounded-full" :class="isPaymentCleared ? 'bg-emerald-500' : 'bg-amber-500'"></span>
              {{ isPaymentCleared ? 'Cleared' : 'Partially paid' }}
            </span>
          </span>
        </div>

        <!-- Tabs -->
        <div role="tablist" aria-label="Shipment sections"
          class="flex gap-1 border-b border-[#EFEBDF] dark:border-white/10">
          <button v-for="tab in tabs" :key="tab.key" type="button" role="tab" :aria-selected="activeTab === tab.key"
            @click="activeTab = tab.key" :class="['relative -mb-px inline-flex items-center gap-2 border-b-2 px-4 py-2 text-sm font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500/70',
              activeTab === tab.key
                ? 'border-[#0F1B3D] text-[#0F1B3D] dark:border-amber-400 dark:text-white'
                : 'border-transparent text-slate-500 hover:text-[#0F1B3D] dark:text-slate-400 dark:hover:text-white']">
            {{ tab.label }}
            <span v-if="tab.key === 'payments'"
              :class="['inline-flex min-w-5 items-center justify-center rounded-full px-1.5 text-[11px] font-semibold',
                isPaymentCleared ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-400/15 dark:text-emerald-300' : 'bg-[#F1EEE4] text-slate-600 dark:bg-white/[0.08] dark:text-slate-300']">
              {{ paymentCount }}
            </span>
          </button>
        </div>

        <!-- Payments tab (kept mounted so nothing typed is lost when switching tabs) -->
        <div v-show="activeTab === 'payments'" class="pt-4" role="tabpanel">
          <ShipmentPayments :shipment-id="initialData.id" :total-payable="paymentStats.totalPayable"
            :total-received="paymentStats.totalReceived" :receivable-cod="paymentStats.receivableCod"
            :delivery-charges="formData.delivery_charges || paymentStats.deliveryCharges"
            :is-delivered="paymentStats.isDelivered" :local-courier-id="formData.local_courier_id || null"
            :has-delivery-charge-voucher="paymentStats.hasDeliveryChargeVoucher" :compact="true"
            @paymentChanged="handlePaymentChanged" @courierUpdated="handleCourierUpdated" />
        </div>
      </div>
    </template>

    <!-- Totals beside the buttons while creating -->
    <template #footer-start>
      <div v-if="!isEdit" class="flex flex-wrap items-center gap-x-5 gap-y-1">
        <span>Total payable
          <strong class="ml-1 font-semibold tabular-nums text-[#0F1B3D] dark:text-white">{{ formatCurrency(totalAmount) }}</strong>
        </span>
        <span>COD
          <strong class="ml-1 font-semibold tabular-nums"
            :class="receivableCod > 0 ? 'text-[#C24A3E] dark:text-red-400' : 'text-emerald-600 dark:text-emerald-400'">
            {{ formatCurrency(receivableCod) }}
          </strong>
        </span>
      </div>
    </template>

    <!-- ══════════ SHIPMENT FIELDS: one flat grid, 4 fields per row ══════════ -->
    <template #fields>
      <div v-show="!isEdit || activeTab === 'details'" class="@container">
        <div :class="gridClass">

          <!-- Row 1 · Customer -->
          <div>
            <label :class="labelClass">Customer <span class="text-red-500">*</span></label>
            <div ref="userPickerRef" class="relative">
              <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none"
                stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z" />
              </svg>
              <input v-model="userSearch" type="text" placeholder="Search customer…" :disabled="usersLoading"
                autocomplete="off" :title="userSearch" @input="onUserSearch" @focus="onUserSearchFocus"
                @keydown.enter.prevent :class="[inputClass, 'pl-9 pr-8 truncate']" />
              <svg v-if="formData.user_id && selectedUser"
                class="pointer-events-none absolute right-2.5 top-1/2 h-4 w-4 -translate-y-1/2 text-emerald-500" fill="none"
                stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
              </svg>

              <!-- The list is wider than the field so names and emails stay readable -->
              <div v-if="showUserDropdown && filteredUsers.length"
                class="absolute left-0 z-50 mt-1 max-h-52 w-[22rem] max-w-[calc(100vw-4rem)] overflow-auto rounded-xl border border-[#E7E3D6] bg-white p-1 shadow-xl dark:border-white/10 dark:bg-[#16265A]">
                <button v-for="u in filteredUsers" :key="u.id" type="button" @click="selectUser(u)"
                  :class="['flex w-full items-center gap-2.5 rounded-lg px-2.5 py-1.5 text-left transition-colors hover:bg-[#F6F4EE] dark:hover:bg-white/[0.06]',
                    formData.user_id === u.id ? 'bg-[#F1EEE4] dark:bg-white/[0.08]' : '']">
                  <span class="flex h-7 w-7 flex-shrink-0 items-center justify-center rounded-full bg-[#0F1B3D] text-xs font-semibold text-amber-300 dark:bg-amber-400/15">
                    {{ (u.name || '?').charAt(0).toUpperCase() }}
                  </span>
                  <span class="min-w-0 flex-1">
                    <span class="block truncate text-sm font-medium text-[#0F1B3D] dark:text-white">{{ u.name }}</span>
                    <span class="block truncate text-xs text-slate-500 dark:text-slate-400">{{ u.email }}</span>
                  </span>
                  <span class="flex-shrink-0 rounded bg-[#F1EEE4] px-1.5 py-0.5 font-mono text-[11px] text-[#0F1B3D] dark:bg-white/[0.08] dark:text-slate-200">
                    {{ u.pcode || 'N/A' }}
                  </span>
                </button>
              </div>
              <div v-else-if="showUserDropdown && !usersLoading && !filteredUsers.length && userSearch.length > 0"
                class="absolute left-0 z-50 mt-1 w-[22rem] max-w-[calc(100vw-4rem)] rounded-xl border border-[#E7E3D6] bg-white p-3 text-center shadow-xl dark:border-white/10 dark:bg-[#16265A]">
                <p class="text-sm text-slate-600 dark:text-slate-300">No verified or approved users found</p>
                <p class="mt-0.5 text-xs text-slate-400">Only verified or approved users can be assigned to shipments.</p>
              </div>
            </div>
            <p v-if="usersLoading" class="mt-1 text-xs text-slate-400">Loading users…</p>
          </div>

          <!-- Shipment code -->
          <div>
            <label :class="labelClass">Shipment code</label>
            <div :class="readonlyClass">{{ formData.shipment_code || 'Auto-generated' }}</div>
          </div>

          <!-- Seller tracker -->
          <div>
            <label :class="labelClass">Seller tracker ID</label>
            <input v-model="formData.seller_tracker_id" type="text" placeholder="e.g. 1Z999…" @keydown.enter.prevent
              :class="inputClass" />
          </div>

          <!-- Site -->
          <div>
            <label :class="labelClass">Site</label>
            <select v-model="formData.site_id" :disabled="sitesLoading" :class="inputClass">
              <option value="">{{ sitesLoading ? 'Loading…' : 'Select site' }}</option>
              <option v-for="site in sites" :key="site.id" :value="site.id">{{ site.name }}</option>
            </select>
          </div>

          <!-- Row 2 · Weight, unit, bought by, payment method -->
          <div>
            <label :class="labelClass">Weight <span class="text-red-500">*</span></label>
            <input v-model.number="formData.weight" type="number" step="0.01" min="0" placeholder="1.5" required
              @keydown.enter.prevent :class="[inputClass, 'tabular-nums']" />
          </div>

          <div>
            <label :class="labelClass">Weight unit <span class="text-red-500">*</span></label>
            <select v-model="formData.weight_unit" required :class="inputClass">
              <option value="ounce">Ounce</option>
              <option value="gram">Gram</option>
              <option value="kg">Kilogram</option>
              <option value="pound">Pound</option>
            </select>
          </div>

          <div>
            <label :class="labelClass">Bought by <span class="text-red-500">*</span></label>
            <div role="radiogroup" aria-label="Bought by"
              class="flex h-10 rounded-lg border border-[#DEDACB] bg-[#F6F4EE] p-0.5 dark:border-white/10 dark:bg-white/[0.04]">
              <button v-for="opt in boughtByOptions" :key="opt.value" type="button" role="radio"
                :aria-checked="formData.bought_by === opt.value" @click="setBoughtBy(opt.value)"
                :class="['flex-1 rounded-md px-2 text-sm font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500/70',
                  formData.bought_by === opt.value
                    ? 'bg-white text-[#0F1B3D] shadow-sm dark:bg-amber-400 dark:text-[#0A1330]'
                    : 'text-slate-600 hover:text-[#0F1B3D] dark:text-slate-300 dark:hover:text-white']">
                {{ opt.label }}
              </button>
            </div>
          </div>

          <!-- Payment method: locked while editing (payments are managed in the Payments tab) -->
          <div>
            <label :class="labelClass">Payment method</label>
            <select v-model="formData.payment_method_id" :disabled="paymentMethodsLoading || isEdit"
              :title="isEdit ? 'Cannot be changed while editing' : ''" :class="inputClass">
              <option value="">{{ paymentMethodsLoading ? 'Loading…' : 'Select method' }}</option>
              <option v-for="method in paymentMethods" :key="method.id" :value="method.id">{{ method.name }}</option>
            </select>
          </div>

          <!-- Row 3 · Total, item value, company charges, received
               Enter any two of Total / Item value / Company charges and the third is calculated. -->
          <div>
            <label :class="labelClass"
              title="Enter any two of Total, Item value and Company charges — the third is calculated for you">
              Total payable (PKR)
              <span v-if="autoField === 'total'" :class="autoBadgeClass">auto</span>
            </label>
            <div class="relative">
              <span :class="moneyPrefixClass">Rs</span>
              <input :value="totalDisplay" type="number" step="0.01" min="0" placeholder="0.00"
                :disabled="autoField === 'total'" @input="onTotalInput" @keydown.enter.prevent
                :class="[inputClass, 'pl-9 font-mono tabular-nums']" />
            </div>
            <p v-if="calcWarning" class="mt-1 text-[11px] text-amber-600 dark:text-amber-400">
              The total is lower than the other amount, so the calculated value was set to 0.
            </p>
          </div>

          <div>
            <label :class="labelClass">Item value (PKR) <span class="text-red-500">*</span>
              <span v-if="autoField === 'item'" :class="autoBadgeClass">auto</span>
            </label>
            <div class="relative">
              <span :class="moneyPrefixClass">Rs</span>
              <input v-model.number="formData.item_value_pkr" type="number" step="0.01" min="0" placeholder="0.00"
                :disabled="isItemValueDisabled" required @input="onAmountInput('item', $event)"
                @keydown.enter.prevent :class="[inputClass, 'pl-9 font-mono tabular-nums']" />
            </div>
          </div>

          <div>
            <label :class="labelClass">Company charges (PKR) <span class="text-red-500">*</span>
              <span v-if="autoField === 'company'" :class="autoBadgeClass">auto</span>
            </label>
            <div class="relative">
              <span :class="moneyPrefixClass">Rs</span>
              <input v-model.number="formData.company_charges" type="number" step="0.01" min="0" placeholder="0.00"
                :disabled="autoField === 'company'" required @input="onAmountInput('company', $event)"
                @keydown.enter.prevent :class="[inputClass, 'pl-9 font-mono tabular-nums']" />
            </div>
          </div>

          <div>
            <label :class="labelClass">Received (PKR)</label>
            <div class="relative">
              <span :class="moneyPrefixClass">Rs</span>
              <input v-model.number="formData.received_amount" :disabled="isEdit" type="number" step="0.01" min="0"
                placeholder="0.00" @keydown.enter.prevent :class="[inputClass, 'pl-9 font-mono tabular-nums']"
                :title="isEdit ? 'Managed in the Payments tab' : ''" />
            </div>
          </div>

          <!-- Row 4 · COD, courier, delivery charges, expected delivery -->
          <div>
            <label :class="labelClass">Receivable COD</label>
            <div :class="[readonlyClass, receivableCod > 0 ? 'text-[#C24A3E] dark:text-red-400' : 'text-emerald-600 dark:text-emerald-400']">
              {{ formatCurrency(receivableCod) }}
            </div>
          </div>

          <div>
            <label :class="labelClass">Local courier</label>
            <select v-model="formData.local_courier_id"
              :disabled="localCouriersLoading || paymentStats.hasDeliveryChargeVoucher" :class="inputClass">
              <option value="">{{ localCouriersLoading ? 'Loading…' : 'Select courier' }}</option>
              <option v-for="courier in localCouriers" :key="courier.id" :value="courier.id">{{ courier.name }}</option>
            </select>
            <p v-if="paymentStats.hasDeliveryChargeVoucher" class="mt-1 text-[11px] text-slate-400">
              Locked — a courier-charge voucher has already been posted.
            </p>
          </div>

          <div>
            <label :class="labelClass">Delivery charges (PKR)</label>
            <div class="relative">
              <span :class="moneyPrefixClass">Rs</span>
              <input v-model.number="formData.delivery_charges" type="number" step="0.01" min="0" placeholder="0.00"
                :disabled="paymentStats.hasDeliveryChargeVoucher" @keydown.enter.prevent
                :class="[inputClass, 'pl-9 font-mono tabular-nums']" />
            </div>
          </div>

          <div>
            <label :class="labelClass">Expected delivery</label>
            <div class="relative">
              <input ref="expectedDeliveryDateInput" v-model="formData.expected_delivery_date" type="text" readonly
                placeholder="Select date" :class="[inputClass, 'cursor-pointer pr-9']" />
              <svg class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none"
                stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                  d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" />
              </svg>
            </div>
          </div>




          <!-- Row 6 · Description + Comments: 50% each -->
          <div class="@md:col-span-1 @3xl:col-span-2">
            <label :class="labelClass">Description</label>
            <textarea v-model="formData.description" rows="2" placeholder="Brief description of the shipment"
              :class="textareaClass"></textarea>
          </div>

          <div class="@md:col-span-1 @3xl:col-span-2">
            <label :class="labelClass">Comments</label>
            <textarea v-model="formData.comments" rows="2" placeholder="Internal comments"
              :class="textareaClass"></textarea>
          </div>

          <!-- Row 5 · Status (edit only) + images fill the rest of the row -->
          <!-- <div v-if="isEdit">
            <label :class="labelClass">Status</label>
            <select v-model="formData.shipment_status_id" :disabled="statusesLoading" required :class="inputClass">
              <option value="">{{ statusesLoading ? 'Loading…' : 'Select status' }}</option>
              <option v-for="status in statuses" :key="status.id" :value="status.id"
                :disabled="status.name === 'Delivered' && isDeliveredBlocked">
                {{ status.name }}{{ status.name === 'Delivered' && isDeliveredBlocked ? ' — consolidation not yet reached' : '' }}
              </option>
            </select>
            <p v-if="isDeliveredBlocked" class="mt-1 text-[11px] text-amber-600 dark:text-amber-400">
              Delivered is available once the consolidation has reached its destination.
            </p>
          </div> -->


          <div :class="isEdit ? '@md:col-span-1 @3xl:col-span-3' : '@md:col-span-2 @3xl:col-span-4'">
            <span :class="labelClass">Images</span>
            <div class="flex flex-wrap items-center gap-2">
              <label for="shipment-images"
                class="flex h-10 w-40 flex-shrink-0 cursor-pointer items-center justify-center gap-2 rounded-lg border border-dashed border-[#DEDACB] bg-[#FBFAF6] px-3 text-sm font-medium text-slate-600 transition-colors hover:border-[#0F1B3D]/50 hover:text-[#0F1B3D] dark:border-white/15 dark:bg-white/[0.02] dark:text-slate-300 dark:hover:border-amber-400/60 dark:hover:text-white">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                    d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" />
                </svg>
                Add images
                <span v-if="existingImages.length + newImagePreviews.length"
                  class="rounded-full bg-[#0F1B3D] px-1.5 text-[11px] font-semibold text-white dark:bg-amber-400 dark:text-[#0A1330]">
                  {{ existingImages.length + newImagePreviews.length }}
                </span>
              </label>
              <input id="shipment-images" type="file" multiple accept="image/*" class="sr-only"
                @change="handleNewImageUpload" />

              <div v-for="img in existingImages" :key="'e-' + img.id" class="relative h-10 w-10">
                <img :src="getImageUrl(img.image_path)" alt="Shipment image"
                  class="h-full w-full rounded-lg border border-[#E7E3D6] object-cover dark:border-white/10" />
                <button type="button" @click="removeExistingImage(img.id)" aria-label="Remove image"
                  :class="removeImgBtnClass">×</button>
              </div>
              <div v-for="(preview, index) in newImagePreviews" :key="'n-' + index" class="relative h-10 w-10">
                <img :src="preview" alt="New image"
                  class="h-full w-full rounded-lg border-2 border-amber-300 object-cover dark:border-amber-400/60" />
                <button type="button" @click="removeNewImage(index)" aria-label="Remove image"
                  :class="removeImgBtnClass">×</button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </template>
  </FormModal>
</template>

<script setup lang="ts">
import { ref, watch, nextTick, computed, onMounted, onUnmounted } from 'vue'
import flatpickr from 'flatpickr'
import 'flatpickr/dist/flatpickr.css'
import FormModal from '@/components/common/FormModal.vue'
import ShipmentPayments from '@/components/shipments/ShipmentPayments.vue'
import api from '@/services/api'
import { usePaymentMethodStore } from '@/stores/paymentMethodStore'
import { useSiteStore } from '@/stores/siteStore'
import { useShipmentStatusStore } from '@/stores/shipmentStatusStore'
import { useLocalCourierStore } from '@/stores/localCourierStore'
import { useShipmentPaymentStore } from '@/stores/shipmentPaymentStore'
import type { Shipment } from '@/types'
import { useShipmentStore } from '@/stores/shipmentStore'

const props = defineProps<{
  isOpen: boolean
  initialData?: Shipment | null
}>()

const shipmentStore = useShipmentStore()
const emit = defineEmits<{
  (e: 'close'): void
  (e: 'saved'): void
}>()

// ───────────── Styling (compact, navy / amber, light + dark) ─────────────
const gridClass = 'grid grid-cols-1 gap-x-3 gap-y-3 @md:grid-cols-2 @3xl:grid-cols-4'
const labelClass = 'mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400'
const inputClass =
  'h-10 w-full rounded-lg border border-[#DEDACB] bg-white px-3 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-[#0F1B3D] focus:ring-4 focus:ring-[#0F1B3D]/10 disabled:cursor-not-allowed disabled:bg-[#F6F4EE] disabled:text-slate-500 dark:border-white/10 dark:bg-white/[0.04] dark:text-white dark:placeholder:text-slate-500 dark:focus:border-amber-400 dark:focus:ring-amber-400/15 dark:disabled:bg-white/[0.03] dark:disabled:text-slate-500'
const textareaClass = inputClass.replace('h-8 ', 'min-h-[4.5rem] resize-y py-2 leading-5 ')
const readonlyClass =
  'flex h-10 w-full items-center truncate rounded-lg border border-[#E7E3D6] bg-[#F6F4EE] px-3 text-sm tabular-nums text-slate-600 dark:border-white/10 dark:bg-white/[0.04] dark:text-slate-300'
const moneyPrefixClass = 'pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs font-medium text-slate-400'
const autoBadgeClass =
  'ml-1 rounded bg-amber-50 px-1 py-px text-[10px] font-semibold text-amber-700 dark:bg-amber-400/10 dark:text-amber-300'
const removeImgBtnClass =
  'absolute -right-1.5 -top-1.5 flex h-5 w-5 items-center justify-center rounded-full bg-[#C24A3E] text-xs leading-none text-white shadow transition hover:bg-red-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500/70'

const statusTone = (name: string) => {
  const n = (name || '').toLowerCase()
  if (n.includes('awaiting return')) return { badge: 'bg-orange-50 text-orange-700 ring-orange-600/20 dark:bg-orange-400/10 dark:text-orange-300 dark:ring-orange-400/20', dot: 'bg-orange-500' }
  if (n.includes('damaged') || n.includes('returned') || n.includes('cancel')) return { badge: 'bg-red-50 text-red-700 ring-red-600/20 dark:bg-red-400/10 dark:text-red-300 dark:ring-red-400/20', dot: 'bg-red-500' }
  if (n.includes('out for delivery')) return { badge: 'bg-sky-50 text-sky-700 ring-sky-600/20 dark:bg-sky-400/10 dark:text-sky-300 dark:ring-sky-400/20', dot: 'bg-sky-500' }
  if (n.includes('delivered')) return { badge: 'bg-emerald-50 text-emerald-700 ring-emerald-600/20 dark:bg-emerald-400/10 dark:text-emerald-300 dark:ring-emerald-400/20', dot: 'bg-emerald-500' }
  if (n.includes('custom')) return { badge: 'bg-violet-50 text-violet-700 ring-violet-600/20 dark:bg-violet-400/10 dark:text-violet-300 dark:ring-violet-400/20', dot: 'bg-violet-500' }
  if (n.includes('lahore')) return { badge: 'bg-indigo-50 text-indigo-700 ring-indigo-600/20 dark:bg-indigo-400/10 dark:text-indigo-300 dark:ring-indigo-400/20', dot: 'bg-indigo-500' }
  if (n.includes('transit')) return { badge: 'bg-amber-50 text-amber-800 ring-amber-600/20 dark:bg-amber-400/10 dark:text-amber-300 dark:ring-amber-400/20', dot: 'bg-amber-500' }
  if (n.includes('usa')) return { badge: 'bg-teal-50 text-teal-700 ring-teal-600/20 dark:bg-teal-400/10 dark:text-teal-300 dark:ring-teal-400/20', dot: 'bg-teal-500' }
  return { badge: 'bg-slate-100 text-slate-700 ring-slate-500/20 dark:bg-white/[0.06] dark:text-slate-300 dark:ring-white/10', dot: 'bg-slate-400' }
}

// ───────────── State ─────────────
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

const paymentMethodStore = usePaymentMethodStore()
const siteStore = useSiteStore()
const shipmentStatusStore = useShipmentStatusStore()
const localCourierStore = useLocalCourierStore()
const shipmentPaymentStore = useShipmentPaymentStore()

// User search related refs
const userSearch = ref('')
const showUserDropdown = ref(false)
const allUsers = ref<any[]>([])
const filteredUsers = ref<any[]>([])
const userSearchTimeout = ref<number | null>(null)
const usersLoading = ref(false)
const userPickerRef = ref<HTMLElement | null>(null)

// Other refs
const paymentMethods = ref<any[]>([])
const paymentMethodsLoading = ref(false)
const sites = ref<any[]>([])
const sitesLoading = ref(false)
const statuses = ref<any[]>([])
const statusesLoading = ref(false)
const localCouriers = ref<any[]>([])
const localCouriersLoading = ref(false)

// Edit-mode tabs
const activeTab = ref<'details' | 'payments'>('details')
const tabs = [
  { key: 'details' as const, label: 'Details' },
  { key: 'payments' as const, label: 'Payments' },
]
const paymentCount = computed(() => shipmentPaymentStore.items.length)

// Payment summary — feeds <ShipmentPayments /> and updates after any payment change
const paymentStats = ref({
  totalPayable: 0,
  totalReceived: 0,
  receivableCod: 0,
  deliveryCharges: 0,
  isDelivered: false,
  hasDeliveryChargeVoucher: false,
})
const paymentRemaining = computed(() => paymentStats.value.totalPayable - paymentStats.value.totalReceived)
const isPaymentCleared = computed(() => paymentRemaining.value <= 0)

// ─── Consolidation guard for Delivered status ─────────────────────
const consolidationDateReached = ref<string | null>(null)

const isDeliveredBlocked = computed(() => {
  if (!consolidationDateReached.value) return false
  const reached = new Date(consolidationDateReached.value)
  reached.setHours(0, 0, 0, 0)
  const today = new Date()
  today.setHours(0, 0, 0, 0)
  return today < reached
})

async function fetchConsolidationDateReached(consolidationId: number) {
  try {
    const res = await api.get(`/admin/consolidations/${consolidationId}`)
    consolidationDateReached.value = res.data?.date_reached || null
  } catch (e) {
    console.warn('Failed to fetch consolidation date_reached', e)
    consolidationDateReached.value = null
  }
}
// ─────────────────────────────────────────────────────────────────

// ---- Date picker ----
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
    dateFormat: 'Y-m-d',
    allowInput: true,
    appendTo: document.body,
    onChange: (_dates: any, dateStr: string) => {
      formData.value.expected_delivery_date = dateStr
    },
  })
  syncDatePickerValue()
}

watch(expectedDeliveryDateInput, (el) => {
  if (el) {
    if (flatpickrInstance) {
      flatpickrInstance.destroy()
      flatpickrInstance = null
    }
    initDatePicker(el)
  } else if (flatpickrInstance) {
    flatpickrInstance.destroy()
    flatpickrInstance = null
  }
})

const defaultForm = (): Partial<Shipment> => ({
  user_id: undefined,
  shipment_code: '',
  description: '',
  weight: 0,
  weight_unit: 'kg',
  seller_tracker_id: '',
  site_id: null,
  purchase_date: new Date().toISOString().split('T')[0],
  shipment_status_id: null,
  expected_delivery_date: '',
  item_value_pkr: 0,
  company_charges: 0,
  received_amount: 0,
  bought_by: 'By Customer',
  payment_method_id: null,
  receivable_cod: 0,
  local_courier_id: null,
  delivery_charges: 0,
  comments: '',
})

const formData = ref<Partial<Shipment>>(defaultForm())

// ═════════════ Total / Item value / Company charges — "any two give the third" ═════════════
//
// The two fields the user typed most recently are the "drivers". The remaining one is calculated
// automatically and locked. Clearing a driver unlocks everything again.
//   • By Customer: item value is fixed at 0 (counts as one driver), so one more entry is enough.
//   • The payload sent to the server is unchanged (item value + company charges).
type AmountField = 'total' | 'item' | 'company'

const enteredRaw = ref<AmountField[]>([])   // order the user typed in
const totalInput = ref<number | ''>('')     // what the user typed into "Total payable"
const calcWarning = ref(false)

const num = (v: any) => {
  const n = parseFloat(v)
  return Number.isNaN(n) ? 0 : n
}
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

// Keep the calculated field in sync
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

// Actual total of the shipment (what the server will compute)
const totalAmount = computed(() => round2(num(formData.value.item_value_pkr) + num(formData.value.company_charges)))

// What the "Total payable" box shows: the typed value while it is a driver, otherwise the live sum
const totalDisplay = computed(() => (drivers.value.includes('total') ? totalInput.value : totalAmount.value))

const resetAmountState = (seed: 'create' | { bought_by?: string | null }) => {
  totalInput.value = ''
  calcWarning.value = false
  if (seed === 'create') {
    enteredRaw.value = []
  } else {
    // Existing shipment: item + company are known, so the total is calculated
    enteredRaw.value = seed.bought_by === 'By Customer' ? [] : ['item', 'company']
  }
}
// ═══════════════════════════════════════════════════════════════════════════════════════════

// Computed
const receivableCod = computed(() => {
  const total = totalAmount.value
  const received = parseFloat(formData.value.received_amount as any) || 0
  return Math.max(0, total - received)
})

const isItemValueDisabled = computed(() => isCustomer.value || autoField.value === 'item')

const selectedUser = computed(() => {
  return allUsers.value.find(u => u.id === formData.value.user_id)
})

const selectedStatusName = computed(() => {
  const id = formData.value.shipment_status_id
  if (!id) return ''
  return statuses.value.find(s => s.id === id)?.name || (props.initialData as any)?.shipment_status?.name || ''
})

const isEdit = computed(() => !!props.initialData?.id)

const subtitle = computed(() =>
  isEdit.value
    ? 'Update the details here and manage payments in the Payments tab.'
    : 'Fill in the details to add a new shipment.'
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
    let statusName = ''

    if (paidBy === 'By Company') {
      statusName = 'Bought by Company'
    } else if (paidBy === 'By Customer') {
      statusName = 'Bought by Customer'
    }

    const status = statuses.value.find(s => s.name === statusName)
    if (status) {
      formData.value.shipment_status_id = status.id
    }
  }

  if (formData.value.bought_by === 'By Customer') {
    formData.value.item_value_pkr = 0
    enteredRaw.value = enteredRaw.value.filter(f => f !== 'item')
  }
}

watch([() => statuses.value, () => formData.value.bought_by, isEdit], () => {
  if (!isEdit.value && statuses.value.length > 0 && formData.value.bought_by) {
    const paidBy = formData.value.bought_by
    let statusName = ''

    if (paidBy === 'By Company') {
      statusName = 'Bought by Company'
    } else if (paidBy === 'By Customer') {
      statusName = 'Bought by Customer'
    }

    const status = statuses.value.find(s => s.name === statusName)
    if (status && !formData.value.shipment_status_id) {
      formData.value.shipment_status_id = status.id
    }
  }
})

const resetForm = () => {
  formData.value = defaultForm()
  existingImages.value = []
  imagesToDelete.value = []
  newImages.value = []
  newImagePreviews.value = []
  userSearch.value = ''
  showUserDropdown.value = false
  consolidationDateReached.value = null
  resetAmountState('create')
  // Clear cached users so the next open fetches a fresh, filtered list
  allUsers.value = []
  filteredUsers.value = []
  // Reset payment summary
  paymentStats.value = {
    totalPayable: 0, totalReceived: 0, receivableCod: 0,
    deliveryCharges: 0, isDelivered: false, hasDeliveryChargeVoucher: false,
  }
}

const onUserSearch = () => {
  if (userSearchTimeout.value) {
    clearTimeout(userSearchTimeout.value)
  }
  userSearchTimeout.value = setTimeout(() => {
    searchUsers(userSearch.value)
  }, 300) as unknown as number
}

const onUserSearchFocus = () => {
  if (allUsers.value.length === 0) {
    fetchAllUsers()
  } else {
    showUserDropdown.value = true
    filterUsers(userSearch.value)
  }
}

const searchUsers = async (query: string) => {
  if (!query || query.length < 1) {
    if (allUsers.value.length === 0) {
      await fetchAllUsers()
    } else {
      filterUsers('')
    }
    return
  }

  try {
    usersLoading.value = true
    const response = await api.get('/admin/users/search', {
      params: { search: query, per_page: 20 }
    })
    filteredUsers.value = response.data.data || response.data || []
    showUserDropdown.value = true
  } catch (error) {
    console.error('Failed to search users:', error)
    filterUsers(query)
  } finally {
    usersLoading.value = false
  }
}

const filterUsers = (query: string) => {
  if (!query || query.trim() === '') {
    filteredUsers.value = allUsers.value
  } else {
    const searchTerm = query.toLowerCase().trim()
    filteredUsers.value = allUsers.value.filter(user =>
      user.name?.toLowerCase().includes(searchTerm) ||
      user.email?.toLowerCase().includes(searchTerm) ||
      user.pcode?.toLowerCase().includes(searchTerm)
    )
  }
  showUserDropdown.value = true
}

// Only verified or approved users can be assigned to a shipment.
const fetchAllUsers = async () => {
  if (allUsers.value.length > 0) {
    filteredUsers.value = allUsers.value
    showUserDropdown.value = true
    return
  }

  usersLoading.value = true
  try {
    const response = await api.get('/admin/users', { params: { per_page: 1000 } })
    const raw = response.data.data || response.data || []

    // Filter to only verified/approved users (exclude pending)
    allUsers.value = raw.filter((u: any) =>
      ['verified', 'approved'].includes(u.status)
    )

    filteredUsers.value = allUsers.value
    showUserDropdown.value = true
  } catch (error) {
    console.error('Failed to fetch users:', error)
  } finally {
    usersLoading.value = false
  }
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
  } catch (e) {
    console.error('Failed to generate shipment code', e)
  }
}

// Close the dropdown when clicking anywhere outside the customer picker
const closeUserDropdown = (event: Event) => {
  if (!userPickerRef.value?.contains(event.target as Node)) {
    showUserDropdown.value = false
  }
}

const fetchLookupData = async () => {
  paymentMethodsLoading.value = true
  try {
    await paymentMethodStore.fetchItems(1, { per_page: 100 })
    paymentMethods.value = paymentMethodStore.items
  } catch (e) {
    console.error('Failed to load payment methods', e)
  } finally {
    paymentMethodsLoading.value = false
  }

  sitesLoading.value = true
  try {
    await siteStore.fetchItems(1, { per_page: 100 })
    sites.value = siteStore.items
  } catch (e) {
    console.error('Failed to load sites', e)
  } finally {
    sitesLoading.value = false
  }

  statusesLoading.value = true
  try {
    await shipmentStatusStore.fetchItems(1, { per_page: 100 })
    statuses.value = shipmentStatusStore.items
    if (!isEdit.value && formData.value.bought_by) {
      const paidBy = formData.value.bought_by
      let statusName = paidBy === 'By Company' ? 'Bought by Company' : 'Bought by Customer'
      const status = statuses.value.find(s => s.name === statusName)
      if (status) {
        formData.value.shipment_status_id = status.id
      }
    }
  } catch (e) {
    console.error('Failed to load statuses', e)
  } finally {
    statusesLoading.value = false
  }

  localCouriersLoading.value = true
  try {
    await localCourierStore.fetchItems(1, { per_page: 100 })
    localCouriers.value = localCourierStore.items
  } catch (e) {
    console.error('Failed to load local couriers', e)
  } finally {
    localCouriersLoading.value = false
  }
}

// Re-fetch the shipment after a payment change so the summary stays fresh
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
    // keep the read-only field in sync
    if (s.received_amount !== undefined) {
      formData.value.received_amount = Number(s.received_amount) || 0
    }
    // after the courier was changed from the Payments tab, mirror it in the Details tab
    if (syncCourier) {
      if (s.delivery_charges !== undefined) formData.value.delivery_charges = Number(s.delivery_charges) || 0
      if (s.local_courier_id !== undefined) formData.value.local_courier_id = s.local_courier_id
    }
  } catch (e) {
    console.warn('Failed to refresh shipment payment stats', e)
  }
}

// Called by <ShipmentPayments @paymentChanged />
async function handlePaymentChanged() {
  await refreshShipmentStats()
  // Notify DataTable so it refreshes the list behind the modal (won't close it)
  emit('saved')
}

// Called by <ShipmentPayments @courierUpdated /> (delivered shipments only)
// async function handleCourierUpdated() {
//   await refreshShipmentStats(true)
//   emit('saved')
// }
async function handleCourierUpdated() {
  await refreshShipmentStats()

  if (props.initialData?.id) {
    try {
      const res = await api.get(`/admin/shipments/${props.initialData.id}`)
      const s: any = res.data?.data ?? res.data ?? {}
      if (s.delivery_charges !== undefined) {
        formData.value.delivery_charges = Number(s.delivery_charges) || 0
      }
      if (s.local_courier_id !== undefined) {
        formData.value.local_courier_id = s.local_courier_id
      }
    } catch (e) {
      console.warn('Failed to sync after courier update', e)
    }
  }

  emit('saved')
}



watch(() => props.isOpen, async (open) => {
  if (open) {
    activeTab.value = 'details'
    await fetchAllUsers()
    await fetchLookupData()
    await nextTick()
    syncDatePickerValue()
    if (props.initialData?.id) {
      await refreshShipmentStats()
    }
  } else {
    showUserDropdown.value = false
  }
})

watch(() => props.initialData, (newVal) => {
  if (newVal) {
    const cleaned: Partial<Shipment> = {}
    for (const key of Object.keys(newVal)) {
      const val = (newVal as any)[key]
      if (val !== null && val !== undefined && typeof val !== 'object') {
        (cleaned as any)[key] = val
      } else if (val === null) {
        (cleaned as any)[key] = null
      }
    }

    if (!cleaned.purchase_date) {
      cleaned.purchase_date = new Date().toISOString().split('T')[0]
    }
    formData.value = cleaned
    resetAmountState({ bought_by: cleaned.bought_by as any })

    if (newVal.user) {
      userSearch.value = `${newVal.user.name} (${newVal.user.email})`
      // Keep the current user available even if their status changed
      // (prevents breaking the edit flow for older shipments)
      if (!allUsers.value.find(u => u.id === newVal.user?.id)) {
        allUsers.value.push(newVal.user)
      }
    }

    if (formData.value.bought_by === 'By Customer') {
      formData.value.item_value_pkr = 0
    }

    existingImages.value = Array.isArray(newVal.images)
      ? newVal.images.map((img: any) => ({ id: img.id, image_path: img.image_path }))
      : []

    newImages.value = []
    newImagePreviews.value = []
    imagesToDelete.value = []

    if ((newVal as any).consolidation_id) {
      fetchConsolidationDateReached((newVal as any).consolidation_id)
    } else {
      consolidationDateReached.value = null
    }

    // Seed the payment summary from the row we were given
    const anyNew: any = newVal
    paymentStats.value = {
      totalPayable: Number(anyNew.total) || 0,
      totalReceived: Number(anyNew.received_amount) || 0,
      receivableCod: Number(anyNew.receivable_cod) || 0,
      deliveryCharges: Number(newVal.delivery_charges) || 0,
      isDelivered: !!anyNew.date_delivered,
    }

    nextTick(() => {
      syncDatePickerValue()
    })
  } else {
    resetForm()
  }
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
      reader.onload = (e) => {
        if (e.target?.result) newImagePreviews.value.push(e.target.result as string)
      }
      reader.readAsDataURL(file)
    })
  }
  target.value = ''
}

const removeNewImage = (index: number) => {
  newImages.value.splice(index, 1)
  newImagePreviews.value.splice(index, 1)
}

const close = () => {
  if (saving.value) return
  emit('close')
}

const save = async () => {
  if (saving.value) return

  // Required fields live on the Details tab; make sure the user can see what is missing
  if (isEdit.value && activeTab.value !== 'details') activeTab.value = 'details'

  if (!formData.value.user_id) {
    alert('Please select a user')
    return
  }

  const cleanData: Partial<Shipment> = {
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
    payment_method_id: formData.value.payment_method_id,
    bought_by: formData.value.bought_by,
    item_value_pkr: formData.value.item_value_pkr,
    company_charges: formData.value.company_charges,
    received_amount: formData.value.received_amount,
    local_courier_id: formData.value.local_courier_id,
    delivery_charges: formData.value.delivery_charges,
  }

  const requiredFields = ['user_id', 'weight', 'weight_unit', 'item_value_pkr', 'company_charges', 'bought_by']
  const missing = requiredFields.filter(field => {
    const val = cleanData[field as keyof typeof cleanData]
    return val === undefined || val === null || val === ''
  })

  if (missing.length) {
    alert(`Please fill in the following required fields: ${missing.join(', ')}`)
    return
  }

  // The typed total must match item value + company charges
  if (Math.abs(num(totalDisplay.value) - totalAmount.value) > 0.005) {
    alert('Total payable must equal item value + company charges. Please fill in the remaining amount.')
    return
  }

  saving.value = true

  try {
    let result: any

    if (props.initialData?.id) {
      result = await shipmentStore.update(
        props.initialData.id,
        cleanData,
        newImages.value,
        imagesToDelete.value,
      )
    } else {
      result = await shipmentStore.create(cleanData, newImages.value)
    }

    existingImages.value = Array.isArray(result?.images)
      ? result.images.map((img: any) => ({ id: img.id, image_path: img.image_path }))
      : []

    newImages.value = []
    newImagePreviews.value = []
    imagesToDelete.value = []

    emit('saved')
    emit('close')

  } catch (error: any) {
    const msg = error?.response?.data?.message || error?.message || String(error)
    console.error('Save failed:', msg)
    alert('Save failed: ' + msg)
  } finally {
    saving.value = false
  }
}

onMounted(() => {
  document.addEventListener('click', closeUserDropdown)
})

onUnmounted(() => {
  document.removeEventListener('click', closeUserDropdown)
  if (userSearchTimeout.value) {
    clearTimeout(userSearchTimeout.value)
  }
  if (flatpickrInstance) {
    flatpickrInstance.destroy()
    flatpickrInstance = null
  }
})
</script>
