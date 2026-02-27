<template>
  <Head title="Attestations d'emploi" />
  <AppLayout title="Attestations d'emploi">
    <div class="p-6 space-y-6">

      <!-- Header -->
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-xl font-bold text-gray-900 dark:text-white">Attestations d'emploi</h1>
          <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Certificats de travail pour le personnel enseignant</p>
        </div>
        <Button @click="openCreate">
          <PlusIcon class="w-4 h-4" />
          Générer une attestation
        </Button>
      </div>

      <!-- Filtre statut -->
      <div class="flex items-center gap-3 flex-wrap">
        <select
          :value="filters.statut"
          @change="applyFilter('statut', $event.target.value)"
          class="text-sm bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 rounded-lg px-3 py-1.5 focus:outline-none focus:ring-2 focus:ring-primary-500 text-gray-700 dark:text-gray-300"
        >
          <option value="">Tous statuts</option>
          <option value="brouillon">Brouillon</option>
          <option value="soumis">Soumis</option>
          <option value="valide">Validé</option>
          <option value="imprime">Imprimé</option>
          <option value="annule">Annulé</option>
        </select>

        <button
          v-if="filters.statut"
          @click="applyFilter('statut', '')"
          class="text-xs text-gray-500 dark:text-gray-400 hover:text-red-600 dark:hover:text-red-400 underline"
        >
          Effacer le filtre
        </button>
      </div>

      <!-- Table -->
      <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">
        <table class="w-full text-sm">
          <thead>
            <tr class="border-b border-gray-200 dark:border-gray-800">
              <th class="text-left px-5 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">N° Attestation</th>
              <th class="text-left px-5 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Enseignant</th>
              <th class="text-left px-5 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Fonction</th>
              <th class="text-left px-5 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Période</th>
              <th class="text-left px-5 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Créée le</th>
              <th class="text-left px-5 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Statut</th>
              <th class="text-right px-5 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
            <tr v-if="attestations.data.length === 0">
              <td colspan="7" class="px-6 py-16 text-center">
                <BriefcaseIcon class="w-12 h-12 text-gray-300 dark:text-gray-700 mx-auto mb-3" />
                <p class="text-sm text-gray-500 dark:text-gray-400">Aucune attestation d'emploi trouvée</p>
              </td>
            </tr>
            <tr
              v-for="a in attestations.data"
              :key="a.id"
              class="hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors"
            >
              <!-- N° -->
              <td class="px-5 py-3">
                <span class="font-mono text-xs font-semibold text-indigo-600 dark:text-indigo-400">
                  {{ a.document?.numero ?? '—' }}
                </span>
              </td>
              <!-- Enseignant -->
              <td class="px-5 py-3">
                <p class="font-medium text-gray-900 dark:text-white">{{ a.enseignant?.prenom }} {{ a.enseignant?.nom }}</p>
                <p class="text-xs text-gray-400 font-mono">{{ a.enseignant?.matricule }}</p>
              </td>
              <!-- Fonction -->
              <td class="px-5 py-3 text-gray-600 dark:text-gray-300 text-xs">
                <p>{{ a.fonction ?? '—' }}</p>
                <p v-if="a.discipline" class="text-gray-400">{{ a.discipline }}</p>
              </td>
              <!-- Période -->
              <td class="px-5 py-3 text-gray-500 dark:text-gray-400 text-xs whitespace-nowrap">
                <span v-if="a.periode_debut">{{ formatDate(a.periode_debut) }}</span>
                <span v-if="a.periode_debut && a.periode_fin"> → </span>
                <span v-if="a.periode_fin">{{ formatDate(a.periode_fin) }}</span>
                <span v-if="!a.periode_debut && !a.periode_fin">—</span>
              </td>
              <!-- Créée le -->
              <td class="px-5 py-3 text-gray-500 dark:text-gray-400 text-xs whitespace-nowrap">
                {{ formatDate(a.document?.created_at) }}
              </td>
              <!-- Statut -->
              <td class="px-5 py-3">
                <Badge :variant="statutVariant(a.document?.statut)">{{ statutLabel(a.document?.statut) }}</Badge>
              </td>
              <!-- Actions -->
              <td class="px-5 py-3">
                <div class="flex items-center justify-end gap-1">
                  <!-- Valider -->
                  <button
                    v-if="a.document?.statut === 'brouillon' || a.document?.statut === 'soumis'"
                    @click="validerAttestation(a)"
                    class="p-1.5 rounded-lg text-gray-400 hover:bg-green-50 dark:hover:bg-green-900/20 hover:text-green-600 transition-colors"
                    title="Valider"
                  >
                    <CheckCircleIcon class="w-4 h-4" />
                  </button>
                  <!-- PDF -->
                  <a
                    v-if="a.document?.statut === 'valide' || a.document?.statut === 'imprime'"
                    :href="route('documents.attestations-emploi.pdf', a.document.id)"
                    target="_blank"
                    class="p-1.5 rounded-lg text-gray-400 hover:bg-indigo-50 dark:hover:bg-indigo-900/20 hover:text-indigo-600 transition-colors"
                    title="Télécharger le PDF"
                  >
                    <DocumentArrowDownIcon class="w-4 h-4" />
                  </a>
                  <!-- Annuler -->
                  <button
                    v-if="a.document?.statut !== 'annule' && a.document?.statut !== 'archive'"
                    @click="openCancel(a)"
                    class="p-1.5 rounded-lg text-gray-400 hover:bg-red-50 dark:hover:bg-red-900/20 hover:text-red-600 transition-colors"
                    title="Annuler"
                  >
                    <XCircleIcon class="w-4 h-4" />
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>

        <!-- Pagination -->
        <div v-if="attestations.last_page > 1" class="px-5 py-3 border-t border-gray-200 dark:border-gray-800 flex items-center justify-between">
          <p class="text-sm text-gray-500 dark:text-gray-400">
            {{ attestations.from }}–{{ attestations.to }} sur {{ attestations.total }}
          </p>
          <div class="flex gap-1">
            <Link v-if="attestations.prev_page_url" :href="attestations.prev_page_url"
              class="px-3 py-1.5 text-sm rounded-lg border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800">
              ← Précédent
            </Link>
            <Link v-if="attestations.next_page_url" :href="attestations.next_page_url"
              class="px-3 py-1.5 text-sm rounded-lg border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800">
              Suivant →
            </Link>
          </div>
        </div>
      </div>
    </div>

    <!-- ── Modal : Générer une attestation d'emploi ───────────────────────── -->
    <Modal :show="showCreate" title="Générer une attestation d'emploi" max-width="lg" @close="closeCreate">
      <form @submit.prevent="submitCreate" class="space-y-4">

        <!-- Enseignant -->
        <Select
          v-model="form.enseignant_id"
          label="Enseignant"
          required
          placeholder="Choisir un enseignant"
          :error="form.errors.enseignant_id"
        >
          <option v-for="e in enseignants" :key="e.id" :value="e.id">
            {{ e.prenom }} {{ e.nom }}{{ e.matricule ? ` · ${e.matricule}` : '' }}
          </option>
        </Select>

        <!-- Fonction + Discipline -->
        <div class="grid grid-cols-2 gap-4">
          <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Fonction</label>
            <input
              v-model="form.fonction"
              type="text"
              placeholder="Ex : Professeur de Mathématiques"
              class="w-full text-sm bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary-500"
            />
            <p class="mt-0.5 text-xs text-gray-400">Laissez vide pour utiliser la spécialité</p>
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Discipline / Spécialité</label>
            <input
              v-model="form.discipline"
              type="text"
              placeholder="Ex : Sciences physiques"
              class="w-full text-sm bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary-500"
            />
          </div>
        </div>

        <!-- Type contrat -->
        <div>
          <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Type de contrat</label>
          <input
            v-model="form.type_contrat"
            type="text"
            placeholder="Ex : CDI, CDD, Vacataire..."
            class="w-full text-sm bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary-500"
          />
        </div>

        <!-- Période d'emploi -->
        <div class="grid grid-cols-2 gap-4">
          <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Début de la période</label>
            <input
              v-model="form.periode_debut"
              type="date"
              class="w-full text-sm bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary-500"
            />
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Fin de la période</label>
            <input
              v-model="form.periode_fin"
              type="date"
              class="w-full text-sm bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary-500"
            />
          </div>
        </div>
        <p class="text-xs text-gray-400 -mt-2">Laissez vide si l'emploi est en cours ou si la date de prise de service est inconnue.</p>

        <!-- Valider directement -->
        <div class="flex items-center gap-2 p-3 bg-green-50 dark:bg-green-900/20 rounded-lg border border-green-200 dark:border-green-800">
          <input
            id="valider_direct_ae"
            v-model="form.valider_direct"
            type="checkbox"
            class="w-4 h-4 text-green-600 rounded border-gray-300"
          />
          <label for="valider_direct_ae" class="text-sm text-gray-700 dark:text-gray-300">
            <span class="font-medium">Valider et imprimer immédiatement</span>
          </label>
        </div>
      </form>
      <template #footer>
        <Button variant="secondary" @click="closeCreate">Annuler</Button>
        <Button @click="submitCreate" :loading="form.processing">Générer</Button>
      </template>
    </Modal>

    <!-- ── Modal : Annuler ────────────────────────────────────────────────── -->
    <Modal :show="showCancel" title="Annuler l'attestation d'emploi" max-width="sm" @close="closeCancel">
      <form @submit.prevent="submitCancel" class="space-y-4">
        <p v-if="cancelTarget" class="text-sm text-gray-600 dark:text-gray-300">
          Annuler l'attestation <strong class="font-mono">{{ cancelTarget.document?.numero }}</strong>
          de <strong>{{ cancelTarget.enseignant?.prenom }} {{ cancelTarget.enseignant?.nom }}</strong> ?
        </p>
        <div>
          <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
            Motif d'annulation <span class="text-red-500">*</span>
          </label>
          <textarea
            v-model="cancelForm.motif"
            rows="2"
            required
            class="w-full text-sm bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary-500 resize-none"
          ></textarea>
        </div>
      </form>
      <template #footer>
        <Button variant="secondary" @click="closeCancel">Retour</Button>
        <Button variant="danger" @click="submitCancel" :loading="cancelForm.processing">Confirmer</Button>
      </template>
    </Modal>

  </AppLayout>
