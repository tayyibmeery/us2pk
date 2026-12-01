<!-- frontend/src/views/admin/profile/AdminProfileSettings.vue -->
<template>
  <div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-wrap items-end justify-between gap-4">
      <div>
        <p class="text-xs font-medium tracking-wide text-amber-600 dark:text-amber-400">Account</p>
        <h1 class="mt-1 text-2xl font-semibold tracking-tight text-[#0F1B3D] dark:text-white">Security</h1>
        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Manage your administrator account password.</p>
      </div>
      <router-link to="/admin/profile"
        class="inline-flex items-center gap-2 rounded-lg border border-[#DEDACB] bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition-colors hover:bg-[#F6F4EE] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500/70 dark:border-white/10 dark:bg-transparent dark:text-slate-300 dark:hover:bg-white/[0.06]">
        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
        </svg>
        Back to profile
      </router-link>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
      <!-- Form -->
      <section
        class="rounded-2xl border border-[#E7E3D6] bg-white p-6 shadow-sm dark:border-white/10 dark:bg-[#0F1B3D] lg:col-span-2">
        <div class="flex items-center gap-3">
          <span
            class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#F1EEE4] text-[#0F1B3D] dark:bg-white/[0.08] dark:text-amber-300">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
            </svg>
          </span>
          <div>
            <h2 class="text-base font-semibold text-[#0F1B3D] dark:text-white">Change password</h2>
            <p class="text-sm text-slate-500 dark:text-slate-400">Use a strong password you don't reuse on other sites.
            </p>
          </div>
        </div>

        <form class="mt-6 space-y-5" @submit.prevent="updatePassword">
          <div v-for="field in fields" :key="field.key">
            <label :for="field.key"
              class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-300">{{ field.label }}</label>
            <div class="relative">
              <input :id="field.key" v-model="passwordForm[field.key]" :type="show[field.key] ? 'text' : 'password'"
                :placeholder="field.placeholder" :autocomplete="field.autocomplete" required
                :class="[inputClass, 'pr-11']" />
              <button type="button" @click="show[field.key] = !show[field.key]"
                :aria-label="show[field.key] ? 'Hide password' : 'Show password'"
                class="absolute right-2 top-1/2 flex h-8 w-8 -translate-y-1/2 items-center justify-center rounded-md text-slate-400 transition-colors hover:text-[#0F1B3D] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500/70 dark:hover:text-white">
                <svg v-if="!show[field.key]" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                </svg>
                <svg v-else class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                </svg>
              </button>
            </div>

            <!-- Strength meter under "new password" -->
            <div v-if="field.key === 'new_password' && passwordForm.new_password" class="mt-3">
              <div class="flex gap-1.5" aria-hidden="true">
                <span v-for="i in 4" :key="i"
                  :class="['h-1.5 flex-1 rounded-full transition-colors', i <= passedCount ? strength.bar : 'bg-[#EDEAE0] dark:bg-white/10']"></span>
              </div>
              <p class="mt-1.5 text-xs text-slate-500 dark:text-slate-400">
                Strength: <span :class="['font-semibold', strength.text]">{{ strength.label }}</span>
              </p>
            </div>

            <!-- Match indicator under "confirm" -->
            <p v-if="field.key === 'new_password_confirmation' && passwordForm.new_password_confirmation"
              :class="['mt-1.5 text-xs font-medium', matches ? 'text-emerald-600 dark:text-emerald-400' : 'text-[#C24A3E] dark:text-red-400']">
              {{ matches ? 'Passwords match' : 'Passwords do not match yet' }}
            </p>
          </div>

          <div v-if="passwordError" role="alert"
            class="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-600 dark:bg-red-400/10 dark:text-red-300">
            {{ passwordError }}
          </div>
          <div v-if="passwordSuccess" role="status"
            class="rounded-lg bg-emerald-50 px-3 py-2 text-sm text-emerald-700 dark:bg-emerald-400/10 dark:text-emerald-300">
            {{ passwordSuccess }}
          </div>

          <button type="submit" :disabled="submitting"
            class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-[#0F1B3D] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#16265A] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500/70 disabled:cursor-not-allowed disabled:opacity-60 dark:bg-amber-400 dark:text-[#0A1330] dark:hover:bg-amber-300 sm:w-auto sm:min-w-[180px]">
            {{ submitting ? 'Updating…' : 'Update password' }}
          </button>
        </form>
      </section>

      <!-- Requirements -->
      <aside
        class="h-fit rounded-2xl border border-[#E7E3D6] bg-[#FBFAF6] p-6 shadow-sm dark:border-white/10 dark:bg-white/[0.03]">
        <h3 class="text-base font-semibold text-[#0F1B3D] dark:text-white">Password checklist</h3>
        <ul class="mt-4 space-y-3">
          <li v-for="rule in rules" :key="rule.label" class="flex items-center gap-3 text-sm">
            <span :class="[
              'flex h-5 w-5 flex-shrink-0 items-center justify-center rounded-full transition-colors',
              rule.ok ? 'bg-emerald-500 text-white' : 'bg-[#EDEAE0] text-transparent dark:bg-white/10',
            ]">
              <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7" />
              </svg>
            </span>
            <span
              :class="rule.ok ? 'text-slate-700 dark:text-slate-200' : 'text-slate-500 dark:text-slate-400'">{{ rule.label }}</span>
          </li>
        </ul>
        <p
          class="mt-5 border-t border-[#E7E3D6] pt-4 text-xs leading-relaxed text-slate-500 dark:border-white/10 dark:text-slate-400">
          Never share your password with anyone, including US2PK staff.
        </p>
      </aside>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive, computed } from 'vue'
