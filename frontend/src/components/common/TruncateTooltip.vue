<!-- src/components/common/TruncateTooltip.vue -->
<!--
  Shows a shortened value. When the value is cut off:
    - hover / keyboard focus -> a readable tooltip with the full text
    - click / Enter / Space  -> pins a panel with the full text and a Copy button
  The panel is rendered in <body> (Teleport) with fixed positioning, so it is never clipped by a
  table's overflow container, and it flips above the cell when there is no room below.
  Text size inside the panel is text-sm, the same as table cell text.
-->
<template>
  <span class="inline-block max-w-full align-middle">
    <span ref="triggerRef" :class="['inline-flex max-w-full', canExpand ? 'cursor-pointer' : 'cursor-default']"
      :tabindex="canExpand ? 0 : undefined" :role="canExpand ? 'button' : undefined"
      :aria-expanded="canExpand ? String(pinned) : undefined" :aria-describedby="open ? uid : undefined"
      :aria-label="canExpand ? `${full} (press Enter to expand)` : undefined" @mouseenter="onEnter"
      @mouseleave="onLeave" @focus="onEnter" @blur="onLeave" @click="onClick" @keydown.enter.prevent="onClick"
      @keydown.space.prevent="onClick">
      <span ref="textRef" :class="[
        'block max-w-full truncate rounded-sm outline-none',
        isTruncated ? 'underline decoration-dotted decoration-slate-300 underline-offset-4 dark:decoration-slate-600' : '',
        canExpand ? 'focus-visible:ring-2 focus-visible:ring-amber-500/70 dark:focus-visible:ring-amber-400/70' : '',
      ]">{{ display }}</span>
    </span>

    <Teleport to="body">
      <Transition name="tt">
        <div v-if="open" :id="uid" ref="panelRef" :role="pinned ? 'dialog' : 'tooltip'" :style="panelStyle" :class="[
          'fixed z-[100000] w-max max-w-[min(28rem,calc(100vw-1rem))] rounded-xl bg-[#0F1B3D] text-white shadow-2xl ring-1 ring-black/10 dark:bg-[#16265A] dark:ring-white/10',
          pinned ? 'pointer-events-auto' : 'pointer-events-none',
        ]">
          <!-- Arrow -->
          <span aria-hidden="true" :style="arrowStyle"
            :class="['absolute h-2.5 w-2.5 rotate-45 bg-inherit', placement === 'bottom' ? '-top-[5px]' : '-bottom-[5px]']"></span>

          <!-- Pinned header -->
          <div v-if="pinned"
            class="relative flex items-center justify-between gap-3 rounded-t-xl border-b border-white/10 px-3.5 py-2">
            <span class="text-xs font-medium uppercase tracking-wider text-slate-300">Full text</span>
            <span class="flex items-center gap-1">
              <button type="button" @click.stop="copy"
                class="inline-flex items-center gap-1.5 rounded-md px-2 py-1 text-xs font-medium text-slate-100 transition-colors hover:bg-white/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-400/70">
                <svg v-if="!copied" class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                </svg>
                <svg v-else class="h-3.5 w-3.5 text-emerald-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                </svg>
                {{ copied ? 'Copied' : 'Copy' }}
              </button>
              <button type="button" @click.stop="close" aria-label="Close"
                class="rounded-md p-1 text-slate-300 transition-colors hover:bg-white/10 hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-400/70">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
              </button>
            </span>
          </div>

          <!-- Text -->
          <p :class="[
            'relative whitespace-pre-wrap break-words px-3.5 py-2.5 text-sm leading-relaxed',
            pinned ? 'max-h-64 overflow-y-auto' : 'line-clamp-6',
          ]">{{ full }}</p>

          <!-- Hint (hover mode, long text only) -->
          <p v-if="!pinned && full.length > 220"
            class="relative border-t border-white/10 px-3.5 py-1.5 text-xs text-slate-300">
            Click to view the full text
          </p>
        </div>
      </Transition>
    </Teleport>
  </span>
</template>

<script setup lang="ts">
import { ref, computed, watch, nextTick, onBeforeUnmount } from 'vue'

const props = defineProps<{
  text: string | number | null | undefined
  /** Characters shown before the value is cut with "…" (default 25) */
  limit?: number
  /** Shown when there is no value (default "N/A") */
  placeholder?: string
}>()

const uid = `tt-${Math.random().toString(36).slice(2, 9)}`

const limit = computed(() => props.limit ?? 25)
const full = computed(() => (props.text === null || props.text === undefined ? '' : String(props.text)))
const hasValue = computed(() => full.value.trim().length > 0)

const display = computed(() => {
  if (!hasValue.value) return props.placeholder ?? 'N/A'
  return full.value.length > limit.value ? full.value.slice(0, limit.value) + '…' : full.value
})

// Cut by character limit, or cut by CSS when the column is narrower than the text
const charTruncated = computed(() => hasValue.value && full.value.length > limit.value)
const overflowing = ref(false)
const isTruncated = computed(() => charTruncated.value)
const canExpand = computed(() => hasValue.value && (charTruncated.value || overflowing.value))