</template>

<script setup>
import { ref, computed } from 'vue'
import AppLayout from '@/Layouts/AppLayout.vue'
import Button from '@/Components/UI/Button.vue'
import Badge from '@/Components/UI/Badge.vue'
import Select from '@/Components/UI/Select.vue'
import Modal from '@/Components/UI/Modal.vue'
import { Head, useForm, router, Link } from '@inertiajs/vue3'
import {
  PlusIcon, CheckCircleIcon, XCircleIcon, DocumentArrowDownIcon, BriefcaseIcon,
} from '@heroicons/vue/24/outline'

const props = defineProps({
  attestations: Object,
  enseignants:  Array,
  anneeActive:  Object,
  filters:      Object,
})

// ─── Create ──────────────────────────────────────────────────────────────────
const showCreate = ref(false)

const form = useForm({
  enseignant_id:  '',
  fonction:       '',
  discipline:     '',
  type_contrat:   '',
  periode_debut:  '',
  periode_fin:    '',
  valider_direct: false,
})

const openCreate  = () => { form.reset(); showCreate.value = true }
const closeCreate = () => { showCreate.value = false; form.clearErrors() }

const submitCreate = () => {
  form.post(route('documents.attestations-emploi.store'), { onSuccess: closeCreate })
}

// ─── Valider ─────────────────────────────────────────────────────────────────
const validerAttestation = (a) => {
  if (!confirm(`Valider l'attestation ${a.document?.numero} ?`)) return
  router.post(route('documents.attestations-emploi.validate', a.document.id))
}

