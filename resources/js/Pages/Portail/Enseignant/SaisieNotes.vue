<template>
  <Head :title="`Saisie notes — ${evaluation.libelle}`" />
  <AppLayout>
    <div class="max-w-5xl mx-auto px-4 py-8 space-y-6">

      <!-- Breadcrumb -->
      <div class="flex items-center gap-2 text-sm text-gray-500 dark:text-gray-400">
        <Link :href="route('portail.enseignant.index')" class="hover:text-indigo-600 dark:hover:text-indigo-400">Tableau de bord</Link>
        <ChevronRightIcon class="w-4 h-4" />
        <span class="text-gray-900 dark:text-white font-medium">Saisie des notes</span>
      </div>

      <!-- Header + info évaluation -->
      <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-6 shadow-sm">
        <div class="flex flex-wrap items-start justify-between gap-4">
          <div>
            <h1 class="text-xl font-bold text-gray-900 dark:text-white">{{ evaluation.libelle }}</h1>
            <div class="flex flex-wrap gap-3 mt-2 text-sm text-gray-500 dark:text-gray-400">
              <span class="flex items-center gap-1"><BookOpenIcon class="w-4 h-4" /> {{ evaluation.matiere?.libelle }}</span>
              <span class="flex items-center gap-1"><AcademicCapIcon class="w-4 h-4" /> {{ evaluation.classe?.libelle }}</span>
              <span class="flex items-center gap-1"><CalendarIcon class="w-4 h-4" /> {{ formatDate(evaluation.date_eval) }}</span>
              <span class="flex items-center gap-1 font-medium text-indigo-600 dark:text-indigo-400">Barème : /{{ evaluation.bareme }}</span>
            </div>
          </div>
          <span :class="statutClass(evaluation.statut)" class="text-xs px-3 py-1 rounded-full font-medium">
            {{ statutLabel(evaluation.statut) }}
          </span>
        </div>
      </div>

      <!-- Verrouillé -->
      <div v-if="evaluation.statut !== 'brouillon'"
           class="flex items-center gap-3 p-4 bg-yellow-50 dark:bg-yellow-900/20 rounded-xl border border-yellow-200 dark:border-yellow-800">
        <LockClosedIcon class="w-5 h-5 text-yellow-600 dark:text-yellow-400 flex-shrink-0" />
        <p class="text-sm text-yellow-700 dark:text-yellow-300">
          Cette évaluation est en statut <strong>{{ statutLabel(evaluation.statut) }}</strong>. La saisie de notes est uniquement possible en statut brouillon.
        </p>
      </div>

      <!-- Stats rapides -->
      <div v-if="evaluation.statut === 'brouillon'" class="flex gap-4 text-sm">
        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 px-4 py-3 text-center">
          <p class="text-lg font-bold text-gray-900 dark:text-white">{{ lignes.length }}</p>
          <p class="text-xs text-gray-500 dark:text-gray-400">Élèves</p>
        </div>
        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 px-4 py-3 text-center">
          <p class="text-lg font-bold text-green-600 dark:text-green-400">{{ nbNotesSaisies }}</p>
          <p class="text-xs text-gray-500 dark:text-gray-400">Notes saisies</p>
        </div>
        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 px-4 py-3 text-center">
          <p class="text-lg font-bold text-indigo-600 dark:text-indigo-400">{{ moyenneClasse }}</p>
          <p class="text-xs text-gray-500 dark:text-gray-400">Moyenne /20</p>
        </div>
      </div>

      <!-- Table de saisie -->
      <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 overflow-hidden shadow-sm">
        <table class="w-full text-sm">
          <thead class="bg-gray-50 dark:bg-gray-800">
            <tr>
              <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">#</th>
              <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Élève</th>
              <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Note /{{ evaluation.bareme }}</th>
              <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Absence</th>
              <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Appréciation</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
            <tr v-for="(ligne, idx) in form.notes" :key="ligne.eleve_id"
                :class="{'bg-orange-50 dark:bg-orange-900/10': ligne.code_absence}"
                class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
              <td class="px-4 py-2.5 text-gray-400 dark:text-gray-500 text-xs">{{ idx + 1 }}</td>
              <td class="px-4 py-2.5">
                <div class="flex items-center gap-2">
                  <div v-if="lignes[idx].photo_path"
                       class="w-7 h-7 rounded-full bg-cover bg-center flex-shrink-0"
                       :style="{ backgroundImage: `url(/storage/${lignes[idx].photo_path})` }"></div>
                  <div v-else class="w-7 h-7 rounded-full bg-indigo-100 dark:bg-indigo-900/30 flex items-center justify-center flex-shrink-0">
                    <span class="text-xs font-semibold text-indigo-700 dark:text-indigo-400">
                      {{ lignes[idx].prenom?.[0] }}{{ lignes[idx].nom?.[0] }}
                    </span>
                  </div>
                  <span class="font-medium text-gray-900 dark:text-white text-xs">{{ lignes[idx].prenom }} {{ lignes[idx].nom }}</span>
                </div>
              </td>
              <td class="px-4 py-2.5 text-center">
                <input
                  v-model="ligne.valeur"
                  :disabled="evaluation.statut !== 'brouillon' || !!ligne.code_absence"
                  type="number"
                  :min="0"
                  :max="evaluation.bareme"
                  step="0.5"
                  class="w-20 text-center border border-gray-300 dark:border-gray-700 rounded-lg px-2 py-1.5 text-sm bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-indigo-500 focus:border-transparent disabled:opacity-40 disabled:cursor-not-allowed"
                  @input="ligne.code_absence = null"
                />
              </td>
              <td class="px-4 py-2.5 text-center">
                <select
                  v-model="ligne.code_absence"
                  :disabled="evaluation.statut !== 'brouillon'"
                  class="text-xs border border-gray-300 dark:border-gray-700 rounded-lg px-2 py-1.5 bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-indigo-500 focus:border-transparent disabled:opacity-40 disabled:cursor-not-allowed"
                  @change="ligne.valeur = null"
                >
                  <option :value="null">—</option>
                  <option value="ABS">Absent</option>
                  <option value="EXC">Excusé</option>
                  <option value="NE">N.E.</option>
                </select>
              </td>
              <td class="px-4 py-2.5">
                <input
                  v-model="ligne.appreciation"
                  :disabled="evaluation.statut !== 'brouillon'"
                  type="text"
                  maxlength="500"
                  placeholder="Appréciation..."
                  class="w-full border border-gray-300 dark:border-gray-700 rounded-lg px-2 py-1.5 text-xs bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-indigo-500 focus:border-transparent disabled:opacity-40 disabled:cursor-not-allowed"
                />
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Actions -->
      <div v-if="evaluation.statut === 'brouillon'" class="flex items-center justify-between">
        <p v-if="$page.props.flash?.success" class="text-sm text-green-600 dark:text-green-400 flex items-center gap-1">
          <CheckCircleIcon class="w-4 h-4" />
          {{ $page.props.flash.success }}
        </p>
        <div class="flex gap-3 ml-auto">
          <Link :href="route('portail.enseignant.index')" class="px-4 py-2 text-sm text-gray-600 dark:text-gray-400 border border-gray-300 dark:border-gray-700 rounded-xl hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors">
            Annuler
          </Link>
          <button
            @click="submit"
            :disabled="saving"
            class="px-6 py-2 text-sm font-medium bg-indigo-600 text-white rounded-xl hover:bg-indigo-700 disabled:opacity-50 transition-colors flex items-center gap-2">
            <ArrowUpTrayIcon v-if="!saving" class="w-4 h-4" />
            <span v-if="saving" class="w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
            {{ saving ? 'Enregistrement...' : 'Enregistrer les notes' }}
          </button>
        </div>
      </div>

    </div>
  </AppLayout>
