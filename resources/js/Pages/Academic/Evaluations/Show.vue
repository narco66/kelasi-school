<template>
  <Head :title="`${evaluation.matiere?.libelle} – ${evaluation.classe?.libelle}`" />
  <AppLayout :title="`${evaluation.matiere?.libelle} – ${evaluation.classe?.libelle}`">
    <div class="p-6 space-y-6 max-w-5xl mx-auto">

      <!-- Header card -->
      <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-6">
        <div class="flex items-start justify-between gap-4">
          <div class="space-y-1">
            <div class="flex items-center gap-2 flex-wrap">
              <h1 class="text-xl font-bold text-gray-900 dark:text-white"
                :style="evaluation.matiere?.couleur ? { color: evaluation.matiere.couleur } : {}">
                {{ evaluation.matiere?.libelle }}
              </h1>
              <Badge :variant="statutVariant(evaluation.statut)">{{ statutLabel(evaluation.statut) }}</Badge>
              <span
                v-if="!evaluation.is_editable"
                class="inline-flex items-center gap-1 text-xs px-2 py-0.5 rounded-full bg-gray-100 dark:bg-gray-800 text-gray-500 dark:text-gray-400"
              >
                <LockClosedIcon class="w-3 h-3" />
                Lecture seule
              </span>
            </div>
            <p class="text-sm text-gray-500 dark:text-gray-400 flex items-center gap-3 flex-wrap">
              <span>{{ evaluation.classe?.libelle }}</span>
              <span>·</span>
              <span>{{ evaluation.periode?.libelle }}</span>
              <span>·</span>
              <span>{{ evaluation.type_evaluation?.libelle }}</span>
              <span>·</span>
              <span>Barème : <strong class="text-gray-700 dark:text-gray-300">{{ evaluation.bareme }}</strong></span>
              <span>·</span>
              <span>{{ formatDate(evaluation.date_eval) }}</span>
            </p>
            <p v-if="!evaluation.is_editable" class="text-xs text-amber-600 dark:text-amber-400">
              <span v-if="evaluation.statut === 'soumis'">Soumis à validation — saisie de notes désactivée jusqu'à un retour en brouillon</span>
              <span v-else-if="evaluation.statut === 'valide'">Validé — saisie désactivée</span>
              <span v-else-if="evaluation.is_locked">Verrouillé définitivement — aucune modification possible</span>
            </p>
          </div>

          <!-- Workflow buttons -->
          <div class="flex items-center gap-2 shrink-0">
            <button
              v-if="evaluation.statut === 'brouillon'"
              @click="changeStatut('submit')"
              class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-medium rounded-lg bg-amber-50 dark:bg-amber-900/20 text-amber-700 dark:text-amber-400 hover:bg-amber-100 transition-colors border border-amber-200 dark:border-amber-800"
            >
              <PaperAirplaneIcon class="w-4 h-4" />
              Soumettre
            </button>
            <button
              v-if="evaluation.statut === 'soumis'"
              @click="changeStatut('approve')"
              class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-medium rounded-lg bg-green-50 dark:bg-green-900/20 text-green-700 dark:text-green-400 hover:bg-green-100 transition-colors border border-green-200 dark:border-green-800"
            >
              <CheckCircleIcon class="w-4 h-4" />
              Valider
            </button>
            <button
              v-if="evaluation.statut === 'valide'"
              @click="changeStatut('lock')"
              class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-medium rounded-lg bg-primary-50 dark:bg-primary-900/20 text-primary-700 dark:text-primary-400 hover:bg-primary-100 transition-colors border border-primary-200 dark:border-primary-800"
            >
              <LockClosedIcon class="w-4 h-4" />
              Verrouiller
            </button>
          </div>
        </div>
      </div>

      <!-- Note entry grid -->
      <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-800 flex items-center justify-between">
          <h2 class="text-sm font-semibold text-gray-900 dark:text-white">
            Saisie des notes — {{ localRows.length }} élève(s)
          </h2>
          <Button
            v-if="evaluation.is_editable"
            @click="saveAll"
            :loading="saving"
          >
            <CheckIcon class="w-4 h-4" />
            Enregistrer tout
          </Button>
        </div>

        <table class="w-full text-sm">
          <thead>
            <tr class="border-b border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-800/50">
              <th class="text-left px-4 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider w-8">#</th>
              <th class="text-left px-6 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">Élève</th>
              <th class="text-center px-4 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider w-32">
                Note /{{ evaluation.bareme }}
              </th>
              <th class="text-center px-4 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider w-28">Absence</th>
              <th class="text-center px-4 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider w-24" title="Cocher si note de rattrapage (substitution)">Rattrap.</th>
              <th class="px-4 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">Appréciation</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
            <tr v-if="localRows.length === 0">
              <td colspan="6" class="px-6 py-12 text-center text-sm text-gray-400">
                Aucun élève inscrit dans cette classe
              </td>
            </tr>
            <tr
              v-for="(row, idx) in localRows"
              :key="row.eleve_id"
              class="hover:bg-gray-50 dark:hover:bg-gray-800/30"
              :class="{
                'opacity-60': row.code_absence,
                'bg-amber-50/40 dark:bg-amber-900/10': row.est_rattrapage,
              }"
            >
              <!-- Rang -->
              <td class="px-4 py-2 text-xs text-gray-400 font-mono">{{ idx + 1 }}</td>
              <!-- Élève -->
              <td class="px-6 py-2">
                <p class="font-medium text-gray-900 dark:text-white">
                  {{ row.eleve?.prenom }} {{ row.eleve?.nom }}
                </p>
                <p class="text-xs text-gray-400 font-mono">{{ row.eleve?.matricule }}</p>
              </td>
              <!-- Note -->
              <td class="px-4 py-2">
                <input
                  v-model="row.valeur"
                  type="number"
                  :min="0"
                  :max="evaluation.bareme"
                  step="0.25"
                  :disabled="!!row.code_absence || !evaluation.is_editable"
                  class="w-full text-center px-2 py-1.5 text-sm rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-primary-500 disabled:opacity-40 disabled:cursor-not-allowed"
                  :placeholder="`/ ${evaluation.bareme}`"
                />
              </td>
              <!-- Absence -->
              <td class="px-4 py-2">
                <select
                  v-model="row.code_absence"
                  :disabled="!evaluation.is_editable"
                  @change="row.code_absence ? (row.valeur = null) : null"
                  class="w-full text-center px-2 py-1.5 text-sm rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 text-gray-700 dark:text-gray-300 focus:outline-none focus:ring-2 focus:ring-primary-500 disabled:opacity-40 disabled:cursor-not-allowed"
                >
                  <option value="">—</option>
                  <option value="ABS" title="Absence injustifiée — compte 0 dans la moyenne">ABS</option>
                  <option value="EXC" title="Absence excusée — évaluation neutralisée">EXC</option>
                  <option value="NE"  title="Non évalué — évaluation neutralisée">NE</option>
                </select>
              </td>
              <!-- Rattrapage -->
              <td class="px-4 py-2 text-center">
                <input
                  v-model="row.est_rattrapage"
                  type="checkbox"
                  :disabled="!evaluation.is_editable"
                  class="w-4 h-4 text-amber-500 rounded border-gray-300 focus:ring-amber-500 disabled:opacity-40 disabled:cursor-not-allowed"
                  title="Note de rattrapage — substitue la note d'origine"
                />
              </td>
              <!-- Appréciation -->
              <td class="px-4 py-2">
                <input
                  v-model="row.appreciation"
                  type="text"
                  :disabled="!evaluation.is_editable"
                  placeholder="Optionnel"
                  class="w-full px-2 py-1.5 text-sm rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-primary-500 disabled:opacity-40 disabled:cursor-not-allowed"
                />
              </td>
            </tr>
          </tbody>
        </table>

        <!-- Footer save -->
        <div v-if="evaluation.is_editable && localRows.length" class="px-6 py-4 border-t border-gray-200 dark:border-gray-800 flex items-center justify-between gap-4">
          <p class="text-xs text-gray-400 space-x-3">
            <span><span class="font-semibold text-red-600">ABS</span> = 0 comptabilisé</span>
            <span><span class="font-semibold text-blue-600">EXC / NE</span> = neutralisé (exclu de la moyenne)</span>
            <span><span class="font-semibold text-amber-600">Rattrap.</span> = note de substitution</span>
          </p>
          <Button @click="saveAll" :loading="saving">
            <CheckIcon class="w-4 h-4" />
            Enregistrer tout
          </Button>
        </div>
      </div>

      <!-- Back link -->
      <Link :href="route('evaluations.index')" class="text-sm text-primary-600 dark:text-primary-400 hover:underline">
        ← Retour à la liste
      </Link>

    </div>
  </AppLayout>
