<template>
  <Teleport to="body">
    <div class="fixed inset-0 z-50 overflow-y-auto p-4 sm:p-6 md:p-20" @click.self="$emit('close')">
      <div class="fixed inset-0 bg-black/50 backdrop-blur-sm" @click="$emit('close')" />

      <div class="relative mx-auto max-w-xl bg-white dark:bg-gray-900 rounded-2xl shadow-2xl ring-1 ring-gray-200 dark:ring-gray-800">
        <!-- Search Input -->
        <div class="flex items-center gap-3 px-4 py-3 border-b border-gray-200 dark:border-gray-800">
          <MagnifyingGlassIcon class="w-5 h-5 text-gray-400 shrink-0" />
          <input
            ref="inputRef"
            v-model="query"
            type="text"
            placeholder="Rechercher une page, une action..."
            class="flex-1 bg-transparent text-gray-900 dark:text-white placeholder-gray-400 outline-none text-sm"
            @keydown.down.prevent="selectNext"
            @keydown.up.prevent="selectPrev"
            @keydown.enter.prevent="selectCurrent"
          />
          <kbd class="text-xs text-gray-400 border border-gray-200 dark:border-gray-700 rounded px-1.5 py-0.5">ESC</kbd>
        </div>

        <!-- Results -->
        <div class="max-h-80 overflow-y-auto py-2">
          <div v-if="filteredItems.length === 0" class="px-4 py-8 text-center text-sm text-gray-400">
            Aucun résultat pour "{{ query }}"
          </div>

          <button
            v-for="(item, index) in filteredItems"
            :key="item.label"
            @click="navigate(item)"
            @mouseenter="selected = index"
            class="w-full flex items-center gap-3 px-4 py-2.5 text-left transition-colors"
            :class="selected === index
              ? 'bg-primary-50 dark:bg-primary-900/30 text-primary-700 dark:text-primary-400'
              : 'text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800'"
          >
            <component :is="item.icon" class="w-4 h-4 shrink-0" />
            <div class="flex-1 min-w-0">
              <p class="text-sm font-medium truncate">{{ item.label }}</p>
              <p v-if="item.group" class="text-xs text-gray-400 truncate">{{ item.group }}</p>
            </div>
            <ArrowRightIcon v-if="selected === index" class="w-4 h-4 shrink-0 text-primary-500" />
          </button>
        </div>

        <!-- Footer -->
        <div class="px-4 py-2 border-t border-gray-200 dark:border-gray-800 flex items-center gap-4 text-xs text-gray-400">
          <span class="flex items-center gap-1"><kbd class="border border-gray-200 dark:border-gray-700 rounded px-1">↑↓</kbd> naviguer</span>
          <span class="flex items-center gap-1"><kbd class="border border-gray-200 dark:border-gray-700 rounded px-1">↵</kbd> sélectionner</span>
        </div>
      </div>
    </div>
  </Teleport>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { router } from '@inertiajs/vue3'
import {
  MagnifyingGlassIcon, ArrowRightIcon,
  HomeIcon, AcademicCapIcon, UserGroupIcon, CalendarDaysIcon,
  BanknotesIcon, BuildingLibraryIcon, Cog6ToothIcon, ChartBarIcon,
} from '@heroicons/vue/24/outline'

const emit = defineEmits(['close'])
const inputRef = ref(null)
const query = ref('')
const selected = ref(0)

const allItems = [
  { label: 'Tableau de bord', route: 'dashboard', icon: HomeIcon, group: 'Navigation' },
  { label: 'Établissement', route: 'parametrage.etablissement.edit', icon: BuildingLibraryIcon, group: 'Paramétrage' },
  { label: 'Années scolaires', route: 'parametrage.annees-scolaires.index', icon: CalendarDaysIcon, group: 'Paramétrage' },
  { label: 'Cycles', route: 'parametrage.cycles.index', icon: AcademicCapIcon, group: 'Paramétrage' },
  { label: 'Niveaux', route: 'parametrage.niveaux.index', icon: AcademicCapIcon, group: 'Paramétrage' },
  { label: 'Classes', route: 'parametrage.classes.index', icon: UserGroupIcon, group: 'Paramétrage' },
  { label: 'Salles', route: 'parametrage.salles.index', icon: BuildingLibraryIcon, group: 'Paramétrage' },
]

const filteredItems = computed(() => {
  if (!query.value) return allItems
  const q = query.value.toLowerCase()
  return allItems.filter(item =>
    item.label.toLowerCase().includes(q) || item.group?.toLowerCase().includes(q)
  )
})

const selectNext = () => {
  if (selected.value < filteredItems.value.length - 1) selected.value++
}

const selectPrev = () => {
  if (selected.value > 0) selected.value--
}

const selectCurrent = () => {
  if (filteredItems.value[selected.value]) {
    navigate(filteredItems.value[selected.value])
  }
}

const navigate = (item) => {
  try {
    router.visit(route(item.route))
    emit('close')
  } catch {}
}

onMounted(() => {
  inputRef.value?.focus()
})
</script>
