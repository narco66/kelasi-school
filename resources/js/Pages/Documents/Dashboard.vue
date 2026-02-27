<template>
  <Head title="Documents administratifs" />
  <AppLayout title="Documents administratifs">
    <div class="p-6 space-y-6">

      <!-- Header -->
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-xl font-bold text-gray-900 dark:text-white">Gestion des documents officiels</h1>
          <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Vue d'ensemble — billets, attestations et certificats</p>
        </div>
        <div class="flex items-center gap-2">
          <Link :href="route('documents.billets.index')"
            class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium rounded-xl border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors">
            <TicketIcon class="w-4 h-4" /> Billets
          </Link>
          <Link :href="route('documents.attestations-inscription.index')"
            class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium rounded-xl border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors">
            <AcademicCapIcon class="w-4 h-4" /> Attestations inscription
          </Link>
          <Link :href="route('documents.attestations-emploi.index')"
            class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium rounded-xl border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors">
            <BriefcaseIcon class="w-4 h-4" /> Attestations emploi
          </Link>
        </div>
      </div>

      <!-- KPI Stats -->
      <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4">
        <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-4 text-center">
          <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Total</p>
          <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ stats.total }}</p>
        </div>
        <div class="bg-white dark:bg-gray-900 rounded-2xl border border-yellow-200 dark:border-yellow-900 p-4 text-center">
          <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Brouillons</p>
          <p class="text-2xl font-bold text-yellow-600 dark:text-yellow-400">{{ stats.brouillons }}</p>
        </div>
        <div class="bg-white dark:bg-gray-900 rounded-2xl border border-blue-200 dark:border-blue-900 p-4 text-center">
          <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">En attente validation</p>
          <p class="text-2xl font-bold text-blue-600 dark:text-blue-400">{{ stats.en_attente }}</p>
        </div>
        <div class="bg-white dark:bg-gray-900 rounded-2xl border border-green-200 dark:border-green-900 p-4 text-center">
          <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Validés aujourd'hui</p>
          <p class="text-2xl font-bold text-green-600 dark:text-green-400">{{ stats.valides_today }}</p>
        </div>
        <div class="bg-white dark:bg-gray-900 rounded-2xl border border-indigo-200 dark:border-indigo-900 p-4 text-center">
          <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Imprimés</p>
          <p class="text-2xl font-bold text-indigo-600 dark:text-indigo-400">{{ stats.imprimes }}</p>
        </div>
        <div class="bg-white dark:bg-gray-900 rounded-2xl border border-red-200 dark:border-red-900 p-4 text-center">
          <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Annulés</p>
          <p class="text-2xl font-bold text-red-600 dark:text-red-400">{{ stats.annules }}</p>
        </div>
      </div>

      <!-- Content: Recents + Par Type -->
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Documents récents -->
        <div class="lg:col-span-2 bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800">
          <div class="px-5 py-4 border-b border-gray-200 dark:border-gray-800 flex items-center justify-between">
            <h2 class="font-semibold text-gray-900 dark:text-white text-sm">Documents récents</h2>
          </div>
          <div class="divide-y divide-gray-100 dark:divide-gray-800">
            <div v-if="recents.length === 0" class="px-5 py-12 text-center">
              <DocumentTextIcon class="w-10 h-10 text-gray-300 dark:text-gray-700 mx-auto mb-2" />
              <p class="text-sm text-gray-500 dark:text-gray-400">Aucun document créé</p>
            </div>
            <div
              v-for="doc in recents"
              :key="doc.id"
              class="px-5 py-3 flex items-center gap-3"
            >
              <!-- Type badge color -->
              <span
                class="w-2 h-8 rounded-full flex-shrink-0"
                :style="{ backgroundColor: doc.type_document?.couleur ?? '#6366f1' }"
              ></span>
              <div class="flex-1 min-w-0">
                <p class="text-sm font-medium text-gray-900 dark:text-white font-mono">{{ doc.numero }}</p>
                <p class="text-xs text-gray-500 dark:text-gray-400 truncate">
                  {{ doc.type_document?.libelle }} · par {{ doc.created_by?.prenom }} {{ doc.created_by?.nom }}
                </p>
              </div>
              <div class="text-right flex-shrink-0">
                <Badge :variant="statutVariant(doc.statut)">{{ statutLabel(doc.statut) }}</Badge>
                <p class="text-xs text-gray-400 mt-0.5">{{ formatDate(doc.created_at) }}</p>
              </div>
            </div>
          </div>
        </div>

        <!-- Par type de document -->
        <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800">
          <div class="px-5 py-4 border-b border-gray-200 dark:border-gray-800">
            <h2 class="font-semibold text-gray-900 dark:text-white text-sm">Répartition par type</h2>
          </div>
          <div class="p-5 space-y-3">
            <div v-if="parTypeGrouped.length === 0" class="text-center py-8">
              <p class="text-sm text-gray-500 dark:text-gray-400">Aucune donnée</p>
            </div>
            <div v-for="typeGroup in parTypeGrouped" :key="typeGroup.code" class="space-y-1">
              <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                  <span class="w-2.5 h-2.5 rounded-full flex-shrink-0"
                    :style="{ backgroundColor: typeGroup.couleur ?? '#6366f1' }"></span>
                  <span class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ typeGroup.code }}</span>
                </div>
                <span class="text-sm font-bold text-gray-900 dark:text-white">{{ typeGroup.total }}</span>
              </div>
              <p class="text-xs text-gray-400 ml-4 truncate">{{ typeGroup.libelle }}</p>
              <!-- Statut breakdown -->
              <div class="flex gap-1 ml-4 flex-wrap">
                <span v-for="s in typeGroup.statuts" :key="s.statut"
                  class="text-xs px-1.5 py-0.5 rounded-full"
                  :class="statutBadgeClass(s.statut)">
                  {{ s.total }} {{ statutLabel(s.statut) }}
                </span>
              </div>
            </div>
          </div>
        </div>
      </div>

    </div>
  </AppLayout>
