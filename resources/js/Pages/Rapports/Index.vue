<template>
  <Head title="Rapports & BI" />
  <AppLayout title="Rapports">
    <div class="p-6 space-y-6">

      <!-- Header -->
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h1 class="text-xl font-bold text-gray-900 dark:text-white">Rapports & BI</h1>
          <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Indicateurs de performance académique et financière</p>
        </div>
        <!-- Filtre année -->
        <div class="flex items-center gap-2">
          <select
            :value="filters.annee_id"
            @change="applyFilter($event.target.value)"
            class="text-sm border border-gray-300 dark:border-gray-700 rounded-lg px-3 py-2 bg-white dark:bg-gray-900 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-primary-500"
          >
            <option v-for="a in annees" :key="a.id" :value="a.id">
              {{ a.code }}{{ a.statut === 'active' ? ' (active)' : '' }}
            </option>
          </select>
        </div>
      </div>

      <!-- No data state -->
      <div v-if="!finance" class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-12 text-center">
        <ChartBarIcon class="w-12 h-12 text-gray-300 dark:text-gray-700 mx-auto mb-3" />
        <p class="text-gray-500 dark:text-gray-400">Aucune année scolaire active. Sélectionnez une année.</p>
      </div>

      <template v-else>

        <!-- Export buttons -->
        <div class="flex flex-wrap gap-2">
          <button @click="exportExcel('eleves')" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium bg-green-600 hover:bg-green-700 text-white transition-colors">
            <ArrowDownTrayIcon class="w-3.5 h-3.5" /> Excel Élèves
          </button>
          <button @click="exportExcel('financier')" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium bg-green-600 hover:bg-green-700 text-white transition-colors">
            <ArrowDownTrayIcon class="w-3.5 h-3.5" /> Excel Factures
          </button>
          <button @click="exportExcel('paiements')" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium bg-green-600 hover:bg-green-700 text-white transition-colors">
            <ArrowDownTrayIcon class="w-3.5 h-3.5" /> Excel Paiements
          </button>
          <button @click="exportExcel('absences')" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium bg-green-600 hover:bg-green-700 text-white transition-colors">
            <ArrowDownTrayIcon class="w-3.5 h-3.5" /> Excel Absences
          </button>
          <button @click="exportPdf('financier')" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium bg-red-600 hover:bg-red-700 text-white transition-colors">
            <DocumentArrowDownIcon class="w-3.5 h-3.5" /> PDF Financier
          </button>
        </div>

        <!-- Finance KPIs -->
        <div>
          <h2 class="text-sm font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-3">Finance</h2>
          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <KpiCard
              label="Total facturé"
              :value="finance.total_facture"
              :icon="BanknotesIcon"
              format="currency"
              color="blue"
            />
            <KpiCard
              label="Total encaissé"
              :value="finance.total_encaisse"
              :icon="CheckCircleIcon"
              format="currency"
              color="green"
            />
            <KpiCard
              label="Impayés"
              :value="finance.montant_impayes"
              :icon="ExclamationTriangleIcon"
              format="currency"
              color="red"
            />
            <KpiCard
              label="Taux de recouvrement"
              :value="finance.taux_recouvrement"
              :icon="ChartBarIcon"
              format="percent"
              :color="finance.taux_recouvrement >= 80 ? 'green' : finance.taux_recouvrement >= 50 ? 'yellow' : 'red'"
            />
          </div>
        </div>

        <!-- Academic KPIs -->
        <div>
          <h2 class="text-sm font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-3">Académique</h2>
          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <KpiCard
              label="Élèves inscrits"
              :value="academique.total_inscrits"
              :icon="AcademicCapIcon"
              color="primary"
            />
            <KpiCard
              label="Bulletins générés"
              :value="academique.bulletins_generes"
              :icon="DocumentTextIcon"
              color="blue"
            />
            <KpiCard
              label="Absences non just. (mois)"
              :value="academique.absences_mois"
              :icon="ClockIcon"
              color="yellow"
            />
            <KpiCard
              label="Évaluations en attente"
              :value="academique.evals_en_attente"
              :icon="ClipboardDocumentListIcon"
              color="red"
            />
          </div>
        </div>

        <!-- Alertes -->
        <div class="space-y-4">
          <h2 class="text-sm font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Alertes actionnables</h2>

          <!-- Impayés en retard -->
          <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">
            <button
              @click="openPanel = openPanel === 'impayes' ? null : 'impayes'"
              class="w-full flex items-center justify-between px-5 py-4 text-left hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors"
            >
              <div class="flex items-center gap-3">
                <span class="w-2.5 h-2.5 rounded-full bg-red-500 shrink-0"></span>
                <span class="text-sm font-semibold text-gray-900 dark:text-white">Impayés en retard</span>
                <span
                  v-if="alertes.impayes.length > 0"
                  class="text-xs font-semibold text-red-700 bg-red-100 dark:bg-red-900/30 dark:text-red-400 px-1.5 py-0.5 rounded"
                >{{ alertes.impayes.length }}</span>
                <span v-else class="text-xs text-gray-400">Aucune</span>
              </div>
              <ChevronDownIcon class="w-4 h-4 text-gray-400 transition-transform" :class="{ 'rotate-180': openPanel === 'impayes' }" />
            </button>
            <div v-if="openPanel === 'impayes' && alertes.impayes.length > 0" class="border-t border-gray-100 dark:border-gray-800 overflow-x-auto">
              <table class="w-full text-sm">
                <thead>
                  <tr class="bg-gray-50 dark:bg-gray-800 text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wide">
                    <th class="px-4 py-2 text-left font-medium">Élève</th>
                    <th class="px-4 py-2 text-left font-medium">Classe</th>
                    <th class="px-4 py-2 text-right font-medium">Solde</th>
                    <th class="px-4 py-2 text-left font-medium">Échéance</th>
                    <th class="px-4 py-2 text-right font-medium">Retard (j)</th>
                    <th class="px-4 py-2"></th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                  <tr v-for="f in alertes.impayes" :key="f.facture_id" class="hover:bg-gray-50 dark:hover:bg-gray-800">
                    <td class="px-4 py-2 font-medium text-gray-900 dark:text-white">{{ f.eleve_nom }}</td>
                    <td class="px-4 py-2 text-gray-600 dark:text-gray-400">{{ f.classe }}</td>
                    <td class="px-4 py-2 text-right font-semibold text-red-600 dark:text-red-400">{{ formatMoney(f.montant_restant) }}</td>
                    <td class="px-4 py-2 text-gray-600 dark:text-gray-400">{{ f.date_echeance }}</td>
                    <td class="px-4 py-2 text-right">
                      <span class="text-xs font-medium text-red-600 dark:text-red-400">{{ f.jours_retard }}j</span>
                    </td>
                    <td class="px-4 py-2">
                      <Link :href="route('factures.index')" class="text-xs text-primary-600 dark:text-primary-400 hover:underline">Voir</Link>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>

          <!-- Absentéisme élevé -->
          <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">
            <button
              @click="openPanel = openPanel === 'absenteisme' ? null : 'absenteisme'"
              class="w-full flex items-center justify-between px-5 py-4 text-left hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors"
            >
              <div class="flex items-center gap-3">
                <span class="w-2.5 h-2.5 rounded-full bg-orange-500 shrink-0"></span>
                <span class="text-sm font-semibold text-gray-900 dark:text-white">Absentéisme élevé (>5 abs. non just. ce mois)</span>
                <span
                  v-if="alertes.absenteisme.length > 0"
                  class="text-xs font-semibold text-orange-700 bg-orange-100 dark:bg-orange-900/30 dark:text-orange-400 px-1.5 py-0.5 rounded"
                >{{ alertes.absenteisme.length }}</span>
                <span v-else class="text-xs text-gray-400">Aucune</span>
              </div>
              <ChevronDownIcon class="w-4 h-4 text-gray-400 transition-transform" :class="{ 'rotate-180': openPanel === 'absenteisme' }" />
            </button>
            <div v-if="openPanel === 'absenteisme' && alertes.absenteisme.length > 0" class="border-t border-gray-100 dark:border-gray-800 overflow-x-auto">
              <table class="w-full text-sm">
                <thead>
                  <tr class="bg-gray-50 dark:bg-gray-800 text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wide">
                    <th class="px-4 py-2 text-left font-medium">Élève</th>
                    <th class="px-4 py-2 text-left font-medium">Classe</th>
                    <th class="px-4 py-2 text-right font-medium">Absences</th>
                    <th class="px-4 py-2"></th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                  <tr v-for="a in alertes.absenteisme" :key="a.eleve_id" class="hover:bg-gray-50 dark:hover:bg-gray-800">
                    <td class="px-4 py-2 font-medium text-gray-900 dark:text-white">{{ a.eleve_nom }}</td>
                    <td class="px-4 py-2 text-gray-600 dark:text-gray-400">{{ a.classe }}</td>
                    <td class="px-4 py-2 text-right">
                      <span class="text-xs font-semibold text-orange-600 dark:text-orange-400">{{ a.nb_absences }}</span>
                    </td>
                    <td class="px-4 py-2">
                      <Link :href="route('absences.index')" class="text-xs text-primary-600 dark:text-primary-400 hover:underline">Voir</Link>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>

          <!-- Retards de saisie -->
          <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">
            <button
              @click="openPanel = openPanel === 'retards' ? null : 'retards'"
              class="w-full flex items-center justify-between px-5 py-4 text-left hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors"
            >
              <div class="flex items-center gap-3">
                <span class="w-2.5 h-2.5 rounded-full bg-yellow-500 shrink-0"></span>
                <span class="text-sm font-semibold text-gray-900 dark:text-white">Retards de saisie (évals >7j)</span>
                <span
                  v-if="alertes.retards_saisie.length > 0"
                  class="text-xs font-semibold text-yellow-700 bg-yellow-100 dark:bg-yellow-900/30 dark:text-yellow-400 px-1.5 py-0.5 rounded"
                >{{ alertes.retards_saisie.length }}</span>
                <span v-else class="text-xs text-gray-400">Aucune</span>
              </div>
              <ChevronDownIcon class="w-4 h-4 text-gray-400 transition-transform" :class="{ 'rotate-180': openPanel === 'retards' }" />
            </button>
            <div v-if="openPanel === 'retards' && alertes.retards_saisie.length > 0" class="border-t border-gray-100 dark:border-gray-800 overflow-x-auto">
              <table class="w-full text-sm">
                <thead>
                  <tr class="bg-gray-50 dark:bg-gray-800 text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wide">
                    <th class="px-4 py-2 text-left font-medium">Évaluation</th>
                    <th class="px-4 py-2 text-left font-medium">Classe</th>
                    <th class="px-4 py-2 text-left font-medium">Matière</th>
                    <th class="px-4 py-2 text-left font-medium">Statut</th>
                    <th class="px-4 py-2 text-right font-medium">Retard (j)</th>
                    <th class="px-4 py-2"></th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                  <tr v-for="e in alertes.retards_saisie" :key="e.id" class="hover:bg-gray-50 dark:hover:bg-gray-800">
                    <td class="px-4 py-2 font-medium text-gray-900 dark:text-white">{{ e.libelle }}</td>
                    <td class="px-4 py-2 text-gray-600 dark:text-gray-400">{{ e.classe }}</td>
                    <td class="px-4 py-2 text-gray-600 dark:text-gray-400">{{ e.matiere }}</td>
                    <td class="px-4 py-2">
                      <span
                        class="text-xs px-1.5 py-0.5 rounded font-medium"
                        :class="e.statut === 'brouillon'
                          ? 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400'
                          : 'bg-yellow-100 text-yellow-700 dark:bg-yellow-900/30 dark:text-yellow-400'"
                      >{{ e.statut === 'brouillon' ? 'Brouillon' : 'Soumis' }}</span>
                    </td>
                    <td class="px-4 py-2 text-right">
                      <span class="text-xs font-medium text-yellow-600 dark:text-yellow-400">{{ e.jours_retard }}j</span>
                    </td>
                    <td class="px-4 py-2">
                      <Link :href="route('evaluations.show', e.id)" class="text-xs text-primary-600 dark:text-primary-400 hover:underline">Voir</Link>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>

        </div>
      </template>

    </div>
  </AppLayout>
