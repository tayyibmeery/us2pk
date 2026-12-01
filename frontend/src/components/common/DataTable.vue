<!-- src/components/common/DataTable.vue -->
<template>
  <div
    class="overflow-hidden rounded-2xl border border-[#E7E3D6] bg-white shadow-sm dark:border-white/10 dark:bg-[#0F1B3D]">
    <!-- Toolbar -->
    <div
      class="flex flex-col gap-4 border-b border-[#EFEBDF] px-5 py-4 dark:border-white/5 sm:flex-row sm:items-center sm:justify-between">
      <div class="flex flex-wrap items-center gap-x-5 gap-y-3">
        <div v-if="title" class="min-w-0">
          <h2 class="truncate text-base font-semibold text-[#0F1B3D] dark:text-white">{{ title }}</h2>
          <p class="text-xs text-slate-500 dark:text-slate-400">{{ totalRecords }}
            {{ totalRecords === 1 ? 'record' : 'records' }}</p>
        </div>

        <div class="relative">
          <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
            <svg width="16" height="16" viewBox="0 0 20 20" fill="none">
              <path fill-rule="evenodd" clip-rule="evenodd"
                d="M3.04199 9.37363C3.04199 5.87693 5.87735 3.04199 9.37533 3.04199C12.8733 3.04199 15.7087 5.87693 15.7087 9.37363C15.7087 12.8703 12.8733 15.7053 9.37533 15.7053C5.87735 15.7053 3.04199 12.8703 3.04199 9.37363ZM9.37533 1.54199C5.04926 1.54199 1.54199 5.04817 1.54199 9.37363C1.54199 13.6991 5.04926 17.2053 9.37533 17.2053C11.2676 17.2053 13.0032 16.5344 14.3572 15.4176L17.1773 18.238C17.4702 18.5309 17.945 18.5309 18.2379 18.238C18.5308 17.9451 18.5309 17.4703 18.238 17.1773L15.4182 14.3573C16.5367 13.0033 17.2087 11.2669 17.2087 9.37363C17.2087 5.04817 13.7014 1.54199 9.37533 1.54199Z"
                fill="currentColor" />
            </svg>
          </span>
          <label class="sr-only" for="datatable-search">Search</label>
          <input id="datatable-search" v-model="search" @input="onSearchInput" type="text" placeholder="Search…"
            class="h-10 w-60 rounded-lg border border-[#DEDACB] bg-white pl-9 pr-9 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-[#0F1B3D] focus:ring-4 focus:ring-[#0F1B3D]/10 dark:border-white/10 dark:bg-white/[0.04] dark:text-slate-200 dark:placeholder:text-slate-500 dark:focus:border-amber-400 dark:focus:ring-amber-400/15" />
          <button v-if="search" type="button" @click="clearSearch" aria-label="Clear search"
            class="absolute inset-y-0 right-2 flex items-center rounded-md px-1 text-slate-400 transition-colors hover:text-slate-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500/70 dark:hover:text-slate-200">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none">
              <path fill-rule="evenodd" clip-rule="evenodd"
                d="M6.22 6.22a.75.75 0 011.06 0L12 10.94l4.72-4.72a.75.75 0 111.06 1.06L13.06 12l4.72 4.72a.75.75 0 11-1.06 1.06L12 13.06l-4.72 4.72a.75.75 0 01-1.06-1.06L10.94 12 6.22 7.28a.75.75 0 010-1.06z"
                fill="currentColor" />
            </svg>
          </button>
        </div>

        <p v-if="!title && store.pagination" class="whitespace-nowrap text-xs text-slate-500 dark:text-slate-400">
          {{ totalRecords }} total records
        </p>
      </div>

      <div class="flex flex-wrap items-center gap-3">
        <div class="flex items-center gap-2">
          <label for="datatable-rows" class="whitespace-nowrap text-xs text-slate-500 dark:text-slate-400">Rows</label>
          <select id="datatable-rows" :value="perPage" @change="onPerPageChange"
            class="h-10 rounded-lg border border-[#DEDACB] bg-white px-2.5 text-sm text-slate-700 outline-none transition focus:border-[#0F1B3D] focus:ring-4 focus:ring-[#0F1B3D]/10 dark:border-white/10 dark:bg-[#0F1B3D] dark:text-slate-200 dark:focus:border-amber-400 dark:focus:ring-amber-400/15">
            <option v-for="n in [5, 8, 10, 25, 50]" :key="n" :value="n">{{ n }}</option>
          </select>
        </div>

        <button v-if="modalComponent" type="button" @click="openCreateModal"
          class="inline-flex h-10 items-center gap-1.5 whitespace-nowrap rounded-lg bg-[#0F1B3D] px-4 text-sm font-semibold text-white shadow-sm transition hover:bg-[#16265A] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500/70 active:scale-[0.98] dark:bg-amber-400 dark:text-[#0A1330] dark:hover:bg-amber-300">
          <svg width="14" height="14" viewBox="0 0 16 16" fill="none">
            <path fill-rule="evenodd" clip-rule="evenodd"
              d="M8 2.5a.75.75 0 01.75.75v4h4a.75.75 0 010 1.5h-4v4a.75.75 0 01-1.5 0v-4h-4a.75.75 0 010-1.5h4v-4A.75.75 0 018 2.5z"
              fill="currentColor" />
          </svg>
          {{ addButtonLabel || 'Add' }}
        </button>
      </div>
    </div>

    <!-- Table -->
    <div class="overflow-x-auto">
      <table class="min-w-full text-sm">
        <thead>
          <tr class="bg-[#FBFAF6] dark:bg-white/[0.03]">
            <!-- Slot for custom header columns (e.g., checkbox) -->
            <slot name="header-start"></slot>

            <th v-for="col in columns" :key="col.key" scope="col" :aria-sort="ariaSort(col)"
              :class="['whitespace-nowrap border-b border-[#EFEBDF] px-5 py-3 dark:border-white/5', alignText(col)]">
              <button v-if="col.sortable !== false" type="button" @click="onSort(col.key)"
                :class="['group inline-flex items-center gap-1.5 rounded-sm text-[11px] font-semibold uppercase tracking-wider transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500/70',
                  sortByKey === col.key ? 'text-[#0F1B3D] dark:text-white' : 'text-slate-500 hover:text-[#0F1B3D] dark:text-slate-400 dark:hover:text-white']">
                {{ col.label }}
                <span class="flex flex-col gap-[3px]" aria-hidden="true">
                  <svg width="8" height="5" viewBox="0 0 8 4" fill="none"
                    :class="sortByKey === col.key && sortOrder === 'asc' ? 'text-amber-500 dark:text-amber-400' : 'text-slate-300 group-hover:text-slate-400 dark:text-slate-600'">
                    <path d="M4 0L7.46 4H0.54L4 0Z" fill="currentColor" />
                  </svg>
                  <svg width="8" height="5" viewBox="0 0 8 4" fill="none"
                    :class="sortByKey === col.key && sortOrder === 'desc' ? 'text-amber-500 dark:text-amber-400' : 'text-slate-300 group-hover:text-slate-400 dark:text-slate-600'">
                    <path d="M4 4L0.54 0H7.46L4 4Z" fill="currentColor" />
                  </svg>
                </span>
              </button>
              <span v-else
                class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                {{ col.label }}
              </span>
            </th>

            <th scope="col" class="border-b border-[#EFEBDF] px-5 py-3 text-right dark:border-white/5">
              <span
                class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Actions</span>
            </th>
          </tr>
        </thead>

        <tbody>
          <!-- Loading -->
          <template v-if="store.loading">
            <tr v-for="i in skeletonRows" :key="`sk-${i}`"
              class="border-b border-[#F3F0E6] last:border-0 dark:border-white/[0.04]">
              <td v-for="(col, ci) in columns" :key="col.key" class="px-5 py-4">
                <div class="h-4 animate-pulse rounded bg-[#EDEAE0] dark:bg-white/[0.06]"
                  :style="{ width: 45 + ((i + ci) % 4) * 14 + '%' }"></div>
              </td>
              <td class="px-5 py-4">
                <div class="ml-auto h-4 w-16 animate-pulse rounded bg-[#EDEAE0] dark:bg-white/[0.06]"></div>
              </td>
            </tr>
          </template>

          <!-- Empty -->
          <tr v-else-if="!store.items || !store.items.length">
            <td :colspan="columns.length + 2" class="px-5 py-16 text-center">
              <div class="flex flex-col items-center gap-3">
                <div
                  class="flex h-14 w-14 items-center justify-center rounded-2xl bg-[#F1EEE4] text-slate-400 dark:bg-white/[0.06] dark:text-slate-500">
                  <svg width="26" height="26" viewBox="0 0 24 24" fill="none">
                    <path
                      d="M3 7C3 5.9 3.9 5 5 5H19C20.1 5 21 5.9 21 7V17C21 18.1 20.1 19 19 19H5C3.9 19 3 18.1 3 17V7Z"
                      stroke="currentColor" stroke-width="1.5" />
                    <path d="M3 9H21" stroke="currentColor" stroke-width="1.5" />
                  </svg>
                </div>
                <div>
                  <p class="text-sm font-semibold text-slate-700 dark:text-slate-200">
                    {{ search ? 'No matching records' : 'No records yet' }}
                  </p>
                  <p class="mt-0.5 text-sm text-slate-500 dark:text-slate-400">
                    {{ search ? `Nothing found for “${search}”.` : 'Add your first entry to get started.' }}
                  </p>
                </div>
                <button v-if="search" type="button" @click="clearSearch"
                  class="rounded-lg border border-[#DEDACB] px-3.5 py-2 text-sm font-medium text-slate-700 transition-colors hover:bg-[#F6F4EE] dark:border-white/10 dark:text-slate-300 dark:hover:bg-white/[0.06]">
                  Clear search
                </button>
                <button v-else-if="modalComponent" type="button" @click="openCreateModal"
                  class="rounded-lg bg-[#0F1B3D] px-3.5 py-2 text-sm font-semibold text-white transition-colors hover:bg-[#16265A] dark:bg-amber-400 dark:text-[#0A1330] dark:hover:bg-amber-300">
                  {{ addButtonLabel || 'Add' }}
                </button>
              </div>
            </td>
          </tr>

          <!-- Rows -->
          <template v-else>
            <tr v-for="item in store.items" :key="item.id"
              class="border-b border-[#F3F0E6] transition-colors last:border-0 hover:bg-[#FBFAF6] dark:border-white/[0.04] dark:hover:bg-white/[0.03]">

              <!-- Slot for custom row columns (e.g., checkbox) -->
              <slot name="row-start" :item="item"></slot>

              <td v-for="col in columns" :key="col.key"
                :class="['px-5 py-3.5 text-sm text-slate-700 dark:text-slate-200', alignText(col)]">
                <slot :name="'cell-' + col.key" :item="item" :column="col">
                  <TruncateTooltip :text="getCellString(item, col)" :limit="cellCharLimit" placeholder="—" />
                </slot>
              </td>

              <td class="px-5 py-3.5">
                <slot name="actions" :item="item" :edit="openEditModal" :delete="openDeleteModal">
                  <div class="flex items-center justify-end gap-0.5">
                    <button type="button" @click="openEditModal(item)" title="Edit" aria-label="Edit"
                      class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 transition hover:bg-[#F1EEE4] hover:text-[#0F1B3D] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500/70 dark:hover:bg-white/[0.08] dark:hover:text-white">
                      <svg width="16" height="16" viewBox="0 0 21 21" fill="none">
                        <path fill-rule="evenodd" clip-rule="evenodd"
                          d="M17.0911 3.53206C16.2124 2.65338 14.7878 2.65338 13.9091 3.53206L5.6074 11.8337C5.29899 12.1421 5.08687 12.5335 4.99684 12.9603L4.26177 16.445C4.20943 16.6931 4.286 16.9508 4.46529 17.1301C4.64458 17.3094 4.90232 17.3859 5.15042 17.3336L8.63507 16.5985C9.06184 16.5085 9.45324 16.2964 9.76165 15.988L18.0633 7.68631C18.942 6.80763 18.942 5.38301 18.0633 4.50433L17.0911 3.53206ZM14.9697 4.59272C15.2626 4.29982 15.7375 4.29982 16.0304 4.59272L17.0027 5.56499C17.2956 5.85788 17.2956 6.33276 17.0027 6.62565L16.1043 7.52402L14.0714 5.49109L14.9697 4.59272ZM13.0107 6.55175L6.66806 12.8944C6.56526 12.9972 6.49455 13.1277 6.46454 13.2699L5.96704 15.6283L8.32547 15.1308C8.46772 15.1008 8.59819 15.0301 8.70099 14.9273L15.0436 8.58468L13.0107 6.55175Z"
                          fill="currentColor" />
                      </svg>
                    </button>
                    <button v-if="!hideDelete" type="button" @click="openDeleteModal(item.id)" title="Delete"
                      aria-label="Delete"
                      class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 transition hover:bg-red-50 hover:text-[#C24A3E] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-400/60 dark:hover:bg-red-400/10 dark:hover:text-red-400">
                      <svg width="16" height="16" viewBox="0 0 21 21" fill="none">
                        <path fill-rule="evenodd" clip-rule="evenodd"
                          d="M7.04142 4.29199C7.04142 3.04935 8.04878 2.04199 9.29142 2.04199H11.7081C12.9507 2.04199 13.9581 3.04935 13.9581 4.29199V4.54199H16.1252H17.166C17.5802 4.54199 17.916 4.87778 17.916 5.29199C17.916 5.70621 17.5802 6.04199 17.166 6.04199H16.8752V8.74687V13.7469V16.7087C16.8752 17.9513 15.8678 18.9587 14.6252 18.9587H6.37516C5.13252 18.9587 4.12516 17.9513 4.12516 16.7087V13.7469V8.74687V6.04199H3.8335C3.41928 6.04199 3.0835 5.70621 3.0835 5.29199C3.0835 4.87778 3.41928 4.54199 3.8335 4.54199H4.87516H7.04142V4.29199ZM15.3752 13.7469V8.74687V6.04199H13.9581H13.2081H7.79142H7.04142H5.62516V8.74687V13.7469V16.7087C5.62516 17.1229 5.96095 17.4587 6.37516 17.4587H14.6252C15.0394 17.4587 15.3752 17.1229 15.3752 16.7087V13.7469ZM8.54142 4.54199H12.4581V4.29199C12.4581 3.87778 12.1223 3.54199 11.7081 3.54199H9.29142C8.87721 3.54199 8.54142 3.87778 8.54142 4.29199V4.54199ZM8.8335 8.50033C9.24771 8.50033 9.5835 8.83611 9.5835 9.25033V14.2503C9.5835 14.6645 9.24771 15.0003 8.8335 15.0003C8.41928 15.0003 8.0835 14.6645 8.0835 14.2503V9.25033C8.0835 8.83611 8.41928 8.50033 8.8335 8.50033ZM12.9168 9.25033C12.9168 8.83611 12.581 8.50033 12.1668 8.50033C11.7526 8.50033 11.4168 8.83611 11.4168 9.25033V14.2503C11.4168 14.6645 11.7526 15.0003 12.1668 15.0003C12.581 15.0003 12.9168 14.6645 12.9168 14.2503V9.25033Z"
                          fill="currentColor" />
                      </svg>
                    </button>
                  </div>
                </slot>
              </td>
            </tr>
          </template>
        </tbody>
      </table>
    </div>

    <!-- Pagination -->
    <div v-if="store.pagination && totalRecords > 0"
      class="flex flex-col items-center justify-between gap-4 border-t border-[#EFEBDF] px-5 py-4 dark:border-white/5 sm:flex-row">
      <p class="text-sm text-slate-500 dark:text-slate-400">
        Showing
        <span class="font-medium text-[#0F1B3D] dark:text-white">{{ rangeFrom }}</span>–<span
          class="font-medium text-[#0F1B3D] dark:text-white">{{ rangeTo }}</span>
        of
        <span class="font-medium text-[#0F1B3D] dark:text-white">{{ totalRecords }}</span>
      </p>

      <nav class="flex items-center gap-1" aria-label="Pagination">
        <button type="button" @click="changePage(currentPage - 1)" :disabled="currentPage <= 1" :class="pageBtn">
          <svg width="14" height="14" viewBox="0 0 16 16" fill="none">
            <path d="M10 12L6 8L10 4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"
              stroke-linejoin="round" />
          </svg>
          Prev
        </button>

        <template v-for="(p, i) in pageItems" :key="`${p}-${i}`">
          <span v-if="p === '…'" class="px-1.5 text-sm text-slate-400">…</span>
          <button v-else type="button" @click="changePage(p as number)"
            :aria-current="p === currentPage ? 'page' : undefined" :class="['flex h-9 min-w-9 items-center justify-center rounded-lg px-2 text-sm font-medium transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500/70',
              p === currentPage
                ? 'bg-[#0F1B3D] text-white shadow-sm dark:bg-amber-400 dark:text-[#0A1330]'
                : 'text-slate-600 hover:bg-[#F6F4EE] dark:text-slate-300 dark:hover:bg-white/[0.06]']">
            {{ p }}
          </button>
        </template>

        <button type="button" @click="changePage(currentPage + 1)" :disabled="currentPage >= lastPage" :class="pageBtn">
          Next
          <svg width="14" height="14" viewBox="0 0 16 16" fill="none">
            <path d="M6 4L10 8L6 12" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"
              stroke-linejoin="round" />
          </svg>
        </button>
      </nav>
    </div>
  </div>

  <component v-if="modalComponent" :is="modalComponent" :isOpen="modalOpen" :initialData="editingItem"
    @close="modalOpen = false" @save="handleSave" v-bind="modalProps" />

  <!-- Confirmation Modal -->
  <ConfirmationModal :isOpen="deleteModalOpen" :title="'Delete Record'"
    :message="'Are you sure you want to delete this record? This action cannot be undone.'" :loading="deleting"
    @confirm="confirmDelete" @cancel="cancelDelete" />
</template>

<script setup lang="ts">
import { ref, computed, watch, onUnmounted, nextTick } from 'vue'
import type { ColumnDefinition } from '@/types/table'
import { useToastStore } from '@/stores/toastStore'
import ConfirmationModal from './ConfirmationModal.vue'
import TruncateTooltip from './TruncateTooltip.vue'

defineOptions({
  inheritAttrs: false,
})

const props = withDefaults(
  defineProps<{
    store: any
    columns: ColumnDefinition[]
    title?: string
    addButtonLabel?: string
    modalComponent?: any
    modalProps?: Record<string, any>
    hideDelete?: boolean
    selfSaving?: boolean
    /** Max characters per cell before truncating with "…". The full text opens in a tooltip / copy panel. */
    cellCharLimit?: number
  }>(),
  {
    cellCharLimit: 30,
  }
)

const emit = defineEmits<{
  (e: 'saved'): void
}>()

const toastStore = useToastStore()

const pageBtn =
  'inline-flex h-9 items-center gap-1 rounded-lg border border-[#DEDACB] bg-white px-3 text-sm font-medium text-slate-600 transition hover:bg-[#F6F4EE] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500/70 disabled:cursor-not-allowed disabled:opacity-40 dark:border-white/10 dark:bg-transparent dark:text-slate-300 dark:hover:bg-white/[0.06]'

const search = ref<string>(props.store.search ?? '')
const perPage = ref<number>(Number(props.store.perPage ?? 10))
const sortByKey = ref<string>(props.store.sortBy ?? 'id')
const sortOrder = ref<'asc' | 'desc'>(props.store.sortOrder ?? 'asc')

const modalOpen = ref(false)
const editingItem = ref<any>(null)

// Delete confirmation modal
const deleteModalOpen = ref(false)
const deleting = ref(false)
const deleteId = ref<number | null>(null)
let isDeleting = false

watch(() => props.store.sortBy, (v) => { sortByKey.value = v }, { immediate: true })
watch(() => props.store.sortOrder, (v) => { sortOrder.value = v }, { immediate: true })
watch(() => props.store.perPage, (v) => { perPage.value = Number(v) }, { immediate: true })

// ---- Cell helpers
/** Runs the column's `format`. The row is passed as a 2nd argument so formats can use other fields. */
function getFormattedValue(item: any, col: ColumnDefinition): any {
  try {
    return col.format ? (col.format as any)(item[col.key], item) : item[col.key]
  } catch {
    return item[col.key]
  }
}

function getCellString(item: any, col: ColumnDefinition): string {
  const raw = getFormattedValue(item, col)
  if (raw === null || raw === undefined || raw === '') return ''
  return String(raw)
}

/** Optional `align: 'right' | 'center'` on a column definition. */
function alignText(col: ColumnDefinition): string {
  const a = (col as any).align
  if (a === 'right') return 'text-right'
  if (a === 'center') return 'text-center'
  return 'text-left'
}

function ariaSort(col: ColumnDefinition): 'ascending' | 'descending' | 'none' | undefined {
  if (col.sortable === false) return undefined
  if (sortByKey.value !== col.key) return 'none'
  return sortOrder.value === 'asc' ? 'ascending' : 'descending'
}

// ---- Pagination (works even when the store doesn't provide prev/next urls or from/to)
const skeletonRows = computed(() => props.store.pagination?.per_page || perPage.value)
const totalRecords = computed<number>(() => Number(props.store.pagination?.total ?? 0))
const currentPage = computed<number>(() => Number(props.store.pagination?.current_page ?? 1))
const lastPage = computed<number>(() => Number(props.store.pagination?.last_page ?? 1))
const pageSize = computed<number>(() => Number(props.store.pagination?.per_page ?? perPage.value))

const rangeFrom = computed(() => {
  const from = props.store.pagination?.from
  if (from) return from
  return totalRecords.value === 0 ? 0 : (currentPage.value - 1) * pageSize.value + 1
})
const rangeTo = computed(() => {
  const to = props.store.pagination?.to
  if (to) return to
  return Math.min(currentPage.value * pageSize.value, totalRecords.value)
})

const pageItems = computed<(number | '…')[]>(() => {
  const total = lastPage.value
  const cur = currentPage.value
  if (total <= 7) return Array.from({ length: total }, (_, i) => i + 1)

  const pages = new Set<number>([1, total, cur - 1, cur, cur + 1])
  if (cur <= 3) [2, 3, 4].forEach((p) => pages.add(p))
  if (cur >= total - 2) [total - 1, total - 2, total - 3].forEach((p) => pages.add(p))

  const sorted = [...pages].filter((p) => p >= 1 && p <= total).sort((a, b) => a - b)
  const out: (number | '…')[] = []
  sorted.forEach((p, i) => {
    if (i > 0 && p - sorted[i - 1] > 1) out.push('…')
    out.push(p)
  })
  return out
})

const changePage = (page: number) => {
  if (!props.store.pagination) {
    props.store.fetchItems(1)
    return
  }
  if (page < 1 || page > lastPage.value || page === currentPage.value) return
  props.store.fetchItems(page)
}

// ---- Search / sort / page size
let searchTimer: ReturnType<typeof setTimeout> | null = null

const onSearchInput = () => {
  if (searchTimer) clearTimeout(searchTimer)
  searchTimer = setTimeout(() => {
    props.store.setSearch(search.value)
  }, 350)
}

const clearSearch = () => {
  search.value = ''
  props.store.setSearch('')
}

const onPerPageChange = (event: Event) => {
  const val = Number((event.target as HTMLSelectElement).value)
  perPage.value = val
  props.store.setPerPage(val)
}

const onSort = (key: string) => {
  props.store.setSort(key)
}

// ---- Modals
const openCreateModal = () => {
  editingItem.value = null
  modalOpen.value = true
}

const openEditModal = (item: any) => {
  editingItem.value = { ...item }
  modalOpen.value = true
}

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
    await props.store.delete(deleteId.value)
    await props.store.fetchItems(props.store.pagination?.current_page ?? 1)

    await nextTick()
    setTimeout(() => {
      toastStore.success('🗑️ Record deleted successfully!')
    }, 100)
  } catch (err: any) {
    const msg = err?.response?.data?.message || err?.message || 'Delete failed'
    await nextTick()
    setTimeout(() => {
      toastStore.error('❌ ' + msg)
    }, 100)
  } finally {
    deleting.value = false
    isDeleting = false
    deleteId.value = null
  }
}

