<template>
  <div class="flex h-screen bg-gray-50 dark:bg-gray-950 overflow-hidden" :class="{ dark: isDark }">
    <!-- Sidebar Overlay (mobile) -->
    <Transition name="fade">
      <div
        v-if="sidebarOpen && isMobile"
        class="fixed inset-0 z-20 bg-black/50 backdrop-blur-sm"
        @click="sidebarOpen = false"
      />
    </Transition>

    <!-- Sidebar -->
    <Transition name="slide">
      <aside
        v-show="sidebarOpen || !isMobile"
        class="fixed inset-y-0 left-0 z-30 flex flex-col bg-white dark:bg-gray-900 border-r border-gray-200 dark:border-gray-800 shadow-xl transition-all duration-300"
        :class="sidebarCollapsed && !isMobile ? 'w-16' : 'w-64'"
      >
        <!-- Logo -->
        <div class="flex items-center h-16 px-4 border-b border-gray-200 dark:border-gray-800 shrink-0">
          <div class="flex items-center gap-3 min-w-0">
            <div class="flex items-center justify-center w-9 h-9 rounded-xl bg-primary-600 text-white font-bold text-sm shrink-0">
              K
            </div>
            <Transition name="fade">
              <div v-show="!sidebarCollapsed || isMobile" class="min-w-0">
                <p class="text-sm font-semibold text-gray-900 dark:text-white truncate">Kelasi School</p>
                <p v-if="$page.props.activeYear" class="text-xs text-gray-500 dark:text-gray-400 truncate">
                  {{ $page.props.activeYear.code }}
                </p>
              </div>
            </Transition>
          </div>
        </div>

        <!-- Nav -->
        <nav class="flex-1 overflow-y-auto py-4 px-2 space-y-1">
          <template v-for="group in navGroups" :key="group.label">
            <p
              v-if="!sidebarCollapsed || isMobile"
              class="px-3 pt-3 pb-1 text-xs font-semibold uppercase tracking-wider text-gray-400 dark:text-gray-500"
            >
              {{ group.label }}
            </p>
            <NavItem
              v-for="item in group.items"
              :key="item.route"
              :item="item"
              :collapsed="sidebarCollapsed && !isMobile"
            />
          </template>
        </nav>

        <!-- User info -->
        <div class="shrink-0 border-t border-gray-200 dark:border-gray-800 p-3">
          <div class="flex items-center gap-3">
            <div class="w-8 h-8 rounded-full bg-primary-100 dark:bg-primary-900 flex items-center justify-center text-primary-700 dark:text-primary-300 text-xs font-bold shrink-0">
              {{ userInitials }}
            </div>
            <Transition name="fade">
              <div v-show="!sidebarCollapsed || isMobile" class="min-w-0 flex-1">
                <p class="text-sm font-medium text-gray-900 dark:text-white truncate">
                  {{ $page.props.auth.user?.prenom }} {{ $page.props.auth.user?.nom }}
                </p>
                <p class="text-xs text-gray-500 dark:text-gray-400 truncate">
                  {{ primaryRole }}
                </p>
              </div>
            </Transition>
            <Transition name="fade">
              <button
                v-show="!sidebarCollapsed || isMobile"
                @click="logout"
                class="p-1.5 text-gray-400 hover:text-red-500 rounded-lg hover:bg-red-50 dark:hover:bg-red-900/20 transition-colors"
                title="Déconnexion"
              >
                <ArrowRightOnRectangleIcon class="w-4 h-4" />
              </button>
            </Transition>
          </div>
        </div>
      </aside>
    </Transition>

    <!-- Main -->
    <div
      class="flex flex-col flex-1 min-w-0 transition-all duration-300"
      :class="sidebarOpen || !isMobile
        ? (sidebarCollapsed && !isMobile ? 'ml-16' : 'ml-64')
        : 'ml-0'"
    >
      <!-- Topbar -->
      <header class="h-16 flex items-center gap-4 px-4 bg-white dark:bg-gray-900 border-b border-gray-200 dark:border-gray-800 shrink-0 z-10">
        <!-- Sidebar toggle -->
        <button
          @click="toggleSidebar"
          class="p-2 rounded-lg text-gray-500 hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors"
        >
          <Bars3Icon class="w-5 h-5" />
        </button>

        <!-- Breadcrumbs -->
        <div class="hidden md:flex items-center gap-1 text-sm text-gray-500 dark:text-gray-400 min-w-0 flex-1">
          <slot name="breadcrumbs">
            <span class="text-gray-900 dark:text-white font-medium">{{ pageTitle }}</span>
          </slot>
        </div>

        <!-- Search (Ctrl+K) -->
        <button
          @click="commandPaletteOpen = true"
          class="hidden md:flex items-center gap-2 px-3 py-1.5 text-sm text-gray-400 bg-gray-100 dark:bg-gray-800 hover:bg-gray-200 dark:hover:bg-gray-700 rounded-lg transition-colors border border-gray-200 dark:border-gray-700"
        >
          <MagnifyingGlassIcon class="w-4 h-4" />
          <span>Rechercher...</span>
          <kbd class="hidden lg:inline text-xs bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded px-1.5 py-0.5">⌘K</kbd>
        </button>

        <!-- Actions -->
        <div class="flex items-center gap-2">
          <!-- Notifications -->
          <div class="relative" ref="notifRef">
            <button
              @click="showNotifs = !showNotifs"
              class="p-2 rounded-lg text-gray-500 hover:bg-gray-100 dark:hover:bg-gray-800 relative transition-colors"
            >
              <BellIcon class="w-5 h-5" />
              <span
                v-if="unreadCount > 0"
                class="absolute top-1 right-1 min-w-[16px] h-4 px-0.5 bg-red-500 text-white text-[10px] font-bold rounded-full flex items-center justify-center leading-none"
              >
                {{ unreadCount > 9 ? '9+' : unreadCount }}
              </span>
            </button>

            <!-- Notifications dropdown -->
            <Transition name="fade">
              <div
                v-if="showNotifs"
                class="absolute right-0 top-12 w-80 bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-xl z-50 overflow-hidden"
              >
                <div class="px-4 py-3 border-b border-gray-100 dark:border-gray-800 flex items-center justify-between">
                  <p class="text-sm font-semibold text-gray-900 dark:text-white">Notifications</p>
                  <button
                    v-if="unreadCount > 0"
                    @click="markAllRead"
                    class="text-xs text-primary-600 dark:text-primary-400 hover:underline"
                  >
                    Tout marquer lu
                  </button>
                </div>

                <div v-if="recentNotifs.length === 0" class="px-4 py-6 text-center text-sm text-gray-400">
                  Aucune notification
                </div>

                <ul v-else class="divide-y divide-gray-100 dark:divide-gray-800 max-h-72 overflow-y-auto">
                  <li
                    v-for="n in recentNotifs"
                    :key="n.id"
                    @click="handleNotifClick(n)"
                    class="flex items-start gap-3 px-4 py-3 hover:bg-gray-50 dark:hover:bg-gray-800 cursor-pointer transition-colors"
                  >
                    <span
                      class="mt-1.5 w-2 h-2 rounded-full shrink-0"
                      :class="isUnread(n) ? 'bg-primary-500' : 'bg-transparent'"
                    />
                    <div class="min-w-0 flex-1">
                      <p class="text-sm font-medium text-gray-900 dark:text-white truncate">{{ n.titre }}</p>
                      <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5 line-clamp-2">{{ n.message }}</p>
                      <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">{{ timeAgo(n.created_at) }}</p>
                    </div>
                  </li>
                </ul>

                <div class="px-4 py-2.5 border-t border-gray-100 dark:border-gray-800 text-center">
                  <button
                    @click="goToNotifications"
                    class="text-xs text-primary-600 dark:text-primary-400 hover:underline"
                  >
                    Voir toutes les notifications
                  </button>
                </div>
              </div>
            </Transition>
          </div>

          <!-- Dark mode -->
          <button
            @click="toggleDark"
            class="p-2 rounded-lg text-gray-500 hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors"
          >
            <SunIcon v-if="isDark" class="w-5 h-5" />
            <MoonIcon v-else class="w-5 h-5" />
          </button>
        </div>
      </header>

      <!-- Page Content -->
      <main class="flex-1 overflow-y-auto">
        <!-- Flash messages -->
        <FlashMessages />

        <slot />
      </main>
    </div>

    <!-- Command Palette -->
    <CommandPalette v-if="commandPaletteOpen" @close="commandPaletteOpen = false" />
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import NavItem from '@/Components/Navigation/NavItem.vue'
import CommandPalette from '@/Components/Navigation/CommandPalette.vue'
import FlashMessages from '@/Components/UI/FlashMessages.vue'
import {
  Bars3Icon, MagnifyingGlassIcon, BellIcon, SunIcon, MoonIcon,
  ArrowRightOnRectangleIcon,
  HomeIcon, Cog6ToothIcon, AcademicCapIcon, UserGroupIcon,
  ClipboardDocumentListIcon, BanknotesIcon, CalendarDaysIcon,
  ChartBarIcon, BuildingLibraryIcon, UsersIcon, ClockIcon,
  DocumentTextIcon, InboxIcon,
} from '@heroicons/vue/24/outline'

