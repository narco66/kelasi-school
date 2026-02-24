<template>
  <Head title="Absences" />
  <AppLayout title="Absences">
    <div class="p-6 space-y-6">

      <!-- Header -->
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-xl font-bold text-gray-900 dark:text-white">Absences</h1>
          <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
            {{ anneeActive ? `Année ${anneeActive.code}` : '—' }}
            · {{ absences.total }} absence(s)
          </p>
        </div>
        <Button @click="openCreate">
          <PlusIcon class="w-4 h-4" />
          Saisir une absence
        </Button>
      </div>

      <!-- Stats -->
      <div class="grid grid-cols-3 gap-4">
        <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-4 text-center">
          <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Total absences</p>
          <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ stats.total ?? 0 }}</p>
        </div>
        <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-4 text-center">
          <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Non justifiées</p>
          <p class="text-2xl font-bold text-red-600 dark:text-red-400">{{ stats.non_justifiees ?? 0 }}</p>
        </div>
        <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-4 text-center">
          <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Justifiées</p>
          <p class="text-2xl font-bold text-green-600 dark:text-green-400">{{ stats.justifiees ?? 0 }}</p>
        </div>
      </div>

      <!-- Filters -->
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
          :value="filters.type"
          @change="applyFilter('type', $event.target.value)"
          class="text-sm bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 rounded-lg px-3 py-1.5 focus:outline-none focus:ring-2 focus:ring-primary-500 text-gray-700 dark:text-gray-300"
        >
          <option value="">Tous les types</option>
          <option value="absence">Absence</option>
          <option value="retard">Retard</option>
          <option value="renvoi">Renvoi</option>
        </select>

        <select
          :value="filters.justifiee"
          @change="applyFilter('justifiee', $event.target.value)"
          class="text-sm bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 rounded-lg px-3 py-1.5 focus:outline-none focus:ring-2 focus:ring-primary-500 text-gray-700 dark:text-gray-300"
        >
          <option value="">Tout statut</option>
          <option value="0">Non justifiées</option>
          <option value="1">Justifiées</option>
        </select>

        <input
          type="date"
          :value="filters.date"
          @change="applyFilter('date', $event.target.value)"
          class="text-sm bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 rounded-lg px-3 py-1.5 focus:outline-none focus:ring-2 focus:ring-primary-500 text-gray-700 dark:text-gray-300"
        />
      </div>

      <!-- Table -->
      <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">
        <table class="w-full text-sm">
          <thead>
            <tr class="border-b border-gray-200 dark:border-gray-800">
              <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Élève</th>
              <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Classe</th>
              <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Date</th>
              <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Type</th>
              <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Statut</th>
              <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Motif</th>
              <th class="text-right px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
            <tr v-if="absences.data.length === 0">
              <td colspan="7" class="px-6 py-16 text-center">
                <ClockIcon class="w-12 h-12 text-gray-300 dark:text-gray-700 mx-auto mb-3" />
                <p class="text-sm text-gray-500 dark:text-gray-400">Aucune absence enregistrée</p>
              </td>
            </tr>
            <tr
              v-for="a in absences.data"
              :key="a.id"
              class="hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors"
            >
              <!-- Élève -->
              <td class="px-6 py-3">
                <p class="font-medium text-gray-900 dark:text-white">{{ a.eleve?.prenom }} {{ a.eleve?.nom }}</p>
                <p class="text-xs text-gray-400 font-mono">{{ a.eleve?.matricule }}</p>
              </td>
              <!-- Classe -->
              <td class="px-6 py-3 text-gray-500 dark:text-gray-400 text-xs">{{ a.classe?.libelle }}</td>
              <!-- Date -->
              <td class="px-6 py-3 text-gray-600 dark:text-gray-300 text-sm">{{ formatDate(a.date_absence) }}</td>
              <!-- Type -->
              <td class="px-6 py-3">
                <Badge :variant="typeVariant(a.type)">{{ typeLabel(a.type) }}</Badge>
              </td>
              <!-- Statut -->
              <td class="px-6 py-3">
                <span
                  class="inline-flex items-center gap-1 text-xs font-medium px-2 py-0.5 rounded-full"
                  :class="a.justifiee
                    ? 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400'
                    : 'bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400'"
                >
                  <span class="w-1.5 h-1.5 rounded-full" :class="a.justifiee ? 'bg-green-500' : 'bg-red-500'"></span>
                  {{ a.justifiee ? 'Justifiée' : 'Non justifiée' }}
                </span>
              </td>
              <!-- Motif -->
              <td class="px-6 py-3 text-gray-500 dark:text-gray-400 text-xs max-w-[200px] truncate">
                {{ a.motif || '—' }}
              </td>
              <!-- Actions -->
              <td class="px-6 py-3">
                <div class="flex items-center justify-end gap-1">
                  <button
                    v-if="!a.justifiee"
                    @click="openJustify(a)"
                    class="p-1.5 rounded-lg text-gray-400 hover:bg-green-50 dark:hover:bg-green-900/20 hover:text-green-600 transition-colors"
                    title="Justifier"
                  >
                    <CheckIcon class="w-4 h-4" />
                  </button>
                  <button
                    @click="deleteAbsence(a)"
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
        <div v-if="absences.last_page > 1" class="px-6 py-3 border-t border-gray-200 dark:border-gray-800 flex items-center justify-between">
          <p class="text-sm text-gray-500 dark:text-gray-400">
            {{ absences.from }}–{{ absences.to }} sur {{ absences.total }}
          </p>
          <div class="flex gap-1">
            <Link v-if="absences.prev_page_url" :href="absences.prev_page_url"
              class="px-3 py-1.5 text-sm rounded-lg border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800">
              ← Précédent
            </Link>
            <Link v-if="absences.next_page_url" :href="absences.next_page_url"
              class="px-3 py-1.5 text-sm rounded-lg border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800">
              Suivant →
            </Link>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal: Saisir absence -->
    <Modal :show="showCreate" title="Saisir une absence" max-width="md" @close="closeCreate">
      <form @submit.prevent="submitCreate" class="space-y-4">
        <Select v-model="form.classe_id" label="Classe" required :error="form.errors.classe_id" placeholder="Choisir une classe" @change="loadEleves">
          <option v-for="c in classes" :key="c.id" :value="c.id">{{ c.libelle }}</option>
        </Select>
        <Select v-model="form.eleve_id" label="Élève" required :error="form.errors.eleve_id" placeholder="Choisir un élève" :disabled="!elevesList.length">
          <option v-for="e in elevesList" :key="e.id" :value="e.id">{{ e.prenom }} {{ e.nom }}</option>
        </Select>
        <div class="grid grid-cols-2 gap-4">
          <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Date <span class="text-red-500">*</span></label>
            <input
              v-model="form.date_absence"
              type="date"
              required
              class="w-full text-sm bg-white dark:bg-gray-900 border rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary-500"
              :class="form.errors.date_absence ? 'border-red-500' : 'border-gray-300 dark:border-gray-600'"
            />
            <p v-if="form.errors.date_absence" class="mt-1 text-xs text-red-500">{{ form.errors.date_absence }}</p>
          </div>
          <Select v-model="form.type" label="Type" required :error="form.errors.type" placeholder="Type">
            <option value="absence">Absence</option>
            <option value="retard">Retard</option>
            <option value="renvoi">Renvoi</option>
          </Select>
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Motif</label>
          <textarea
            v-model="form.motif"
            rows="2"
            placeholder="Motif de l'absence..."
            class="w-full text-sm bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary-500 resize-none"
          ></textarea>
        </div>
        <div class="flex items-center gap-2">
          <input id="justifiee" v-model="form.justifiee" type="checkbox" class="w-4 h-4 text-primary-600 rounded border-gray-300" />
          <label for="justifiee" class="text-sm text-gray-700 dark:text-gray-300">Absence justifiée</label>
        </div>
      </form>
      <template #footer>
        <Button variant="secondary" @click="closeCreate">Annuler</Button>
        <Button @click="submitCreate" :loading="form.processing">Enregistrer</Button>
      </template>
    </Modal>

    <!-- Modal: Justifier absence -->
    <Modal :show="showJustify" title="Justifier l'absence" max-width="sm" @close="closeJustify">
      <form @submit.prevent="submitJustify" class="space-y-3">
        <p class="text-sm text-gray-500 dark:text-gray-400">
          Absence du <strong>{{ justifyTarget ? formatDate(justifyTarget.date_absence) : '' }}</strong>
          pour <strong>{{ justifyTarget ? `${justifyTarget.eleve?.prenom} ${justifyTarget.eleve?.nom}` : '' }}</strong>
        </p>
        <div>
          <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Motif</label>
          <textarea
            v-model="justifyForm.motif"
            rows="3"
            placeholder="Motif de justification..."
            class="w-full text-sm bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary-500 resize-none"
          ></textarea>
        </div>
      </form>
      <template #footer>
        <Button variant="secondary" @click="closeJustify">Annuler</Button>
        <Button @click="submitJustify" :loading="justifyForm.processing">Justifier</Button>
      </template>
    </Modal>
  </AppLayout>
