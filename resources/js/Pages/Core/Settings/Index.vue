<template>
  <Head title="Paramètres" />

  <AppLayout title="Paramètres">
    <div class="p-6 space-y-6">
      <div>
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Paramètres</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
          Point d'entrée central vers les écrans de paramétrage de l'établissement.
        </p>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4">
        <Link
          v-for="item in items"
          :key="item.route"
          :href="route(item.route)"
          class="rounded-xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 p-4 hover:border-primary-300 dark:hover:border-primary-700 hover:bg-primary-50/40 dark:hover:bg-primary-900/10 transition-colors"
        >
          <div class="flex items-start gap-3">
            <component :is="item.icon" class="w-5 h-5 mt-0.5 text-primary-600 dark:text-primary-400 shrink-0" />
            <div class="min-w-0">
              <h2 class="text-sm font-semibold text-gray-900 dark:text-white">{{ item.label }}</h2>
              <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">{{ item.description }}</p>
            </div>
          </div>
        </Link>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import AppLayout from '@/Layouts/AppLayout.vue'
import { Head, Link } from '@inertiajs/vue3'
import {
  AcademicCapIcon,
  BanknotesIcon,
  BuildingLibraryIcon,
  CalendarDaysIcon,
  ClipboardDocumentListIcon,
  UserGroupIcon,
} from '@heroicons/vue/24/outline'

const items = [
  { label: 'Établissement', route: 'parametrage.etablissement.edit', icon: BuildingLibraryIcon, description: 'Identité, contacts, devise, signataires.' },
  { label: 'Années scolaires', route: 'parametrage.annees-scolaires.index', icon: CalendarDaysIcon, description: 'Créer, activer et clôturer les années.' },
  { label: 'Cycles', route: 'parametrage.cycles.index', icon: AcademicCapIcon, description: 'Pré-primaire, primaire, secondaire.' },
  { label: 'Niveaux', route: 'parametrage.niveaux.index', icon: AcademicCapIcon, description: 'Niveaux académiques et ordre d’affichage.' },
  { label: 'Classes', route: 'parametrage.classes.index', icon: UserGroupIcon, description: 'Classes par année, niveau et prof principal.' },
  { label: 'Salles', route: 'parametrage.salles.index', icon: BuildingLibraryIcon, description: 'Salles, capacités et types.' },
  { label: 'Matières', route: 'parametrage.matieres.index', icon: AcademicCapIcon, description: 'Catalogue matières et types.' },
  { label: 'Périodes', route: 'parametrage.periodes.index', icon: CalendarDaysIcon, description: 'Trimestres / semestres et activation.' },
  { label: 'Types d’évaluation', route: 'parametrage.types-evaluation.index', icon: ClipboardDocumentListIcon, description: 'Barèmes, poids et minimums.' },
  { label: 'Frais scolaires', route: 'parametrage.frais.index', icon: BanknotesIcon, description: 'Catalogue des frais et périodicités.' },
  { label: 'Tarifications', route: 'parametrage.tarifications.index', icon: BanknotesIcon, description: 'Montants par année / niveau / classe.' },
  { label: 'Créneaux EDT', route: 'parametrage.creneaux.index', icon: CalendarDaysIcon, description: 'Plages horaires pour emplois du temps.' },
]
</script>