// ─── Cancel ──────────────────────────────────────────────────────────────────
const showCancel   = ref(false)
const cancelTarget = ref(null)
const cancelForm   = useForm({ motif: '' })

const openCancel  = (a) => { cancelTarget.value = a; cancelForm.reset(); showCancel.value = true }
const closeCancel = () => { showCancel.value = false; cancelForm.clearErrors() }

const submitCancel = () => {
  cancelForm.post(route('documents.attestations-emploi.cancel', cancelTarget.value.document.id), { onSuccess: closeCancel })
}

// ─── Filters ─────────────────────────────────────────────────────────────────
const applyFilter = (key, val) => {
  router.get(route('documents.attestations-emploi.index'), { ...props.filters, [key]: val, page: 1 }, { preserveState: true })
}

// ─── Helpers ─────────────────────────────────────────────────────────────────
const formatDate = (d) => {
  if (!d) return '—'
  return new Date(d).toLocaleDateString('fr-FR', { day: '2-digit', month: '2-digit', year: 'numeric' })
}

const statutLabel = (s) => ({
  brouillon: 'Brouillon', soumis: 'Soumis', valide: 'Validé',
  imprime: 'Imprimé', archive: 'Archivé', annule: 'Annulé',
}[s] || s)

const statutVariant = (s) => ({
  brouillon: 'default', soumis: 'info', valide: 'success',
  imprime: 'success', archive: 'default', annule: 'danger',
}[s] || 'default')
</script>
