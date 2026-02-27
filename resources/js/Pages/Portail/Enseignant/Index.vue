<template>
  <Head title="Mon portail enseignant" />
  <AppLayout title="Mon portail">
    <div class="p-6 space-y-6">

      <!-- Header -->
      <div class="flex items-start justify-between">
        <div>
          <h1 class="text-2xl font-bold text-gray-900 dark:text-white">
            Bonjour, {{ enseignant?.prenom ?? $page.props.auth.user?.prenom }} 👋
          </h1>
          <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
            <span v-if="anneeActive">Année scolaire : <span class="font-medium text-primary-600">{{ anneeActive.code }}</span></span>
            <span v-else class="text-yellow-600">Aucune année scolaire active</span>
          </p>
        </div>
      </div>

      <!-- Stats -->
      <div class="grid grid-cols-2 md:grid-cols-2 gap-4">
        <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-5 flex items-center gap-4">
          <div class="w-10 h-10 rounded-xl bg-primary-100 dark:bg-primary-900/40 flex items-center justify-center">
            <UserGroupIcon class="w-5 h-5 text-primary-600 dark:text-primary-400" />
          </div>
          <div>
            <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ stats.nb_classes }}</p>
            <p class="text-xs text-gray-500 dark:text-gray-400">Classes</p>
          </div>
        </div>
        <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-5 flex items-center gap-4">
          <div class="w-10 h-10 rounded-xl bg-blue-100 dark:bg-blue-900/40 flex items-center justify-center">
            <AcademicCapIcon class="w-5 h-5 text-blue-600 dark:text-blue-400" />
          </div>
          <div>
            <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ stats.nb_eleves }}</p>
            <p class="text-xs text-gray-500 dark:text-gray-400">Élèves</p>
          </div>
        </div>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

        <!-- Affectations -->
        <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">
          <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-800 flex items-center gap-2">
            <CalendarDaysIcon class="w-4 h-4 text-primary-500" />
            <h2 class="text-sm font-semibold text-gray-900 dark:text-white">Mes affectations</h2>
          </div>
          <div class="divide-y divide-gray-100 dark:divide-gray-800">
            <p v-if="affectations.length === 0" class="px-5 py-6 text-sm text-gray-400 text-center">Aucune affectation cette année</p>
            <Link
              v-for="a in affectations"
              :key="a.id"
              :href="route('portail.enseignant.classe.eleves', a.classe_id)"
              class="flex items-center justify-between px-5 py-3 hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors"
            >
              <div>
                <p class="text-sm font-medium text-gray-900 dark:text-white">{{ a.matiere?.libelle }}</p>
                <p class="text-xs text-gray-500 dark:text-gray-400">{{ a.classe?.libelle }}</p>
              </div>
              <ChevronRightIcon class="w-4 h-4 text-gray-300 dark:text-gray-600" />
            </Link>
          </div>
        </div>

        <!-- Évaluations en attente -->
        <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">
          <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-800 flex items-center gap-2">
            <ClipboardDocumentListIcon class="w-4 h-4 text-orange-500" />
            <h2 class="text-sm font-semibold text-gray-900 dark:text-white">Évaluations en attente</h2>
            <span v-if="evaluationsPending.length > 0" class="ml-auto text-xs bg-orange-100 text-orange-700 dark:bg-orange-900/30 dark:text-orange-400 px-1.5 py-0.5 rounded-full font-medium">
              {{ evaluationsPending.length }}
            </span>
          </div>
          <div class="divide-y divide-gray-100 dark:divide-gray-800">
            <p v-if="evaluationsPending.length === 0" class="px-5 py-6 text-sm text-gray-400 text-center">Aucune évaluation en attente</p>
            <Link
              v-for="e in evaluationsPending"
              :key="e.id"
              :href="route('portail.enseignant.evaluation.notes', e.id)"
              class="flex items-center justify-between px-5 py-3 hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors"
            >
              <div class="min-w-0">
                <p class="text-sm font-medium text-gray-900 dark:text-white truncate">{{ e.libelle }}</p>
                <p class="text-xs text-gray-500 dark:text-gray-400">{{ e.classe?.libelle }} · {{ e.matiere?.libelle }}</p>
              </div>
              <span class="ml-3 text-xs px-1.5 py-0.5 rounded font-medium shrink-0"
                :class="e.statut === 'brouillon'
                  ? 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400'
                  : 'bg-yellow-100 text-yellow-700 dark:bg-yellow-900/30 dark:text-yellow-400'"
              >
                {{ e.statut === 'brouillon' ? 'Brouillon' : 'Soumis' }}
              </span>
            </Link>
          </div>
        </div>

      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { Head, Link } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import {
  AcademicCapIcon, UserGroupIcon, CalendarDaysIcon,
  ClipboardDocumentListIcon, ChevronRightIcon,
} from '@heroicons/vue/24/outline'

defineProps({
  enseignant:          Object,
  anneeActive:         Object,
  affectations:        { type: Array, default: () => [] },
  evaluationsPending:  { type: Array, default: () => [] },
  stats:               { type: Object, default: () => ({ nb_classes: 0, nb_eleves: 0 }) },
})
</script>