// ---- State
const triggerRef = ref<HTMLElement | null>(null)
const textRef = ref<HTMLElement | null>(null)
const panelRef = ref<HTMLElement | null>(null)

const hovering = ref(false)
const pinned = ref(false)
const copied = ref(false)
const open = computed(() => hovering.value || pinned.value)

const placement = ref<'top' | 'bottom'>('bottom')
const panelStyle = ref<Record<string, string>>({ top: '0px', left: '0px' })
const arrowStyle = ref<Record<string, string>>({})

let showTimer: ReturnType<typeof setTimeout> | null = null
let copiedTimer: ReturnType<typeof setTimeout> | null = null

const measure = () => {
  const el = textRef.value
  overflowing.value = !!el && el.scrollWidth > el.clientWidth + 1
}

const updatePosition = async () => {
  await nextTick()
  const trigger = triggerRef.value
  const panel = panelRef.value
  if (!trigger || !panel) return

  const r = trigger.getBoundingClientRect()
  const pw = panel.offsetWidth
  const ph = panel.offsetHeight
  const vw = window.innerWidth
  const vh = window.innerHeight
  const gap = 10
  const margin = 8

  let top = r.bottom + gap
  placement.value = 'bottom'
  if (top + ph > vh - margin) {
    if (r.top - gap - ph >= margin) {
      top = r.top - gap - ph
      placement.value = 'top'
    } else {
      top = Math.max(margin, vh - ph - margin)
    }
  }

  const left = Math.max(margin, Math.min(r.left, vw - pw - margin))
  panelStyle.value = { top: `${Math.round(top)}px`, left: `${Math.round(left)}px` }

  const center = r.left + r.width / 2 - left
  arrowStyle.value = { left: `${Math.round(Math.min(Math.max(center - 5, 14), Math.max(14, pw - 24)))}px` }
}

// ---- Interaction
const clearShowTimer = () => {
  if (showTimer) {
    clearTimeout(showTimer)
    showTimer = null
  }
}

const onEnter = () => {
  measure()
  if (!canExpand.value) return
  clearShowTimer()
  showTimer = setTimeout(() => {
    hovering.value = true
  }, 120)
}

const onLeave = () => {
  clearShowTimer()
  hovering.value = false
}

const onClick = () => {
  measure()
  if (!canExpand.value) return
  clearShowTimer()
  pinned.value = !pinned.value
  hovering.value = false
}

const close = () => {
  pinned.value = false
  hovering.value = false
}

// ---- Copy
const copy = async () => {
  try {
    await navigator.clipboard.writeText(full.value)
  } catch {
    const ta = document.createElement('textarea')
    ta.value = full.value
    ta.style.position = 'fixed'
    ta.style.opacity = '0'
    document.body.appendChild(ta)
    ta.select()
    try {
      document.execCommand('copy')
    } catch {
      /* ignore */
    }
    ta.remove()
  }
  copied.value = true
  if (copiedTimer) clearTimeout(copiedTimer)
  copiedTimer = setTimeout(() => (copied.value = false), 1600)
}

// ---- Global listeners only while the panel is open
const onDocPointerDown = (e: MouseEvent) => {
  if (!pinned.value) return
  const target = e.target as Node
  if (panelRef.value?.contains(target) || triggerRef.value?.contains(target)) return
  close()
}
const onDocKeydown = (e: KeyboardEvent) => {
  if (e.key === 'Escape') close()
}
const onScrollResize = () => {
  if (pinned.value) updatePosition()
  else hovering.value = false
}

watch(open, (isOpen) => {
  if (isOpen) {
    updatePosition()
    document.addEventListener('mousedown', onDocPointerDown)
    document.addEventListener('keydown', onDocKeydown)
    window.addEventListener('scroll', onScrollResize, true)
    window.addEventListener('resize', onScrollResize)
  } else {
    copied.value = false
    document.removeEventListener('mousedown', onDocPointerDown)
    document.removeEventListener('keydown', onDocKeydown)
    window.removeEventListener('scroll', onScrollResize, true)
    window.removeEventListener('resize', onScrollResize)
  }
})

watch(pinned, () => {
  if (open.value) updatePosition()
})

onBeforeUnmount(() => {
  clearShowTimer()
  if (copiedTimer) clearTimeout(copiedTimer)
  document.removeEventListener('mousedown', onDocPointerDown)
  document.removeEventListener('keydown', onDocKeydown)
  window.removeEventListener('scroll', onScrollResize, true)
  window.removeEventListener('resize', onScrollResize)
})
</script>

<style scoped>
.tt-enter-active,
.tt-leave-active {
  transition: opacity 0.12s ease, transform 0.12s ease;
}

.tt-enter-from,
.tt-leave-to {
  opacity: 0;
  transform: translateY(3px);
}

@media (prefers-reduced-motion: reduce) {

  .tt-enter-active,
  .tt-leave-active {
    transition: none;
  }
}
</style>