</template>

<script setup>
import { ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import KpiCard from '@/Components/UI/KpiCard.vue'
import {
  AcademicCapIcon, BanknotesIcon, ExclamationTriangleIcon, ChartBarIcon,
  ClockIcon, DocumentTextIcon, ClipboardDocumentListIcon, CheckCircleIcon,
  ArrowDownTrayIcon, DocumentArrowDownIcon, ChevronDownIcon,
} from '@heroicons/vue/24/outline'

const props = defineProps({
  finance:    Object,
  academique: Object,
  alertes:    Object,
  annees:     { type: Array, default: () => [] },
  filters:    { type: Object, default: () => ({}) },
})

const openPanel = ref(null)

const formatMoney = (v) => {
  if (v == null) return '—'
  return new Intl.NumberFormat('fr-CM', { style: 'currency', currency: 'XAF', maximumFractionDigits: 0 }).format(v)
}

const applyFilter = (anneeId) => {
  router.get(route('rapports.index'), { annee_id: anneeId }, { preserveState: true })
}

const exportExcel = (type) => {
  const url = route('rapports.export-excel', { type, annee_id: props.filters.annee_id })
  window.open(url, '_blank')
}

const exportPdf = (type) => {
  const url = route('rapports.export-pdf', { type, annee_id: props.filters.annee_id })
  window.open(url, '_blank')
}
</script>