import { useAuthStore } from '@/stores/authStore'
import { useToast } from '@/composables/useToast'

const authStore = useAuthStore()
const toast = useToast()

const inputClass =
  'w-full rounded-lg border border-[#DEDACB] bg-white px-3.5 py-2.5 text-sm text-[#12141C] placeholder:text-slate-400 outline-none transition focus:border-[#0F1B3D] focus:ring-4 focus:ring-[#0F1B3D]/10 dark:border-white/10 dark:bg-white/[0.04] dark:text-white dark:focus:border-amber-400 dark:focus:ring-amber-400/15'

type FieldKey = 'current_password' | 'new_password' | 'new_password_confirmation'

const fields: { key: FieldKey; label: string; placeholder: string; autocomplete: string }[] = [
  { key: 'current_password', label: 'Current password', placeholder: 'Enter current password', autocomplete: 'current-password' },
  { key: 'new_password', label: 'New password', placeholder: 'At least 8 characters', autocomplete: 'new-password' },
  { key: 'new_password_confirmation', label: 'Confirm new password', placeholder: 'Confirm new password', autocomplete: 'new-password' },
]

const passwordForm = reactive<Record<FieldKey, string>>({
  current_password: '',
  new_password: '',
  new_password_confirmation: '',
})
const show = reactive<Record<FieldKey, boolean>>({
  current_password: false,
  new_password: false,
  new_password_confirmation: false,
})

const submitting = ref(false)
const passwordError = ref('')
const passwordSuccess = ref('')

// ---- Strength + checklist
const rules = computed(() => {
  const p = passwordForm.new_password
  return [
    { label: 'At least 8 characters', ok: p.length >= 8 },
    { label: 'Upper and lower case letters', ok: /[a-z]/.test(p) && /[A-Z]/.test(p) },
    { label: 'At least one number', ok: /\d/.test(p) },
    { label: 'At least one symbol', ok: /[^A-Za-z0-9]/.test(p) },
  ]
})
const passedCount = computed(() => rules.value.filter((r) => r.ok).length)

const strength = computed(() => {
  const n = passedCount.value
  if (n <= 1) return { label: 'Weak', bar: 'bg-red-500', text: 'text-red-600 dark:text-red-400' }
  if (n === 2) return { label: 'Fair', bar: 'bg-amber-500', text: 'text-amber-600 dark:text-amber-400' }
  if (n === 3) return { label: 'Good', bar: 'bg-sky-500', text: 'text-sky-600 dark:text-sky-400' }
  return { label: 'Strong', bar: 'bg-emerald-500', text: 'text-emerald-600 dark:text-emerald-400' }
})

const matches = computed(() => passwordForm.new_password === passwordForm.new_password_confirmation)

// ---- Submit
const updatePassword = async () => {
  passwordError.value = ''
  passwordSuccess.value = ''

  if (!matches.value) {
    passwordError.value = 'New passwords do not match'
    toast.warning(passwordError.value)
    return
  }
  if (passwordForm.new_password.length < 8) {
    passwordError.value = 'New password must be at least 8 characters'
    toast.warning(passwordError.value)
    return
  }

  submitting.value = true
  try {
    await authStore.changePassword(
      passwordForm.current_password,
      passwordForm.new_password,
      passwordForm.new_password_confirmation
    )
    passwordSuccess.value = 'Password updated successfully!'
    toast.success(passwordSuccess.value)
    passwordForm.current_password = ''
    passwordForm.new_password = ''
    passwordForm.new_password_confirmation = ''
  } catch (error: any) {
    passwordError.value = error.response?.data?.message || 'Failed to update password'
    toast.error(passwordError.value)
  } finally {
    submitting.value = false
  }
}
</script>
