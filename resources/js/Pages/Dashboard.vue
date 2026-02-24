<template>
  <Head title="Tableau de bord" />
  <AppLayout title="Tableau de bord">
    <div class="p-6 space-y-6">
      <!-- Header -->
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-2xl font-bold text-gray-900 dark:text-white">
            Bonjour, {{ $page.props.auth.user?.prenom }} 👋
          </h1>
          <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
            <template v-if="anneeActive">
              Année scolaire active : <span class="font-medium text-primary-600">{{ anneeActive.code }}</span>
            </template>
            <template v-else>
              <span class="text-yellow-600">⚠ Aucune année scolaire active.</span>
              <Link :href="route('parametrage.annees-scolaires.index')" class="ml-2 text-primary-600 underline">Activer une année</Link>
            </template>
          </p>
        </div>
        <div class="text-right">
          <p class="text-xs text-gray-400">{{ today }}</p>
        </div>
      </div>

      <!-- KPI Cards -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <KpiCard
          label="Élèves inscrits"
          :value="stats.total_eleves"
          :icon="AcademicCapIcon"
          color="primary"
        />
        <KpiCard
          label="Classes actives"
          :value="stats.total_classes"
          :icon="UserGroupIcon"
          color="blue"
        />
        <KpiCard
          label="Recettes du mois"
          :value="stats.recettes_mois"
          :icon="BanknotesIcon"
          format="currency"
          color="green"
        />
        <KpiCard
          label="Factures impayées"
          :value="stats.impayés"
          :icon="ExclamationTriangleIcon"
          color="red"
        />
      </div>

      <!-- Quick actions -->
      <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-6">
        <h2 class="text-base font-semibold text-gray-900 dark:text-white mb-4">Actions rapides</h2>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
          <Link
            v-for="action in quickActions"
            :key="action.label"
            :href="action.route ? route(action.route) : '#'"
            class="flex flex-col items-center gap-2 p-4 rounded-xl border border-gray-200 dark:border-gray-700 hover:border-primary-300 dark:hover:border-primary-700 hover:bg-primary-50 dark:hover:bg-primary-900/20 transition-all group"
          >
            <div class="w-10 h-10 rounded-xl bg-gray-100 dark:bg-gray-800 group-hover:bg-primary-100 dark:group-hover:bg-primary-900/40 flex items-center justify-center transition-colors">
              <component :is="action.icon" class="w-5 h-5 text-gray-600 dark:text-gray-400 group-hover:text-primary-600 dark:group-hover:text-primary-400 transition-colors" />
            </div>
            <span class="text-xs font-medium text-center text-gray-700 dark:text-gray-300 group-hover:text-primary-700 dark:group-hover:text-primary-400 transition-colors">{{ action.label }}</span>
          </Link>
        </div>
      </div>

      <!-- No year warning -->
      <div v-if="!anneeActive" class="bg-yellow-50 dark:bg-yellow-900/20 border border-yellow-200 dark:border-yellow-800 rounded-2xl p-6">
        <div class="flex items-start gap-4">
          <ExclamationTriangleIcon class="w-6 h-6 text-yellow-600 shrink-0 mt-0.5" />
          <div>
            <h3 class="font-semibold text-yellow-800 dark:text-yellow-300">Aucune année scolaire active</h3>
            <p class="text-sm text-yellow-700 dark:text-yellow-400 mt-1">
              Vous devez activer une année scolaire pour commencer à utiliser l'application.
            </p>
            <Link
              :href="route('parametrage.annees-scolaires.index')"
              class="inline-flex items-center gap-1 mt-3 text-sm font-medium text-yellow-700 dark:text-yellow-300 underline"
            >
              Gérer les années scolaires →
            </Link>
          </div>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { computed } from 'vue'
import AppLayout from '@/Layouts/AppLayout.vue'
import KpiCard from '@/Components/UI/KpiCard.vue'
import { Head, Link } from '@inertiajs/vue3'
import {
  AcademicCapIcon, UserGroupIcon, BanknotesIcon, ExclamationTriangleIcon,
  PlusIcon, CalendarDaysIcon, ClipboardDocumentListIcon, UsersIcon,
  BuildingLibraryIcon,
} from '@heroicons/vue/24/outline'

const props = defineProps({
  stats: { type: Object, default: () => ({}) },
  anneeActive: Object,
})

const today = new Date().toLocaleDateString('fr-FR', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' })

const quickActions = [
  { label: 'Nouvel élève', icon: PlusIcon, route: null },
  { label: 'Classes', icon: UserGroupIcon, route: 'parametrage.classes.index' },
  { label: 'Emploi du temps', icon: CalendarDaysIcon, route: null },
  { label: 'Évaluations', icon: ClipboardDocumentListIcon, route: null },
  { label: 'Paiements', icon: BanknotesIcon, route: null },
  { label: 'Enseignants', icon: UsersIcon, route: null },
  { label: 'Paramétrage', icon: BuildingLibraryIcon, route: 'parametrage.etablissement.edit' },
  { label: 'Années scolaires', icon: CalendarDaysIcon, route: 'parametrage.annees-scolaires.index' },
]
</script>
