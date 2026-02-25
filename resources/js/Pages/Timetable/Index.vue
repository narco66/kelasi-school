<template>
  <Head title="Emplois du temps" />
  <AppLayout title="Emplois du temps">
    <div class="flex flex-col h-full">

      <!-- ── Toolbar ───────────────────────────────────────────────────────── -->
      <div class="flex items-center gap-3 px-6 py-3 border-b border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 flex-wrap">

        <!-- Class selector -->
        <select
          :value="filters.classe_id"
          @change="selectClasse($event.target.value)"
          class="text-sm bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 rounded-lg px-3 py-1.5 focus:outline-none focus:ring-2 focus:ring-primary-500 text-gray-700 dark:text-gray-300 min-w-[160px]"
        >
          <option value="">— Choisir une classe —</option>
          <option v-for="c in classes" :key="c.id" :value="c.id">{{ c.libelle }}</option>
        </select>

        <template v-if="selectedClasseId">
          <!-- Status badge -->
          <div class="flex items-center gap-2">
            <span v-if="hasDraft" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-medium bg-amber-100 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400">
              <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
              Brouillon v{{ draftVersion }}
            </span>
            <span v-else-if="hasPublished" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400">
              <span class="w-1.5 h-1.5 rounded-full bg-green-500"></span>
              Publié
            </span>
            <span v-else class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 dark:bg-gray-800 text-gray-500">
              Vide
            </span>
          </div>

          <!-- Edit mode toggle -->
          <button
            v-if="canEdit"
            @click="toggleEditMode"
            class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-medium rounded-lg border transition-colors"
            :class="editMode
              ? 'bg-primary-600 text-white border-primary-600'
              : 'bg-white dark:bg-gray-900 text-gray-700 dark:text-gray-300 border-gray-300 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-800'"
          >
            <PencilSquareIcon class="w-4 h-4" />
            {{ editMode ? 'Mode édition' : 'Modifier' }}
          </button>

          <!-- Copy from published (edit mode, no draft) -->
          <button
            v-if="editMode && !hasDraft && hasPublished"
            @click="duplicateDraft"
            :disabled="duplicating"
            class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-medium rounded-lg border border-dashed border-amber-400 text-amber-700 dark:text-amber-400 hover:bg-amber-50 dark:hover:bg-amber-900/20 transition-colors"
          >
            <DocumentDuplicateIcon class="w-4 h-4" />
            Copier l'EDT publié
          </button>

          <div class="flex-1" />

          <!-- Publish button -->
          <button
            v-if="hasDraft && canPublish"
            @click="publishDraft"
            class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-medium rounded-lg bg-green-600 text-white hover:bg-green-700 transition-colors"
          >
            <CheckCircleIcon class="w-4 h-4" />
            Publier l'EDT
          </button>

          <!-- Discard draft -->
          <button
            v-if="hasDraft && canEdit"
            @click="revertDraft"
            class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-medium rounded-lg border border-gray-300 dark:border-gray-600 text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors"
          >
            <XMarkIcon class="w-4 h-4" />
            Annuler brouillon
          </button>

          <!-- PDF export -->
          <a
            :href="pdfUrl"
            target="_blank"
            class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-medium rounded-lg border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors"
          >
            <DocumentArrowDownIcon class="w-4 h-4" />
            PDF
          </a>
        </template>
      </div>

      <!-- ── Main area ──────────────────────────────────────────────────────── -->
      <div v-if="!selectedClasseId" class="flex-1 flex items-center justify-center text-sm text-gray-400">
        <div class="text-center space-y-2">
          <CalendarDaysIcon class="w-16 h-16 text-gray-200 dark:text-gray-700 mx-auto" />
          <p>Sélectionnez une classe pour afficher son emploi du temps</p>
          <p v-if="!anneeActive" class="text-xs text-red-400">Aucune année scolaire active</p>
        </div>
      </div>

      <div v-else class="flex-1 flex gap-0 overflow-hidden">

        <!-- ── Weekly Grid ─────────────────────────────────────────────────── -->
        <div class="flex-1 overflow-auto p-4">

          <!-- No creneaux message -->
          <div v-if="creneaux.length === 0" class="text-center py-12 text-sm text-gray-400">
            <CalendarDaysIcon class="w-10 h-10 mx-auto mb-2 text-gray-300" />
            <p>Aucun créneau horaire défini pour cette année.</p>
            <Link :href="route('parametrage.creneaux.index')" class="text-primary-600 hover:underline text-xs mt-1 inline-block">
              Configurer les créneaux →
            </Link>
          </div>

          <div v-else>
            <!-- Grid table -->
            <table class="w-full border-collapse text-sm select-none">
              <thead>
                <tr>
                  <th class="w-20 px-2 py-2 text-left text-xs font-medium text-gray-400 border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/50">
                    Horaire
                  </th>
                  <th
                    v-for="day in days"
                    :key="day.num"
                    class="px-3 py-2 text-center text-xs font-semibold text-gray-600 dark:text-gray-300 border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/50"
                  >
                    {{ day.label }}
                  </th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="slot in timeSlots" :key="slot.key">
                  <!-- Time label -->
                  <td class="px-2 py-1 text-xs text-gray-400 font-mono border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/30 whitespace-nowrap align-middle text-center">
                    {{ slot.libelle }}
                  </td>
                  <!-- Day cells -->
                  <td
                    v-for="day in days"
                    :key="day.num"
                    class="border border-gray-200 dark:border-gray-700 p-1 align-top"
                    :class="[
                      cellClass(slot, day),
                      editMode && !getSeance(slot, day) ? 'hover:bg-primary-50 dark:hover:bg-primary-900/10 cursor-copy' : '',
                    ]"
                    :style="{ minWidth: '120px', minHeight: '64px' }"
                    @dragover.prevent="onDragOver($event, slot, day)"
                    @dragleave="dragOverKey = null"
                    @drop.prevent="onDrop($event, slot, day)"
                  >
                    <!-- Existing seance -->
                    <div
                      v-if="getSeance(slot, day)"
                      class="rounded-lg p-2 cursor-pointer group relative h-full"
                      :style="seanceStyle(getSeance(slot, day))"
                      :draggable="editMode"
                      @dragstart="onDragStartSeance($event, getSeance(slot, day))"
                      @click="openSeanceDetail(getSeance(slot, day))"
                    >
                      <p class="text-xs font-semibold leading-tight truncate">
                        {{ getSeance(slot, day).matiere?.libelle }}
                      </p>
                      <p class="text-xs opacity-75 truncate mt-0.5">
                        {{ getSeance(slot, day).enseignant?.prenom }} {{ getSeance(slot, day).enseignant?.nom?.split(' ')[0] }}
                      </p>
                      <p v-if="getSeance(slot, day).salle" class="text-xs opacity-60 truncate">
                        {{ getSeance(slot, day).salle?.libelle }}
                      </p>
                      <!-- Delete button (edit mode) -->
                      <button
                        v-if="editMode"
                        @click.stop="removeSeance(getSeance(slot, day))"
                        class="absolute top-1 right-1 w-4 h-4 rounded-full bg-black/20 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity"
                      >
                        <XMarkIcon class="w-3 h-3" />
                      </button>
                    </div>

                    <!-- Empty drop zone (edit mode) -->
                    <div
                      v-else-if="editMode"
                      class="h-full w-full flex items-center justify-center rounded-lg border-2 border-dashed transition-colors"
                      :class="isDragOver(slot, day)
                        ? 'border-primary-400 bg-primary-50 dark:bg-primary-900/20'
                        : 'border-transparent'"
                    >
                      <PlusIcon v-if="isDragOver(slot, day)" class="w-5 h-5 text-primary-400" />
                    </div>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <!-- ── Palette (edit mode) ─────────────────────────────────────────── -->
        <transition name="slide">
          <div
            v-if="editMode"
            class="w-64 border-l border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 flex flex-col shrink-0 overflow-hidden"
          >
            <div class="px-4 py-3 border-b border-gray-200 dark:border-gray-800">
              <h3 class="text-sm font-semibold text-gray-700 dark:text-gray-300">Matières à placer</h3>
              <p class="text-xs text-gray-400 mt-0.5">Glissez sur un créneau</p>
            </div>

            <!-- Salle selector -->
            <div class="px-4 py-2 border-b border-gray-100 dark:border-gray-800">
              <label class="text-xs font-medium text-gray-500 dark:text-gray-400 block mb-1">Salle assignée</label>
              <select
                v-model="selectedSalleId"
                class="w-full text-xs bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 rounded px-2 py-1.5 focus:outline-none focus:ring-1 focus:ring-primary-500 text-gray-700 dark:text-gray-300"
              >
                <option :value="null">— Aucune salle —</option>
                <option v-for="s in salles" :key="s.id" :value="s.id">{{ s.libelle }}</option>
              </select>
            </div>

            <!-- Affectations list -->
            <div class="flex-1 overflow-y-auto p-3 space-y-2">
              <div v-if="affectations.length === 0" class="text-xs text-gray-400 text-center py-4">
                Aucune affectation pour cette classe
              </div>
              <div
                v-for="aff in affectations"
                :key="aff.id"
                draggable="true"
                @dragstart="onDragStartPalette($event, aff)"
                class="rounded-lg p-2 cursor-grab active:cursor-grabbing border-2 border-transparent hover:border-primary-300 transition-all"
                :style="affectationStyle(aff)"
              >
                <p class="text-xs font-semibold leading-tight truncate">{{ aff.matiere?.libelle }}</p>
                <p class="text-xs opacity-70 truncate">{{ aff.user?.prenom }} {{ aff.user?.nom }}</p>
              </div>
            </div>

            <!-- Total seances count -->
            <div class="px-4 py-2 border-t border-gray-100 dark:border-gray-800 text-xs text-gray-400">
              {{ localSeances.length }} séance(s) placée(s)
            </div>
          </div>
        </transition>
      </div>
    </div>

    <!-- ── Seance detail modal ───────────────────────────────────────────── -->
    <Modal :show="showDetailModal" title="Détail de la séance" max-width="sm" @close="showDetailModal = false">
      <template v-if="detailSeance">
        <div class="space-y-3 py-1">
          <div class="flex items-center gap-3">
            <div class="w-3 h-3 rounded-full shrink-0" :style="{ background: detailSeance.matiere?.couleur || '#6366f1' }"></div>
            <div>
              <p class="font-semibold text-gray-900 dark:text-white">{{ detailSeance.matiere?.libelle }}</p>
              <p class="text-sm text-gray-500">{{ detailSeance.enseignant?.prenom }} {{ detailSeance.enseignant?.nom }}</p>
            </div>
          </div>
          <div class="text-sm text-gray-500 dark:text-gray-400 space-y-1">
            <p>
              <span class="font-medium text-gray-700 dark:text-gray-300">Créneau :</span>
              {{ detailSeance.creneau?.jour_libelle }} {{ detailSeance.creneau?.display_libelle }}
            </p>
            <p>
              <span class="font-medium text-gray-700 dark:text-gray-300">Salle :</span>
              {{ detailSeance.salle?.libelle ?? 'Non assignée' }}
            </p>
          </div>

          <!-- Salle editor (edit mode) -->
          <div v-if="editMode">
            <label class="text-xs font-medium text-gray-500 block mb-1">Changer la salle</label>
            <select
              v-model="detailSalleId"
              class="w-full text-sm bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 rounded px-2 py-1.5 focus:outline-none focus:ring-1 focus:ring-primary-500"
            >
              <option :value="null">— Aucune salle —</option>
              <option v-for="s in salles" :key="s.id" :value="s.id">{{ s.libelle }}</option>
            </select>
          </div>
        </div>
      </template>
      <template #footer>
        <Button v-if="editMode" variant="danger" size="sm" @click="removeSeance(detailSeance); showDetailModal = false">
          <TrashIcon class="w-4 h-4" />
          Supprimer
        </Button>
        <Button v-if="editMode" size="sm" @click="updateSalle" :loading="saving">
          <CheckIcon class="w-4 h-4" />
          Enregistrer
        </Button>
        <Button v-else variant="secondary" size="sm" @click="showDetailModal = false">Fermer</Button>
      </template>
    </Modal>

    <!-- ── Conflict modal ────────────────────────────────────────────────── -->
    <Modal :show="showConflictModal" title="Conflits détectés" max-width="sm" @close="showConflictModal = false">
      <div class="space-y-3">
        <p class="text-sm text-gray-600 dark:text-gray-400">
          Impossible de placer cette séance — conflits détectés :
        </p>
        <ul class="space-y-2">
          <li
            v-for="(c, i) in conflicts"
            :key="i"
            class="flex items-start gap-2 text-sm text-red-700 dark:text-red-400 bg-red-50 dark:bg-red-900/20 rounded-lg px-3 py-2"
          >
            <ExclamationTriangleIcon class="w-4 h-4 shrink-0 mt-0.5" />
            <span>{{ c.message }}</span>
          </li>
        </ul>
      </div>
      <template #footer>
        <Button variant="secondary" @click="showConflictModal = false">Fermer</Button>
      </template>
    </Modal>

  </AppLayout>
