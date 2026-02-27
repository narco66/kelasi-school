<template>
  <Head :title="`Notes — ${eleve.prenom} ${eleve.nom}`" />
  <AppLayout>
    <div class="max-w-5xl mx-auto px-4 py-8 space-y-6">

      <!-- Breadcrumb -->
      <div class="flex items-center gap-2 text-sm text-gray-500 dark:text-gray-400">
        <Link :href="route('portail.parent.index')" class="hover:text-indigo-600 dark:hover:text-indigo-400">Tableau de bord</Link>
        <ChevronRightIcon class="w-4 h-4" />
        <span class="text-gray-900 dark:text-white font-medium">{{ eleve.prenom }} {{ eleve.nom }}</span>
        <ChevronRightIcon class="w-4 h-4" />
        <span class="text-gray-900 dark:text-white font-medium">Notes</span>
      </div>

      <!-- Header -->
      <div>
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Notes de {{ eleve.prenom }} {{ eleve.nom }}</h1>
        <p v-if="inscription" class="text-sm text-gray-500 dark:text-gray-400 mt-1">
          {{ inscription.classe?.libelle }} — {{ inscription.annee_scolaire?.libelle ?? inscription.annee?.libelle }}
        </p>
      </div>

      <!-- Pas de notes -->
      <div v-if="periodes.length === 0" class="text-center py-16 text-gray-400 dark:text-gray-500">
        <AcademicCapIcon class="w-12 h-12 mx-auto mb-3 opacity-40" />
        <p class="text-sm">Aucune note disponible pour le moment.</p>
      </div>

      <!-- Périodes -->
      <div v-for="periode in periodes" :key="periode.id" class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 overflow-hidden shadow-sm">
        <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700">
          <h2 class="text-base font-semibold text-gray-900 dark:text-white">{{ periode.libelle }}</h2>
          <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
            {{ periode.notes.length }} évaluation{{ periode.notes.length > 1 ? 's' : '' }}
            &mdash; Moyenne : <span class="font-semibold" :class="moyenneClass(moyennePeriode(periode))">{{ moyennePeriode(periode) }}/20</span>
          </p>
        </div>
        <div class="overflow-x-auto">
          <table class="w-full text-sm">
            <thead class="bg-gray-50 dark:bg-gray-800">
              <tr>
                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Matière</th>
                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Évaluation</th>
                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Type</th>
                <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Note</th>
                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Appréciation</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
              <tr v-for="note in periode.notes" :key="note.id" class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                <td class="px-4 py-3 font-medium text-gray-900 dark:text-white">{{ note.evaluation.matiere?.libelle ?? '—' }}</td>
                <td class="px-4 py-3 text-gray-600 dark:text-gray-300">
                  <div>{{ note.evaluation.libelle }}</div>
                  <div class="text-xs text-gray-400">{{ formatDate(note.evaluation.date_eval) }}</div>
                </td>
                <td class="px-4 py-3 text-gray-500 dark:text-gray-400 text-xs">{{ note.evaluation.type ?? '—' }}</td>
                <td class="px-4 py-3 text-center">
                  <span v-if="note.code_absence" class="text-xs px-2 py-1 bg-orange-100 dark:bg-orange-900/20 text-orange-700 dark:text-orange-400 rounded-full font-medium">
                    {{ absenceLabel(note.code_absence) }}
                  </span>
                  <span v-else class="font-bold text-sm px-2 py-1 rounded-lg" :class="noteClass(note.valeur, note.evaluation.bareme)">
                    {{ note.valeur != null ? Number(note.valeur).toFixed(2) : '—' }}/{{ note.evaluation.bareme }}
                  </span>
                </td>
                <td class="px-4 py-3 text-gray-500 dark:text-gray-400 text-xs italic">{{ note.appreciation ?? '—' }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

    </div>
  </AppLayout>
</template>

<script setup>
import { Head, Link } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import { AcademicCapIcon, ChevronRightIcon } from '@heroicons/vue/24/outline'

const props = defineProps({
  eleve:       Object,
  inscription: Object,
  periodes:    Array,
})

const formatDate = (d) => d ? new Date(d).toLocaleDateString('fr-FR') : '—'
const absenceLabel = (code) => ({ ABS: 'Absent', EXC: 'Excusé', NE: 'N.E.' }[code] || code)

const noteClass = (valeur, bareme) => {
  if (valeur == null) return 'text-gray-400'
  const pct = (parseFloat(valeur) / parseFloat(bareme)) * 20
  if (pct >= 14) return 'bg-green-100 dark:bg-green-900/20 text-green-700 dark:text-green-400'
  if (pct >= 10) return 'bg-blue-100 dark:bg-blue-900/20 text-blue-700 dark:text-blue-400'
  return 'bg-red-100 dark:bg-red-900/20 text-red-700 dark:text-red-400'
}

const moyenneClass = (m) => {
  const v = parseFloat(m)
  if (v >= 14) return 'text-green-600 dark:text-green-400'
  if (v >= 10) return 'text-blue-600 dark:text-blue-400'
  return 'text-red-600 dark:text-red-400'
}

const moyennePeriode = (periode) => {
  const notes = periode.notes.filter(n => n.valeur != null && !n.code_absence)
  if (!notes.length) return '—'
  const sum = notes.reduce((acc, n) => acc + (parseFloat(n.valeur) / parseFloat(n.evaluation.bareme)) * 20, 0)
  return (sum / notes.length).toFixed(2)
}
</script>
