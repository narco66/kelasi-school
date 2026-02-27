<template>
  <Head :title="`Absences — ${eleve.prenom} ${eleve.nom}`" />
  <AppLayout>
    <div class="max-w-4xl mx-auto px-4 py-8 space-y-6">

      <!-- Breadcrumb -->
      <div class="flex items-center gap-2 text-sm text-gray-500 dark:text-gray-400">
        <Link :href="route('portail.parent.index')" class="hover:text-indigo-600 dark:hover:text-indigo-400">Tableau de bord</Link>
        <ChevronRightIcon class="w-4 h-4" />
        <span class="text-gray-900 dark:text-white font-medium">{{ eleve.prenom }} {{ eleve.nom }}</span>
        <ChevronRightIcon class="w-4 h-4" />
        <span class="text-gray-900 dark:text-white font-medium">Absences</span>
      </div>

      <!-- Header -->
      <div>
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Absences — {{ eleve.prenom }} {{ eleve.nom }}</h1>
      </div>

      <!-- Stats -->
      <div class="grid grid-cols-3 gap-4">
        <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-5 text-center shadow-sm">
          <p class="text-3xl font-bold text-gray-900 dark:text-white">{{ stats.total }}</p>
          <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Total absences</p>
        </div>
        <div class="bg-white dark:bg-gray-900 rounded-2xl border border-green-200 dark:border-green-800 p-5 text-center shadow-sm">
          <p class="text-3xl font-bold text-green-600 dark:text-green-400">{{ stats.justifiees }}</p>
          <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Justifiées</p>
        </div>
        <div class="bg-white dark:bg-gray-900 rounded-2xl border border-red-200 dark:border-red-800 p-5 text-center shadow-sm">
          <p class="text-3xl font-bold text-red-600 dark:text-red-400">{{ stats.injustifiees }}</p>
          <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Non justifiées</p>
        </div>
      </div>

      <!-- Pas d'absences -->
      <div v-if="!absences.length" class="text-center py-12 text-gray-400 dark:text-gray-500">
        <ClockIcon class="w-10 h-10 mx-auto mb-2 opacity-40" />
        <p class="text-sm">Aucune absence enregistrée.</p>
      </div>

      <!-- Table absences -->
      <div v-else class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 overflow-hidden shadow-sm">
        <table class="w-full text-sm">
          <thead class="bg-gray-50 dark:bg-gray-800">
            <tr>
              <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Date</th>
              <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Type</th>
              <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Statut</th>
              <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Motif</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
            <tr v-for="abs in absences" :key="abs.id" class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
              <td class="px-4 py-3 text-gray-900 dark:text-white font-medium">{{ formatDate(abs.date_absence) }}</td>
              <td class="px-4 py-3 text-gray-600 dark:text-gray-300 capitalize">{{ abs.type ?? '—' }}</td>
              <td class="px-4 py-3 text-center">
                <span :class="abs.justifiee
                  ? 'bg-green-100 dark:bg-green-900/20 text-green-700 dark:text-green-400'
                  : 'bg-red-100 dark:bg-red-900/20 text-red-700 dark:text-red-400'"
                  class="text-xs px-2.5 py-1 rounded-full font-medium">
                  {{ abs.justifiee ? 'Justifiée' : 'Non justifiée' }}
                </span>
              </td>
              <td class="px-4 py-3 text-gray-500 dark:text-gray-400 text-xs italic">{{ abs.motif ?? '—' }}</td>
            </tr>
          </tbody>
        </table>
      </div>

    </div>
  </AppLayout>
</template>

<script setup>
import { Head, Link } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import { ClockIcon, ChevronRightIcon } from '@heroicons/vue/24/outline'

const props = defineProps({
  eleve:    Object,
  absences: Array,
  stats:    Object,
})

const formatDate = (d) => d ? new Date(d).toLocaleDateString('fr-FR', { weekday: 'short', day: '2-digit', month: 'short', year: 'numeric' }) : '—'
</script>
