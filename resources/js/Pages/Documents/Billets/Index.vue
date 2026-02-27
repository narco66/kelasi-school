<template>
  <Head title="Billets de mouvement" />
  <AppLayout title="Billets de mouvement">
    <div class="p-6 space-y-6">

      <!-- Header -->
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-xl font-bold text-gray-900 dark:text-white">Billets de mouvement</h1>
          <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
            {{ anneeActive ? `Année ${anneeActive.code}` : 'Tous les billets' }}
          </p>
        </div>
        <Button @click="openCreate">
          <PlusIcon class="w-4 h-4" />
          Créer un billet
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
          :value="filters.type_mouvement"
          @change="applyFilter('type_mouvement', $event.target.value)"
          class="text-sm bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 rounded-lg px-3 py-1.5 focus:outline-none focus:ring-2 focus:ring-primary-500 text-gray-700 dark:text-gray-300"
        >
          <option value="">Tous types</option>
          <option value="sortie">Sortie</option>
          <option value="entree">Entrée</option>
          <option value="retard">Retard</option>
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

        <input
          type="date"
          :value="filters.date"
          @change="applyFilter('date', $event.target.value)"
          class="text-sm bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 rounded-lg px-3 py-1.5 focus:outline-none focus:ring-2 focus:ring-primary-500 text-gray-700 dark:text-gray-300"
          title="Filtrer par date"
        />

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
              <th class="text-left px-5 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">N° Billet</th>
              <th class="text-left px-5 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Élève</th>
              <th class="text-left px-5 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Classe</th>
              <th class="text-left px-5 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Type</th>
              <th class="text-left px-5 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Motif</th>
              <th class="text-left px-5 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Date départ</th>
              <th class="text-left px-5 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Statut</th>
              <th class="text-right px-5 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
            <tr v-if="billets.data.length === 0">
              <td colspan="8" class="px-6 py-16 text-center">
                <TicketIcon class="w-12 h-12 text-gray-300 dark:text-gray-700 mx-auto mb-3" />
                <p class="text-sm text-gray-500 dark:text-gray-400">Aucun billet trouvé</p>
              </td>
            </tr>
            <tr
              v-for="b in billets.data"
              :key="b.id"
              class="hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors"
            >
              <!-- N° -->
              <td class="px-5 py-3">
                <span class="font-mono text-xs font-semibold text-indigo-600 dark:text-indigo-400">
                  {{ b.document?.numero ?? '—' }}
                </span>
              </td>
              <!-- Élève -->
              <td class="px-5 py-3">
                <p class="font-medium text-gray-900 dark:text-white">{{ b.eleve?.prenom }} {{ b.eleve?.nom }}</p>
                <p class="text-xs text-gray-400 font-mono">{{ b.eleve?.matricule }}</p>
              </td>
              <!-- Classe -->
              <td class="px-5 py-3 text-gray-500 dark:text-gray-400 text-xs">
                {{ b.classe?.libelle ?? '—' }}
              </td>
              <!-- Type mouvement -->
              <td class="px-5 py-3">
                <Badge :variant="mouvementVariant(b.type_mouvement)">{{ mouvementLabel(b.type_mouvement) }}</Badge>
              </td>
              <!-- Motif -->
              <td class="px-5 py-3 text-gray-600 dark:text-gray-300 text-xs max-w-[200px]">
                <p class="line-clamp-2">{{ b.motif }}</p>
              </td>
              <!-- Date départ -->
              <td class="px-5 py-3 text-gray-500 dark:text-gray-400 text-xs whitespace-nowrap">
                {{ formatDateTime(b.date_heure_depart) }}
              </td>
              <!-- Statut -->
              <td class="px-5 py-3">
                <Badge :variant="statutVariant(b.document?.statut)">{{ statutLabel(b.document?.statut) }}</Badge>
              </td>
              <!-- Actions -->
              <td class="px-5 py-3">
                <div class="flex items-center justify-end gap-1">
                  <!-- Valider -->
                  <button
                    v-if="b.document?.statut === 'brouillon' || b.document?.statut === 'soumis'"
                    @click="validerBillet(b)"
                    class="p-1.5 rounded-lg text-gray-400 hover:bg-green-50 dark:hover:bg-green-900/20 hover:text-green-600 transition-colors"
                    title="Valider le billet"
                  >
                    <CheckCircleIcon class="w-4 h-4" />
                  </button>
                  <!-- PDF -->
                  <a
                    v-if="b.document?.statut === 'valide' || b.document?.statut === 'imprime'"
                    :href="route('documents.billets.pdf', b.document.id)"
                    target="_blank"
                    class="p-1.5 rounded-lg text-gray-400 hover:bg-indigo-50 dark:hover:bg-indigo-900/20 hover:text-indigo-600 transition-colors"
                    title="Télécharger le PDF"
                  >
                    <DocumentArrowDownIcon class="w-4 h-4" />
                  </a>
                  <!-- Annuler -->
                  <button
                    v-if="b.document?.statut !== 'annule' && b.document?.statut !== 'archive'"
                    @click="openCancel(b)"
                    class="p-1.5 rounded-lg text-gray-400 hover:bg-red-50 dark:hover:bg-red-900/20 hover:text-red-600 transition-colors"
                    title="Annuler le billet"
                  >
                    <XCircleIcon class="w-4 h-4" />
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>

        <!-- Pagination -->
        <div v-if="billets.last_page > 1" class="px-5 py-3 border-t border-gray-200 dark:border-gray-800 flex items-center justify-between">
          <p class="text-sm text-gray-500 dark:text-gray-400">
            {{ billets.from }}–{{ billets.to }} sur {{ billets.total }}
          </p>
          <div class="flex gap-1">
            <Link v-if="billets.prev_page_url" :href="billets.prev_page_url"
              class="px-3 py-1.5 text-sm rounded-lg border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800">
              ← Précédent
            </Link>
            <Link v-if="billets.next_page_url" :href="billets.next_page_url"
              class="px-3 py-1.5 text-sm rounded-lg border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800">
              Suivant →
            </Link>
          </div>
        </div>
      </div>
    </div>

    <!-- ── Modal : Créer un billet ─────────────────────────────────────────── -->
    <Modal :show="showCreate" title="Créer un billet de mouvement" max-width="lg" @close="closeCreate">
      <form @submit.prevent="submitCreate" class="space-y-4">

        <!-- Classe + Élève -->
        <div class="grid grid-cols-2 gap-4">
          <Select
            v-model="form.classe_id"
            label="Classe"
            required
            placeholder="Choisir une classe"
            :error="form.errors.classe_id"
            @change="loadEleves"
          >
            <option v-for="c in classes" :key="c.id" :value="c.id">{{ c.libelle }}</option>
          </Select>
          <Select
            v-model="form.eleve_id"
            label="Élève"
            required
            placeholder="Choisir un élève"
            :error="form.errors.eleve_id"
            :disabled="!elevesList.length"
          >
            <option v-for="e in elevesList" :key="e.id" :value="e.id">{{ e.prenom }} {{ e.nom }}</option>
          </Select>
        </div>

        <!-- Type mouvement -->
        <Select v-model="form.type_mouvement" label="Type de mouvement" required :error="form.errors.type_mouvement" placeholder="Choisir le type">
          <option value="sortie">Sortie</option>
          <option value="entree">Entrée tardive</option>
          <option value="retard">Retard</option>
        </Select>

        <!-- Dates -->
        <div class="grid grid-cols-2 gap-4">
          <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Date/heure départ</label>
            <input
              v-model="form.date_heure_depart"
              type="datetime-local"
              class="w-full text-sm bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary-500"
            />
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Date/heure retour</label>
            <input
              v-model="form.date_heure_retour"
              type="datetime-local"
              class="w-full text-sm bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary-500"
            />
          </div>
        </div>

        <!-- Motif -->
        <div>
          <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
            Motif <span class="text-red-500">*</span>
          </label>
          <textarea
            v-model="form.motif"
            rows="2"
            required
            placeholder="Raison de la sortie / absence..."
            class="w-full text-sm bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary-500 resize-none"
            :class="form.errors.motif ? 'border-red-500' : ''"
          ></textarea>
          <p v-if="form.errors.motif" class="mt-1 text-xs text-red-500">{{ form.errors.motif }}</p>
        </div>

        <!-- Autorisé par + Accompagnant -->
        <div class="grid grid-cols-2 gap-4">
          <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Autorisé par</label>
            <input
              v-model="form.autorise_par"
              type="text"
              placeholder="Nom du parent / tuteur..."
              class="w-full text-sm bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary-500"
            />
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Accompagnant</label>
            <input
              v-model="form.accompagnant"
              type="text"
              placeholder="Nom de l'accompagnant..."
              class="w-full text-sm bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary-500"
            />
          </div>
        </div>

        <!-- Valider directement -->
        <div class="flex items-center gap-2 p-3 bg-green-50 dark:bg-green-900/20 rounded-lg border border-green-200 dark:border-green-800">
          <input
            id="valider_direct"
            v-model="form.valider_direct"
            type="checkbox"
            class="w-4 h-4 text-green-600 rounded border-gray-300"
          />
          <label for="valider_direct" class="text-sm text-gray-700 dark:text-gray-300">
            <span class="font-medium">Valider immédiatement</span>
            <span class="text-gray-500 dark:text-gray-400"> — le billet sera prêt à imprimer</span>
          </label>
        </div>
      </form>
      <template #footer>
        <Button variant="secondary" @click="closeCreate">Annuler</Button>
        <Button @click="submitCreate" :loading="form.processing">Créer le billet</Button>
      </template>
    </Modal>

    <!-- ── Modal : Annuler un billet ──────────────────────────────────────── -->
    <Modal :show="showCancel" title="Annuler le billet" max-width="sm" @close="closeCancel">
      <form @submit.prevent="submitCancel" class="space-y-4">
        <p v-if="cancelTarget" class="text-sm text-gray-600 dark:text-gray-300">
          Vous êtes sur le point d'annuler le billet
          <strong class="font-mono">{{ cancelTarget.document?.numero }}</strong>
          pour <strong>{{ cancelTarget.eleve?.prenom }} {{ cancelTarget.eleve?.nom }}</strong>.
          Cette action est irréversible.
        </p>
        <div>
          <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
            Motif d'annulation <span class="text-red-500">*</span>
          </label>
          <textarea
            v-model="cancelForm.motif"
            rows="2"
            required
            placeholder="Expliquer la raison de l'annulation..."
            class="w-full text-sm bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary-500 resize-none"
            :class="cancelForm.errors.motif ? 'border-red-500' : ''"
          ></textarea>
          <p v-if="cancelForm.errors.motif" class="mt-1 text-xs text-red-500">{{ cancelForm.errors.motif }}</p>
        </div>
      </form>
      <template #footer>
        <Button variant="secondary" @click="closeCancel">Retour</Button>
        <Button variant="danger" @click="submitCancel" :loading="cancelForm.processing">Confirmer l'annulation</Button>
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
  PlusIcon, CheckCircleIcon, XCircleIcon, DocumentArrowDownIcon, TicketIcon,
} from '@heroicons/vue/24/outline'
import axios from 'axios'

