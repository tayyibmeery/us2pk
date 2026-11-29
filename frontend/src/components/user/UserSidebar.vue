<template>
  <aside :class="[
    'fixed top-0 left-0 z-99999 mt-16 flex h-screen flex-col overflow-hidden lg:mt-0',
    'border-r border-[#E7E3D6] bg-white text-slate-600',
    'dark:border-white/5 dark:bg-[#0A1330] dark:text-slate-300',
    'transition-all duration-300 ease-in-out',
    {
      'lg:w-[290px]': isExpanded || isMobileOpen || isHovered,
      'lg:w-[90px]': !isExpanded && !isHovered,
      'translate-x-0 w-[290px]': isMobileOpen,
      '-translate-x-full': !isMobileOpen,
      'lg:translate-x-0': true,
    },
  ]" @mouseenter="!isExpanded && (isHovered = true)" @mouseleave="isHovered = false">
    <!-- Logo -->
    <div :class="[
      'flex h-[84px] flex-shrink-0 items-center border-b border-[#E7E3D6] px-6 dark:border-white/5',
      showLabels ? 'justify-start' : 'lg:justify-center',
    ]">
      <router-link to="/user/dashboard"
        class="rounded-md outline-none focus-visible:ring-2 focus-visible:ring-amber-500/70">
        <template v-if="showLabels">
          <img class="dark:hidden" src="/images/logo/logo.png" alt="Logo" width="150" height="40" />
          <img class="hidden dark:block" src="/images/logo/logo-dark.svg" alt="Logo" width="150" height="40" />
        </template>
        <img v-else src="/images/logo/logo-icon.png" alt="Logo" width="32" height="32" />
      </router-link>
    </div>

    <!-- User card -->
    <div class="px-4 pt-4 pb-2">
      <div :class="[
        'flex items-center gap-3 rounded-xl border border-[#E7E3D6] bg-[#FBFAF6] transition-all dark:border-white/5 dark:bg-white/[0.03]',
        showLabels ? 'p-3' : 'lg:justify-center lg:p-2',
      ]">
        <div class="relative shrink-0">
          <div class="h-9 w-9 overflow-hidden rounded-full ring-2 ring-white dark:ring-[#0A1330]">
            <img :src="userAvatar" alt="User" class="h-full w-full object-cover" @error="handleImageError" />
          </div>
          <span
            class="absolute -bottom-0.5 -right-0.5 h-2.5 w-2.5 rounded-full bg-emerald-500 ring-2 ring-white dark:ring-[#0A1330]" />
        </div>
        <div v-if="showLabels" class="min-w-0 flex-1">
          <p class="truncate text-sm font-semibold text-[#0F1B3D] dark:text-white">{{ user?.name || 'User' }}</p>
          <p class="truncate text-xs text-slate-500 dark:text-slate-400">{{ user?.email || '' }}</p>
        </div>
      </div>
    </div>

    <!-- Navigation -->
    <div class="sidebar-scroll flex flex-1 flex-col overflow-y-auto px-4 pt-4 pb-8">
      <nav aria-label="User navigation">
        <div class="flex flex-col gap-7">
          <section v-for="(group, gi) in menuGroups" :key="gi">
            <h2 :class="[
              'mb-2.5 flex items-center px-3 text-xs font-medium tracking-wide text-slate-400 dark:text-slate-500',
              showLabels ? 'justify-start' : 'lg:justify-center',
            ]">
              <template v-if="showLabels">{{ group.title }}</template>
              <span v-else class="hidden h-px w-6 bg-slate-200 dark:bg-white/15 lg:block" />
            </h2>

            <ul class="flex flex-col gap-1">
              <li v-for="item in group.items" :key="item.name">
                <router-link :to="item.path" :title="!showLabels ? item.name : null"
                  :aria-current="isActive(item.path) ? 'page' : null" :class="[
                    'group relative flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition-colors',
                    'outline-none focus-visible:ring-2 focus-visible:ring-amber-500/70 dark:focus-visible:ring-amber-400/70',
                    isActive(item.path)
                      ? 'bg-[#F1EEE4] text-[#0F1B3D] dark:bg-white/[0.08] dark:text-white'
                      : 'text-slate-600 hover:bg-[#F6F4EE] hover:text-[#0F1B3D] dark:text-slate-300 dark:hover:bg-white/[0.05] dark:hover:text-white',
                    showLabels ? 'lg:justify-start' : 'lg:justify-center',
                  ]">
                  <span v-if="isActive(item.path)"
                    class="absolute left-0 top-2 bottom-2 w-[3px] rounded-r-full bg-amber-500 dark:bg-amber-400"
                    aria-hidden="true" />
                  <component :is="item.icon" :class="[
                    'h-5 w-5 flex-shrink-0 transition-colors',
                    isActive(item.path)
                      ? 'text-amber-600 dark:text-amber-400'
                      : 'text-slate-400 group-hover:text-[#0F1B3D] dark:text-slate-400 dark:group-hover:text-white',
                  ]" />
                  <span v-if="showLabels" class="truncate">{{ item.name }}</span>
                  <span v-if="item.badge && showLabels"
                    class="ml-auto inline-flex min-w-[20px] items-center justify-center rounded-full bg-amber-400 px-1.5 py-0.5 text-[10px] font-bold text-[#0F1B3D]">
                    {{ item.badge }}
                  </span>
                </router-link>
              </li>
            </ul>
          </section>
        </div>
      </nav>
    </div>

    <!-- Sign out -->
    <div class="flex-shrink-0 border-t border-[#E7E3D6] px-4 py-4 dark:border-white/5">
      <button type="button" :title="!showLabels ? 'Sign out' : null" :class="[
        'group flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition-colors',
        'text-slate-500 hover:bg-[#C24A3E]/10 hover:text-[#C24A3E] dark:text-slate-400 dark:hover:bg-red-400/10 dark:hover:text-red-400',
        'outline-none focus-visible:ring-2 focus-visible:ring-red-500/70',
        showLabels ? 'justify-start' : 'lg:justify-center',
      ]" @click="confirmLogout">
        <svg class="h-5 w-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
            d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
        </svg>
        <span v-if="showLabels">Sign out</span>
      </button>
    </div>
  </aside>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/authStore'