</template>

<script setup>
import { computed, ref, watch } from 'vue'
import AppLayout from '@/Layouts/AppLayout.vue'
import Button from '@/Components/UI/Button.vue'
import Modal from '@/Components/UI/Modal.vue'
import { Head, router, Link, useForm } from '@inertiajs/vue3'
import axios from 'axios'
import {
  CalendarDaysIcon, PencilSquareIcon, DocumentArrowDownIcon,
  CheckCircleIcon, XMarkIcon, PlusIcon, TrashIcon,
  DocumentDuplicateIcon, ExclamationTriangleIcon, CheckIcon,
} from '@heroicons/vue/24/outline'

// ── Props ─────────────────────────────────────────────────────────────────────

const props = defineProps({
  classes:          Array,
  creneaux:         Array,
  salles:           Array,
  seances:          Array,
  affectations:     Array,
  anneeActive:      Object,
  selectedClasseId: Number,
  hasDraft:         Boolean,
  hasPublished:     Boolean,
  filters:          Object,
  canEdit:          Boolean,
  canPublish:       Boolean,
})

// ── Local reactive state ──────────────────────────────────────────────────────

const localSeances  = ref([...(props.seances ?? [])])
const editMode      = ref(false)
const saving        = ref(false)
const duplicating   = ref(false)
const conflicts     = ref([])
const draggedItem   = ref(null)
const dragOverKey   = ref(null)
const selectedSalleId = ref(null)