const props = defineProps({
  billets:     Object,
  classes:     Array,
  anneeActive: Object,
  filters:     Object,
})

// ─── Create ──────────────────────────────────────────────────────────────────
const showCreate  = ref(false)
const elevesList  = ref([])

const form = useForm({
  classe_id:         '',
  eleve_id:          '',
  type_mouvement:    'sortie',
  date_heure_depart: '',
  date_heure_retour: '',
  motif:             '',
  autorise_par:      '',
  accompagnant:      '',
  valider_direct:    false,
})

const openCreate  = () => { form.reset(); elevesList.value = []; showCreate.value = true }
const closeCreate = () => { showCreate.value = false; form.clearErrors() }

const loadEleves = async () => {
  form.eleve_id = ''
  if (!form.classe_id) { elevesList.value = []; return }
  const res = await axios.get(route('documents.billets.eleves-par-classe'), { params: { classe_id: form.classe_id } })
  elevesList.value = res.data
}

const submitCreate = () => {
  form.post(route('documents.billets.store'), { onSuccess: closeCreate })
}

// ─── Valider ─────────────────────────────────────────────────────────────────
const validerBillet = (b) => {
  if (!confirm(`Valider le billet ${b.document?.numero} ?`)) return
  router.post(route('documents.billets.validate', b.document.id))
}

