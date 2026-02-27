<template>
  <Head title="Discipline" />
  <AppLayout title="Discipline">
    <div class="p-6 space-y-6">

      <!-- Header -->
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-xl font-bold text-gray-900 dark:text-white">Incidents disciplinaires</h1>
          <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
            {{ anneeActive ? `Année ${anneeActive.code}` : 'Tous les incidents' }}
            · {{ incidents.total }} incident(s)
          </p>
        </div>
        <Button @click="openCreate">
          <PlusIcon class="w-4 h-4" />
          Saisir un incident
        </Button>
      </div>

      <!-- Stats -->
      <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-4 text-center">
          <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Total incidents</p>
          <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ stats.total ?? 0 }}</p>
        </div>
        <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-4 text-center">
          <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Graves / Très graves</p>
          <p class="text-2xl font-bold text-red-600 dark:text-red-400">{{ stats.graves ?? 0 }}</p>
        </div>
        <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-4 text-center">
          <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Parent notifié</p>
          <p class="text-2xl font-bold text-green-600 dark:text-green-400">{{ stats.parent_notifie ?? 0 }}</p>
        </div>
        <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-4 text-center">
          <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Sans mesure</p>
          <p class="text-2xl font-bold text-yellow-600 dark:text-yellow-400">{{ stats.sans_mesure ?? 0 }}</p>
        </div>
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
          :value="filters.gravite"
          @change="applyFilter('gravite', $event.target.value)"
          class="text-sm bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 rounded-lg px-3 py-1.5 focus:outline-none focus:ring-2 focus:ring-primary-500 text-gray-700 dark:text-gray-300"
        >
          <option value="">Toutes gravités</option>
          <option value="faible">Faible</option>
          <option value="moyen">Moyen</option>
          <option value="grave">Grave</option>
          <option value="tres_grave">Très grave</option>
        </select>

        <input
          type="date"
          :value="filters.date_debut"
          @change="applyFilter('date_debut', $event.target.value)"
          class="text-sm bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 rounded-lg px-3 py-1.5 focus:outline-none focus:ring-2 focus:ring-primary-500 text-gray-700 dark:text-gray-300"
          title="Date début"
        />
        <span class="text-gray-400 text-sm">→</span>
        <input
          type="date"
          :value="filters.date_fin"
          @change="applyFilter('date_fin', $event.target.value)"
          class="text-sm bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 rounded-lg px-3 py-1.5 focus:outline-none focus:ring-2 focus:ring-primary-500 text-gray-700 dark:text-gray-300"
          title="Date fin"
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
              <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Élève</th>
              <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Classe</th>
              <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Date</th>
              <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Gravité</th>
              <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Description</th>
              <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Mesure</th>
              <th class="text-center px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Parent notifié</th>
              <th class="text-right px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
            <tr v-if="incidents.data.length === 0">
              <td colspan="8" class="px-6 py-16 text-center">
                <ShieldExclamationIcon class="w-12 h-12 text-gray-300 dark:text-gray-700 mx-auto mb-3" />
                <p class="text-sm text-gray-500 dark:text-gray-400">Aucun incident enregistré</p>
              </td>
            </tr>
            <tr
              v-for="inc in incidents.data"
              :key="inc.id"
              class="hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors"
            >
              <!-- Élève -->
              <td class="px-6 py-3">
                <p class="font-medium text-gray-900 dark:text-white">{{ inc.eleve?.prenom }} {{ inc.eleve?.nom }}</p>
                <p class="text-xs text-gray-400 font-mono">{{ inc.eleve?.matricule }}</p>
              </td>
              <!-- Classe -->
              <td class="px-6 py-3 text-gray-500 dark:text-gray-400 text-xs">
                {{ inc.classe?.libelle ?? '—' }}
              </td>
              <!-- Date -->
              <td class="px-6 py-3 text-gray-600 dark:text-gray-300 text-sm whitespace-nowrap">
                {{ formatDate(inc.date_incident) }}
              </td>
              <!-- Gravité -->
              <td class="px-6 py-3">
                <Badge :variant="graviteVariant(inc.gravite)">{{ graviteLabel(inc.gravite) }}</Badge>
              </td>
              <!-- Description -->
              <td class="px-6 py-3 text-gray-600 dark:text-gray-300 text-xs max-w-[220px]">
                <p class="line-clamp-2">{{ inc.description }}</p>
              </td>
              <!-- Mesure -->
              <td class="px-6 py-3 text-xs">
                <span v-if="inc.mesure" class="text-gray-700 dark:text-gray-300">{{ inc.mesure }}</span>
                <span v-else class="text-yellow-600 dark:text-yellow-400 italic">En attente</span>
              </td>
              <!-- Parent notifié -->
              <td class="px-6 py-3 text-center">
                <span
                  class="inline-flex items-center justify-center w-5 h-5 rounded-full text-xs"
                  :class="inc.parent_notifie
                    ? 'bg-green-100 dark:bg-green-900/30 text-green-600 dark:text-green-400'
                    : 'bg-gray-100 dark:bg-gray-800 text-gray-400'"
                  :title="inc.parent_notifie ? 'Parent notifié' : 'Parent non notifié'"
                >
                  <CheckCircleIcon v-if="inc.parent_notifie" class="w-4 h-4" />
                  <XCircleIcon v-else class="w-4 h-4" />
                </span>
              </td>
              <!-- Actions -->
              <td class="px-6 py-3">
                <div class="flex items-center justify-end gap-1">
                  <button
                    @click="openEdit(inc)"
                    class="p-1.5 rounded-lg text-gray-400 hover:bg-blue-50 dark:hover:bg-blue-900/20 hover:text-blue-600 transition-colors"
                    title="Modifier mesure / sanction"
                  >
                    <PencilIcon class="w-4 h-4" />
                  </button>
                  <button
                    v-if="!inc.parent_notifie"
                    @click="notifyParent(inc)"
                    class="p-1.5 rounded-lg text-gray-400 hover:bg-green-50 dark:hover:bg-green-900/20 hover:text-green-600 transition-colors"
                    title="Notifier le parent"
                  >
                    <BellIcon class="w-4 h-4" />
                  </button>
                  <button
                    @click="deleteIncident(inc)"
                    class="p-1.5 rounded-lg text-gray-400 hover:bg-red-50 dark:hover:bg-red-900/20 hover:text-red-600 transition-colors"
                    title="Supprimer"
                  >
                    <TrashIcon class="w-4 h-4" />
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>

        <!-- Pagination -->
        <div v-if="incidents.last_page > 1" class="px-6 py-3 border-t border-gray-200 dark:border-gray-800 flex items-center justify-between">
          <p class="text-sm text-gray-500 dark:text-gray-400">
            {{ incidents.from }}–{{ incidents.to }} sur {{ incidents.total }}
          </p>
          <div class="flex gap-1">
            <Link v-if="incidents.prev_page_url" :href="incidents.prev_page_url"
              class="px-3 py-1.5 text-sm rounded-lg border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800">
              ← Précédent
            </Link>
            <Link v-if="incidents.next_page_url" :href="incidents.next_page_url"
              class="px-3 py-1.5 text-sm rounded-lg border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800">
              Suivant →
            </Link>
          </div>
        </div>
      </div>
    </div>

    <!-- ── Modal : Saisir un incident ────────────────────────────────────────── -->
    <Modal :show="showCreate" title="Saisir un incident disciplinaire" max-width="lg" @close="closeCreate">
      <form @submit.prevent="submitCreate" class="space-y-4">
        <!-- Classe + Élève -->
        <div class="grid grid-cols-2 gap-4">
          <Select
            v-model="form.classe_id"
            label="Classe"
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

        <!-- Date + Gravité -->
        <div class="grid grid-cols-2 gap-4">
          <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
              Date de l'incident <span class="text-red-500">*</span>
            </label>
            <input
              v-model="form.date_incident"
              type="date"
              required
              class="w-full text-sm bg-white dark:bg-gray-900 border rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary-500"
              :class="form.errors.date_incident ? 'border-red-500' : 'border-gray-300 dark:border-gray-600'"
            />
            <p v-if="form.errors.date_incident" class="mt-1 text-xs text-red-500">{{ form.errors.date_incident }}</p>
          </div>
          <Select v-model="form.gravite" label="Gravité" required :error="form.errors.gravite" placeholder="Niveau de gravité">
            <option value="faible">Faible</option>
            <option value="moyen">Moyen</option>
            <option value="grave">Grave</option>
            <option value="tres_grave">Très grave</option>
          </Select>
        </div>

        <!-- Description -->
        <div>
          <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
            Description <span class="text-red-500">*</span>
          </label>
          <textarea
            v-model="form.description"
            rows="3"
            required
            placeholder="Décrire l'incident..."
            class="w-full text-sm bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary-500 resize-none"
            :class="form.errors.description ? 'border-red-500' : ''"
          ></textarea>
          <p v-if="form.errors.description" class="mt-1 text-xs text-red-500">{{ form.errors.description }}</p>
        </div>

        <!-- Mesure / Sanction -->
        <div>
          <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Mesure / Sanction</label>
          <input
            v-model="form.mesure"
            type="text"
            placeholder="Ex : Avertissement écrit, Retenue, Convocation des parents..."
            class="w-full text-sm bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary-500"
            :class="form.errors.mesure ? 'border-red-500' : ''"
          />
          <p v-if="form.errors.mesure" class="mt-1 text-xs text-red-500">{{ form.errors.mesure }}</p>
        </div>

        <!-- Notifier parent -->
        <div class="flex items-center gap-2 p-3 bg-blue-50 dark:bg-blue-900/20 rounded-lg border border-blue-200 dark:border-blue-800">
          <input
            id="parent_notifie"
            v-model="form.parent_notifie"
            type="checkbox"
            class="w-4 h-4 text-primary-600 rounded border-gray-300"
          />
          <label for="parent_notifie" class="text-sm text-gray-700 dark:text-gray-300">
            <span class="font-medium">Notifier le parent</span>
            <span class="text-gray-500 dark:text-gray-400"> — une notification in-app sera envoyée au parent principal</span>
          </label>
        </div>
      </form>
      <template #footer>
        <Button variant="secondary" @click="closeCreate">Annuler</Button>
        <Button @click="submitCreate" :loading="form.processing">Enregistrer</Button>
      </template>
    </Modal>

    <!-- ── Modal : Modifier mesure / sanction ────────────────────────────────── -->
    <Modal :show="showEdit" title="Mesure disciplinaire" max-width="sm" @close="closeEdit">
      <form @submit.prevent="submitEdit" class="space-y-4">
        <p v-if="editTarget" class="text-sm text-gray-500 dark:text-gray-400">
          Incident du <strong>{{ formatDate(editTarget.date_incident) }}</strong>
          — <strong>{{ editTarget.eleve?.prenom }} {{ editTarget.eleve?.nom }}</strong>
          <Badge :variant="graviteVariant(editTarget.gravite)" class="ml-1">{{ graviteLabel(editTarget.gravite) }}</Badge>
        </p>

        <div>
          <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Mesure / Sanction</label>
          <input
            v-model="editForm.mesure"
            type="text"
            placeholder="Ex : Retenue, Suspension d'un jour, Convocation..."
            class="w-full text-sm bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary-500"
          />
        </div>

        <div class="flex items-center gap-2 p-3 bg-blue-50 dark:bg-blue-900/20 rounded-lg border border-blue-200 dark:border-blue-800">
          <input
            id="edit_parent_notifie"
            v-model="editForm.parent_notifie"
            type="checkbox"
            class="w-4 h-4 text-primary-600 rounded border-gray-300"
          />
          <label for="edit_parent_notifie" class="text-sm text-gray-700 dark:text-gray-300">
            Notifier le parent
            <span v-if="editTarget?.parent_notifie" class="text-green-600 dark:text-green-400 text-xs">(déjà notifié)</span>
          </label>
        </div>
      </form>
      <template #footer>
        <Button variant="secondary" @click="closeEdit">Annuler</Button>
        <Button @click="submitEdit" :loading="editForm.processing">Enregistrer</Button>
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
  PlusIcon, TrashIcon, PencilIcon, BellIcon,
  ShieldExclamationIcon, CheckCircleIcon, XCircleIcon,
} from '@heroicons/vue/24/outline'
import axios from 'axios'

