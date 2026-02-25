<template>
  <Head :title="`Erreur ${status}`" />
  <AppLayout :title="`Erreur ${status}`">
    <div class="flex flex-col items-center justify-center min-h-[60vh] p-6 text-center">
      <!-- Status badge -->
      <div
        class="inline-flex items-center justify-center w-24 h-24 rounded-full mb-6"
        :class="badgeClass"
      >
        <component :is="icon" class="w-12 h-12" />
      </div>

      <!-- Code -->
      <p class="text-6xl font-extrabold mb-2" :class="codeClass">{{ status }}</p>

      <!-- Title -->
      <h1 class="text-2xl font-bold text-gray-900 dark:text-white mb-3">
        {{ title }}
      </h1>

      <!-- Message -->
      <p class="text-gray-500 dark:text-gray-400 max-w-md mb-2">
        {{ message }}
      </p>

      <!-- Technical detail (only in non-production) -->
      <p
        v-if="details"
        class="text-xs text-gray-400 dark:text-gray-600 max-w-lg mb-6 font-mono bg-gray-100 dark:bg-gray-800 rounded-lg px-4 py-2"
      >
        {{ details }}
      </p>
      <div v-else class="mb-6" />

      <!-- Actions -->
      <div class="flex flex-wrap items-center justify-center gap-3">
        <button
          type="button"
          class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-700 text-sm font-medium transition"
          @click="router.visit(history.length > 1 ? window.history.go(-1) : route('dashboard'))"
        >
          <ArrowLeftIcon class="w-4 h-4" />
          Retour
        </button>

        <Link
          :href="route('dashboard')"
          class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-primary-600 hover:bg-primary-700 text-white text-sm font-medium transition"
        >
          <HomeIcon class="w-4 h-4" />
          Tableau de bord
        </Link>
      </div>

      <!-- Hint for 403 -->
      <p
        v-if="status === 403"
        class="mt-8 text-xs text-gray-400 dark:text-gray-600 max-w-sm"
      >
        Si vous pensez qu'il s'agit d'une erreur, contactez votre administrateur
        ou revenez sur la page précédente.
      </p>
    </div>
  </AppLayout>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { router } from '@inertiajs/vue3'
import { Head, Link } from '@inertiajs/vue3'
import {
  ShieldExclamationIcon,
  MagnifyingGlassIcon,
  ExclamationTriangleIcon,
  ServerStackIcon,
  ArrowLeftIcon,
  HomeIcon,
} from '@heroicons/vue/24/outline'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps<{
  status: number
  message?: string
  details?: string | null
}>()

const map: Record<number, { title: string; msg: string; icon: unknown; badge: string; code: string }> = {
  401: {
    title: 'Non authentifié',
    msg:   'Vous devez être connecté pour accéder à cette ressource.',
    icon:  ShieldExclamationIcon,
    badge: 'bg-yellow-100 dark:bg-yellow-900/30 text-yellow-600 dark:text-yellow-400',
    code:  'text-yellow-500',
  },
  403: {
    title: 'Accès refusé',
    msg:   'Vous ne disposez pas des permissions nécessaires pour effectuer cette action.',
    icon:  ShieldExclamationIcon,
    badge: 'bg-red-100 dark:bg-red-900/30 text-red-600 dark:text-red-400',
    code:  'text-red-500',
  },
  404: {
    title: 'Page introuvable',
    msg:   "La ressource que vous recherchez n'existe pas ou a été déplacée.",
    icon:  MagnifyingGlassIcon,
    badge: 'bg-blue-100 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400',
    code:  'text-blue-500',
  },
  419: {
    title: 'Session expirée',
    msg:   'Votre session a expiré. Veuillez recharger la page et réessayer.',
    icon:  ExclamationTriangleIcon,
    badge: 'bg-orange-100 dark:bg-orange-900/30 text-orange-600 dark:text-orange-400',
    code:  'text-orange-500',
  },
  422: {
    title: 'Données invalides',
    msg:   'Les données soumises ne sont pas valides.',
    icon:  ExclamationTriangleIcon,
    badge: 'bg-orange-100 dark:bg-orange-900/30 text-orange-600 dark:text-orange-400',
    code:  'text-orange-500',
  },
  500: {
    title: 'Erreur serveur',
    msg:   'Une erreur interne est survenue. Veuillez réessayer ou contacter l\'administrateur.',
    icon:  ServerStackIcon,
    badge: 'bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-400',
    code:  'text-gray-500',
  },
}

const entry = computed(() => map[props.status] ?? {
  title: 'Erreur inattendue',
  msg:   'Une erreur inattendue est survenue.',
  icon:  ExclamationTriangleIcon,
  badge: 'bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-400',
  code:  'text-gray-500',
})

const title      = computed(() => entry.value.title)
const message    = computed(() => props.message && props.message !== 'This action is unauthorized.'
  ? props.message
  : entry.value.msg)
const icon       = computed(() => entry.value.icon)
const badgeClass = computed(() => entry.value.badge)
const codeClass  = computed(() => entry.value.code)
</script>
