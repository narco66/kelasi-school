<template>
  <Head title="Mon portail parent" />
  <AppLayout title="Mon portail">
    <div class="p-6 space-y-6">

      <!-- Header -->
      <div>
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white">
          Bonjour, {{ parent?.prenom }} 👋
        </h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
          Suivez la scolarité de vos enfants
        </p>
      </div>

      <!-- No children -->
      <div v-if="enfants.length === 0" class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-12 text-center">
        <AcademicCapIcon class="w-12 h-12 text-gray-300 dark:text-gray-700 mx-auto mb-3" />
        <p class="text-gray-500 dark:text-gray-400">Aucun enfant associé à votre compte.</p>
        <p class="text-sm text-gray-400 dark:text-gray-500 mt-1">Contactez l'administration pour lier vos enfants.</p>
      </div>

      <!-- Children tabs -->
      <div v-else>
        <!-- Tab headers -->
        <div class="flex gap-2 flex-wrap mb-6">
          <button
            v-for="(enfant, idx) in enfants"
            :key="enfant.id"
            @click="activeTab = idx"
            class="px-4 py-2 rounded-xl text-sm font-medium transition-colors"
            :class="activeTab === idx
              ? 'bg-primary-600 text-white shadow'
              : 'bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800'"
          >
            {{ enfant.prenom }} {{ enfant.nom }}
          </button>
        </div>

        <!-- Active child content -->
        <template v-if="activeEnfant">
          <!-- Info card -->
          <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-5 flex items-center gap-4 mb-6">
            <div class="w-14 h-14 rounded-full bg-primary-100 dark:bg-primary-900 flex items-center justify-center text-primary-700 dark:text-primary-300 text-lg font-bold shrink-0">
              {{ activeEnfant.prenom?.[0] }}{{ activeEnfant.nom?.[0] }}
            </div>
            <div>
              <p class="text-lg font-bold text-gray-900 dark:text-white">{{ activeEnfant.prenom }} {{ activeEnfant.nom }}</p>
              <p class="text-sm text-gray-500 dark:text-gray-400">Matricule : {{ activeEnfant.matricule }}</p>
              <p v-if="activeEnfant.inscription" class="text-sm text-primary-600 dark:text-primary-400 font-medium">
                {{ activeEnfant.inscription.classe?.libelle }} — {{ activeEnfant.inscription.annee?.code }}
              </p>
              <p v-else class="text-sm text-yellow-600">Non inscrit(e) cette année</p>
            </div>
          </div>

          <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

            <!-- Bulletins -->
            <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">
              <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-800 flex items-center gap-2">
                <ClipboardDocumentListIcon class="w-4 h-4 text-primary-500" />
                <h2 class="text-sm font-semibold text-gray-900 dark:text-white">Bulletins</h2>
              </div>
              <div class="divide-y divide-gray-100 dark:divide-gray-800">
                <p v-if="activeEnfant.bulletins.length === 0" class="px-5 py-6 text-sm text-gray-400 text-center">Aucun bulletin disponible</p>
                <div
                  v-for="b in activeEnfant.bulletins"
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
                <h2 class="text-sm font-semibold text-gray-900 dark:text-white">Finances</h2>
              </div>
              <div class="divide-y divide-gray-100 dark:divide-gray-800">
                <p v-if="activeEnfant.factures.length === 0" class="px-5 py-6 text-sm text-gray-400 text-center">Aucune facture</p>
                <div
                  v-for="f in activeEnfant.factures"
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

            <!-- Absences du mois -->
            <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">
              <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-800 flex items-center gap-2">
                <ClockIcon class="w-4 h-4 text-orange-500" />
                <h2 class="text-sm font-semibold text-gray-900 dark:text-white">Absences ce mois</h2>
              </div>
              <div class="divide-y divide-gray-100 dark:divide-gray-800">
                <p v-if="activeEnfant.absences.length === 0" class="px-5 py-6 text-sm text-gray-400 text-center">Aucune absence ce mois</p>
                <div
                  v-for="a in activeEnfant.absences"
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
        </template>
      </div>

    </div>
  </AppLayout>
</template>

<script setup>
import { ref, computed } from 'vue'
import { Head } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import {
  AcademicCapIcon, ClipboardDocumentListIcon, BanknotesIcon,
  ClockIcon, ArrowDownTrayIcon,
} from '@heroicons/vue/24/outline'

const props = defineProps({
  parent:  Object,
  enfants: { type: Array, default: () => [] },
})

const activeTab = ref(0)
const activeEnfant = computed(() => props.enfants[activeTab.value] ?? null)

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