</template>

<script setup>
import { ref, reactive } from 'vue'
import AppLayout from '@/Layouts/AppLayout.vue'
import Button from '@/Components/UI/Button.vue'
import Badge from '@/Components/UI/Badge.vue'
import { Head, router, Link } from '@inertiajs/vue3'
import {
  CheckIcon, LockClosedIcon, PaperAirplaneIcon, CheckCircleIcon,
} from '@heroicons/vue/24/outline'

const props = defineProps({
  evaluation: Object,
  rows:       Array,
})

// Local reactive copy for note editing
const localRows = reactive(
  props.rows.map(r => ({
    eleve_id:       r.eleve_id,
    eleve:          r.eleve,
    valeur:         r.valeur ?? '',
    code_absence:   r.code_absence ?? '',
    appreciation:   r.appreciation ?? '',
    est_rattrapage: r.est_rattrapage ?? false,
  }))
)

const saving = ref(false)

const saveAll = () => {
  saving.value = true
  router.post(
    route('evaluations.notes.save', props.evaluation.id),
    {
      notes: localRows.map(r => ({
        eleve_id:       r.eleve_id,
        valeur:         r.code_absence ? null : (r.valeur === '' ? null : r.valeur),
        code_absence:   r.code_absence || null,
        appreciation:   r.appreciation || null,
        est_rattrapage: r.est_rattrapage ? 1 : 0,
      })),
    },
    {
      preserveState: true,
      onFinish: () => { saving.value = false },
    }
  )
}

const changeStatut = (action) => {
  const routeName = {
    submit:  'evaluations.submit',
    approve: 'evaluations.approve',
    lock:    'evaluations.lock',
  }[action]
  router.post(route(routeName, props.evaluation.id))
}

const formatDate = (d) => {
  if (!d) return '—'
  return new Date(d).toLocaleDateString('fr-FR', { day: '2-digit', month: 'long', year: 'numeric' })
}

const statutLabel   = (s) => ({ brouillon: 'Brouillon', soumis: 'Soumis', valide: 'Validé', verrouille: 'Verrouillé' }[s] || s)
const statutVariant = (s) => ({ brouillon: 'default', soumis: 'warning', valide: 'success', verrouille: 'primary' }[s] || 'default')
</script>
