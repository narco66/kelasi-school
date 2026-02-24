<template>
  <div class="min-h-screen bg-gray-50 dark:bg-gray-950 flex flex-col items-center justify-center p-6">

    <!-- Card -->
    <div class="w-full max-w-lg bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 overflow-hidden shadow-lg">

      <!-- Header band -->
      <div
        class="px-6 py-5 flex items-center gap-4"
        :class="valid
          ? 'bg-green-50 dark:bg-green-900/20 border-b border-green-100 dark:border-green-800'
          : 'bg-red-50 dark:bg-red-900/20 border-b border-red-100 dark:border-red-800'"
      >
        <div
          class="w-12 h-12 rounded-full flex items-center justify-center shrink-0"
          :class="valid ? 'bg-green-100 dark:bg-green-900/40' : 'bg-red-100 dark:bg-red-900/40'"
        >
          <CheckBadgeIcon v-if="valid" class="w-7 h-7 text-green-600 dark:text-green-400" />
          <ExclamationTriangleIcon v-else class="w-7 h-7 text-red-600 dark:text-red-400" />
        </div>
        <div>
          <h1 class="text-base font-bold" :class="valid ? 'text-green-800 dark:text-green-300' : 'text-red-800 dark:text-red-300'">
            {{ valid ? 'Document authentique' : 'Vérification échouée' }}
          </h1>
          <p class="text-sm" :class="valid ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400'">
            {{ message }}
          </p>
        </div>
      </div>

      <!-- Bulletin details -->
      <div v-if="valid && bulletin" class="divide-y divide-gray-100 dark:divide-gray-800">

        <!-- Student -->
        <div class="px-6 py-4">
          <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Élève</p>
          <p class="text-lg font-bold text-gray-900 dark:text-white">
            {{ bulletin.eleve?.prenom }} {{ bulletin.eleve?.nom }}
          </p>
          <p class="text-sm text-gray-500 dark:text-gray-400 font-mono mt-0.5">
            {{ bulletin.eleve?.matricule }}
          </p>
        </div>

        <!-- Bulletin info grid -->
        <div class="px-6 py-4 grid grid-cols-2 gap-4">
          <div>
            <p class="text-xs text-gray-400 uppercase tracking-wider mb-1">Classe</p>
            <p class="text-sm font-medium text-gray-800 dark:text-gray-200">{{ bulletin.classe?.libelle }}</p>
          </div>
          <div>
            <p class="text-xs text-gray-400 uppercase tracking-wider mb-1">Année scolaire</p>
            <p class="text-sm font-medium text-gray-800 dark:text-gray-200">
              {{ bulletin.annee_scolaire?.code ?? bulletin.annee_scolaire?.libelle }}
            </p>
          </div>
          <div>
            <p class="text-xs text-gray-400 uppercase tracking-wider mb-1">Type</p>
            <p class="text-sm font-medium text-gray-800 dark:text-gray-200">
              {{ bulletin.type === 'annuel' ? 'Bilan annuel' : bulletin.periode?.libelle ?? '—' }}
            </p>
          </div>
          <div>
            <p class="text-xs text-gray-400 uppercase tracking-wider mb-1">Statut</p>
            <span
              class="inline-block px-2 py-0.5 rounded text-xs font-semibold"
              :class="statutClass(bulletin.statut)"
            >
              {{ statutLabel(bulletin.statut) }}
            </span>
          </div>
        </div>

        <!-- Scores -->
        <div class="px-6 py-4 grid grid-cols-2 gap-4">
          <div class="bg-gray-50 dark:bg-gray-800/50 rounded-xl p-4 text-center">
            <p class="text-xs text-gray-400 mb-1">Moyenne générale</p>
            <p class="text-2xl font-bold" :class="moyenneClass(bulletin.moyenne_generale)">
              {{ bulletin.moyenne_generale !== null ? Number(bulletin.moyenne_generale).toFixed(2) : '—' }}
              <span class="text-sm font-normal text-gray-400">/20</span>
            </p>
          </div>
          <div class="bg-gray-50 dark:bg-gray-800/50 rounded-xl p-4 text-center">
            <p class="text-xs text-gray-400 mb-1">Rang</p>
            <p class="text-2xl font-bold text-gray-800 dark:text-gray-200">
              {{ bulletin.rang_general ?? '—' }}
              <span class="text-sm font-normal text-gray-400">/ {{ bulletin.effectif_classe }}</span>
            </p>
          </div>
        </div>

        <!-- Decision annuelle -->
        <div v-if="bulletin.decision" class="px-6 py-4">
          <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Décision du conseil de classe</p>
          <div class="flex items-center gap-2">
            <span class="inline-block px-3 py-1 rounded-full text-sm font-bold bg-indigo-100 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-300">
              {{ decisionLabel(bulletin.decision.decision) }}
            </span>
            <span v-if="bulletin.decision.mention" class="text-sm text-gray-500 dark:text-gray-400">
              {{ bulletin.decision.mention }}
            </span>
          </div>
        </div>

        <!-- Generation date -->
        <div class="px-6 py-3 bg-gray-50 dark:bg-gray-800/30">
          <p class="text-xs text-gray-400">
            Document généré le {{ formatDate(bulletin.date_generation) }}
          </p>
        </div>
      </div>

      <!-- Failure hint -->
      <div v-else-if="!valid" class="px-6 py-6 text-center text-sm text-gray-500 dark:text-gray-400 space-y-2">
        <p>Ce code de vérification n'est pas reconnu ou le document a été altéré.</p>
        <p class="text-xs text-gray-400">Contactez l'établissement pour toute question.</p>
      </div>
    </div>

    <!-- Powered by -->
    <p class="mt-6 text-xs text-gray-400 dark:text-gray-600">
      Vérification sécurisée — Kelasi School
    </p>
  </div>
</template>

<script setup>
import { CheckBadgeIcon, ExclamationTriangleIcon } from '@heroicons/vue/24/solid'
import { Head } from '@inertiajs/vue3'

defineProps({
  valid:    Boolean,
  message:  String,
  bulletin: Object,
})

const formatDate = (d) => {
  if (!d) return '—'
  return new Date(d).toLocaleDateString('fr-FR', { day: '2-digit', month: 'long', year: 'numeric' })
}

const moyenneClass = (m) => {
  if (m === null || m === undefined) return 'text-gray-400'
  const v = parseFloat(m)
  if (v >= 16) return 'text-green-600 dark:text-green-400'
  if (v >= 12) return 'text-blue-600 dark:text-blue-400'
  if (v >= 10) return 'text-amber-600 dark:text-amber-400'
  return 'text-red-600 dark:text-red-400'
}

const statutLabel = (s) => ({ previsualise: 'Aperçu', valide: 'Validé', verrouille: 'Verrouillé' }[s] || s)
const statutClass = (s) => ({
  previsualise: 'bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-400',
  valide:       'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400',
  verrouille:   'bg-primary-100 dark:bg-primary-900/30 text-primary-700 dark:text-primary-400',
}[s] || '')

const decisionLabel = (d) => ({
  admis:          'Admis(e)',
  admis_reserves: 'Admis(e) avec réserves',
  redouble:       'Redouble',
  oriente:        'Orienté(e)',
}[d] || d)
</script>