// Detail modal
const showDetailModal  = ref(false)
const detailSeance     = ref(null)
const detailSalleId    = ref(null)

// Conflict modal
const showConflictModal = ref(false)

// ── Sync when Inertia refreshes props ─────────────────────────────────────────
watch(() => props.seances, (val) => { localSeances.value = [...(val ?? [])] })

// ── Computed ──────────────────────────────────────────────────────────────────

const hasDraftLocal   = computed(() => localSeances.value.some(s => s.statut === 'brouillon'))
const hasPublishedLocal = computed(() => props.hasPublished)
const draftVersion    = computed(() => Math.max(0, ...localSeances.value.filter(s => s.statut === 'brouillon').map(s => s.version)))

// Unique time slots
const timeSlots = computed(() => {
  const seen = new Map()
  for (const c of props.creneaux) {
    const key = c.heure_debut + '|' + c.heure_fin
    if (!seen.has(key)) {
      seen.set(key, {
        key,
        heure_debut: c.heure_debut,
        heure_fin:   c.heure_fin,
        libelle:     c.libelle ?? (c.heure_debut.slice(0, 5) + '–' + c.heure_fin.slice(0, 5)),
      })
    }
  }
  return [...seen.values()].sort((a, b) => a.heure_debut.localeCompare(b.heure_debut))
})