import { useUserShipmentStore } from '@/stores/userShipmentStore'
import { useSidebar } from '@/composables/useSidebar'
import { useToast } from '@/composables/useToast'
import { GridIcon, BoxCubeIcon, UserCircleIcon, SettingsIcon } from '@/icons'

const route = useRoute()
const router = useRouter()
const authStore = useAuthStore()
const shipmentStore = useUserShipmentStore()
const toast = useToast()
const { isExpanded, isMobileOpen, isHovered } = useSidebar()

const user = computed(() => authStore.user)
const showLabels = computed(() => isExpanded.value || isHovered.value || isMobileOpen.value)
const inTransitCount = computed(() => shipmentStore.stats.inTransit || 0)

const menuGroups = computed(() => [
  {
    title: 'Main',
    items: [
      { icon: GridIcon, name: 'Dashboard', path: '/user/dashboard' },
      {
        icon: BoxCubeIcon,
        name: 'My Shipments',
        path: '/user/my-shipments',
        badge: inTransitCount.value > 0 ? inTransitCount.value : null,
      },
    ],
  },
  {
    title: 'Account',
    items: [
      { icon: UserCircleIcon, name: 'Profile', path: '/user/profile' },
      { icon: SettingsIcon, name: 'Security', path: '/user/settings' },
    ],
  },
])

const isActive = (path: string) => route.path === path || route.path.startsWith(path + '/')

const userAvatar = computed(() => {
  if (!user.value?.avatar) return '/images/user/owner.jpg'
  if (user.value.avatar.startsWith('avatars/')) {
    return `${import.meta.env.VITE_BASE_URL || ''}/storage/${user.value.avatar}`
  }
  return user.value.avatar
})

const handleImageError = (e: Event) => {
  const img = e.target as HTMLImageElement
  if (img.src.includes('owner.jpg')) return
  img.src = '/images/user/owner.jpg'
}

const confirmLogout = async () => {
  try {
    await authStore.logout()
    router.push('/signin')
  } catch {
    toast.error('Failed to sign out, please try again')
  }
}
</script>

<style scoped>
.sidebar-scroll::-webkit-scrollbar {
  width: 5px;
}

.sidebar-scroll::-webkit-scrollbar-track {
  background: transparent;
}

.sidebar-scroll::-webkit-scrollbar-thumb {
  background-color: #e7e3d6;
  border-radius: 10px;
}

.sidebar-scroll::-webkit-scrollbar-thumb:hover {
  background-color: #d4cfbd;
}

.sidebar-scroll {
  scrollbar-width: thin;
  scrollbar-color: #e7e3d6 transparent;
}

:global(.dark) .sidebar-scroll::-webkit-scrollbar-thumb {
  background-color: rgba(255, 255, 255, 0.1);
}

:global(.dark) .sidebar-scroll::-webkit-scrollbar-thumb:hover {
  background-color: rgba(255, 255, 255, 0.2);
}

:global(.dark) .sidebar-scroll {
  scrollbar-color: rgba(255, 255, 255, 0.1) transparent;
}
</style>