const props = defineProps({ title: String })

const page = usePage()
const isDark = ref(localStorage.getItem('kelasi-theme') === 'dark')
const sidebarOpen = ref(true)
const sidebarCollapsed = ref(localStorage.getItem('kelasi-sidebar') === 'collapsed')
const commandPaletteOpen = ref(false)
const isMobile = ref(window.innerWidth < 768)
const showNotifs = ref(false)
const notifRef = ref(null)

const pageTitle = computed(() => props.title || 'Tableau de bord')
const userPermissions = computed(() => new Set(
  page.props.auth?.user?.permissions
  ?? page.props.auth?.permissions
  ?? []
))

const unreadCount = computed(() => page.props.notifications?.unread_count ?? 0)
const recentNotifs = computed(() => page.props.notifications?.recent ?? [])

const isUnread = (n) => n.statut === 'queued' || n.statut === 'sent'

const timeAgo = (dateStr) => {
  if (!dateStr) return ''
  const diff = Date.now() - new Date(dateStr).getTime()
  const mins = Math.floor(diff / 60000)
  if (mins < 1) return "À l'instant"
  if (mins < 60) return `il y a ${mins} min`
  const hrs = Math.floor(mins / 60)
  if (hrs < 24) return `il y a ${hrs}h`
  return `il y a ${Math.floor(hrs / 24)}j`
}