const handleSave = async (data: any) => {
  if (props.selfSaving) {
    modalOpen.value = false
    await props.store.fetchItems(props.store.pagination?.current_page ?? 1)
    toastStore.success('✅ Record saved successfully!')
    emit('saved')
    return
  }

  try {
    if (editingItem.value?.id) {
      await props.store.update(editingItem.value.id, data)
      toastStore.success('✅ Record updated successfully!')
    } else {
      let hasData = false

      if (data instanceof FormData) {
        let hasEntries = false
        for (const _entry of data.entries()) {
          hasEntries = true
          break
        }
        hasData = hasEntries
      } else if (data && typeof data === 'object') {
        hasData = Object.keys(data).length > 0
      }

      if (hasData) {
        await props.store.create(data)
        toastStore.success('✅ Record created successfully!')
      } else {
        console.warn('⚠️ No data to create')
        return
      }
    }
    modalOpen.value = false
    await props.store.fetchItems(props.store.pagination?.current_page ?? 1)
    emit('saved')
  } catch (err: any) {
    const msg = err?.response?.data?.message || err?.message || 'Save failed'
    toastStore.error('❌ ' + (msg || 'Save failed'))
  }
}

onUnmounted(() => {
  if (searchTimer) clearTimeout(searchTimer)
})
</script>