const props = defineProps({
  incidents:   Object,
  classes:     Array,
  anneeActive: Object,
  filters:     Object,
  stats:       Object,
})

// ─── Create ──────────────────────────────────────────────────────────────────
const showCreate = ref(false)
const elevesList = ref([])

const form = useForm({
  classe_id:      '',
  eleve_id:       '',
  date_incident:  new Date().toISOString().slice(0, 10),
  description:    '',
  gravite:        'faible',
  mesure:         '',
  parent_notifie: false,
})

const openCreate  = () => { form.reset(); elevesList.value = []; showCreate.value = true }
const closeCreate = () => { showCreate.value = false; form.clearErrors() }

const loadEleves = async () => {
  form.eleve_id = ''
  if (!form.classe_id) { elevesList.value = []; return }
  const res = await axios.get(route('incidents.eleves-par-classe'), { params: { classe_id: form.classe_id } })
  elevesList.value = res.data
}

const submitCreate = () => {
  form.post(route('incidents.store'), { onSuccess: closeCreate })
}

// ─── Edit (mesure + notification) ────────────────────────────────────────────
const showEdit    = ref(false)
const editTarget  = ref(null)
const editForm    = useForm({ mesure: '', parent_notifie: false })

const openEdit = (inc) => {
  editTarget.value         = inc
  editForm.mesure          = inc.mesure ?? ''
  editForm.parent_notifie  = inc.parent_notifie
  showEdit.value           = true
}
const closeEdit = () => { showEdit.value = false; editForm.clearErrors() }

