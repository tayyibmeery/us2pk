<template>
  <div class="relative" ref="dropdownRef" @keydown.esc="closeDropdown">
    <!-- Toggle Button -->
    <button type="button"
      :class="['flex items-center gap-3 rounded-xl py-1 pl-1 pr-2.5 transition-colors', 'text-slate-700 hover:bg-[#F6F4EE] dark:text-slate-300 dark:hover:bg-white/[0.06]', focusRing]"
      aria-haspopup="menu" :aria-expanded="dropdownOpen ? 'true' : 'false'" @click.prevent="toggleDropdown">
      <span class="h-10 w-10 flex-shrink-0 overflow-hidden rounded-full ring-2 ring-[#E7E3D6] dark:ring-white/10">
        <img :src="avatarUrl" alt="User avatar" class="h-full w-full object-cover" @error="handleImageError" />
      </span>
      <span class="block max-w-[140px] truncate text-sm font-medium text-[#0F1B3D] dark:text-white">
        {{ user?.name || 'User' }}
      </span>
      <ChevronDownIcon :class="['transition-transform duration-200', { 'rotate-180': dropdownOpen }]" />
    </button>

    <!-- Dropdown -->
    <transition name="menu-pop">
      <div v-if="dropdownOpen" role="menu"
        class="absolute right-0 z-50 mt-3 flex w-[290px] origin-top-right flex-col rounded-2xl border border-[#E7E3D6] bg-white p-2 shadow-theme-lg dark:border-white/10 dark:bg-[#0F1B3D]">

        <!-- Profile summary -->
        <div class="flex items-center gap-3 rounded-xl bg-[#F6F4EE] p-3 dark:bg-white/[0.04]">
          <div class="group relative h-14 w-14 flex-shrink-0">
            <div class="h-full w-full overflow-hidden rounded-full ring-2 ring-white dark:ring-white/10">
              <img :src="avatarUrl" alt="User avatar" class="h-full w-full object-cover" @error="handleImageError" />
            </div>
            <!-- Upload overlay -->
            <label for="avatar-upload-dropdown" title="Change photo"
              class="absolute inset-0 flex cursor-pointer items-center justify-center rounded-full bg-[#0A1330]/60 opacity-0 transition-opacity focus-within:opacity-100 group-hover:opacity-100">
              <svg class="h-4 w-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
              </svg>
            </label>
            <input id="avatar-upload-dropdown" type="file" accept="image/*" class="sr-only"
              @change="uploadAvatar($event)" />
          </div>

          <div class="min-w-0">
            <p class="truncate text-sm font-semibold text-[#0F1B3D] dark:text-white">{{ user?.name || 'User' }}</p>
            <p class="truncate text-xs text-slate-500 dark:text-slate-400">{{ user?.email || 'no-email@example.com' }}
            </p>
            <p v-if="user?.city?.city_name" class="mt-0.5 truncate text-xs text-slate-400 dark:text-slate-500">
              {{ user.city.city_name }}
            </p>
          </div>
        </div>

        <!-- Menu items -->
        <ul class="flex flex-col gap-0.5 pt-2">
          <li>
            <router-link :to="profileRoute" role="menuitem" :class="[itemClass, focusRing]" @click="closeDropdown">
              <UserCircleIcon :class="iconClass" />
              Edit profile
            </router-link>
          </li>
          <li>
            <router-link :to="settingsRoute" role="menuitem" :class="[itemClass, focusRing]" @click="closeDropdown">
              <SettingsIcon :class="iconClass" />
              Account settings
            </router-link>
          </li>
          <li v-if="!isAdmin">
            <router-link to="/user/my-shipments" role="menuitem" :class="[itemClass, focusRing]" @click="closeDropdown">
              <svg :class="['h-5 w-5', iconClass]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
              </svg>
              My Shipments
            </router-link>
          </li>
        </ul>

        <!-- Sign out -->
        <div class="mt-2 border-t border-[#E7E3D6] pt-2 dark:border-white/10">
          <button type="button" role="menuitem" @click="signOut"
            :class="['group flex w-full items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition-colors text-[#C24A3E] hover:bg-[#C24A3E]/10 dark:text-red-400 dark:hover:bg-red-400/10', focusRing]">
            <LogoutIcon />
            Sign out
          </button>
        </div>
      </div>
    </transition>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { RouterLink } from 'vue-router'
import { UserCircleIcon, ChevronDownIcon, LogoutIcon, SettingsIcon } from '@/icons'
import { useAuthStore } from '@/stores/authStore'

const authStore = useAuthStore()

const dropdownOpen = ref(false)
const dropdownRef = ref(null)

const user = computed(() => authStore.user)
const isAdmin = computed(() => authStore.isAdmin)

// Style tokens (light + dark)
const focusRing =
  'outline-none focus-visible:ring-2 focus-visible:ring-amber-500/70 dark:focus-visible:ring-amber-400/70'
const itemClass =
  'group flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium text-slate-700 transition-colors hover:bg-[#F6F4EE] hover:text-[#0F1B3D] dark:text-slate-300 dark:hover:bg-white/[0.06] dark:hover:text-white'
const iconClass = 'text-slate-400 transition-colors group-hover:text-amber-600 dark:group-hover:text-amber-400'

// Dynamic routes based on user role
const profileRoute = computed(() => (isAdmin.value ? '/admin/profile' : '/user/profile'))
const settingsRoute = computed(() => (isAdmin.value ? '/admin/settings' : '/user/settings'))

const avatarUrl = computed(() => {
  if (user.value?.avatar) {
    if (user.value.avatar.startsWith('avatars/')) {
      return `${import.meta.env.VITE_BASE_URL || ''}/storage/${user.value.avatar}`
    }
    return user.value.avatar
  }
  return '/images/user/owner.jpg'
})

const handleImageError = (e) => {
  if (e.target.src.includes('owner.jpg')) {
    e.target.onerror = null
    return
  }
  e.target.src = '/images/user/owner.jpg'
}

const toggleDropdown = () => {
  dropdownOpen.value = !dropdownOpen.value
}

const closeDropdown = () => {
  dropdownOpen.value = false
}

const signOut = async () => {
  await authStore.logout()
  closeDropdown()
}

const uploadAvatar = async (event) => {
  const input = event.target
  if (!input.files?.length) return

  const file = input.files[0]
  try {
    await authStore.updateAvatar(file)
    alert('Avatar updated successfully!')
    closeDropdown()
  } catch (err) {
    alert(err.response?.data?.message || 'Avatar upload failed')
  } finally {
    input.value = ''
  }
}

const handleClickOutside = (event) => {
  if (dropdownRef.value && !dropdownRef.value.contains(event.target)) {
    closeDropdown()
  }
}

onMounted(() => {
  document.addEventListener('click', handleClickOutside)
})

onUnmounted(() => {
  document.removeEventListener('click', handleClickOutside)
})
</script>

<style scoped>
.menu-pop-enter-active,
.menu-pop-leave-active {
  transition: opacity 0.15s ease, transform 0.15s ease;
}

.menu-pop-enter-from,
.menu-pop-leave-to {
  opacity: 0;
  transform: translateY(-4px) scale(0.98);
}

@media (prefers-reduced-motion: reduce) {

  .menu-pop-enter-active,
  .menu-pop-leave-active {
    transition: none;
  }
}
</style>
