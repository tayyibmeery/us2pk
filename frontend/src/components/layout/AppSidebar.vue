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
      <router-link to="/" :class="['rounded-md', focusRing]">
        <template v-if="showLabels">
          <img class="dark:hidden" src="/images/logo/logo.png" alt="Logo" width="150" height="40" />
          <img class="hidden dark:block" src="/images/logo/logo-dark.svg" alt="Logo" width="150" height="40" />
        </template>
        <img v-else src="/images/logo/logo-icon.png" alt="Logo" width="32" height="32" />
      </router-link>
    </div>

    <!-- Scrollable menu -->
    <div class="sidebar-scroll flex flex-1 flex-col overflow-y-auto px-4 pt-6 pb-8">
      <nav aria-label="Main navigation">
        <div class="flex flex-col gap-7">
          <section v-for="(menuGroup, groupIndex) in filteredMenuGroups" :key="groupIndex">

            <!-- Group title -->
            <h2 :class="[
              'mb-2.5 flex items-center px-3 text-xs font-medium tracking-wide text-slate-400 dark:text-slate-500',
              showLabels ? 'justify-start' : 'lg:justify-center',
            ]">
              <template v-if="showLabels">{{ menuGroup.title }}</template>
              <span v-else class="hidden h-px w-6 bg-slate-200 dark:bg-white/15 lg:block" aria-hidden="true"></span>
            </h2>

            <ul class="flex flex-col gap-1">
              <li v-for="(item, index) in menuGroup.items" :key="item.name">

                <!-- Item with sub-items (accordion) -->
                <button v-if="item.subItems" type="button" @click="toggleSubmenu(groupIndex, index)"
                  :aria-expanded="isSubmenuOpen(groupIndex, index) ? 'true' : 'false'"
                  :title="!showLabels ? item.name : null" :class="[
                    linkBase, 'w-full',
                    isSubmenuOpen(groupIndex, index) ? parentOpen : linkIdle,
                    showLabels ? 'lg:justify-start' : 'lg:justify-center',
                  ]">
                  <component :is="item.icon" :class="[
                    'h-5 w-5 flex-shrink-0 transition-colors',
                    hasActiveChild(item) ? iconActive : isSubmenuOpen(groupIndex, index) ? iconOpen : iconIdle,
                  ]" />
                  <span v-if="showLabels" class="truncate">{{ item.name }}</span>
                  <ChevronDownIcon v-if="showLabels" :class="[
                    'ml-auto h-4 w-4 transition-transform duration-200',
                    isSubmenuOpen(groupIndex, index)
                      ? 'rotate-180 text-slate-600 dark:text-slate-300'
                      : 'text-slate-400 dark:text-slate-500',
                  ]" />
                </button>

                <!-- Direct link -->
                <router-link v-else-if="item.path" :to="item.path" @click="closeAllSubmenus"
                  :aria-current="isActive(item.path) ? 'page' : null" :title="!showLabels ? item.name : null" :class="[
                    linkBase,
                    isActive(item.path) ? linkActive : linkIdle,
                    showLabels ? 'lg:justify-start' : 'lg:justify-center',
                  ]">
                  <!-- Active rail -->
                  <span v-if="isActive(item.path)"
                    class="absolute left-0 top-2 bottom-2 w-[3px] rounded-r-full bg-amber-500 dark:bg-amber-400"
                    aria-hidden="true"></span>
                  <component :is="item.icon"
                    :class="['h-5 w-5 flex-shrink-0 transition-colors', isActive(item.path) ? iconActive : iconIdle]" />
                  <span v-if="showLabels" class="truncate">{{ item.name }}</span>
                </router-link>

                <!-- Submenu -->
                <transition name="submenu" @enter="onEnter" @after-enter="clearHeight" @before-leave="onBeforeLeave"
                  @leave="onLeave" @after-leave="clearHeight">
                  <div v-if="item.subItems" v-show="isSubmenuOpen(groupIndex, index) && showLabels"
                    class="overflow-hidden">
                    <ul class="mt-1 mb-1 ml-[22px] space-y-0.5 border-l border-[#E7E3D6] pl-4 dark:border-white/10">
                      <li v-for="subItem in item.subItems" :key="subItem.name">
                        <router-link :to="subItem.path" :aria-current="isActive(subItem.path) ? 'page' : null" :class="[
                          'relative block rounded-md px-3 py-2 text-[13px] transition-colors', focusRing,
                          isActive(subItem.path) ? subActive : subIdle,
                        ]">
                          <!-- Node on the tree line for the current page -->
                          <span v-if="isActive(subItem.path)"
                            class="absolute -left-[19px] top-1/2 h-1.5 w-1.5 -translate-y-1/2 rounded-full bg-amber-500 ring-4 ring-white dark:bg-amber-400 dark:ring-[#0A1330]"
                            aria-hidden="true"></span>
                          {{ subItem.name }}
                        </router-link>
                      </li>
                    </ul>
                  </div>
                </transition>

              </li>
            </ul>
          </section>
        </div>
      </nav>
    </div>

    <!-- Account footer -->
    <div v-if="authStore.user" :class="[
      'flex flex-shrink-0 items-center gap-3 border-t border-[#E7E3D6] px-5 py-4 dark:border-white/5',
      showLabels ? 'justify-start' : 'lg:justify-center',
    ]">
      <div
        class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-full bg-[#0F1B3D] text-sm font-semibold text-amber-300 dark:bg-amber-400/15 dark:ring-1 dark:ring-amber-400/30">
        {{ userInitial }}
      </div>
      <div v-if="showLabels" class="min-w-0 leading-tight">
        <p class="truncate text-sm font-medium text-[#0F1B3D] dark:text-white">{{ userName }}</p>
        <p class="truncate text-xs capitalize text-slate-500">{{ authStore.user?.role }}</p>
      </div>
    </div>
  </aside>
</template>

<script setup>
import { computed, ref, watch } from "vue";
import { useRoute } from "vue-router";
import { useAuthStore } from "@/stores/authStore";
import {
  GridIcon,
  UserCircleIcon,
  PieChartIcon,
  ChevronDownIcon,
  BoxCubeIcon,
  ListIcon,
  TableIcon,
  DocsIcon,
  PageIcon,
  SettingsIcon,
} from "../../icons";
import { useSidebar } from "@/composables/useSidebar";

const route = useRoute();
const authStore = useAuthStore();
const isAdmin = computed(() => authStore.user?.role === "admin");

const { isExpanded, isMobileOpen, isHovered, openSubmenu } = useSidebar();

// Labels are visible whenever the sidebar is wide
const showLabels = computed(() => isExpanded.value || isHovered.value || isMobileOpen.value);

// Account footer
const userName = computed(() => authStore.user?.name || authStore.user?.email || "Account");
const userInitial = computed(() => userName.value.trim().charAt(0).toUpperCase());

// ============================================================
// STYLE TOKENS (light + dark in one place)
// ============================================================
const focusRing =
  "outline-none focus-visible:ring-2 focus-visible:ring-amber-500/70 dark:focus-visible:ring-amber-400/70";

const linkBase =
  "group relative flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition-colors " + focusRing;

const linkActive = "bg-[#F1EEE4] text-[#0F1B3D] dark:bg-white/[0.08] dark:text-white";
const linkIdle =
  "text-slate-600 hover:bg-[#F6F4EE] hover:text-[#0F1B3D] dark:text-slate-300 dark:hover:bg-white/[0.05] dark:hover:text-white";
const parentOpen = "bg-[#F6F4EE] text-[#0F1B3D] dark:bg-white/[0.05] dark:text-white";

const iconActive = "text-amber-600 dark:text-amber-400";
const iconOpen = "text-[#0F1B3D] dark:text-white";
const iconIdle =
  "text-slate-400 group-hover:text-[#0F1B3D] dark:text-slate-400 dark:group-hover:text-white";

const subActive = "bg-[#F1EEE4] font-medium text-[#0F1B3D] dark:bg-white/[0.07] dark:text-white";
const subIdle =
  "text-slate-500 hover:bg-[#F6F4EE] hover:text-[#0F1B3D] dark:text-slate-400 dark:hover:bg-white/[0.04] dark:hover:text-white";

// ============================================================
// MENU GROUPS
// ============================================================
const menuGroups = [
  {
    title: "Overview",
    items: [
      { icon: GridIcon, name: "Dashboard", path: "/admin/dashboard", adminOnly: true },
      { icon: BoxCubeIcon, name: "My Shipments", path: "/my-shipments", userOnly: true },
    ],
  },
  {
    title: "Logistics",
    items: [
      { icon: BoxCubeIcon, name: "Shipments", path: "/admin/shipments", adminOnly: true },
      { icon: ListIcon, name: "Consolidations", path: "/admin/consolidations", adminOnly: true },
    ],
  },
  {
    title: "Finance",
    items: [
      {
        icon: TableIcon,
        name: "Financial Statement",
        subItems: [
          { name: 'Business Settings', path: '/admin/business-settings' },
          { name: "Chart of Accounts", path: "/admin/accounts" },
          { name: "Vouchers", path: "/admin/vouchers" },
          { name: "Approval Screen", path: "/admin/vouchers/approval" },
          { name: "General Journal", path: "/admin/journal" },
          { name: "Ledger", path: "/admin/ledger" },
          { name: "Trial Balance", path: "/admin/trial-balance" },
        ],
        adminOnly: true,
      },
      {
        icon: PieChartIcon,
        name: "P&L",
        subItems: [
          { name: "Since Inception", path: "/admin/pandl/since-inception" },
          { name: "Annual", path: "/admin/pandl/yearly" },
          { name: "Quarterly", path: "/admin/pandl/quarterly" },
          { name: "Monthly", path: "/admin/pandl/monthly" },
          { name: "Balance Sheet", path: "/admin/pandl/balance-sheet" },
        ],
        adminOnly: true,
      },
      // ✅ NEW: Owners & Shareholders
      {
        icon: UserCircleIcon,
        name: "Owners & Shareholders",
        path: "/admin/owners",
        adminOnly: true,
      },
      { icon: DocsIcon, name: "Invoices", path: "/admin/invoices", adminOnly: true },
      { icon: UserCircleIcon, name: "Debtors", path: "/admin/debtors", adminOnly: true },
    ],
  },
  {
    title: "Frontend Settings",
    items: [
      {
        icon: SettingsIcon,
        name: "Directory & Setup",
        adminOnly: true,
        subItems: [
          { name: "Users", path: "/admin/users" },
          { name: "Cities", path: "/admin/cities" },
          { name: "Shipment Statuses", path: "/admin/shipment-statuses" },
          { name: "Warehouses", path: "/admin/warehouses" },
          { name: "International Couriers", path: "/admin/international-couriers" },
          { name: "Local Couriers", path: "/admin/local-couriers" },
          { name: "Payment Methods", path: "/admin/payment-methods" },
          { name: "Shopping Sites", path: "/admin/sites" },
        ],
      },
      {
        icon: PageIcon,
        name: "Landing Pages",
        adminOnly: true,
        subItems: [
          { name: "Hero Slides", path: "/admin/hero-slides" },
          { name: "About Sections", path: "/admin/about-sections" },
          { name: "Services", path: "/admin/services" },
          { name: "Testimonials", path: "/admin/testimonials" },
          { name: "Team Members", path: "/admin/team-members" },
          { name: "Pricing Plans", path: "/admin/pricing-plans" },
          { name: "FAQs", path: "/admin/faqs" },
          { name: "Blog Posts", path: "/admin/blog-posts" },
          { name: "Why Us Sections", path: "/admin/why-us-sections" },
          { name: "Contact Sections", path: "/admin/contact-sections" },
          { name: "Footer Sections", path: "/admin/footer-sections" },
          { name: "Statistics", path: "/admin/stats" },
          { name: "Quote Requests", path: "/admin/quote-requests" },
          { name: "Prohibited Items", path: "/admin/prohibited-items" },
        ],
      },
      {
        icon: SettingsIcon,
        name: "System",
        adminOnly: true,
        subItems: [{ name: "Page Settings", path: "/admin/pages" }],
      },
    ],
  },
];

const filteredMenuGroups = computed(() =>
  menuGroups
    .map((group) => ({
      ...group,
      items: group.items.filter((item) => {
        if (item.adminOnly && !isAdmin.value) return false;
        if (item.userOnly && isAdmin.value) return false;
        return true;
      }),
    }))
    .filter((group) => group.items.length > 0)
);

const isActive = (path) => route.path === path;

const hasActiveChild = (item) => !!item.subItems?.some((sub) => isActive(sub.path));

// Submenus the user has closed on purpose. Needed because a menu that holds the
// current page would otherwise always re-open itself and could never be closed.
// Cleared on every navigation, so landing on a page re-opens its parent.
const closedByUser = ref([]);

watch(
  () => route.path,
  () => {
    closedByUser.value = [];
  }
);

const keyOf = (groupIndex, itemIndex) => `${groupIndex}-${itemIndex}`;

// Key of the menu that holds the current page (if any)
const activeParentKey = computed(() => {
  for (let g = 0; g < menuGroups.length; g++) {
    for (let i = 0; i < menuGroups[g].items.length; i++) {
      if (hasActiveChild(menuGroups[g].items[i])) return keyOf(g, i);
    }
  }
  return null;
});

// Open when toggled, or when it holds the current page, unless the user closed it
const isSubmenuOpen = (groupIndex, itemIndex) => {
  const key = keyOf(groupIndex, itemIndex);
  if (closedByUser.value.includes(key)) return false;
  return openSubmenu.value === key || activeParentKey.value === key;
};

// Accordion: open one, close the others. Click an open one to close it,
// including the one that holds the current page.
const toggleSubmenu = (groupIndex, itemIndex) => {
  const key = keyOf(groupIndex, itemIndex);

  if (isSubmenuOpen(groupIndex, itemIndex)) {
    openSubmenu.value = null;
    if (!closedByUser.value.includes(key)) closedByUser.value.push(key);
    return;
  }

  openSubmenu.value = key;
  closedByUser.value = closedByUser.value.filter((k) => k !== key);
  // Opening another menu closes the one holding the current page
  const active = activeParentKey.value;
  if (active && active !== key && !closedByUser.value.includes(active)) {
    closedByUser.value.push(active);
  }
};

// Close all submenus when a direct link is clicked
const closeAllSubmenus = () => {
  openSubmenu.value = null;
};

// Height transitions for the submenu
const onEnter = (el) => {
  el.style.height = "0px";
  el.offsetHeight; // force reflow
  el.style.height = el.scrollHeight + "px";
};

const onBeforeLeave = (el) => {
  el.style.height = el.scrollHeight + "px";
};

const onLeave = (el) => {
  el.offsetHeight; // force reflow
  el.style.height = "0px";
};

const clearHeight = (el) => {
  el.style.height = "";
};
</script>

<style scoped>
/* Submenu open / close */
.submenu-enter-active,
.submenu-leave-active {
  transition: height 0.22s ease, opacity 0.22s ease;
  overflow: hidden;
}

.submenu-enter-from,
.submenu-leave-to {
  opacity: 0;
}

/* Scrollbar: only inside the menu area */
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

@media (prefers-reduced-motion: reduce) {

  .submenu-enter-active,
  .submenu-leave-active {
    transition: none;
  }
}
</style>
