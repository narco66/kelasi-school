<template>
  <Head title="Attestations d'inscription" />
  <AppLayout title="Attestations d'inscription">
    <div class="p-6 space-y-6">

      <!-- Header -->
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-xl font-bold text-gray-900 dark:text-white">Attestations d'inscription</h1>
          <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
            {{ anneeActive ? `Année ${anneeActive.code}` : 'Toutes années' }}
            · Certificats de scolarité
          </p>
        </div>
        <Button @click="openCreate">
          <PlusIcon class="w-4 h-4" />
          Générer une attestation
        </Button>
      </div>

      <!-- Filtres -->
      <div class="flex items-center gap-3 flex-wrap">
        <select
          :value="filters.classe_id"
          @change="applyFilter('classe_id', $event.target.value)"
          class="text-sm bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 rounded-lg px-3 py-1.5 focus:outline-none focus:ring-2 focus:ring-primary-500 text-gray-700 dark:text-gray-300"
        >
          <option value="">Toutes les classes</option>
          <option v-for="c in classes" :key="c.id" :value="c.id">{{ c.libelle }}</option>
        </select>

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
          v-if="hasActiveFilters"
          @click="clearFilters"
          class="text-xs text-gray-500 dark:text-gray-400 hover:text-red-600 dark:hover:text-red-400 underline"
        >
          Effacer les filtres
        </button>
      </div>

      <!-- Table -->
      <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">
        <table class="w-full text-sm">
          <thead>
            <tr class="border-b border-gray-200 dark:border-gray-800">
              <th class="text-left px-5 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">N° Attestation</th>
              <th class="text-left px-5 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Élève</th>
              <th class="text-left px-5 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Classe</th>
              <th class="text-left px-5 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Année</th>
              <th class="text-left px-5 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Créée le</th>
              <th class="text-left px-5 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Statut</th>
              <th class="text-right px-5 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
            <tr v-if="attestations.data.length === 0">
              <td colspan="7" class="px-6 py-16 text-center">
                <AcademicCapIcon class="w-12 h-12 text-gray-300 dark:text-gray-700 mx-auto mb-3" />
                <p class="text-sm text-gray-500 dark:text-gray-400">Aucune attestation trouvée</p>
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
              <!-- Élève -->
              <td class="px-5 py-3">
                <p class="font-medium text-gray-900 dark:text-white">{{ a.eleve?.prenom }} {{ a.eleve?.nom }}</p>
                <p class="text-xs text-gray-400 font-mono">{{ a.eleve?.matricule }}</p>
              </td>
              <!-- Classe -->
              <td class="px-5 py-3 text-gray-500 dark:text-gray-400 text-xs">
                {{ a.classe?.libelle ?? '—' }}
              </td>
              <!-- Année -->
              <td class="px-5 py-3 text-gray-500 dark:text-gray-400 text-xs">
                {{ a.annee_scolaire?.code ?? '—' }}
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
                    title="Valider l'attestation"
                  >
                    <CheckCircleIcon class="w-4 h-4" />
                  </button>
                  <!-- PDF -->
                  <a
                    v-if="a.document?.statut === 'valide' || a.document?.statut === 'imprime'"
                    :href="route('documents.attestations-inscription.pdf', a.document.id)"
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
                    title="Annuler l'attestation"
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

    <!-- ── Modal : Générer une attestation ────────────────────────────────── -->
    <Modal :show="showCreate" title="Générer une attestation d'inscription" max-width="lg" @close="closeCreate">
      <form @submit.prevent="submitCreate" class="space-y-4">

        <!-- Recherche élève -->
        <div>
          <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
            Rechercher un élève <span class="text-red-500">*</span>
          </label>
          <input
            v-model="searchQuery"
            type="text"
            placeholder="Nom, prénom ou matricule..."
            class="w-full text-sm bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary-500"
            @input="searchEleve"
          />
        </div>

        <!-- Résultats de recherche -->
        <div v-if="filteredEleves.length > 0 && !form.eleve_id" class="border border-gray-200 dark:border-gray-700 rounded-xl overflow-hidden max-h-48 overflow-y-auto">
          <div
            v-for="e in filteredEleves"
            :key="e.eleve_id"
            @click="selectEleve(e)"
            class="px-4 py-2.5 cursor-pointer hover:bg-primary-50 dark:hover:bg-primary-900/20 flex items-center justify-between border-b border-gray-100 dark:border-gray-800 last:border-b-0"
          >
            <div>
              <p class="text-sm font-medium text-gray-900 dark:text-white">{{ e.prenom }} {{ e.nom }}</p>
              <p class="text-xs text-gray-400">{{ e.classe }} · {{ e.matricule }}</p>
            </div>
            <span class="text-xs text-primary-600 dark:text-primary-400">Sélectionner</span>
          </div>
        </div>

        <!-- Élève sélectionné -->
        <div v-if="selectedEleve" class="flex items-center gap-3 p-3 bg-indigo-50 dark:bg-indigo-900/20 rounded-xl border border-indigo-200 dark:border-indigo-800">
          <CheckCircleIcon class="w-5 h-5 text-indigo-600 dark:text-indigo-400 flex-shrink-0" />
          <div class="flex-1">
            <p class="text-sm font-medium text-gray-900 dark:text-white">{{ selectedEleve.prenom }} {{ selectedEleve.nom }}</p>
            <p class="text-xs text-gray-500 dark:text-gray-400">{{ selectedEleve.classe }} · {{ selectedEleve.matricule }}</p>
          </div>
          <button type="button" @click="clearSelection" class="text-xs text-gray-400 hover:text-red-500">
            <XCircleIcon class="w-4 h-4" />
          </button>
        </div>

        <!-- Observation -->
        <div>
          <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Observation (optionnel)</label>
          <input
            v-model="form.observation"
            type="text"
            placeholder="Mention particulière à ajouter..."
            class="w-full text-sm bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary-500"
          />
        </div>

        <!-- Valider directement -->
        <div class="flex items-center gap-2 p-3 bg-green-50 dark:bg-green-900/20 rounded-lg border border-green-200 dark:border-green-800">
          <input
            id="valider_direct_ai"
            v-model="form.valider_direct"
            type="checkbox"
            class="w-4 h-4 text-green-600 rounded border-gray-300"
          />
          <label for="valider_direct_ai" class="text-sm text-gray-700 dark:text-gray-300">
            <span class="font-medium">Valider et imprimer immédiatement</span>
            <span class="text-gray-500 dark:text-gray-400"> — l'attestation sera prête en un clic</span>
          </label>
        </div>
      </form>
      <template #footer>
        <Button variant="secondary" @click="closeCreate">Annuler</Button>
        <Button @click="submitCreate" :loading="form.processing" :disabled="!form.eleve_id">Générer</Button>
      </template>
    </Modal>

    <!-- ── Modal : Annuler ────────────────────────────────────────────────── -->
    <Modal :show="showCancel" title="Annuler l'attestation" max-width="sm" @close="closeCancel">
      <form @submit.prevent="submitCancel" class="space-y-4">
        <p v-if="cancelTarget" class="text-sm text-gray-600 dark:text-gray-300">
          Annuler l'attestation
          <strong class="font-mono">{{ cancelTarget.document?.numero }}</strong>
          de <strong>{{ cancelTarget.eleve?.prenom }} {{ cancelTarget.eleve?.nom }}</strong> ?
        </p>
        <div>
          <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
            Motif d'annulation <span class="text-red-500">*</span>
          </label>
          <textarea
            v-model="cancelForm.motif"
            rows="2"
            required
            placeholder="Raison de l'annulation..."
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
import Modal from '@/Components/UI/Modal.vue'
import { Head, useForm, router, Link } from '@inertiajs/vue3'
import {
  PlusIcon, CheckCircleIcon, XCircleIcon, DocumentArrowDownIcon, AcademicCapIcon,
} from '@heroicons/vue/24/outline'