const handleNotifClick = (n) => {
  showNotifs.value = false
  router.post(route('notifications.read', n.id))
}

const markAllRead = () => {
  showNotifs.value = false
  router.post(route('notifications.read-all'))
}

const goToNotifications = () => {
  showNotifs.value = false
  router.visit(route('notifications.index'))
}

const userInitials = computed(() => {
  const u = page.props.auth?.user
  if (!u) return '?'
  return `${u.prenom?.[0] || ''}${u.nom?.[0] || ''}`.toUpperCase()
})

const primaryRole = computed(() => {
  const roles = page.props.auth?.user?.roles
  if (!roles?.length) return 'Utilisateur'
  const roleLabels = {
    super_admin: 'Super Administrateur',
    direction: 'Direction',
    secretariat: 'Secrétariat',
    comptable: 'Comptable',
    enseignant: 'Enseignant',
    surveillant_general: 'Surveillant Général',
    parent: 'Parent',
    eleve: 'Élève',
  }
  return roleLabels[roles[0]] || roles[0]
})

const isParent = computed(() => page.props.auth?.user?.roles?.includes('parent'))
const isEleve  = computed(() => page.props.auth?.user?.roles?.includes('eleve'))
const isEnseignantOnly = computed(() => {
  const roles = page.props.auth?.user?.roles ?? []
  return roles.includes('enseignant') && !roles.some(r => ['direction', 'super_admin', 'secretariat'].includes(r))
})

const staticNavGroups = [
  {
    label: 'Principal',
    items: [
      { label: 'Tableau de bord', route: 'dashboard', icon: HomeIcon },
      { label: 'Notifications',   route: 'notifications.index', icon: InboxIcon },
    ],
  },
  {
    label: 'Académique',
    items: [
      { label: 'Élèves',          route: 'eleves.index',       icon: AcademicCapIcon },
      { label: 'Parents & Tuteurs', route: 'parents.index',    icon: UsersIcon },
      { label: 'Enseignants',     route: 'enseignants.index',  icon: UserGroupIcon },
      { label: 'Absences',        route: 'absences.index',     icon: ClockIcon },
      { label: 'Évaluations',     route: 'evaluations.index',  icon: ClipboardDocumentListIcon },
      { label: 'Bulletins',       route: 'bulletins.index',    icon: DocumentTextIcon },
    ],
  },
  {
    label: 'Organisation',
    items: [
      { label: 'Emplois du temps', route: 'edt.index', icon: CalendarDaysIcon },
    ],
  },
  {
    label: 'Finance',
    items: [
      { label: 'Facturation', route: 'factures.index', icon: BanknotesIcon },
      { label: 'Caisse',      route: 'caisse.index',   icon: BanknotesIcon },
    ],
  },
  {
    label: 'Reporting',
    items: [
      { label: 'Rapports', route: 'rapports.index', icon: ChartBarIcon },
    ],
  },
  {
    label: 'Paramétrage',
    items: [
      { label: 'Établissement',   route: 'parametrage.etablissement.edit',       icon: BuildingLibraryIcon, permission: 'etablissement.edit' },
      { label: 'Années scolaires', route: 'parametrage.annees-scolaires.index',  icon: CalendarDaysIcon, permission: 'annees.view' },
      { label: 'Cycles',          route: 'parametrage.cycles.index',             icon: AcademicCapIcon, permission: 'cycles.view' },
      { label: 'Niveaux',         route: 'parametrage.niveaux.index',            icon: AcademicCapIcon, permission: 'niveaux.view' },
      { label: 'Classes',         route: 'parametrage.classes.index',            icon: UserGroupIcon, permission: 'classes.view' },
      { label: 'Salles',          route: 'parametrage.salles.index',             icon: BuildingLibraryIcon, permission: 'salles.view' },
      { label: 'Matières',        route: 'parametrage.matieres.index',           icon: AcademicCapIcon, permission: 'matieres.view' },
      { label: 'Périodes',        route: 'parametrage.periodes.index',           icon: CalendarDaysIcon, permission: 'periodes.view' },
      { label: 'Types d\'éval.',  route: 'parametrage.types-evaluation.index',   icon: ClipboardDocumentListIcon, permission: 'type_evaluations.view' },
      { label: 'Frais scolaires', route: 'parametrage.frais.index',              icon: BanknotesIcon, permission: 'frais.view' },
      { label: 'Tarifications',   route: 'parametrage.tarifications.index',      icon: BanknotesIcon, permission: 'frais.view' },
      { label: 'Créneaux EDT',    route: 'parametrage.creneaux.index',           icon: CalendarDaysIcon, permission: 'edt.view' },
      { label: 'Paramètres',      route: 'parametrage.settings',                 icon: Cog6ToothIcon, permission: 'etablissement.edit' },
    ],
  },
]