const submitEdit = () => {
  editForm.patch(route('incidents.update', editTarget.value.id), { onSuccess: closeEdit })
}

// ─── Notifier parent (raccourci) ─────────────────────────────────────────────
const notifyParent = (inc) => {
  if (!confirm(`Envoyer une notification au parent de ${inc.eleve?.prenom} ${inc.eleve?.nom} ?`)) return
  router.patch(route('incidents.update', inc.id), { parent_notifie: true })
}

// ─── Delete ──────────────────────────────────────────────────────────────────
const deleteIncident = (inc) => {
  if (!confirm(`Supprimer l'incident du ${formatDate(inc.date_incident)} pour ${inc.eleve?.prenom} ${inc.eleve?.nom} ?`)) return
  router.delete(route('incidents.destroy', inc.id))
}

// ─── Filters ─────────────────────────────────────────────────────────────────
const hasActiveFilters = computed(() =>
  Object.values(props.filters ?? {}).some(v => v !== '' && v != null)
)

const applyFilter = (key, val) => {
  router.get(route('incidents.index'), { ...props.filters, [key]: val, page: 1 }, { preserveState: true })
}

const clearFilters = () => {
  router.get(route('incidents.index'), {}, { preserveState: true })
}

// ─── Helpers ─────────────────────────────────────────────────────────────────
const formatDate = (d) => {
  if (!d) return '—'
  return new Date(d).toLocaleDateString('fr-FR', { day: '2-digit', month: 'short', year: 'numeric' })
}

const graviteLabel = (g) => ({
  faible:     'Faible',
  moyen:      'Moyen',
  grave:      'Grave',
  tres_grave: 'Très grave',
}[g] || g)

const graviteVariant = (g) => ({
  faible:     'info',
  moyen:      'warning',
  grave:      'danger',
  tres_grave: 'danger',
}[g] || 'default')
</script>
