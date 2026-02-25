<template>
  <Head title="Mon portail élève" />
  <AppLayout title="Mon portail">
    <div class="p-6 space-y-6">

      <!-- Header -->
      <div class="flex items-start justify-between">
        <div>
          <h1 class="text-2xl font-bold text-gray-900 dark:text-white">
            Bonjour, {{ eleve?.prenom }} 👋
          </h1>
          <p v-if="inscription" class="text-sm text-primary-600 dark:text-primary-400 font-medium mt-1">
            {{ inscription.classe?.libelle }} — {{ inscription.annee?.code }}
          </p>
          <p v-else class="text-sm text-yellow-600 mt-1">Non inscrit(e) cette année</p>
        </div>
        <div class="w-12 h-12 rounded-full bg-primary-100 dark:bg-primary-900 flex items-center justify-center text-primary-700 dark:text-primary-300 text-base font-bold shrink-0">
          {{ eleve?.prenom?.[0] }}{{ eleve?.nom?.[0] }}
        </div>
      </div>

      <!-- No eleve -->
      <div v-if="!eleve" class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-12 text-center">
        <AcademicCapIcon class="w-12 h-12 text-gray-300 dark:text-gray-700 mx-auto mb-3" />
        <p class="text-gray-500 dark:text-gray-400">Profil élève introuvable. Contactez l'administration.</p>
      </div>

      <div v-else class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Bulletins -->
        <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">
          <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-800 flex items-center gap-2">
            <ClipboardDocumentListIcon class="w-4 h-4 text-primary-500" />
            <h2 class="text-sm font-semibold text-gray-900 dark:text-white">Mes bulletins</h2>
          </div>
          <div class="divide-y divide-gray-100 dark:divide-gray-800">
            <p v-if="bulletins.length === 0" class="px-5 py-6 text-sm text-gray-400 text-center">Aucun bulletin disponible</p>
            <div
              v-for="b in bulletins"
              :key="b.id"
              class="flex items-center justify-between px-5 py-3"
            >
              <div>
                <p class="text-sm font-medium text-gray-900 dark:text-white">{{ b.periode?.libelle ?? 'Période' }}</p>
                <span class="inline-flex items-center px-1.5 py-0.5 rounded text-xs font-medium mt-0.5"
                  :class="b.statut === 'verrouille'
                    ? 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400'
                    : 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400'"
                >
                  {{ b.statut === 'verrouille' ? 'Finalisé' : 'Validé' }}
                </span>
              </div>
              <a
                :href="route('bulletins.pdf', b.id)"
                target="_blank"
                class="p-1.5 rounded-lg text-primary-500 hover:bg-primary-50 dark:hover:bg-primary-900/20 transition-colors"
                title="Télécharger PDF"
              >
                <ArrowDownTrayIcon class="w-4 h-4" />
              </a>
            </div>
          </div>
        </div>

        <!-- Factures -->
        <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">
          <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-800 flex items-center gap-2">
            <BanknotesIcon class="w-4 h-4 text-green-500" />
            <h2 class="text-sm font-semibold text-gray-900 dark:text-white">Mes finances</h2>
          </div>
          <div class="divide-y divide-gray-100 dark:divide-gray-800">
            <p v-if="factures.length === 0" class="px-5 py-6 text-sm text-gray-400 text-center">Aucune facture</p>
            <div
              v-for="f in factures"
              :key="f.id"
              class="px-5 py-3"
            >
              <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-gray-900 dark:text-white">{{ f.reference }}</p>
                <span class="text-xs px-1.5 py-0.5 rounded font-medium"
                  :class="f.statut === 'payee'
                    ? 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400'
                    : f.statut === 'partielle'
                      ? 'bg-yellow-100 text-yellow-700 dark:bg-yellow-900/30 dark:text-yellow-400'
                      : 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400'"
                >
                  {{ statutFacture(f.statut) }}
                </span>
              </div>
              <div class="flex justify-between text-xs text-gray-500 dark:text-gray-400 mt-1">
                <span>Dû : {{ formatMoney(f.montant_du) }}</span>
                <span>Payé : {{ formatMoney(f.montant_paye) }}</span>
              </div>
            </div>
          </div>
        </div>

        <!-- Absences (30 derniers jours) -->
        <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">
          <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-800 flex items-center gap-2">
            <ClockIcon class="w-4 h-4 text-orange-500" />
            <h2 class="text-sm font-semibold text-gray-900 dark:text-white">Absences récentes</h2>
          </div>
          <div class="divide-y divide-gray-100 dark:divide-gray-800">
            <p v-if="absences.length === 0" class="px-5 py-6 text-sm text-gray-400 text-center">Aucune absence récente</p>
            <div
              v-for="a in absences"
              :key="a.id"
              class="flex items-center justify-between px-5 py-3"
            >
              <div>
                <p class="text-sm text-gray-900 dark:text-white">{{ formatDate(a.date_absence) }}</p>
                <p class="text-xs text-gray-500 dark:text-gray-400">{{ a.motif || a.type }}</p>
              </div>
              <span class="text-xs px-1.5 py-0.5 rounded font-medium"
                :class="a.justifiee
                  ? 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400'
                  : 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400'"
              >
                {{ a.justifiee ? 'Justifiée' : 'Non justifiée' }}
              </span>
            </div>
          </div>
        </div>

      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { Head } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import {
  AcademicCapIcon, ClipboardDocumentListIcon, BanknotesIcon,
  ClockIcon, ArrowDownTrayIcon,
} from '@heroicons/vue/24/outline'

const props = defineProps({
  eleve:       Object,
  inscription: Object,
  bulletins:   { type: Array, default: () => [] },
  factures:    { type: Array, default: () => [] },
  absences:    { type: Array, default: () => [] },
})

const formatMoney = (v) => {
  if (v == null) return '—'
  return new Intl.NumberFormat('fr-CM', { style: 'currency', currency: 'XAF', maximumFractionDigits: 0 }).format(v)
}

const formatDate = (d) => {
  if (!d) return ''
  return new Date(d).toLocaleDateString('fr-FR', { day: '2-digit', month: 'short' })
}

const statutFacture = (s) => ({ payee: 'Payée', partielle: 'Partielle', emise: 'Impayée', brouillon: 'Brouillon' }[s] ?? s)
</script>
