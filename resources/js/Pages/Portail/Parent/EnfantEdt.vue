<template>
  <Head :title="`EDT — ${eleve.prenom} ${eleve.nom}`" />
  <AppLayout>
    <div class="max-w-6xl mx-auto px-4 py-8 space-y-6">

      <!-- Breadcrumb -->
      <div class="flex items-center gap-2 text-sm text-gray-500 dark:text-gray-400">
        <Link :href="route('portail.parent.index')" class="hover:text-indigo-600 dark:hover:text-indigo-400">Tableau de bord</Link>
        <ChevronRightIcon class="w-4 h-4" />
        <span class="text-gray-900 dark:text-white font-medium">{{ eleve.prenom }} {{ eleve.nom }}</span>
        <ChevronRightIcon class="w-4 h-4" />
        <span class="text-gray-900 dark:text-white font-medium">Emploi du temps</span>
      </div>

      <!-- Header -->
      <div>
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Emploi du temps — {{ eleve.prenom }} {{ eleve.nom }}</h1>
        <p v-if="inscription" class="text-sm text-gray-500 dark:text-gray-400 mt-1">{{ inscription.classe?.libelle }}</p>
      </div>

      <!-- Pas de séances -->
      <div v-if="!seances.length" class="text-center py-16 text-gray-400 dark:text-gray-500">
        <CalendarIcon class="w-12 h-12 mx-auto mb-3 opacity-40" />
        <p class="text-sm">L'emploi du temps n'a pas encore été publié.</p>
      </div>

      <!-- Grille EDT -->
      <div v-else class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 overflow-x-auto shadow-sm">
        <table class="w-full text-xs border-collapse min-w-[700px]">
          <thead>
            <tr class="bg-gray-50 dark:bg-gray-800">
              <th class="border-r border-b border-gray-200 dark:border-gray-700 px-3 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase w-24">Horaire</th>
              <th v-for="jour in jours" :key="jour.key"
                  class="border-r border-b border-gray-200 dark:border-gray-700 px-3 py-3 text-center text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase">
                {{ jour.label }}
              </th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="creneau in creneauxUniques" :key="creneau.id" class="border-b border-gray-100 dark:border-gray-800">
              <td class="border-r border-gray-200 dark:border-gray-700 px-3 py-3 text-gray-500 dark:text-gray-400 text-xs font-mono whitespace-nowrap bg-gray-50 dark:bg-gray-800">
                {{ creneau.heure_debut }}<br>{{ creneau.heure_fin }}
              </td>
              <td v-for="jour in jours" :key="jour.key"
                  class="border-r border-gray-100 dark:border-gray-800 px-2 py-2 align-top min-w-[120px]">
                <div v-if="seanceAt(jour.key, creneau.id)"
                     class="bg-indigo-50 dark:bg-indigo-900/20 border border-indigo-200 dark:border-indigo-800 rounded-xl p-2 space-y-0.5">
                  <p class="font-semibold text-indigo-900 dark:text-indigo-200 text-xs">{{ seanceAt(jour.key, creneau.id).matiere?.libelle }}</p>
                  <p class="text-indigo-600 dark:text-indigo-400 text-xs" v-if="seanceAt(jour.key, creneau.id).enseignant">
                    {{ seanceAt(jour.key, creneau.id).enseignant.prenom }} {{ seanceAt(jour.key, creneau.id).enseignant.nom }}
                  </p>
                  <p class="text-indigo-500 dark:text-indigo-500 text-xs" v-if="seanceAt(jour.key, creneau.id).salle">
                    {{ seanceAt(jour.key, creneau.id).salle }}
                  </p>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

    </div>
  </AppLayout>
</template>

<script setup>
import { computed } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import { CalendarIcon, ChevronRightIcon } from '@heroicons/vue/24/outline'

const props = defineProps({
  eleve:       Object,
  inscription: Object,
  seances:     Array,
})

const jours = [
  { key: 'lundi',    label: 'Lundi' },
  { key: 'mardi',    label: 'Mardi' },
  { key: 'mercredi', label: 'Mercredi' },
  { key: 'jeudi',    label: 'Jeudi' },
  { key: 'vendredi', label: 'Vendredi' },
  { key: 'samedi',   label: 'Samedi' },
]

const creneauxUniques = computed(() => {
  const map = new Map()
  props.seances.forEach(s => { if (s.creneau && !map.has(s.creneau.id)) map.set(s.creneau.id, s.creneau) })
  return [...map.values()].sort((a, b) => a.heure_debut.localeCompare(b.heure_debut))
})

const seanceAt = (jour, creneauId) =>
  props.seances.find(s => s.creneau?.jour === jour && s.creneau?.id === creneauId) ?? null
</script>