// ─── Cancel ──────────────────────────────────────────────────────────────────
const showCancel  = ref(false)
const cancelTarget = ref(null)
const cancelForm  = useForm({ motif: '' })

const openCancel  = (b) => { cancelTarget.value = b; cancelForm.reset(); showCancel.value = true }
const closeCancel = () => { showCancel.value = false; cancelForm.clearErrors() }

const submitCancel = () => {
  cancelForm.post(route('documents.billets.cancel', cancelTarget.value.document.id), { onSuccess: closeCancel })
}

// ─── Filters ─────────────────────────────────────────────────────────────────
const hasActiveFilters = computed(() =>
  Object.values(props.filters ?? {}).some(v => v !== '' && v != null)
)

const applyFilter = (key, val) => {
  router.get(route('documents.billets.index'), { ...props.filters, [key]: val, page: 1 }, { preserveState: true })
}
const clearFilters = () => {
  router.get(route('documents.billets.index'), {}, { preserveState: true })
}

// ─── Helpers ─────────────────────────────────────────────────────────────────
const formatDateTime = (d) => {
  if (!d) return '—'
  return new Date(d).toLocaleString('fr-FR', { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit' })
}

const mouvementLabel = (t) => ({ sortie: 'Sortie', entree: 'Entrée', retard: 'Retard' }[t] || t)
const mouvementVariant = (t) => ({ sortie: 'warning', entree: 'info', retard: 'danger' }[t] || 'default')

const statutLabel = (s) => ({
  brouillon: 'Brouillon', soumis: 'Soumis', valide: 'Validé',
  imprime: 'Imprimé', archive: 'Archivé', annule: 'Annulé',
}[s] || s)

const statutVariant = (s) => ({
  brouillon: 'default', soumis: 'info', valide: 'success',
  imprime: 'success', archive: 'default', annule: 'danger',
}[s] || 'default')
</script>