const props = defineProps({
  attestations:   Object,
  classes:        Array,
  elevesInscrits: Array,
  anneeActive:    Object,
  filters:        Object,
})

// ─── Create ──────────────────────────────────────────────────────────────────
const showCreate   = ref(false)
const searchQuery  = ref('')
const selectedEleve = ref(null)

const form = useForm({
  eleve_id:       '',
  classe_id:      '',
  observation:    '',
  valider_direct: false,
})

const openCreate  = () => { form.reset(); searchQuery.value = ''; selectedEleve.value = null; showCreate.value = true }
const closeCreate = () => { showCreate.value = false; form.clearErrors() }

const filteredEleves = computed(() => {
  if (!searchQuery.value || selectedEleve.value) return []
  const q = searchQuery.value.toLowerCase()
  return (props.elevesInscrits ?? []).filter(e =>
    e.nom?.toLowerCase().includes(q) ||
    e.prenom?.toLowerCase().includes(q) ||
    e.matricule?.toLowerCase().includes(q) ||
    e.classe?.toLowerCase().includes(q)
  ).slice(0, 10)
})

const searchEleve = () => {
  if (selectedEleve.value) selectedEleve.value = null
  form.eleve_id = ''
  form.classe_id = ''
}

const selectEleve = (e) => {
  selectedEleve.value = e
  form.eleve_id = e.eleve_id
  form.classe_id = e.classe_id
  searchQuery.value = `${e.prenom} ${e.nom}`
}

const clearSelection = () => {
  selectedEleve.value = null
  form.eleve_id = ''
  form.classe_id = ''
  searchQuery.value = ''
}

const submitCreate = () => {
  form.post(route('documents.attestations-inscription.store'), { onSuccess: closeCreate })
}

// ─── Valider ─────────────────────────────────────────────────────────────────
const validerAttestation = (a) => {
  if (!confirm(`Valider l'attestation ${a.document?.numero} ?`)) return
  router.post(route('documents.attestations-inscription.validate', a.document.id))
}

// ─── Cancel ──────────────────────────────────────────────────────────────────
const showCancel   = ref(false)
const cancelTarget = ref(null)
const cancelForm   = useForm({ motif: '' })

const openCancel  = (a) => { cancelTarget.value = a; cancelForm.reset(); showCancel.value = true }
const closeCancel = () => { showCancel.value = false; cancelForm.clearErrors() }

const submitCancel = () => {
  cancelForm.post(route('documents.attestations-inscription.cancel', cancelTarget.value.document.id), { onSuccess: closeCancel })
}

// ─── Filters ─────────────────────────────────────────────────────────────────
const hasActiveFilters = computed(() =>
  Object.values(props.filters ?? {}).some(v => v !== '' && v != null)
)

const applyFilter = (key, val) => {
  router.get(route('documents.attestations-inscription.index'), { ...props.filters, [key]: val, page: 1 }, { preserveState: true })
}
const clearFilters = () => {
  router.get(route('documents.attestations-inscription.index'), {}, { preserveState: true })
}

// ─── Helpers ─────────────────────────────────────────────────────────────────
const formatDate = (d) => {
  if (!d) return '—'
  return new Date(d).toLocaleDateString('fr-FR', { day: '2-digit', month: 'short', year: 'numeric' })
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
