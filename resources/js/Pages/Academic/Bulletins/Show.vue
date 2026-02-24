<template>
  <Head :title="`Bulletin – ${bulletin.eleve?.prenom} ${bulletin.eleve?.nom}`" />
  <AppLayout :title="`Bulletin – ${bulletin.eleve?.prenom} ${bulletin.eleve?.nom}`">
    <div class="p-6 space-y-6 max-w-5xl mx-auto">

      <!-- Back -->
      <Link :href="route('bulletins.index')" class="text-sm text-primary-600 dark:text-primary-400 hover:underline">
        ← Retour aux bulletins
      </Link>

      <!-- Bulletin card -->
      <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">

        <!-- Header -->
        <div class="p-6 border-b border-gray-200 dark:border-gray-800">
          <div class="flex items-start justify-between gap-4">
            <div class="space-y-1">
              <div class="flex items-center gap-2 flex-wrap">
                <h1 class="text-xl font-bold text-gray-900 dark:text-white">
                  {{ bulletin.eleve?.prenom }} {{ bulletin.eleve?.nom }}
                </h1>
                <Badge :variant="bulletinStatutVariant(bulletin.statut)">{{ bulletinStatutLabel(bulletin.statut) }}</Badge>
                <Badge v-if="isAnnuel" variant="primary">Annuel</Badge>
              </div>
              <p class="text-sm text-gray-500 dark:text-gray-400 flex items-center gap-3 flex-wrap">
                <span class="font-mono text-xs bg-gray-100 dark:bg-gray-800 px-2 py-0.5 rounded">{{ bulletin.eleve?.matricule }}</span>
                <span>·</span>
                <span>{{ bulletin.classe?.libelle }}</span>
                <span>·</span>
                <span>{{ isAnnuel ? 'Bilan annuel' : bulletin.periode?.libelle }}</span>
                <span>·</span>
                <span>{{ bulletin.annee_scolaire?.code }}</span>
              </p>
            </div>

            <!-- Actions -->
            <div class="flex items-center gap-2 shrink-0 flex-wrap justify-end">
              <!-- PDF download -->
              <a
                :href="route('bulletins.pdf', bulletin.id)"
                target="_blank"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-medium rounded-lg bg-gray-50 dark:bg-gray-800 text-gray-700 dark:text-gray-300 hover:bg-gray-100 border border-gray-200 dark:border-gray-700 transition-colors"
              >
                <DocumentArrowDownIcon class="w-4 h-4" />
                PDF
              </a>
              <!-- Validate -->
              <button
                v-if="bulletin.statut === 'previsualise'"
                @click="changeStatut('validate')"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-medium rounded-lg bg-green-50 dark:bg-green-900/20 text-green-700 dark:text-green-400 hover:bg-green-100 border border-green-200 dark:border-green-800 transition-colors"
              >
                <CheckCircleIcon class="w-4 h-4" />
                Valider
              </button>
              <!-- Lock -->
              <button
                v-if="bulletin.statut === 'valide'"
                @click="changeStatut('lock')"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-medium rounded-lg bg-primary-50 dark:bg-primary-900/20 text-primary-700 dark:text-primary-400 hover:bg-primary-100 border border-primary-200 dark:border-primary-800 transition-colors"
              >
                <LockClosedIcon class="w-4 h-4" />
                Verrouiller
              </button>
            </div>
          </div>

          <!-- Stats summary -->
          <div class="mt-5 grid grid-cols-3 gap-4">
            <div class="bg-gray-50 dark:bg-gray-800/50 rounded-xl p-4 text-center">
              <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Moyenne générale</p>
              <p class="text-2xl font-bold" :class="moyenneClass(bulletin.moyenne_generale)">
                {{ bulletin.moyenne_generale !== null ? Number(bulletin.moyenne_generale).toFixed(2) : '—' }}
                <span class="text-sm font-normal text-gray-400">/20</span>
              </p>
            </div>
            <div class="bg-gray-50 dark:bg-gray-800/50 rounded-xl p-4 text-center">
              <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Rang</p>
              <p class="text-2xl font-bold text-gray-900 dark:text-white">
                {{ bulletin.rang_general ?? '—' }}
                <span class="text-sm font-normal text-gray-400">/ {{ bulletin.effectif_classe }}</span>
              </p>
            </div>
            <div class="bg-gray-50 dark:bg-gray-800/50 rounded-xl p-4 text-center">
              <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Moy. classe</p>
              <p class="text-2xl font-bold text-gray-600 dark:text-gray-300">
                {{ bulletin.moyenne_classe_moy !== null ? Number(bulletin.moyenne_classe_moy).toFixed(2) : '—' }}
              </p>
              <p v-if="bulletin.moyenne_classe_min" class="text-xs text-gray-400">
                Min {{ Number(bulletin.moyenne_classe_min).toFixed(2) }} – Max {{ Number(bulletin.moyenne_classe_max).toFixed(2) }}
              </p>
            </div>
          </div>
        </div>

        <!-- ── Lignes périodiques ─────────────────────────────────────────── -->
        <div v-if="!isAnnuel" class="overflow-x-auto">
          <table class="w-full text-sm">
            <thead>
              <tr class="border-b border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-800/50">
                <th class="text-left px-6 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">Matière</th>
                <th class="text-center px-4 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">Coeff.</th>
                <th
                  v-for="(_, i) in maxEvals"
                  :key="i"
                  class="text-center px-3 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider min-w-[80px]"
                >
                  Éval. {{ i + 1 }}
                </th>
                <th class="text-center px-4 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">Moy. /20</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
              <tr v-if="lignes.length === 0">
                <td colspan="10" class="px-6 py-8 text-center text-sm text-gray-400">
                  Aucune matière avec évaluation pour cette période
                </td>
              </tr>
              <tr
                v-for="ligne in lignes"
                :key="ligne.matiere.id"
                class="hover:bg-gray-50 dark:hover:bg-gray-800/30"
              >
                <td class="px-6 py-3">
                  <span class="font-medium text-sm" :style="ligne.matiere.couleur ? { color: ligne.matiere.couleur } : {}">
                    {{ ligne.matiere.libelle }}
                  </span>
                </td>
                <td class="px-4 py-3 text-center text-gray-500 dark:text-gray-400 text-xs font-mono">
                  {{ ligne.coefficient }}
                </td>
                <td v-for="(ev, i) in maxEvals" :key="i" class="px-3 py-3 text-center text-xs">
                  <template v-if="ligne.evaluations[i]">
                    <span v-if="ligne.evaluations[i].code_absence" class="font-semibold"
                      :class="['EXC','NE'].includes(ligne.evaluations[i].code_absence) ? 'text-amber-600' : 'text-red-500'">
                      {{ ligne.evaluations[i].code_absence }}
                    </span>
                    <span v-else-if="ligne.evaluations[i].valeur !== null" class="font-mono text-gray-700 dark:text-gray-300">
                      {{ Number(ligne.evaluations[i].valeur).toFixed(2) }}/{{ ligne.evaluations[i].bareme }}
                    </span>
                    <span v-else class="text-gray-300">—</span>
                  </template>
                  <span v-else class="text-gray-200 dark:text-gray-700">—</span>
                </td>
                <td class="px-4 py-3 text-center">
                  <span class="inline-block px-2 py-0.5 rounded text-xs font-bold" :class="moyenneBadgeClass(ligne.moyenne)">
                    {{ ligne.moyenne !== null ? Number(ligne.moyenne).toFixed(2) : '—' }}
                  </span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- ── Lignes annuelles ──────────────────────────────────────────── -->
        <div v-else class="overflow-x-auto">
          <table class="w-full text-sm">
            <thead>
              <tr class="border-b border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-800/50">
                <th class="text-left px-6 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">Matière</th>
                <th class="text-center px-4 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">Coeff.</th>
                <th
                  v-for="p in periodeCols"
                  :key="p.periode_id"
                  class="text-center px-4 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider min-w-[80px]"
                >
                  {{ p.periode_libelle }}
                </th>
                <th class="text-center px-4 py-3 text-xs font-semibold text-indigo-600 dark:text-indigo-400 uppercase tracking-wider">
                  Moy. Ann.
                </th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
              <tr v-if="lignes.length === 0">
                <td colspan="10" class="px-6 py-8 text-center text-sm text-gray-400">
                  Aucune matière disponible
                </td>
              </tr>
              <tr
                v-for="ligne in lignes"
                :key="ligne.matiere.id"
                class="hover:bg-gray-50 dark:hover:bg-gray-800/30"
              >
                <td class="px-6 py-3">
                  <span class="font-medium text-sm" :style="ligne.matiere.couleur ? { color: ligne.matiere.couleur } : {}">
                    {{ ligne.matiere.libelle }}
                  </span>
                </td>
                <td class="px-4 py-3 text-center text-gray-500 dark:text-gray-400 text-xs font-mono">
                  {{ ligne.coefficient }}
                </td>
                <td
                  v-for="pm in ligne.periode_moyennes"
                  :key="pm.periode_id"
                  class="px-4 py-3 text-center"
                >
                  <span class="inline-block px-2 py-0.5 rounded text-xs" :class="moyenneBadgeClass(pm.moyenne)">
                    {{ pm.moyenne !== null ? Number(pm.moyenne).toFixed(2) : '—' }}
                  </span>
                </td>
                <td class="px-4 py-3 text-center">
                  <span class="inline-block px-2 py-0.5 rounded text-xs font-bold ring-1 ring-inset ring-indigo-200 dark:ring-indigo-700"
                    :class="moyenneBadgeClass(ligne.moyenne_annuelle)">
                    {{ ligne.moyenne_annuelle !== null ? Number(ligne.moyenne_annuelle).toFixed(2) : '—' }}
                  </span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- ── Decision annuelle ─────────────────────────────────────────── -->
        <template v-if="isAnnuel">
          <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-800">
            <h3 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-3 flex items-center gap-2">
              <AcademicCapIcon class="w-4 h-4 text-indigo-500" />
              Décision du conseil de classe
            </h3>

            <!-- Show existing decision -->
            <div v-if="bulletin.decision" class="mb-4 p-3 rounded-lg bg-indigo-50 dark:bg-indigo-900/20 border border-indigo-200 dark:border-indigo-800">
              <div class="flex items-center gap-2">
                <span class="text-sm font-bold text-indigo-700 dark:text-indigo-300">
                  {{ decisionLabel(bulletin.decision.decision) }}
                </span>
                <span v-if="bulletin.decision.mention" class="text-xs text-indigo-500 dark:text-indigo-400">
                  · {{ bulletin.decision.mention }}
                </span>
              </div>
              <p v-if="bulletin.decision.justification" class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                {{ bulletin.decision.justification }}
              </p>
            </div>

            <!-- Decision form -->
            <form @submit.prevent="submitDecision" class="space-y-3" v-if="bulletin.statut !== 'verrouille'">
              <div class="grid grid-cols-2 gap-3">
                <Select v-model="decisionForm.decision" label="Décision" required :error="decisionForm.errors.decision" placeholder="Choisir une décision">
                  <option value="admis">Admis(e)</option>
                  <option value="admis_reserves">Admis(e) avec réserves</option>
                  <option value="redouble">Redouble</option>
                  <option value="oriente">Orienté(e)</option>
                </Select>
                <Input v-model="decisionForm.mention" label="Mention (optionnel)" placeholder="Ex : Très bien, Bien…" :error="decisionForm.errors.mention" />
              </div>
              <Textarea v-model="decisionForm.justification" label="Justification (optionnel)" rows="2" :error="decisionForm.errors.justification" />
              <div class="flex justify-end">
                <Button type="submit" size="sm" :loading="decisionForm.processing">
                  <CheckIcon class="w-4 h-4" />
                  Enregistrer la décision
                </Button>
              </div>
            </form>
          </div>
        </template>

        <!-- ── Appréciations ─────────────────────────────────────────────── -->
        <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-800">
          <h3 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-3 flex items-center gap-2">
            <ChatBubbleLeftEllipsisIcon class="w-4 h-4 text-blue-500" />
            Appréciations
          </h3>

          <!-- Show existing -->
          <div
            v-if="(bulletin.appreciation_generale || bulletin.appreciation_direction) && !showAppreForm"
            class="space-y-2 mb-3"
          >
            <div v-if="bulletin.appreciation_generale">
              <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1">Appréciation générale</p>
              <p class="text-sm text-gray-700 dark:text-gray-300">{{ bulletin.appreciation_generale }}</p>
            </div>
            <div v-if="bulletin.appreciation_direction">
              <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1">Mot de la direction</p>
              <p class="text-sm text-gray-700 dark:text-gray-300">{{ bulletin.appreciation_direction }}</p>
            </div>
            <button
              v-if="bulletin.statut !== 'verrouille'"
              @click="openAppreForm"
              class="text-xs text-primary-600 hover:underline mt-1"
            >
              Modifier les appréciations
            </button>
          </div>

          <!-- Form -->
          <form
            v-if="showAppreForm || (!bulletin.appreciation_generale && !bulletin.appreciation_direction && bulletin.statut !== 'verrouille')"
            @submit.prevent="submitAppreciation"
            class="space-y-3"
          >
            <Textarea v-model="appreForm.appreciation_generale" label="Appréciation générale" rows="2" :error="appreForm.errors.appreciation_generale" placeholder="Appréciation du professeur principal…" />
            <Textarea v-model="appreForm.appreciation_direction" label="Mot de la direction" rows="2" :error="appreForm.errors.appreciation_direction" placeholder="Message de la direction…" />
            <div class="flex justify-end gap-2">
              <Button v-if="bulletin.appreciation_generale || bulletin.appreciation_direction" type="button" variant="secondary" size="sm" @click="showAppreForm = false">
                Annuler
              </Button>
              <Button type="submit" size="sm" :loading="appreForm.processing">
                <CheckIcon class="w-4 h-4" />
                Enregistrer
              </Button>
            </div>
          </form>
        </div>

        <!-- Footer metadata -->
        <div class="px-6 py-3 bg-gray-50 dark:bg-gray-800/30 border-t border-gray-200 dark:border-gray-800 flex items-center justify-between text-xs text-gray-400">
          <span>Généré le {{ formatDate(bulletin.date_generation) }}</span>
          <span v-if="bulletin.validateur">Validé par {{ bulletin.validateur.prenom }} {{ bulletin.validateur.nom }}</span>
        </div>
      </div>

    </div>
  </AppLayout>
