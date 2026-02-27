<template>
  <Head :title="`Élèves — ${classe.libelle}`" />
  <AppLayout>
    <div class="max-w-4xl mx-auto px-4 py-8 space-y-6">

      <!-- Breadcrumb -->
      <div class="flex items-center gap-2 text-sm text-gray-500 dark:text-gray-400">
        <Link :href="route('portail.enseignant.index')" class="hover:text-indigo-600 dark:hover:text-indigo-400">Tableau de bord</Link>
        <ChevronRightIcon class="w-4 h-4" />
        <span class="text-gray-900 dark:text-white font-medium">{{ classe.libelle }}</span>
        <ChevronRightIcon class="w-4 h-4" />
        <span class="text-gray-900 dark:text-white font-medium">Élèves</span>
      </div>

      <!-- Header -->
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Classe {{ classe.libelle }}</h1>
          <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">{{ eleves.length }} élève{{ eleves.length > 1 ? 's' : '' }} inscrit{{ eleves.length > 1 ? 's' : '' }}</p>
        </div>
        <p v-if="annee" class="text-xs text-gray-400 dark:text-gray-500 bg-gray-100 dark:bg-gray-800 px-3 py-1 rounded-full">
          {{ annee.libelle }}
        </p>
      </div>

      <!-- Pas d'élèves -->
      <div v-if="!eleves.length" class="text-center py-16 text-gray-400 dark:text-gray-500">
        <UsersIcon class="w-12 h-12 mx-auto mb-3 opacity-40" />
        <p class="text-sm">Aucun élève inscrit dans cette classe.</p>
      </div>

      <!-- Liste élèves -->
      <div v-else class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 overflow-hidden shadow-sm">
        <table class="w-full text-sm">
          <thead class="bg-gray-50 dark:bg-gray-800">
            <tr>
              <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">#</th>
              <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Élève</th>
              <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Matricule</th>
              <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Abs. ce mois</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
            <tr v-for="(eleve, idx) in eleves" :key="eleve.id" class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
              <td class="px-4 py-3 text-gray-400 dark:text-gray-500 text-xs">{{ idx + 1 }}</td>
              <td class="px-4 py-3">
                <div class="flex items-center gap-3">
                  <div v-if="eleve.photo_path"
                       class="w-8 h-8 rounded-full bg-cover bg-center flex-shrink-0"
                       :style="{ backgroundImage: `url(/storage/${eleve.photo_path})` }"></div>
                  <div v-else class="w-8 h-8 rounded-full bg-indigo-100 dark:bg-indigo-900/30 flex items-center justify-center flex-shrink-0">
                    <span class="text-xs font-semibold text-indigo-700 dark:text-indigo-400">
                      {{ eleve.prenom?.[0] }}{{ eleve.nom?.[0] }}
                    </span>
                  </div>
                  <span class="font-medium text-gray-900 dark:text-white">{{ eleve.prenom }} {{ eleve.nom }}</span>
                </div>
              </td>
              <td class="px-4 py-3 text-gray-500 dark:text-gray-400 font-mono text-xs">{{ eleve.matricule ?? '—' }}</td>
              <td class="px-4 py-3 text-center">
                <span :class="eleve.absences_mois > 0
                  ? 'bg-orange-100 dark:bg-orange-900/20 text-orange-700 dark:text-orange-400'
                  : 'bg-green-100 dark:bg-green-900/20 text-green-700 dark:text-green-400'"
                  class="text-xs px-2 py-1 rounded-full font-medium">
                  {{ eleve.absences_mois }}
                </span>
              </td>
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
import { UsersIcon, ChevronRightIcon } from '@heroicons/vue/24/outline'

const props = defineProps({
  classe: Object,
  eleves: Array,
  annee:  Object,
})
</script>