// Unique days
const days = computed(() => {
  const dayNums  = [...new Set(props.creneaux.map(c => c.jour_semaine))].sort()
  const dayNames = { 1: 'Lundi', 2: 'Mardi', 3: 'Mercredi', 4: 'Jeudi', 5: 'Vendredi', 6: 'Samedi' }
  return dayNums.map(n => ({ num: n, label: dayNames[n] }))
})

// Creneau lookup: (heureDebut|heureFin, jourNum) → creneau
const creneauLookup = computed(() => {
  const m = {}
  for (const c of props.creneaux) {
    m[`${c.heure_debut}|${c.heure_fin}|${c.jour_semaine}`] = c
  }
  return m
})

// Seances keyed by creneau_id
const seancesByCreneauId = computed(() => {
  const m = {}
  for (const s of localSeances.value) {
    if (s.statut !== 'annule') m[s.creneau_id] = s
  }
  return m
})

const pdfUrl = computed(() => {
  if (!props.selectedClasseId || !props.anneeActive) return '#'
  return route('edt.pdf') + `?classe_id=${props.selectedClasseId}&annee_scolaire_id=${props.anneeActive.id}&statut=${hasDraftLocal.value ? 'brouillon' : 'publie'}`
})

// ── Grid helpers ──────────────────────────────────────────────────────────────

const getCreneau = (slot, day) =>
  creneauLookup.value[`${slot.heure_debut}|${slot.heure_fin}|${day.num}`]

const getSeance = (slot, day) => {
  const c = getCreneau(slot, day)
  return c ? seancesByCreneauId.value[c.id] : null
}

const isDragOver = (slot, day) => dragOverKey.value === `${slot.key}|${day.num}`

const cellClass = (slot, day) => {
  const seance = getSeance(slot, day)
  if (isDragOver(slot, day)) return 'bg-primary-50 dark:bg-primary-900/10'
  if (seance) return ''
  return 'bg-white dark:bg-gray-900/50'
}

// ── Seance card styling ───────────────────────────────────────────────────────

const seanceStyle = (seance) => {
  const color = seance.matiere?.couleur || '#6366f1'
  return {
    background: color + '20',
    borderLeft: `3px solid ${color}`,
    color: color,
  }
}

