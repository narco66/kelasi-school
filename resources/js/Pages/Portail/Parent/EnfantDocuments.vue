<template>
  <Head :title="`Documents — ${eleve.prenom} ${eleve.nom}`" />
  <AppLayout>
    <div class="max-w-4xl mx-auto px-4 py-8 space-y-6">

      <!-- Breadcrumb -->
      <div class="flex items-center gap-2 text-sm text-gray-500 dark:text-gray-400">
        <Link :href="route('portail.parent.index')" class="hover:text-indigo-600 dark:hover:text-indigo-400">Tableau de bord</Link>
        <ChevronRightIcon class="w-4 h-4" />
        <span class="text-gray-900 dark:text-white font-medium">{{ eleve.prenom }} {{ eleve.nom }}</span>
        <ChevronRightIcon class="w-4 h-4" />
        <span class="text-gray-900 dark:text-white font-medium">Documents</span>
      </div>

      <!-- Header -->
      <div>
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Documents — {{ eleve.prenom }} {{ eleve.nom }}</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Documents officiels délivrés par l'établissement</p>
      </div>

      <!-- Pas de documents -->
      <div v-if="!documents.length" class="text-center py-16 text-gray-400 dark:text-gray-500">
        <DocumentTextIcon class="w-12 h-12 mx-auto mb-3 opacity-40" />
        <p class="text-sm">Aucun document disponible pour le moment.</p>
      </div>

      <!-- Liste des documents -->
      <div v-else class="space-y-3">
        <div v-for="doc in documents" :key="doc.id"
             class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-5 flex items-center justify-between shadow-sm hover:border-indigo-300 dark:hover:border-indigo-700 transition-colors">
          <div class="flex items-center gap-4">
            <div class="w-10 h-10 rounded-xl flex items-center justify-center bg-indigo-100 dark:bg-indigo-900/20 text-indigo-600 dark:text-indigo-400">
              <DocumentTextIcon class="w-5 h-5" />
            </div>
            <div>
              <p class="font-semibold text-gray-900 dark:text-white text-sm">{{ doc.type_document?.libelle ?? 'Document' }}</p>
              <p class="text-xs text-gray-500 dark:text-gray-400 font-mono">{{ doc.numero }}</p>
              <p class="text-xs text-gray-400 dark:text-gray-500 mt-0.5">{{ formatDate(doc.created_at) }}</p>
            </div>
          </div>
          <span :class="doc.statut === 'imprime'
            ? 'bg-green-100 dark:bg-green-900/20 text-green-700 dark:text-green-400'
            : 'bg-blue-100 dark:bg-blue-900/20 text-blue-700 dark:text-blue-400'"
            class="text-xs px-2.5 py-1 rounded-full font-medium">
            {{ statutLabel(doc.statut) }}
          </span>
        </div>
      </div>

    </div>
  </AppLayout>
</template>

<script setup>
import { Head, Link } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import { DocumentTextIcon, ChevronRightIcon } from '@heroicons/vue/24/outline'

const props = defineProps({
  eleve:     Object,
  documents: Array,
})

const formatDate = (d) => d ? new Date(d).toLocaleDateString('fr-FR') : '—'
const statutLabel = (s) => ({ valide: 'Validé', imprime: 'Imprimé', archive: 'Archivé' }[s] || s)
</script>