</template>

<script setup>
import { computed, ref } from 'vue'
import AppLayout from '@/Layouts/AppLayout.vue'
import Badge from '@/Components/UI/Badge.vue'
import Button from '@/Components/UI/Button.vue'
import Select from '@/Components/UI/Select.vue'
import Input from '@/Components/UI/Input.vue'
import Textarea from '@/Components/UI/Textarea.vue'
import { Head, router, Link, useForm } from '@inertiajs/vue3'
import {
  CheckCircleIcon, LockClosedIcon,
  DocumentArrowDownIcon,
  AcademicCapIcon,
  ChatBubbleLeftEllipsisIcon,
  CheckIcon,
} from '@heroicons/vue/24/outline'

const props = defineProps({
  bulletin: Object,
  lignes:   Array,
  periodes: Array,
  isAnnuel: Boolean,
})

// ── Computed ──────────────────────────────────────────────────────────────────

// Periodic: max number of evaluations across matières
const maxEvals = computed(() => {
  if (props.isAnnuel) return []
  const max = props.lignes.reduce((m, l) => Math.max(m, l.evaluations?.length ?? 0), 0)
  return Array.from({ length: max })
})

// Annual: extract period columns from first line
const periodeCols = computed(() => {
  if (!props.isAnnuel || !props.lignes.length) return []
  return props.lignes[0].periode_moyennes ?? []
})