</template>

<script setup>
import { computed } from 'vue'
import AppLayout from '@/Layouts/AppLayout.vue'
import Badge from '@/Components/UI/Badge.vue'
import { Head, Link } from '@inertiajs/vue3'
import {
  DocumentTextIcon, TicketIcon, AcademicCapIcon, BriefcaseIcon,
} from '@heroicons/vue/24/outline'

const props = defineProps({
  stats:   Object,
  recents: Array,
  parType: Array,
})

// Group parType by type_document
const parTypeGrouped = computed(() => {
  const map = {}
  for (const row of (props.parType ?? [])) {
    const code = row.type_document?.code ?? '?'
    if (!map[code]) {
      map[code] = {
        code,
        libelle: row.type_document?.libelle ?? '',
        couleur: row.type_document?.couleur,
        total: 0,
        statuts: [],
      }
    }
    map[code].total += row.total
    map[code].statuts.push({ statut: row.statut, total: row.total })
  }
  return Object.values(map).sort((a, b) => b.total - a.total)
})

const formatDate = (d) => {
  if (!d) return '—'
  return new Date(d).toLocaleDateString('fr-FR', { day: '2-digit', month: 'short', year: 'numeric' })
}

const statutLabel = (s) => ({
  brouillon: 'Brouillon',
  soumis:    'Soumis',
  valide:    'Validé',
  imprime:   'Imprimé',
  archive:   'Archivé',
  annule:    'Annulé',
}[s] || s)

const statutVariant = (s) => ({
  brouillon: 'default',
  soumis:    'info',
  valide:    'success',
  imprime:   'success',
  archive:   'default',
  annule:    'danger',
}[s] || 'default')

const statutBadgeClass = (s) => ({
  brouillon: 'bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-400',
  soumis:    'bg-blue-50 dark:bg-blue-900/20 text-blue-600 dark:text-blue-400',
  valide:    'bg-green-50 dark:bg-green-900/20 text-green-600 dark:text-green-400',
  imprime:   'bg-indigo-50 dark:bg-indigo-900/20 text-indigo-600 dark:text-indigo-400',
  archive:   'bg-gray-100 dark:bg-gray-800 text-gray-500 dark:text-gray-500',
  annule:    'bg-red-50 dark:bg-red-900/20 text-red-600 dark:text-red-400',
}[s] || 'bg-gray-100 text-gray-600')
</script>
