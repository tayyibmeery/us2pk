<template>
  <div class="space-y-6">
    <!-- Hero -->
    <section
      class="relative overflow-hidden rounded-2xl bg-[#0F1B3D] p-6 text-white shadow-sm ring-1 ring-transparent dark:ring-white/10 md:p-8">
      <div class="pointer-events-none absolute -right-20 -top-24 h-64 w-64 rounded-full bg-amber-400/15 blur-3xl" />
      <div class="pointer-events-none absolute inset-0 opacity-[0.07]"
        style="background-image: radial-gradient(#fff 1px, transparent 1px); background-size: 22px 22px" />

      <div class="relative grid gap-6 lg:grid-cols-[1fr_auto] lg:items-end">
        <div>
          <p class="text-xs font-medium tracking-wide text-amber-300">{{ greeting }}</p>
          <h1 class="mt-1 text-2xl font-semibold tracking-tight md:text-3xl">Welcome back, {{ firstName }}</h1>
          <p class="mt-2 max-w-xl text-sm text-slate-300">
            Here's where your USA to Pakistan shipments stand today.
          </p>
        </div>

        <form class="flex w-full gap-2 lg:w-[400px]" @submit.prevent="trackNow">
          <label for="track-input" class="sr-only">Tracking number</label>
          <div class="relative flex-1">
            <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none"
              stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z" />
            </svg>
            <input id="track-input" v-model="trackingInput" type="text" placeholder="Track by shipment code"
              class="w-full rounded-lg border border-white/15 bg-white/10 py-2.5 pl-9 pr-3 text-sm text-white placeholder:text-slate-400 outline-none transition focus:border-amber-400 focus:ring-4 focus:ring-amber-400/15" />
          </div>
          <button type="submit" :disabled="tracking || !trackingInput.trim()"
            class="rounded-lg bg-amber-400 px-4 py-2.5 text-sm font-semibold text-[#0A1330] transition hover:bg-amber-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-300 disabled:cursor-not-allowed disabled:opacity-60">
            {{ tracking ? 'Searching…' : 'Track' }}
          </button>
        </form>
      </div>
    </section>

    <!-- US Address card (highest-value piece for a forwarder) -->
    <section v-if="user"
      class="overflow-hidden rounded-2xl border border-[#E7E3D6] bg-white dark:border-white/5 dark:bg-[#0A1330]">
      <div class="flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between md:p-6">
        <div class="flex items-start gap-4">
          <div
            class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-amber-400/15 text-[#0F1B3D] dark:text-amber-300">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M3 12l9-9 9 9M5 10v10a1 1 0 001 1h3m10-11v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
            </svg>
          </div>
          <div>
            <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">
              Your US Shipping Address
            </p>
            <p class="mt-1 text-sm font-medium text-[#0F1B3D] dark:text-white">
              Ship all your US purchases to the address below
            </p>
          </div>
        </div>
        <button type="button"
          class="inline-flex items-center justify-center gap-2 rounded-lg border border-[#E7E3D6] px-4 py-2.5 text-sm font-medium text-[#0F1B3D] transition-colors hover:bg-[#F6F4EE] dark:border-white/10 dark:text-white dark:hover:bg-white/[0.06]"
          @click="copyAddress">
          <svg v-if="!copied" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
              d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
          </svg>
          <svg v-else class="h-4 w-4 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7" />
          </svg>
          {{ copied ? 'Copied!' : 'Copy address' }}
        </button>
      </div>

      <div
        class="grid gap-4 border-t border-[#E7E3D6] bg-[#FBFAF6] p-5 dark:border-white/5 dark:bg-white/[0.02] sm:grid-cols-2 md:p-6">
        <div>
          <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
            Name
          </p>
          <p class="mt-1 font-mono text-sm text-[#0F1B3D] dark:text-white">{{ usAddress.name }}</p>
        </div>
        <div>
          <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
            Suite / ID
          </p>
          <p class="mt-1 font-mono text-sm font-semibold text-amber-600 dark:text-amber-400">
            {{ usAddress.suite }}
          </p>
        </div>
        <div class="sm:col-span-2">
          <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
            Street
          </p>
          <p class="mt-1 font-mono text-sm text-[#0F1B3D] dark:text-white">{{ usAddress.street }}</p>
        </div>
        <div>
          <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
            City / State
          </p>
          <p class="mt-1 font-mono text-sm text-[#0F1B3D] dark:text-white">
            {{ usAddress.city }}, {{ usAddress.state }}
          </p>
        </div>
        <div>
          <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
            ZIP / Country
          </p>
          <p class="mt-1 font-mono text-sm text-[#0F1B3D] dark:text-white">
            {{ usAddress.zip }} · USA
          </p>
        </div>
      </div>
    </section>

    <!-- Stats -->
    <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
      <article v-for="card in statCards" :key="card.label"
        class="flex items-center gap-4 rounded-2xl border border-[#E7E3D6] bg-white p-5 dark:border-white/5 dark:bg-[#0A1330]">
        <div :class="[
          'flex h-11 w-11 shrink-0 items-center justify-center rounded-xl',
          card.bg,
          card.color,
        ]">
          <component :is="card.icon" class="h-5 w-5" />
        </div>
        <div class="min-w-0">
          <p class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ card.label }}</p>
          <p class="text-xl font-semibold text-[#0F1B3D] dark:text-white">
            {{ card.value }}
          </p>
        </div>
      </article>
    </section>

    <!-- Two-column: Recent shipments + Status overview -->
    <section class="grid grid-cols-1 gap-4 lg:grid-cols-3">
      <!-- Recent -->
      <div class="rounded-2xl border border-[#E7E3D6] bg-white dark:border-white/5 dark:bg-[#0A1330] lg:col-span-2">
        <header class="flex items-center justify-between border-b border-[#E7E3D6] px-5 py-4 dark:border-white/5">
          <div>
            <h2 class="text-sm font-semibold text-[#0F1B3D] dark:text-white">Recent shipments</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400">Your last 5 orders</p>
          </div>
          <router-link to="/user/my-shipments"
            class="text-sm font-medium text-amber-600 hover:text-amber-700 dark:text-amber-400 dark:hover:text-amber-300">
            View all →
          </router-link>
        </header>

        <div v-if="loading" class="space-y-2 p-4">
          <div v-for="i in 3" :key="i" class="h-16 animate-pulse rounded-lg bg-[#F6F4EE] dark:bg-white/[0.03]" />
        </div>

        <ul v-else-if="recentShipments.length" class="divide-y divide-[#E7E3D6] dark:divide-white/5">
          <li v-for="shipment in recentShipments" :key="shipment.id"
            class="flex items-center justify-between gap-3 px-5 py-3.5">
            <div class="min-w-0">
              <p class="truncate font-medium text-[#0F1B3D] dark:text-white">
                {{ shipment.shipment_code }}
              </p>
              <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                {{ shipment.description || 'No description' }}
              </p>
            </div>
            <div class="flex items-center gap-3">
              <span :class="[
                'inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium',
                statusBadgeClass(shipment.shipment_status?.name),
              ]">
                {{ shipment.shipment_status?.name || 'Pending' }}
              </span>
              <router-link :to="`/user/my-shipments/${shipment.id}`"
                class="text-sm font-medium text-amber-600 hover:text-amber-700 dark:text-amber-400 dark:hover:text-amber-300">
                View
              </router-link>
            </div>
          </li>
        </ul>

        <div v-else class="flex flex-col items-center justify-center px-5 py-12 text-center">
          <div
            class="mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-[#F6F4EE] text-slate-400 dark:bg-white/[0.04]">
            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
            </svg>
          </div>
          <p class="text-sm font-medium text-[#0F1B3D] dark:text-white">No shipments yet</p>
          <p class="mt-1 max-w-xs text-xs text-slate-500 dark:text-slate-400">
            Once you place a US order and it reaches our warehouse, it'll appear here.
          </p>
        </div>
      </div>

      <!-- Status overview -->
      <div class="rounded-2xl border border-[#E7E3D6] bg-white dark:border-white/5 dark:bg-[#0A1330]">
        <header class="border-b border-[#E7E3D6] px-5 py-4 dark:border-white/5">
          <h2 class="text-sm font-semibold text-[#0F1B3D] dark:text-white">Status overview</h2>
          <p class="text-xs text-slate-500 dark:text-slate-400">All time</p>
        </header>

        <div class="p-5">
          <div v-for="(row, i) in statusOverview" :key="row.label"
            :class="['flex items-center justify-between', i > 0 && 'mt-4']">
            <div class="flex items-center gap-2">
              <span :class="['h-2 w-2 rounded-full', row.dot]" />
              <span class="text-sm text-slate-600 dark:text-slate-300">{{ row.label }}</span>
            </div>
            <span class="text-sm font-semibold text-[#0F1B3D] dark:text-white">{{ row.value }}</span>
          </div>

          <div class="mt-6 h-2 overflow-hidden rounded-full bg-[#F6F4EE] dark:bg-white/[0.04]">
            <div class="flex h-full">
              <div v-for="row in statusOverview" :key="row.label + '-bar'" :class="row.bar"
                :style="{ width: row.percent + '%' }" />
            </div>
          </div>

          <p class="mt-3 text-xs text-slate-500 dark:text-slate-400">
            {{ stats.delivered || 0 }} of {{ stats.total || 0 }} shipments delivered
          </p>
        </div>
      </div>
    </section>

    <!-- Profile completeness -->
    <section v-if="!profileStore.isProfileComplete"
      class="flex flex-col items-start gap-4 rounded-2xl border border-amber-400/30 bg-amber-50 p-5 dark:border-amber-400/20 dark:bg-amber-400/5 sm:flex-row sm:items-center md:p-6">
      <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-amber-400 text-[#0F1B3D]">
        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
            d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
      </div>
      <div class="flex-1">
        <p class="text-sm font-semibold text-[#0F1B3D] dark:text-amber-200">
          Complete your profile
        </p>
        <p class="mt-0.5 text-sm text-slate-600 dark:text-slate-400">
          Adding your phone and address helps us clear customs and deliver faster.
        </p>
      </div>
      <router-link to="/user/profile"
        class="rounded-lg bg-[#0F1B3D] px-4 py-2.5 text-sm font-medium text-white transition hover:bg-[#16265A] dark:bg-amber-400 dark:text-[#0F1B3D] dark:hover:bg-amber-300">
        Update profile →
      </router-link>
    </section>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/authStore'
import { useUserShipmentStore } from '@/stores/userShipmentStore'
import { useUserProfileStore } from '@/stores/userProfileStore'
import { useToast } from '@/composables/useToast'
import { GridIcon, BoxCubeIcon, UserCircleIcon, ListIcon } from '@/icons'

const authStore = useAuthStore()
const shipmentStore = useUserShipmentStore()
const profileStore = useUserProfileStore()
const toast = useToast()
const router = useRouter()

const loading = ref(true)
const tracking = ref(false)
const trackingInput = ref('')
const copied = ref(false)

const user = computed(() => authStore.user)
const stats = computed(() => shipmentStore.stats)
const recentShipments = computed(() => shipmentStore.recentShipments)

const firstName = computed(() => user.value?.name?.split(' ')[0] || 'there')
const greeting = computed(() => {
  const hour = new Date().getHours()
  if (hour < 12) return 'Good morning'
  if (hour < 18) return 'Good afternoon'
  return 'Good evening'
})

// Simple, generated US address (customize per user via pcode if you want)
const usAddress = computed(() => ({
  name: user.value?.name || 'Your Name',
  suite: `US2PK-${user.value?.pcode || '00000'}`,
  street: '1234 Delaware Ave',
  city: 'New Castle',
  state: 'DE',
  zip: '19720',
}))

const statCards = computed(() => [
  {
    label: 'Total shipments',
    value: stats.value.total || 0,
    icon: BoxCubeIcon,
    bg: 'bg-[#EAF2FF] dark:bg-blue-500/10',
    color: 'text-[#1D4ED8] dark:text-blue-400',
  },
  {
    label: 'In transit',
    value: stats.value.inTransit || 0,
    icon: ListIcon,
    bg: 'bg-amber-400/15',
    color: 'text-amber-600 dark:text-amber-400',
  },
  {
    label: 'Delivered',
    value: stats.value.delivered || 0,
    icon: GridIcon,
    bg: 'bg-emerald-500/10',
    color: 'text-emerald-600 dark:text-emerald-400',
  },
  {
    label: 'Pending',
    value: stats.value.pending || 0,
    icon: UserCircleIcon,
    bg: 'bg-rose-500/10',
    color: 'text-rose-600 dark:text-rose-400',
  },
])

const statusOverview = computed(() => {
  const total = Math.max(1, stats.value.total || 1)
  const delivered = stats.value.delivered || 0
  const inTransit = stats.value.inTransit || 0
  const pending = stats.value.pending || 0
  return [
    {
      label: 'Delivered',
      value: delivered,
      dot: 'bg-emerald-500',
      bar: 'bg-emerald-500',
      percent: (delivered / total) * 100,
    },
    {
      label: 'In transit',
      value: inTransit,
      dot: 'bg-amber-500',
      bar: 'bg-amber-500',
      percent: (inTransit / total) * 100,
    },
    {
      label: 'Pending',
      value: pending,
      dot: 'bg-slate-400',
      bar: 'bg-slate-400',
      percent: (pending / total) * 100,
    },
  ]
})

const statusBadgeClass = (status?: string) => {
  const s = status || ''
  if (s === 'Delivered') return 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400'
  if (s === 'In Transit' || s.includes('In Transit'))
    return 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-400'
  return 'bg-slate-100 text-slate-600 dark:bg-white/[0.06] dark:text-slate-300'
}

const trackNow = async () => {
  const code = trackingInput.value.trim()
  if (!code) return
  tracking.value = true
  try {
    const data = await shipmentStore.trackShipment(code)
    router.push(`/user/my-shipments/${data.shipment.id}`)
  } catch {
    toast.error('Shipment not found. Check the code and try again.')
  } finally {
    tracking.value = false
  }
}

const copyAddress = async () => {
  const { name, suite, street, city, state, zip } = usAddress.value
  const text = `${name}\n${suite}\n${street}\n${city}, ${state} ${zip}\nUSA`
  try {
    await navigator.clipboard.writeText(text)
    copied.value = true
    toast.success('Address copied to clipboard')
    setTimeout(() => (copied.value = false), 2000)
  } catch {
    toast.error('Could not copy — copy it manually')
  }
}

onMounted(async () => {
  try {
    await Promise.all([
      shipmentStore.fetchDashboardStats(),
      authStore.user ? null : authStore.fetchUser(),
    ])
  } catch {
    toast.error('Could not load dashboard data')
  } finally {
    loading.value = false
  }
})
</script>
