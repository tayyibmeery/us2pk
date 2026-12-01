<template>
  <FormModal :isOpen="isOpen" :title="isEdit ? 'Edit Owner' : 'Add Owner'"
    :subtitle="isEdit ? 'Update the owner details below.' : 'Fill in the details to add a new owner.'"
    :saveLabel="isEdit ? 'Update' : 'Create'" :loading="saving" @close="close" @save="submit">
    <template #fields>
      <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <!-- Name -->
        <div class="sm:col-span-2">
          <label :class="labelClass">Name <span class="text-red-500">*</span></label>
          <input v-model="form.name" type="text" placeholder="e.g. Ahmed Khan" :class="inputClass" required />
        </div>

        <!-- Email -->
        <div>
          <label :class="labelClass">Email</label>
          <input v-model="form.email" type="email" placeholder="name@example.com" :class="inputClass" />
        </div>

        <!-- Phone -->
        <div>
          <label :class="labelClass">Phone</label>
          <input v-model="form.phone" type="text" placeholder="e.g. 0301 2345678" :class="inputClass" />
        </div>

        <!-- Share percentage -->
        <div class="sm:col-span-2">
          <label :class="labelClass">Share Percentage (%) <span class="text-red-500">*</span></label>
          <input v-model.number="form.share_percentage" type="number" step="0.01" min="0" max="100" placeholder="0.00"
            :class="inputClass" required />
          <p class="mt-1 text-xs text-gray-400">This owner's share of the business, between 0 and 100.</p>
        </div>
      </div>
    </template>
  </FormModal>
</template>

<script setup lang="ts">
import { ref, computed, watch } from 'vue'
import FormModal from '@/components/common/FormModal.vue'
import { useOwnerStore, type Owner } from '@/stores/ownerStore'
import { useToast } from '@/composables/useToast'

const props = defineProps<{ isOpen: boolean; initialData: Owner | null }>()
const emit = defineEmits<{ (e: 'close'): void; (e: 'saved'): void }>()

const store = useOwnerStore()
const toast = useToast()
const saving = ref(false)

const isEdit = computed(() => !!props.initialData)

// Same field styling as ShipmentFormModal
const labelClass = 'mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400'
const inputClass =
  'dark:bg-dark-900 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30'

const emptyForm = () => ({ name: '', email: '', phone: '', share_percentage: 0 })
const form = ref(emptyForm())

watch(
  () => props.isOpen,
  (open) => {
    if (!open) return
    form.value = props.initialData
      ? {
        name: props.initialData.name ?? '',
        email: (props.initialData as any).email ?? '',
        phone: (props.initialData as any).phone ?? '',
        share_percentage: Number((props.initialData as any).share_percentage) || 0,
      }
      : emptyForm()
  }
)

const close = () => {
  if (saving.value) return
  emit('close')
}

const submit = async () => {
  if (saving.value) return

  if (!form.value.name.trim() || !form.value.share_percentage || form.value.share_percentage <= 0) {
    toast.error('Name and Share Percentage are required')
    return
  }
  if (form.value.share_percentage > 100) {
    toast.error('Share Percentage cannot be more than 100')
    return
  }

  saving.value = true
  try {
    if (props.initialData) {
      await store.update(props.initialData.id, form.value)
      toast.success('Owner updated')
    } else {
      await store.create(form.value)
      toast.success('Owner added')
    }
    emit('saved')
  } catch (e: any) {
    toast.error(e?.response?.data?.message || e?.message || 'Failed to save')
  } finally {
    saving.value = false
  }
}
</script>