</template>

<script setup>
import { ref, computed } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import {
  ChevronRightIcon, AcademicCapIcon, CalendarIcon, BookOpenIcon,
  LockClosedIcon, CheckCircleIcon, ArrowUpTrayIcon,
} from '@heroicons/vue/24/outline'

const props = defineProps({
  evaluation: Object,
  lignes:     Array,
})

const saving = ref(false)

// Formulaire initialisé depuis les lignes existantes
const form = ref({
  notes: props.lignes.map(l => ({
    eleve_id:      l.eleve_id,
    valeur:        l.valeur ?? null,
    code_absence:  l.code_absence ?? null,
    appreciation:  l.appreciation ?? null,
  })),
})

const nbNotesSaisies = computed(() => form.value.notes.filter(n => n.valeur !== null || n.code_absence).length)

const moyenneClasse = computed(() => {
  const withNotes = form.value.notes.filter(n => n.valeur !== null && !n.code_absence)
  if (!withNotes.length) return '—'
  const sum = withNotes.reduce((acc, n) => acc + (parseFloat(n.valeur) / parseFloat(props.evaluation.bareme)) * 20, 0)
  return (sum / withNotes.length).toFixed(2)
})

const submit = () => {
  saving.value = true
  router.post(route('portail.enseignant.evaluation.notes.save', props.evaluation.id), form.value, {
    preserveScroll: true,
    onFinish: () => { saving.value = false },
  })
}

const formatDate = (d) => d ? new Date(d).toLocaleDateString('fr-FR') : '—'

const statutLabel = (s) => ({
  brouillon: 'Brouillon', soumis: 'Soumis', valide: 'Validé', verrouille: 'Verrouillé',
}[s] || s)

const statutClass = (s) => ({
  brouillon: 'bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-400',
  soumis:    'bg-blue-100 dark:bg-blue-900/20 text-blue-700 dark:text-blue-400',
  valide:    'bg-green-100 dark:bg-green-900/20 text-green-700 dark:text-green-400',
  verrouille:'bg-purple-100 dark:bg-purple-900/20 text-purple-700 dark:text-purple-400',
}[s] || '')
</script>
