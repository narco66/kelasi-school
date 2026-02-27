<template>
  <Head title="Vérification de document" />
  <div class="min-h-screen bg-gray-50 dark:bg-gray-950 flex flex-col items-center justify-center p-6">

    <!-- Card -->
    <div class="w-full max-w-md bg-white dark:bg-gray-900 rounded-3xl border border-gray-200 dark:border-gray-800 shadow-xl overflow-hidden">

      <!-- Header bande colorée -->
      <div
        class="px-8 py-6 text-white text-center"
        :class="headerClass"
      >
        <component :is="headerIcon" class="w-12 h-12 mx-auto mb-3" />
        <h1 class="text-lg font-bold tracking-wide">Vérification d'authenticité</h1>
        <p class="text-sm opacity-80 mt-1">Système de contrôle des documents officiels</p>
      </div>

      <!-- Body -->
      <div class="px-8 py-8 space-y-6">

        <!-- Résultat -->
        <div class="text-center">
          <p class="text-base font-semibold" :class="messageClass">{{ message }}</p>
        </div>

        <!-- Résumé document (si trouvé) -->
        <div v-if="resume" class="bg-gray-50 dark:bg-gray-800 rounded-2xl p-5 space-y-3">
          <div class="flex items-center justify-between border-b border-gray-200 dark:border-gray-700 pb-3">
            <span class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">N° Document</span>
            <span class="font-mono font-bold text-gray-900 dark:text-white text-sm">{{ resume.numero }}</span>
          </div>
          <div class="flex items-center justify-between">
            <span class="text-xs text-gray-500 dark:text-gray-400">Type</span>
            <span class="text-sm text-gray-700 dark:text-gray-300">{{ resume.type ?? '—' }}</span>
          </div>
          <div class="flex items-center justify-between">
            <span class="text-xs text-gray-500 dark:text-gray-400">Délivré le</span>
            <span class="text-sm text-gray-700 dark:text-gray-300">{{ resume.date ?? '—' }}</span>
          </div>
          <div class="flex items-center justify-between">
            <span class="text-xs text-gray-500 dark:text-gray-400">Statut document</span>
            <span
              class="text-xs px-2.5 py-1 rounded-full font-medium"
              :class="resume.annule
                ? 'bg-red-50 dark:bg-red-900/20 text-red-600 dark:text-red-400'
                : 'bg-green-50 dark:bg-green-900/20 text-green-700 dark:text-green-400'"
            >
              {{ resume.annule ? 'Annulé' : statutLabel(resume.statut) }}
            </span>
          </div>
        </div>

        <!-- Avertissement si document annulé -->
        <div
          v-if="resume?.annule"
          class="flex items-start gap-3 p-4 bg-red-50 dark:bg-red-900/20 rounded-xl border border-red-200 dark:border-red-800"
        >
          <ExclamationTriangleIcon class="w-5 h-5 text-red-600 dark:text-red-400 flex-shrink-0 mt-0.5" />
          <p class="text-sm text-red-700 dark:text-red-300">
            Ce document a été annulé et n'est plus valide. Ne pas l'accepter.
          </p>
        </div>

        <!-- Avertissement si invalide -->
        <div
          v-if="result === 'invalide'"
          class="flex items-start gap-3 p-4 bg-orange-50 dark:bg-orange-900/20 rounded-xl border border-orange-200 dark:border-orange-800"
        >
          <ExclamationTriangleIcon class="w-5 h-5 text-orange-600 dark:text-orange-400 flex-shrink-0 mt-0.5" />
          <p class="text-sm text-orange-700 dark:text-orange-300">
            La signature numérique de ce document est invalide. Il pourrait avoir été falsifié ou altéré. Contactez l'établissement pour vérification.
          </p>
        </div>

        <!-- Not found info -->
        <div
          v-if="result === 'not_found'"
          class="flex items-start gap-3 p-4 bg-gray-50 dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700"
        >
          <InformationCircleIcon class="w-5 h-5 text-gray-500 flex-shrink-0 mt-0.5" />
          <p class="text-sm text-gray-600 dark:text-gray-400">
            Assurez-vous que l'identifiant UID est correct. Vérifiez le QR code ou le code figurant au bas du document papier.
          </p>
        </div>
      </div>

      <!-- Footer -->
      <div class="px-8 pb-6 text-center">
        <p class="text-xs text-gray-400 dark:text-gray-500">
          Système de vérification sécurisé<br>
          Les données personnelles ne sont pas affichées pour des raisons de confidentialité.
        </p>
      </div>
    </div>

  </div>
</template>

<script setup>
import { computed } from 'vue'
import { Head } from '@inertiajs/vue3'
import {
  CheckCircleIcon, XCircleIcon, QuestionMarkCircleIcon,
  ExclamationTriangleIcon, InformationCircleIcon,
} from '@heroicons/vue/24/outline'

const props = defineProps({
  result:      String,   // 'authentique' | 'invalide' | 'not_found'
  authentique: Boolean,
  resume:      Object,
  message:     String,
})

const headerClass = computed(() => {
  if (props.result === 'authentique') return 'bg-gradient-to-br from-green-500 to-emerald-600'
  if (props.result === 'invalide')    return 'bg-gradient-to-br from-red-500 to-rose-600'
  return 'bg-gradient-to-br from-gray-500 to-gray-600'
})

const headerIcon = computed(() => {
  if (props.result === 'authentique') return CheckCircleIcon
  if (props.result === 'invalide')    return XCircleIcon
  return QuestionMarkCircleIcon
})

const messageClass = computed(() => {
  if (props.result === 'authentique') return 'text-green-700 dark:text-green-400'
  if (props.result === 'invalide')    return 'text-red-700 dark:text-red-400'
  return 'text-gray-600 dark:text-gray-400'
})

const statutLabel = (s) => ({
  brouillon: 'Brouillon', soumis: 'Soumis', valide: 'Validé',
  imprime: 'Imprimé', archive: 'Archivé', annule: 'Annulé',
}[s] || s)
</script>
