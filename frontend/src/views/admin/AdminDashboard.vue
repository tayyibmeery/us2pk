<!-- frontend/src/views/admin/AdminDashboard.vue -->
<template>
  <div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-wrap items-end justify-between gap-4">
      <div>
        <p class="text-xs font-medium tracking-wide text-amber-600 dark:text-amber-400">Admin</p>
        <h1 class="mt-1 text-2xl font-semibold tracking-tight text-[#0F1B3D] dark:text-white">Dashboard</h1>
        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
          Live from your ledger, shipments and receivables<span v-if="updatedAt"> · Updated {{ updatedAt }}</span>
        </p>
      </div>

      <div class="flex items-center gap-3">
        <div role="group" aria-label="Time period"
          class="inline-flex rounded-lg border border-[#DEDACB] bg-white p-0.5 dark:border-white/10 dark:bg-white/[0.04]">
          <button v-for="m in periods" :key="m" type="button" :aria-pressed="months === m" @click="setPeriod(m)" :class="[
            'rounded-md px-3 py-1.5 text-sm font-medium transition-colors', focusRing,
            months === m
              ? 'bg-[#0F1B3D] text-white shadow-sm dark:bg-amber-400 dark:text-[#0A1330]'
              : 'text-slate-600 hover:text-[#0F1B3D] dark:text-slate-300 dark:hover:text-white',
          ]">{{ m }}M</button>
        </div>
        <button type="button" @click="fetchDashboardData" :disabled="loading"
          :class="['inline-flex items-center gap-2 rounded-lg border border-[#DEDACB] bg-white px-3.5 py-2 text-sm font-medium text-slate-700 transition-colors hover:bg-[#F6F4EE] disabled:opacity-60 dark:border-white/10 dark:bg-transparent dark:text-slate-300 dark:hover:bg-white/[0.06]', focusRing]">
          <svg :class="['h-4 w-4', loading ? 'animate-spin' : '']" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
              d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
          </svg>
          Refresh
        </button>
      </div>
    </div>

    <!-- Error -->
    <div v-if="error" role="alert"
      class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-400/20 dark:bg-red-400/10 dark:text-red-300">
      <span>{{ error }}</span>
      <button type="button" @click="fetchDashboardData" class="font-semibold underline">Try again</button>
    </div>

    <!-- KPI cards -->
    <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Key figures">
      <article v-for="card in kpiCards" :key="card.label" :class="[card_, 'p-5']">
        <div class="flex items-start justify-between gap-3">
          <div class="min-w-0">
            <p class="text-sm text-slate-500 dark:text-slate-400">{{ card.label }}</p>
            <div v-if="initialLoading" class="mt-3 h-8 w-28 animate-pulse rounded-md bg-[#EDEAE0] dark:bg-white/10"></div>
            <p v-else :title="card.title"
              class="mt-2 truncate text-2xl font-semibold tabular-nums text-[#0F1B3D] dark:text-white">{{ card.value }}</p>
          </div>
          <span :class="['flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-xl', card.tile]">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" :d="card.icon" />
            </svg>
          </span>
        </div>

        <div class="mt-4 flex items-end justify-between gap-3">
          <div class="min-w-0">
            <span v-if="card.change !== null && card.change !== undefined"
              :class="['inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-xs font-semibold', deltaClass(card)]">
              <svg :class="['h-3 w-3', card.change < 0 ? 'rotate-180' : '']" fill="none" stroke="currentColor"
                viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 19V5m0 0l-6 6m6-6l6 6" />
              </svg>
              {{ Math.abs(card.change) }}% vs last month
            </span>
            <span v-else class="text-xs text-slate-400 dark:text-slate-500">{{ card.hint }}</span>
            <p class="mt-1.5 truncate text-xs text-slate-500 dark:text-slate-400">{{ card.sub }}</p>
          </div>
          <svg v-if="card.spark" viewBox="0 0 100 32" preserveAspectRatio="none" class="h-8 w-24 flex-shrink-0"
            aria-hidden="true">
            <polyline :points="card.spark" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
              stroke-linejoin="round" vector-effect="non-scaling-stroke" :class="card.sparkClass" />
          </svg>
        </div>
      </article>
    </section>

    <!-- Secondary strip -->
    <section :class="[card_, 'grid grid-cols-2 divide-[#EFEBDF] dark:divide-white/5 lg:grid-cols-4 lg:divide-x']"
      aria-label="Operations at a glance">
      <div v-for="(item, i) in strip" :key="item.label"
        :class="['px-5 py-4', i > 1 ? 'border-t border-[#EFEBDF] dark:border-white/5 lg:border-t-0' : '', i % 2 === 1 ? 'border-l border-[#EFEBDF] dark:border-white/5 lg:border-l-0' : '']">
        <p class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ item.label }}</p>
        <div v-if="initialLoading" class="mt-2 h-6 w-16 animate-pulse rounded bg-[#EDEAE0] dark:bg-white/10"></div>
        <p v-else class="mt-1 text-xl font-semibold tabular-nums text-[#0F1B3D] dark:text-white">{{ item.value }}</p>
        <p class="mt-0.5 text-xs text-slate-400 dark:text-slate-500">{{ item.sub }}</p>
      </div>
    </section>

    <!-- Finance + status -->
    <div class="grid gap-6 xl:grid-cols-3">
      <section :class="[card_, 'p-5 xl:col-span-2']">
        <header class="mb-4 flex flex-wrap items-start justify-between gap-2">
          <div>
            <h2 class="text-base font-semibold text-[#0F1B3D] dark:text-white">Revenue, expenses & profit</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400">Approved vouchers · last {{ months }} months</p>
          </div>
          <router-link to="/admin/pandl/monthly" :class="linkClass">Open P&L</router-link>
        </header>
        <div v-if="initialLoading" class="h-[310px] animate-pulse rounded-xl bg-[#F6F4EE] dark:bg-white/[0.04]"></div>
        <LineChartOne v-else :chart-data="financeChart" :colors="['#E0A93A', '#8B9BC4', '#2C8C86']" format="currency"
          show-legend hide-zeros empty-text="No approved vouchers in this period yet" :height="310" />
      </section>

      <section :class="[card_, 'p-5']">
        <header class="mb-2">
          <h2 class="text-base font-semibold text-[#0F1B3D] dark:text-white">Shipments by status</h2>
          <p class="text-xs text-slate-500 dark:text-slate-400">All shipments, right now</p>
        </header>
        <div v-if="initialLoading" class="h-[240px] animate-pulse rounded-xl bg-[#F6F4EE] dark:bg-white/[0.04]"></div>
        <template v-else>
          <DonutChart :chart-data="statusChart" :colors="statusColors" :show-legend="false" total-label="Shipments"
            :height="230" empty-text="No shipments yet" />
          <ul v-if="statusList.length" class="mt-3 max-h-44 space-y-2 overflow-y-auto pr-1">
            <li v-for="s in statusList" :key="s.label" class="flex items-center justify-between gap-3 text-sm">
              <span class="flex min-w-0 items-center gap-2 text-slate-600 dark:text-slate-300">
                <span class="h-2.5 w-2.5 flex-shrink-0 rounded-full" :style="{ background: s.color }"></span>
                <span class="truncate" :title="s.label">{{ s.label }}</span>
              </span>
              <span class="flex-shrink-0 tabular-nums text-slate-500 dark:text-slate-400">
                <span class="font-medium text-[#0F1B3D] dark:text-white">{{ s.count }}</span> · {{ s.pct }}%
              </span>
            </li>
          </ul>
        </template>
      </section>
    </div>

    <!-- Volume + delivery performance -->
    <div class="grid gap-6 xl:grid-cols-3">
      <section :class="[card_, 'p-5 xl:col-span-2']">
        <header class="mb-4">
          <h2 class="text-base font-semibold text-[#0F1B3D] dark:text-white">Shipment volume</h2>
          <p class="text-xs text-slate-500 dark:text-slate-400">Created vs delivered, by month</p>
        </header>
        <div v-if="initialLoading" class="h-[260px] animate-pulse rounded-xl bg-[#F6F4EE] dark:bg-white/[0.04]"></div>
        <BarChartOne v-else :chart-data="volumeChart" :colors="['#E0A93A', '#2C8C86']" :height="260" hide-zeros
          empty-text="No shipments in this period yet" />
      </section>

      <section :class="[card_, 'p-5']">
        <header class="mb-2">
          <h2 class="text-base font-semibold text-[#0F1B3D] dark:text-white">Delivery performance</h2>
          <p class="text-xs text-slate-500 dark:text-slate-400">Delivered in the last {{ months }} months</p>
        </header>
        <div v-if="initialLoading" class="h-[260px] animate-pulse rounded-xl bg-[#F6F4EE] dark:bg-white/[0.04]"></div>
        <div v-else class="flex flex-col items-center pt-2">
          <div class="relative h-40 w-40">
            <svg viewBox="0 0 128 128" class="h-40 w-40 -rotate-90">
              <circle cx="64" cy="64" r="52" fill="none" stroke-width="12"
                class="stroke-[#EDEAE0] dark:stroke-white/10" />
              <circle v-if="onTimeRate !== null" cx="64" cy="64" r="52" fill="none" stroke-width="12"
                stroke-linecap="round" class="stroke-[#2C8C86] transition-all duration-700"
                :stroke-dasharray="`${(onTimeRate / 100) * 326.73} 326.73`" />
            </svg>
            <div class="absolute inset-0 flex flex-col items-center justify-center">
              <span class="text-3xl font-semibold tabular-nums text-[#0F1B3D] dark:text-white">
                {{ onTimeRate === null ? '—' : onTimeRate + '%' }}
              </span>
              <span class="text-xs text-slate-500 dark:text-slate-400">on-time</span>
            </div>
          </div>
          <dl class="mt-5 grid w-full grid-cols-2 gap-3 text-center">
            <div class="rounded-xl bg-[#F6F4EE] px-3 py-2.5 dark:bg-white/[0.04]">
              <dt class="text-xs text-slate-500 dark:text-slate-400">Delivered</dt>
              <dd class="mt-0.5 text-lg font-semibold tabular-nums text-[#0F1B3D] dark:text-white">{{ delivery.delivered || 0 }}</dd>
            </div>
            <div class="rounded-xl bg-[#F6F4EE] px-3 py-2.5 dark:bg-white/[0.04]">
              <dt class="text-xs text-slate-500 dark:text-slate-400">Avg. delivery time</dt>
              <dd class="mt-0.5 text-lg font-semibold tabular-nums text-[#0F1B3D] dark:text-white">
                {{ delivery.avg_days === null || delivery.avg_days === undefined ? '—' : delivery.avg_days + ' d' }}
              </dd>
            </div>
          </dl>
          <p class="mt-3 text-center text-xs text-slate-400 dark:text-slate-500">
            <template v-if="onTimeRate !== null">Based on {{ delivery.rated }} shipments with an expected delivery date.</template>
            <template v-else>Add expected delivery dates to shipments to see on-time delivery.</template>
          </p>
        </div>
      </section>
    </div>

    <!-- Cities + receivables -->
    <div class="grid gap-6 xl:grid-cols-3">
      <section :class="[card_, 'p-5']">
        <header class="mb-3">
          <h2 class="text-base font-semibold text-[#0F1B3D] dark:text-white">Business by city</h2>
          <p class="text-xs text-slate-500 dark:text-slate-400">Shipment value, last {{ months }} months</p>
        </header>
        <div v-if="initialLoading" class="h-[260px] animate-pulse rounded-xl bg-[#F6F4EE] dark:bg-white/[0.04]"></div>
        <BarChartOne v-else :chart-data="cityChart" color="#2C8C86" format="currency" horizontal :show-legend="false"
          :height="cityHeight" empty-text="No shipments in this period yet" />
      </section>

      <section :class="[card_, 'p-5']">
        <header class="mb-2">
          <h2 class="text-base font-semibold text-[#0F1B3D] dark:text-white">Receivables aging</h2>
          <p class="text-xs text-slate-500 dark:text-slate-400">Open debtor balances by age</p>
        </header>
        <div v-if="initialLoading" class="h-[260px] animate-pulse rounded-xl bg-[#F6F4EE] dark:bg-white/[0.04]"></div>
        <template v-else>
          <DonutChart :chart-data="agingChart" :colors="agingColors" :show-legend="false" format="currency"
            total-label="Outstanding" :height="200" empty-text="No outstanding balances" />
          <ul v-if="agingList.length" class="mt-3 space-y-2">
            <li v-for="a in agingList" :key="a.label" class="flex items-center justify-between text-sm">
              <span class="flex items-center gap-2 text-slate-600 dark:text-slate-300">
                <span class="h-2.5 w-2.5 rounded-full" :style="{ background: a.color }"></span>{{ a.label }}
              </span>
              <span class="font-medium tabular-nums text-[#0F1B3D] dark:text-white">{{ pkr(a.value) }}</span>
            </li>
          </ul>
        </template>
      </section>

      <section :class="[card_, 'p-5']">
        <header class="mb-3 flex items-start justify-between gap-2">
          <div>
            <h2 class="text-base font-semibold text-[#0F1B3D] dark:text-white">Top debtors</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400">Largest open balances</p>
          </div>
          <router-link to="/admin/debtors" :class="linkClass">View all</router-link>
        </header>
        <div v-if="initialLoading" class="space-y-3">
          <div v-for="i in 5" :key="i" class="h-12 animate-pulse rounded-xl bg-[#F6F4EE] dark:bg-white/[0.04]"></div>
        </div>
        <ul v-else-if="topDebtors.length" class="divide-y divide-[#EFEBDF] dark:divide-white/5">
          <li v-for="d in topDebtors" :key="d.id">
            <router-link :to="d.shipment_id ? `/admin/shipments/${d.shipment_id}` : '/admin/debtors'"
              :class="['flex items-center gap-3 rounded-lg py-2.5 transition-colors hover:bg-[#FBFAF6] dark:hover:bg-white/[0.03]', focusRing]">
              <span class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-full bg-[#F1EEE4] text-sm font-semibold text-[#0F1B3D] dark:bg-white/[0.08] dark:text-white">
                {{ (d.customer || '?').charAt(0).toUpperCase() }}
              </span>
              <span class="min-w-0 flex-1">
                <span class="block truncate text-sm font-medium text-[#0F1B3D] dark:text-white">{{ d.customer }}</span>
                <span class="block truncate text-xs text-slate-500 dark:text-slate-400">{{ d.pcode || '—' }} · {{ d.invoice_no }}</span>
              </span>
              <span class="flex-shrink-0 text-sm font-semibold tabular-nums text-[#C24A3E] dark:text-red-400">{{ pkr(d.balance) }}</span>
            </router-link>
          </li>
        </ul>
        <p v-else class="py-10 text-center text-sm text-slate-400 dark:text-slate-500">No outstanding balances</p>
      </section>
    </div>

    <!-- Recent activity -->
    <section :class="[card_, 'p-5']">
      <header class="mb-4">
        <h2 class="text-base font-semibold text-[#0F1B3D] dark:text-white">Recent activity</h2>
        <p class="text-xs text-slate-500 dark:text-slate-400">Vouchers, shipments and payments</p>
      </header>
      <div v-if="initialLoading" class="space-y-3">
        <div v-for="i in 5" :key="i" class="h-12 animate-pulse rounded-xl bg-[#F6F4EE] dark:bg-white/[0.04]"></div>
      </div>
      <ul v-else-if="activities.length" class="divide-y divide-[#EFEBDF] dark:divide-white/5">
        <li v-for="a in activities" :key="a.key" class="flex items-center gap-3 py-3">
          <span :class="['flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-full', activityMeta(a.type).tile]">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" :d="activityMeta(a.type).icon" />
            </svg>
          </span>
          <div class="min-w-0 flex-1">
            <p class="truncate text-sm text-[#0F1B3D] dark:text-white" :title="a.message">{{ a.message }}</p>
            <p class="text-xs text-slate-500 dark:text-slate-400">{{ a.user }}</p>
          </div>
          <time class="flex-shrink-0 text-xs text-slate-400 dark:text-slate-500" :datetime="a.created_at">{{ timeAgo(a.created_at) }}</time>
        </li>
      </ul>
      <p v-else class="py-8 text-center text-sm text-slate-400 dark:text-slate-500">No recent activity</p>
    </section>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import api from '@/services/api'
import BarChartOne from '@/components/charts/BarChartOne.vue'
import LineChartOne from '@/components/charts/LineChartOne.vue'
import DonutChart from '@/components/charts/DonutChart.vue'
import { pkr, compactPKR, number } from '@/utils/chartFormat'

// ---- Style tokens
const card_ = 'rounded-2xl border border-[#E7E3D6] bg-white shadow-sm dark:border-white/10 dark:bg-[#0F1B3D]'
const focusRing = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500/70 dark:focus-visible:ring-amber-400/70'
const linkClass = `rounded-md text-sm font-semibold text-[#0F1B3D] hover:underline dark:text-amber-300 ${focusRing}`

// ---- State
const periods = [3, 6, 12]
const months = ref(6)
const loading = ref(false)
const hasLoaded = ref(false)
const error = ref('')
const updatedAt = ref('')
const data = ref<any>(null)

const initialLoading = computed(() => loading.value && !hasLoaded.value)

const fetchDashboardData = async () => {
  loading.value = true
  error.value = ''
  try {
    const res = await api.get('/admin/dashboard', { params: { months: months.value } })
    data.value = res.data
    hasLoaded.value = true
    updatedAt.value = new Date().toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit' })
  } catch (err: any) {
    console.error('Dashboard fetch error:', err)
    error.value = err.response?.data?.message || 'Failed to load dashboard data'
  } finally {
    loading.value = false
  }
}

const setPeriod = (m: number) => {
  if (m === months.value) return
  months.value = m
  fetchDashboardData()
}

// ---- KPI cards
const kpis = computed(() => data.value?.kpis || {})

const spark = (series?: number[]) => {
  if (!series || series.length < 2) return ''
  const w = 100
  const h = 32
  const pad = 3
  const min = Math.min(...series)
  const max = Math.max(...series)
  const range = max - min
  return series
    .map((v, i) => {
      const x = (i / (series.length - 1)) * w
      const y = range === 0 ? h / 2 : h - pad - ((v - min) / range) * (h - pad * 2)
      return `${x.toFixed(1)},${y.toFixed(1)}`
    })
    .join(' ')
}

const kpiCards = computed(() => {
  const k: any = kpis.value
  const rev = k.revenue || {}
  const profit = k.net_profit || {}
  const ship = k.shipments || {}
  const rec = k.receivables || {}
  const n = months.value

  return [
    {
      label: `Revenue · ${n}M`,
      value: compactPKR(rev.value || 0),
      title: pkr(rev.value || 0),
      change: rev.change,
      goodWhenUp: true,
      hint: 'No prior month to compare',
      sub: `Expenses ${compactPKR(k.expenses?.value || 0)}`,
      spark: spark(rev.series),
      sparkClass: 'text-amber-500',
      tile: 'bg-amber-50 text-amber-600 dark:bg-amber-400/10 dark:text-amber-300',
      icon: 'M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
    },
    {
      label: `Net profit · ${n}M`,
      value: compactPKR(profit.value || 0),
      title: pkr(profit.value || 0),
      change: profit.change,
      goodWhenUp: true,
      hint: 'No prior month to compare',
      sub: profit.margin === null || profit.margin === undefined ? 'Margin n/a' : `${profit.margin}% margin`,
      spark: spark(profit.series),
      sparkClass: (profit.value || 0) >= 0 ? 'text-teal-600' : 'text-red-500',
      tile: 'bg-teal-50 text-teal-700 dark:bg-teal-400/10 dark:text-teal-300',
      icon: 'M2.25 18L9 11.25l4.306 4.307a11.95 11.95 0 015.814-5.519l2.74-1.22m0 0l-5.94-2.28m5.94 2.28l-2.28 5.941',
    },
    {
      label: 'Total shipments',
      value: number(ship.total || 0),
      title: number(ship.total || 0),
      change: ship.change,
      goodWhenUp: true,
      hint: 'No prior month to compare',
      sub: `${number(ship.created_period || 0)} created in ${n} months`,
      spark: spark(ship.series),
      sparkClass: 'text-[#0F1B3D] dark:text-slate-300',
      tile: 'bg-[#F1EEE4] text-[#0F1B3D] dark:bg-white/[0.08] dark:text-white',
      icon: 'M21 7.5l-9-5.25L3 7.5m18 0l-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9',
    },
    {
      label: 'Outstanding receivables',
      value: compactPKR(rec.value || 0),
      title: pkr(rec.value || 0),
      change: null,
      goodWhenUp: false,
      hint: (rec.count || 0) > 0 ? `${rec.count} open ${rec.count === 1 ? 'balance' : 'balances'}` : 'All settled',
      sub: 'Debtors with a balance due',
      spark: '',
      sparkClass: '',
      tile: 'bg-red-50 text-[#C24A3E] dark:bg-red-400/10 dark:text-red-300',
      icon: 'M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z',
    },
  ]
})

const deltaClass = (card: any) => {
  const up = card.change >= 0
  const good = card.goodWhenUp ? up : !up
  return good
    ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-400/10 dark:text-emerald-300'
    : 'bg-red-50 text-red-700 dark:bg-red-400/10 dark:text-red-300'
}

// ---- Secondary strip
const strip = computed(() => {
  const k: any = kpis.value
  const customers = k.customers || {}
  const delivered = k.delivered_this_month || {}
  const collected = k.collected_this_month || {}
  const change = (c: number | null | undefined) =>
    c === null || c === undefined ? 'No prior month' : `${c >= 0 ? '+' : ''}${c}% vs last month`
  return [
    {
      label: 'Customers',
      value: number(customers.total || 0),
      sub: `+${customers.new_this_month || 0} this month`,
    },
    {
      label: 'Active shipments',
      value: number(k.active_shipments || 0),
      sub: 'Not yet delivered or returned',
    },
    {
      label: 'Delivered this month',
      value: number(delivered.current || 0),
      sub: change(delivered.change),
    },
    {
      label: 'Payments received this month',
      value: compactPKR(collected.current || 0),
      sub: change(collected.change),
    },
  ]
})

// ---- Charts
const charts = computed(() => data.value?.charts || {})

const financeChart = computed(() => {
  const c = charts.value.finance || {}
  return {
    categories: c.labels || [],
    series: [
      { name: 'Revenue', data: c.revenue || [] },
      { name: 'Expenses', data: c.expenses || [] },
      { name: 'Net profit', data: c.net_profit || [] },
    ],
  }
})

const volumeChart = computed(() => {
  const c = charts.value.shipment_volume || {}
  return {
    categories: c.labels || [],
    series: [
      { name: 'Created', data: c.created || [] },
      { name: 'Delivered', data: c.delivered || [] },
    ],
  }
})

const statusColor = (name: string) => {
  const n = (name || '').toLowerCase()
  if (n.includes('awaiting return')) return '#F97316'
  if (n.includes('damaged') || n.includes('returned') || n.includes('cancel')) return '#C24A3E'
  if (n.includes('out for delivery')) return '#0EA5E9'
  if (n.includes('delivered')) return '#10B981'
  if (n.includes('custom')) return '#8B5CF6'
  if (n.includes('lahore')) return '#6366F1'
  if (n.includes('transit')) return '#E0A93A'
  if (n.includes('usa')) return '#2C8C86'
  if (n.includes('bought by company')) return '#94A3B8'
  if (n.includes('bought by customer')) return '#64748B'
  return '#CBD5E1'
}

const statusChart = computed(() => charts.value.status || { labels: [], series: [] })
const statusColors = computed(() => (statusChart.value.labels || []).map((l: string) => statusColor(l)))
const statusList = computed(() => {
  const labels: string[] = statusChart.value.labels || []
  const series: number[] = statusChart.value.series || []
  const total = series.reduce((a, b) => a + b, 0)
  return labels.map((label, i) => ({
    label,
    count: series[i] || 0,
    pct: total ? Math.round(((series[i] || 0) / total) * 100) : 0,
    color: statusColors.value[i],
  }))
})

const cityChart = computed(() => {
  const c = charts.value.cities || {}
  return { categories: c.labels || [], series: [{ name: 'Business (PKR)', data: c.series || [] }] }
})
const cityHeight = computed(() => Math.max(220, (cityChart.value.categories.length || 0) * 48 + 40))

const agingColors = ['#2C8C86', '#E0A93A', '#E07B3A', '#C24A3E']
const agingChart = computed(() => charts.value.aging || { labels: [], series: [] })
const agingList = computed(() => {
  const labels: string[] = agingChart.value.labels || []
  const series: number[] = agingChart.value.series || []
  if (!series.some((v) => v > 0)) return []
  return labels.map((label, i) => ({ label, value: series[i] || 0, color: agingColors[i] }))
})

// ---- Delivery performance
const delivery = computed(() => data.value?.delivery || {})
const onTimeRate = computed<number | null>(() =>
  delivery.value.on_time_rate === null || delivery.value.on_time_rate === undefined
    ? null
    : Number(delivery.value.on_time_rate)
)

// ---- Debtors + activity
const topDebtors = computed(() => data.value?.top_debtors || [])
const activities = computed(() => data.value?.recent_activities || [])

const activityMeta = (type: string) => {
  if (type === 'payment') {
    return {
      tile: 'bg-emerald-50 text-emerald-600 dark:bg-emerald-400/10 dark:text-emerald-300',
      icon: 'M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
    }
  }
  if (type === 'shipment') {
    return {
      tile: 'bg-amber-50 text-amber-600 dark:bg-amber-400/10 dark:text-amber-300',
      icon: 'M21 7.5l-9-5.25L3 7.5m18 0l-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9',
    }
  }
  return {
    tile: 'bg-[#F1EEE4] text-[#0F1B3D] dark:bg-white/[0.08] dark:text-slate-200',
    icon: 'M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z',
  }
}

const timeAgo = (iso?: string) => {
  if (!iso) return ''
  const seconds = (Date.now() - new Date(iso).getTime()) / 1000
  if (seconds < 60) return 'Just now'
  const m = Math.floor(seconds / 60)
  if (m < 60) return `${m}m ago`
  const h = Math.floor(m / 60)
  if (h < 24) return `${h}h ago`
  const d = Math.floor(h / 24)
  if (d < 7) return `${d}d ago`
  return new Date(iso).toLocaleDateString('en-GB', { day: '2-digit', month: 'short' })
}

onMounted(fetchDashboardData)
</script>