</template>

<script setup>
import { ref } from 'vue'
import AppLayout from '@/Layouts/AppLayout.vue'
import Button from '@/Components/UI/Button.vue'
import Badge from '@/Components/UI/Badge.vue'
import Select from '@/Components/UI/Select.vue'
import Modal from '@/Components/UI/Modal.vue'
import { Head, useForm, router, Link } from '@inertiajs/vue3'
import { PlusIcon, CheckIcon, TrashIcon, ClockIcon } from '@heroicons/vue/24/outline'
import axios from 'axios'

const props = defineProps({
  absences:    Object,
  classes:     Array,
  anneeActive: Object,
  filters:     Object,
  stats:       Object,
})

// ─── Create ──────────────────────────────────────────────────────────────────
const showCreate  = ref(false)
const elevesList  = ref([])

const form = useForm({
  classe_id:    '',
  eleve_id:     '',
  date_absence: '',
  type:         'absence',
  motif:        '',
  justifiee:    false,
})

const openCreate  = () => { form.reset(); elevesList.value = []; showCreate.value = true }
const closeCreate = () => { showCreate.value = false; form.clearErrors() }

const loadEleves = async () => {
  form.eleve_id = ''
  if (!form.classe_id) { elevesList.value = []; return }
  const res = await axios.get(route('absences.eleves-par-classe'), { params: { classe_id: form.classe_id } })
  elevesList.value = res.data
}

