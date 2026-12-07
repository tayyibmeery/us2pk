<!-- src/components/common/FormModal.vue -->
<template>
  <Modal :isOpen="isOpen" :size="size" @close="close">
    <template #body>
      <div class="relative flex w-full flex-col rounded-2xl bg-white dark:bg-[#0F1B3D]"
        style="max-height: calc(100vh - 2rem)">

        <!-- Header -->
        <header class="flex flex-shrink-0 items-start justify-between gap-4 border-b border-[#EFEBDF] px-5 py-3.5 dark:border-white/10 lg:px-6">
          <div class="min-w-0">
            <h4 class="truncate text-base font-semibold tracking-tight text-[#0F1B3D] dark:text-white">{{ title }}</h4>
            <p v-if="subtitle" class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">{{ subtitle }}</p>
          </div>
          <button type="button" @click="close" aria-label="Close"
            class="flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-full bg-[#F6F4EE] text-slate-500 transition hover:bg-[#EDEAE0] hover:text-[#0F1B3D] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500/70 dark:bg-white/[0.06] dark:text-slate-400 dark:hover:bg-white/[0.1] dark:hover:text-white">
            <svg class="fill-current" width="16" height="16" viewBox="0 0 24 24" fill="none">
              <path fill-rule="evenodd" clip-rule="evenodd"
                d="M6.04289 16.5418C5.65237 16.9323 5.65237 17.5655 6.04289 17.956C6.43342 18.3465 7.06658 18.3465 7.45711 17.956L11.9987 13.4144L16.5408 17.9565C16.9313 18.347 17.5645 18.347 17.955 17.9565C18.3455 17.566 18.3455 16.9328 17.955 16.5423L13.4129 12.0002L17.955 7.45808C18.3455 7.06756 18.3455 6.43439 17.955 6.04387C17.5645 5.65335 16.9313 5.65335 16.5408 6.04387L11.9987 10.586L7.45711 6.04439C7.06658 5.65386 6.43342 5.65386 6.04289 6.04439C5.65237 6.43491 5.65237 7.06808 6.04289 7.4586L10.5845 12.0002L6.04289 16.5418Z"
                fill="currentColor" />
            </svg>
          </button>
        </header>

        <!-- Scrollable body: the "top" slot lives OUTSIDE the form (e.g. payments) -->
        <div class="custom-scrollbar min-h-0 flex-1 overflow-y-auto px-5 py-4 lg:px-6">
          <div v-if="$slots.top">
            <slot name="top" />
          </div>

          <form :id="formId" @submit.prevent="handleSave" class="flex flex-col">
            <slot name="fields" />
          </form>
        </div>

        <!-- Footer -->
        <footer class="flex-shrink-0 border-t border-[#EFEBDF] px-5 py-3 dark:border-white/10 lg:px-6">
          <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0 text-sm text-slate-500 dark:text-slate-400">
              <slot name="footer-start" />
            </div>
            <div class="flex flex-col gap-2.5 sm:flex-row">
              <button type="button" @click="close"
                class="flex w-full justify-center rounded-lg border border-[#DEDACB] bg-white px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-[#F6F4EE] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500/70 dark:border-white/10 dark:bg-transparent dark:text-slate-300 dark:hover:bg-white/[0.06] sm:w-auto">
                {{ cancelLabel }}
              </button>
              <button type="submit" :form="formId" :disabled="loading"
                class="flex w-full items-center justify-center gap-2 rounded-lg bg-[#0F1B3D] px-6 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-[#16265A] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500/70 disabled:cursor-not-allowed disabled:opacity-60 dark:bg-amber-400 dark:text-[#0A1330] dark:hover:bg-amber-300 sm:w-auto">
                <svg v-if="loading" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                  <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z" />
                </svg>
                {{ loading ? 'Saving…' : saveLabel }}
              </button>
            </div>
          </div>
        </footer>
      </div>
    </template>
  </Modal>
</template>

<script setup lang="ts">
import Modal from '@/components/Modal.vue'

const props = withDefaults(
  defineProps<{
    isOpen: boolean
    title: string
    subtitle?: string
    saveLabel?: string
    cancelLabel?: string
    loading?: boolean
    /** Passed to <Modal> (default keeps the previous width) */
    size?: 'sm' | 'md' | 'lg' | 'xl' | '2xl' | 'full'
  }>(),
  {
    saveLabel: 'Save',
    cancelLabel: 'Cancel',
    loading: false,
    size: 'full',
  }
)

const emit = defineEmits<{
  (e: 'close'): void
  (e: 'save'): void
}>()

// Unique per instance, so the footer button always submits ITS form
const formId = `form-modal-${Math.random().toString(36).slice(2, 9)}`

const close = () => emit('close')
const handleSave = () => emit('save')
</script>

<style scoped>
.custom-scrollbar::-webkit-scrollbar {
  width: 6px;
}

.custom-scrollbar::-webkit-scrollbar-track {
  background: transparent;
}

.custom-scrollbar::-webkit-scrollbar-thumb {
  background-color: #dedacb;
  border-radius: 3px;
}

.custom-scrollbar::-webkit-scrollbar-thumb:hover {
  background-color: #cfc9b4;
}

:global(.dark) .custom-scrollbar::-webkit-scrollbar-thumb {
  background-color: rgba(255, 255, 255, 0.12);
}
</style>