const filterNavItems = (items) =>
  items.filter((item) => !item.permission || userPermissions.value.has(item.permission))

const visibleStaticNavGroups = computed(() =>
  staticNavGroups
    .map((group) => ({ ...group, items: filterNavItems(group.items) }))
    .filter((group) => group.items.length > 0)
)

const navGroups = computed(() => {
  if (isParent.value) {
    return [{ label: 'Mon espace', items: [
      { label: 'Mon portail', route: 'portail.parent', icon: HomeIcon },
      { label: 'Notifications', route: 'notifications.index', icon: BellIcon },
    ]}]
  }
  if (isEleve.value) {
    return [{ label: 'Mon espace', items: [
      { label: 'Mon portail', route: 'portail.eleve', icon: HomeIcon },
      { label: 'Notifications', route: 'notifications.index', icon: BellIcon },
    ]}]
  }
  if (isEnseignantOnly.value) {
    return [
      { label: 'Mon espace', items: [
        { label: 'Mon portail', route: 'portail.enseignant', icon: HomeIcon },
        { label: 'Évaluations', route: 'evaluations.index', icon: ClipboardDocumentListIcon },
        { label: 'Absences', route: 'absences.index', icon: ClockIcon },
        { label: 'Emplois du temps', route: 'edt.index', icon: CalendarDaysIcon },
        { label: 'Bulletins', route: 'bulletins.index', icon: ClipboardDocumentListIcon },
        { label: 'Notifications', route: 'notifications.index', icon: BellIcon },
      ]},
    ]
  }
  return visibleStaticNavGroups.value
})

const toggleDark = () => {
  isDark.value = !isDark.value
  localStorage.setItem('kelasi-theme', isDark.value ? 'dark' : 'light')
}

const toggleSidebar = () => {
  if (isMobile.value) {
    sidebarOpen.value = !sidebarOpen.value
  } else {
    sidebarCollapsed.value = !sidebarCollapsed.value
    localStorage.setItem('kelasi-sidebar', sidebarCollapsed.value ? 'collapsed' : 'expanded')
  }
}

const logout = () => {
  router.post(route('logout'))
}

const handleResize = () => {
  isMobile.value = window.innerWidth < 768
  if (!isMobile.value) sidebarOpen.value = true
}

const handleKeydown = (e) => {
  if ((e.metaKey || e.ctrlKey) && e.key === 'k') {
    e.preventDefault()
    commandPaletteOpen.value = true
  }
  if (e.key === 'Escape') {
    commandPaletteOpen.value = false
    showNotifs.value = false
  }
}

const handleClickOutside = (e) => {
  if (notifRef.value && !notifRef.value.contains(e.target)) {
    showNotifs.value = false
  }
}

onMounted(() => {
  window.addEventListener('resize', handleResize)
  window.addEventListener('keydown', handleKeydown)
  document.addEventListener('click', handleClickOutside)
  if (isMobile.value) sidebarOpen.value = false
})

onUnmounted(() => {
  window.removeEventListener('resize', handleResize)
  window.removeEventListener('keydown', handleKeydown)
  document.removeEventListener('click', handleClickOutside)
})
</script>