const submitCreate = () => {
  form.post(route('absences.store'), { onSuccess: closeCreate })
}

// ─── Justify ─────────────────────────────────────────────────────────────────
const showJustify   = ref(false)
const justifyTarget = ref(null)

const justifyForm = useForm({ motif: '' })

const openJustify = (a) => {
  justifyTarget.value = a
  justifyForm.motif   = a.motif || ''
  showJustify.value   = true
}
const closeJustify = () => { showJustify.value = false; justifyForm.clearErrors() }

const submitJustify = () => {
  justifyForm.patch(route('absences.justify', justifyTarget.value.id), {
    onSuccess: closeJustify,
  })
}

// ─── Delete ──────────────────────────────────────────────────────────────────
const deleteAbsence = (a) => {
  if (!confirm(`Supprimer l'absence du ${formatDate(a.date_absence)} pour ${a.eleve?.prenom} ${a.eleve?.nom} ?`)) return
  router.delete(route('absences.destroy', a.id))
}

// ─── Filters ─────────────────────────────────────────────────────────────────
const applyFilter = (key, val) => {
  router.get(route('absences.index'), { ...props.filters, [key]: val, page: 1 }, { preserveState: true })
}

// ─── Helpers ─────────────────────────────────────────────────────────────────
const formatDate = (d) => {
  if (!d) return '—'
  return new Date(d).toLocaleDateString('fr-FR', { day: '2-digit', month: 'short', year: 'numeric' })
}

const typeLabel   = (t) => ({ absence: 'Absence', retard: 'Retard', renvoi: 'Renvoi' }[t] || t)
const typeVariant = (t) => ({ absence: 'danger', retard: 'warning', renvoi: 'default' }[t] || 'default')
</script>
