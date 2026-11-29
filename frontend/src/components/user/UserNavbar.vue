<template>
  <header
    class="sticky top-0 z-99999 flex w-full border-[#E7E3D6] bg-white/85 backdrop-blur-md dark:border-white/5 dark:bg-[#0A1330]/85 lg:border-b">
    <!-- Single Row Container -->
    <div class="flex w-full items-center justify-between px-4 py-3 lg:px-6 lg:py-4">

      <!-- LEFT: Sidebar Toggle + Logo -->
      <div class="flex items-center gap-3">
        <button type="button" :aria-label="isMobileOpen ? 'Close sidebar' : 'Open sidebar'"
          class="z-99999 flex h-10 w-10 items-center justify-center rounded-lg text-slate-600 transition-colors hover:bg-[#F6F4EE] hover:text-[#0F1B3D] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500/70 dark:text-slate-300 dark:hover:bg-white/[0.06] dark:hover:text-white dark:focus-visible:ring-amber-400/70 lg:h-11 lg:w-11 lg:border lg:border-[#E7E3D6] dark:lg:border-white/10"
          :class="[isMobileOpen ? 'bg-[#F1EEE4] dark:bg-white/[0.08] lg:bg-transparent dark:lg:bg-transparent' : '']"
          @click="handleToggle">
          <svg v-if="isMobileOpen" class="fill-current" width="24" height="24" viewBox="0 0 24 24">
            <path fill-rule="evenodd" clip-rule="evenodd"
              d="M6.21967 7.28131C5.92678 6.98841 5.92678 6.51354 6.21967 6.22065C6.51256 5.92775 6.98744 5.92775 7.28033 6.22065L11.999 10.9393L16.7176 6.22078C17.0105 5.92789 17.4854 5.92788 17.7782 6.22078C18.0711 6.51367 18.0711 6.98855 17.7782 7.28144L13.0597 12L17.7782 16.7186C18.0711 17.0115 18.0711 17.4863 17.7782 17.7792C17.4854 18.0721 17.0105 18.0721 16.7176 17.7792L11.999 13.0607L7.28033 17.7794C6.98744 18.0722 6.51256 18.0722 6.21967 17.7794C5.92678 17.4865 5.92678 17.0116 6.21967 16.7187L10.9384 12L6.21967 7.28131Z"
              fill="currentColor" />
          </svg>
          <svg v-else width="16" height="12" viewBox="0 0 16 12" fill="none">
            <path fill-rule="evenodd" clip-rule="evenodd"
              d="M0.583252 1C0.583252 0.585788 0.919038 0.25 1.33325 0.25H14.6666C15.0808 0.25 15.4166 0.585786 15.4166 1C15.4166 1.41421 15.0808 1.75 14.6666 1.75L1.33325 1.75C0.919038 1.75 0.583252 1.41422 0.583252 1ZM0.583252 11C0.583252 10.5858 0.919038 10.25 1.33325 10.25L14.6666 10.25C15.0808 10.25 15.4166 10.5858 15.4166 11C15.4166 11.4142 15.0808 11.75 14.6666 11.75L1.33325 11.75C0.919038 11.75 0.583252 11.4142 0.583252 11ZM1.33325 5.25C0.919038 5.25 0.583252 5.58579 0.583252 6C0.583252 6.41421 0.919038 6.75 1.33325 6.75L7.99992 6.75C8.41413 6.75 8.74992 6.41421 8.74992 6C8.74992 5.58579 8.41413 5.25 7.99992 5.25L1.33325 5.25Z"
              fill="currentColor" />
          </svg>
        </button>

        <HeaderLogo />
      </div>

      <!-- RIGHT: Actions + User Menu -->
      <div class="flex items-center gap-2 lg:gap-4">
        <!-- Support Button (Hidden on tiny mobile) -->
        <a href="https://wa.me/923015579810" target="_blank" rel="noopener"
          class="hidden items-center gap-2 rounded-lg border border-[#E7E3D6] px-3 py-2 text-sm font-medium text-[#0F1B3D] transition-colors hover:bg-[#F6F4EE] dark:border-white/10 dark:text-white dark:hover:bg-white/[0.06] sm:inline-flex">
          <svg class="h-4 w-4 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor"
            viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
              d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
          </svg>
          Support
        </a>

        <!-- Theme Toggle -->
        <ThemeToggler />

        <!-- Desktop User Menu -->
        <div class="hidden lg:block">
          <UserMenu />
        </div>

        <!-- Mobile Menu Toggle (Dots) -->
        <button type="button" :aria-expanded="isAppMenuOpen ? 'true' : 'false'" aria-label="Toggle account menu"
          class="z-99999 flex h-10 w-10 items-center justify-center rounded-lg text-slate-600 transition-colors hover:bg-[#F6F4EE] hover:text-[#0F1B3D] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500/70 dark:text-slate-300 dark:hover:bg-white/[0.06] dark:hover:text-white dark:focus-visible:ring-amber-400/70 lg:hidden"
          :class="[isAppMenuOpen ? 'bg-[#F1EEE4] dark:bg-white/[0.08]' : '']" @click="isAppMenuOpen = !isAppMenuOpen">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none">
            <path fill-rule="evenodd" clip-rule="evenodd"
              d="M5.99902 10.4951C6.82745 10.4951 7.49902 11.1667 7.49902 11.9951V12.0051C7.49902 12.8335 6.82745 13.5051 5.99902 13.5051C5.1706 13.5051 4.49902 12.8335 4.49902 12.0051V11.9951C4.49902 11.1667 5.1706 10.4951 5.99902 10.4951ZM17.999 10.4951C18.8275 10.4951 19.499 11.1667 19.499 11.9951V12.0051C19.499 12.8335 18.8275 13.5051 17.999 13.5051C17.1706 13.5051 16.499 12.8335 16.499 12.0051V11.9951C16.499 11.1667 17.1706 10.4951 17.999 10.4951ZM13.499 11.9951C13.499 11.1667 12.8275 10.4951 11.999 10.4951C11.1706 10.4951 10.499 11.1667 10.499 11.9951V12.0051C10.499 12.8335 11.1706 13.5051 11.999 13.5051C12.8275 13.5051 13.499 12.8335 13.499 12.0051V11.9951Z"
              fill="currentColor" />
          </svg>
        </button>
      </div>
    </div>

    <!-- Mobile Dropdown (User Menu) -->
    <div v-show="isAppMenuOpen"
      class="absolute left-0 top-full w-full border-b border-[#E7E3D6] bg-white px-5 py-4 shadow-lg dark:border-white/10 dark:bg-[#0A1330] lg:hidden">
      <UserMenu />
    </div>
  </header>
</template>

<script setup lang="ts">
import { ref } from 'vue'
import { useSidebar } from '@/composables/useSidebar'
import ThemeToggler from '../common/ThemeToggler.vue'
import HeaderLogo from '../layout/header/HeaderLogo.vue'
import UserMenu from '../layout/header/UserMenu.vue'

const { toggleSidebar, toggleMobileSidebar, isMobileOpen } = useSidebar()
const isAppMenuOpen = ref(false)

const handleToggle = () => {
  if (window.innerWidth >= 1024) toggleSidebar()
  else toggleMobileSidebar()
}
</script>