// ── Forms ─────────────────────────────────────────────────────────────────────

const decisionForm = useForm({
  decision:      props.bulletin.decision?.decision      ?? '',
  mention:       props.bulletin.decision?.mention       ?? '',
  justification: props.bulletin.decision?.justification ?? '',
})

const appreForm = useForm({
  appreciation_generale:  props.bulletin.appreciation_generale  ?? '',
  appreciation_direction: props.bulletin.appreciation_direction ?? '',
})

const showAppreForm = ref(false)

const openAppreForm = () => {
  appreForm.appreciation_generale  = props.bulletin.appreciation_generale  ?? ''
  appreForm.appreciation_direction = props.bulletin.appreciation_direction ?? ''
  showAppreForm.value = true
}

// ── Actions ───────────────────────────────────────────────────────────────────

const changeStatut = (action) => {
  const routeName = { validate: 'bulletins.validate', lock: 'bulletins.lock' }[action]
  router.post(route(routeName, props.bulletin.id))
}

const submitDecision = () => {
  decisionForm.post(route('bulletins.decision', props.bulletin.id))
}

const submitAppreciation = () => {
  appreForm.patch(route('bulletins.appreciation', props.bulletin.id), {
    onSuccess: () => { showAppreForm.value = false },
  })
}

// ── Helpers ───────────────────────────────────────────────────────────────────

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

const moyenneBadgeClass = (m) => {
  if (m === null || m === undefined) return 'text-gray-400'
  const v = parseFloat(m)
  if (v >= 16) return 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400'
  if (v >= 12) return 'bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400'
  if (v >= 10) return 'bg-amber-100 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400'
  return 'bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400'
}

const decisionLabel = (d) => ({
  admis:          'Admis(e)',
  admis_reserves: 'Admis(e) avec réserves',
  redouble:       'Redouble',
  oriente:        'Orienté(e)',
}[d] || d)

const bulletinStatutLabel   = (s) => ({ previsualise: 'Aperçu', valide: 'Validé', verrouille: 'Verrouillé' }[s] || s)
const bulletinStatutVariant = (s) => ({ previsualise: 'default', valide: 'success', verrouille: 'primary' }[s] || 'default')
</script>