const affectationStyle = (aff) => {
  const color = aff.matiere?.couleur || '#6366f1'
  return {
    background: color + '15',
    borderLeft: `3px solid ${color}`,
    color: color,
  }
}

// ── Actions ───────────────────────────────────────────────────────────────────

const selectClasse = (id) => {
  editMode.value = false
  router.get(route('edt.index'), { classe_id: id }, { preserveState: false })
}

const toggleEditMode = () => {
  editMode.value = !editMode.value
}

const publishDraft = () => {
  router.post(route('edt.publish'), { classe_id: props.selectedClasseId })
}

const revertDraft = () => {
  if (!confirm('Supprimer toutes les séances du brouillon ?')) return
  router.post(route('edt.revert'), { classe_id: props.selectedClasseId })
}

const duplicateDraft = async () => {
  duplicating.value = true
  try {
    const res = await axios.post(route('edt.duplicate'), { classe_id: props.selectedClasseId })
    localSeances.value.push(...res.data.seances)
  } catch (e) {
    alert(e.response?.data?.message ?? 'Erreur lors de la duplication')
  } finally {
    duplicating.value = false
  }
}

// ── Drag & drop ───────────────────────────────────────────────────────────────

const onDragStartPalette = (e, affectation) => {
  draggedItem.value = { type: 'palette', affectation }
  e.dataTransfer.effectAllowed = 'copy'
}

const onDragStartSeance = (e, seance) => {
  draggedItem.value = { type: 'seance', seance }
  e.dataTransfer.effectAllowed = 'move'
}

const onDragOver = (e, slot, day) => {
  if (!editMode.value) return
  const c = getCreneau(slot, day)
  if (!c) return
  dragOverKey.value = `${slot.key}|${day.num}`
}

const onDrop = async (e, slot, day) => {
  dragOverKey.value = null
  if (!editMode.value || !draggedItem.value) return

  const creneau = getCreneau(slot, day)
  if (!creneau) return

  const item = draggedItem.value
  draggedItem.value = null

  if (item.type === 'palette') {
    await createSeance(creneau.id, item.affectation)
  } else if (item.type === 'seance') {
    if (item.seance.creneau_id !== creneau.id) {
      await moveSeance(item.seance, creneau.id)
    }
  }
}

const createSeance = async (creneauId, affectation) => {
  saving.value = true
  try {
    const res = await axios.post(route('edt.seances.store'), {
      classe_id:          props.selectedClasseId,
      matiere_id:         affectation.matiere_id,
      user_enseignant_id: affectation.user_id,
      salle_id:           selectedSalleId.value ?? null,
      creneau_id:         creneauId,
    })
    localSeances.value.push(res.data.seance)
  } catch (e) {
    if (e.response?.status === 422 && e.response.data.conflicts) {
      conflicts.value = e.response.data.conflicts
      showConflictModal.value = true
    }
  } finally {
    saving.value = false
  }
}

const moveSeance = async (seance, newCreneauId) => {
  saving.value = true
  try {
    const res = await axios.patch(route('edt.seances.update', seance.id), { creneau_id: newCreneauId })
    const idx = localSeances.value.findIndex(s => s.id === seance.id)
    if (idx !== -1) localSeances.value[idx] = res.data.seance
  } catch (e) {
    if (e.response?.status === 422 && e.response.data.conflicts) {
      conflicts.value = e.response.data.conflicts
      showConflictModal.value = true
    }
  } finally {
    saving.value = false
  }
}

const removeSeance = async (seance) => {
  if (!seance) return
  saving.value = true
  try {
    await axios.delete(route('edt.seances.destroy', seance.id))
    localSeances.value = localSeances.value.filter(s => s.id !== seance.id)
  } finally {
    saving.value = false
  }
}

const openSeanceDetail = (seance) => {
  detailSeance.value  = seance
  detailSalleId.value = seance.salle_id ?? null
  showDetailModal.value = true
}

const updateSalle = async () => {
  if (!detailSeance.value) return
  saving.value = true
  try {
    const res = await axios.patch(route('edt.seances.update', detailSeance.value.id), {
      salle_id: detailSalleId.value,
    })
    const idx = localSeances.value.findIndex(s => s.id === detailSeance.value.id)
    if (idx !== -1) localSeances.value[idx] = res.data.seance
    showDetailModal.value = false
  } finally {
    saving.value = false
  }
}
</script>

<style scoped>
.slide-enter-active, .slide-leave-active {
  transition: all 0.2s ease;
}
.slide-enter-from, .slide-leave-to {
  transform: translateX(100%);
  opacity: 0;
}
</style>
