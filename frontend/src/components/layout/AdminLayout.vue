<template>
  <div class="min-h-screen bg-[#F6F4EE] dark:bg-[#070D21] xl:flex">
    <app-sidebar />
    <Backdrop />
    <div class="min-w-0 flex-1 transition-all duration-300 ease-in-out"
      :class="[isExpanded || isHovered ? 'lg:ml-[290px]' : 'lg:ml-[90px]']">
      <app-header />
      <main class="mx-auto max-w-(--breakpoint-2xl) p-4 md:p-6">
        <!-- Nested routes render here -->
        <router-view />
      </main>
    </div>
  </div>
</template>

<script setup>
import AppSidebar from './AppSidebar.vue'
import AppHeader from './AppHeader.vue'
import { useSidebar } from '@/composables/useSidebar'
import Backdrop from './Backdrop.vue'
const { isExpanded, isHovered } = useSidebar()
</script>
