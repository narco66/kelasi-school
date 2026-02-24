<template>
  <Head title="Évaluations" />
  <AppLayout title="Évaluations">
    <div class="p-6 space-y-6">

      <!-- Header -->
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-xl font-bold text-gray-900 dark:text-white">Évaluations</h1>
          <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
            {{ anneeActive ? `Année ${anneeActive.code}` : 'Toutes les années' }}
            · {{ evaluations.total }} évaluation(s)
          </p>
        </div>
        <Button @click="openCreate">
          <PlusIcon class="w-4 h-4" />
          Nouvelle évaluation
        </Button>
      </div>

      <!-- Filters -->
      <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800">
        <div class="px-4 py-3 flex items-center gap-3 border-b border-gray-200 dark:border-gray-800 flex-wrap">
          <select
            :value="filters.classe_id"
            @change="applyFilter('classe_id', $event.target.value)"
            class="text-sm bg-transparent border border-gray-300 dark:border-gray-600 rounded-lg px-2 py-1.5 focus:outline-none focus:ring-2 focus:ring-primary-500 text-gray-700 dark:text-gray-300"
          >
            <option value="">Toutes les classes</option>
            <option v-for="c in classes" :key="c.id" :value="c.id">{{ c.libelle }}</option>
          </select>

          <select
            :value="filters.periode_id"
            @change="applyFilter('periode_id', $event.target.value)"
            class="text-sm bg-transparent border border-gray-300 dark:border-gray-600 rounded-lg px-2 py-1.5 focus:outline-none focus:ring-2 focus:ring-primary-500 text-gray-700 dark:text-gray-300"
          >
            <option value="">Toutes les périodes</option>
            <option v-for="p in periodes" :key="p.id" :value="p.id">{{ p.libelle }}</option>
          </select>

          <select
            :value="filters.matiere_id"
            @change="applyFilter('matiere_id', $event.target.value)"
            class="text-sm bg-transparent border border-gray-300 dark:border-gray-600 rounded-lg px-2 py-1.5 focus:outline-none focus:ring-2 focus:ring-primary-500 text-gray-700 dark:text-gray-300"
          >
            <option value="">Toutes les matières</option>
            <option v-for="m in matieres" :key="m.id" :value="m.id">{{ m.libelle }}</option>
          </select>

          <select
            :value="filters.statut"
            @change="applyFilter('statut', $event.target.value)"
            class="text-sm bg-transparent border border-gray-300 dark:border-gray-600 rounded-lg px-2 py-1.5 focus:outline-none focus:ring-2 focus:ring-primary-500 text-gray-700 dark:text-gray-300"
          >
            <option value="">Tous statuts</option>
            <option value="brouillon">Brouillon</option>
            <option value="soumis">Soumis</option>
            <option value="valide">Validé</option>
            <option value="verrouille">Verrouillé</option>
          </select>
        </div>

        <!-- Table -->
        <table class="w-full text-sm">
          <thead>
            <tr class="border-b border-gray-200 dark:border-gray-800">
              <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Matière</th>
              <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Classe</th>
              <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Période</th>
              <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Type</th>
              <th class="text-center px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Date</th>
              <th class="text-center px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Notes</th>
              <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Statut</th>
              <th class="text-right px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
            <tr v-if="evaluations.data.length === 0">
              <td colspan="8" class="px-6 py-16 text-center">
                <ClipboardDocumentListIcon class="w-12 h-12 text-gray-300 dark:text-gray-700 mx-auto mb-3" />
                <p class="text-sm text-gray-500 dark:text-gray-400 mb-3">Aucune évaluation</p>
                <Button size="sm" @click="openCreate">Créer une évaluation</Button>
              </td>
            </tr>
            <tr
              v-for="ev in evaluations.data"
              :key="ev.id"
              class="hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors"
            >
              <!-- Matière -->
              <td class="px-6 py-3">
                <span
                  class="inline-flex items-center gap-1.5 text-sm font-medium"
                  :style="ev.matiere?.couleur ? { color: ev.matiere.couleur } : {}"
                >
                  {{ ev.matiere?.libelle }}
                </span>
              </td>
              <!-- Classe -->
              <td class="px-6 py-3 text-gray-600 dark:text-gray-400">{{ ev.classe?.libelle }}</td>
              <!-- Période -->
              <td class="px-6 py-3 text-gray-500 dark:text-gray-400 text-xs">{{ ev.periode?.libelle }}</td>
              <!-- Type -->
              <td class="px-6 py-3 text-gray-500 dark:text-gray-400 text-xs">{{ ev.type_evaluation?.libelle }}</td>
              <!-- Date -->
              <td class="px-6 py-3 text-center text-gray-500 text-xs">{{ formatDate(ev.date_eval) }}</td>
              <!-- Notes -->
              <td class="px-6 py-3 text-center">
                <span class="text-sm font-mono text-gray-600 dark:text-gray-400">{{ ev.notes_count }}</span>
              </td>
              <!-- Statut -->
              <td class="px-6 py-3">
                <Badge :variant="statutVariant(ev.statut)">{{ statutLabel(ev.statut) }}</Badge>
              </td>
              <!-- Actions -->
              <td class="px-6 py-3">
                <div class="flex items-center justify-end gap-1">
                  <Link
                    :href="route('evaluations.show', ev.id)"
                    class="p-1.5 rounded-lg text-gray-400 hover:bg-blue-50 dark:hover:bg-blue-900/20 hover:text-blue-600 transition-colors"
                    title="Saisir les notes"
                  >
                    <PencilSquareIcon class="w-4 h-4" />
                  </Link>
                  <button
                    v-if="ev.statut === 'brouillon'"
                    @click="deleteEval(ev)"
                    class="p-1.5 rounded-lg text-gray-400 hover:bg-red-50 dark:hover:bg-red-900/20 hover:text-red-500 transition-colors"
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
        <div v-if="evaluations.last_page > 1" class="px-6 py-3 border-t border-gray-200 dark:border-gray-800 flex items-center justify-between">
          <p class="text-sm text-gray-500 dark:text-gray-400">
            {{ evaluations.from }}–{{ evaluations.to }} sur {{ evaluations.total }}
          </p>
          <div class="flex gap-1">
            <Link v-if="evaluations.prev_page_url" :href="evaluations.prev_page_url"
              class="px-3 py-1.5 text-sm rounded-lg border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800">
              ← Précédent
            </Link>
            <Link v-if="evaluations.next_page_url" :href="evaluations.next_page_url"
              class="px-3 py-1.5 text-sm rounded-lg border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800">
              Suivant →
            </Link>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal: Nouvelle évaluation -->
    <Modal :show="showModal" title="Nouvelle évaluation" max-width="xl" @close="closeModal">
      <form @submit.prevent="submit" class="space-y-4">
        <div class="grid grid-cols-2 gap-4">
          <Select v-model="form.classe_id" label="Classe" required :error="form.errors.classe_id" placeholder="Choisir">
            <option v-for="c in classes" :key="c.id" :value="c.id">{{ c.libelle }}</option>
          </Select>
          <Select v-model="form.periode_id" label="Période" required :error="form.errors.periode_id" placeholder="Choisir">
            <option v-for="p in periodes" :key="p.id" :value="p.id">{{ p.libelle }}</option>
          </Select>
        </div>
        <div class="grid grid-cols-2 gap-4">
          <Select v-model="form.matiere_id" label="Matière" required :error="form.errors.matiere_id" placeholder="Choisir">
            <option v-for="m in matieres" :key="m.id" :value="m.id">{{ m.libelle }}</option>
          </Select>
          <Select v-model="form.type_evaluation_id" label="Type d'évaluation" required :error="form.errors.type_evaluation_id" placeholder="Choisir"
            @change="onTypeChange">
            <option v-for="t in typesEval" :key="t.id" :value="t.id">{{ t.libelle }}</option>
          </Select>
        </div>
        <div class="grid grid-cols-2 gap-4">
          <Input v-model="form.date_eval" type="date" label="Date" required :error="form.errors.date_eval" />
          <Input v-model="form.bareme" type="number" label="Barème" required :error="form.errors.bareme" />
        </div>
        <Input v-model="form.libelle" label="Libellé (optionnel)" placeholder="ex: Devoir n°1" :error="form.errors.libelle" />
      </form>
      <template #footer>
        <Button variant="secondary" @click="closeModal">Annuler</Button>
        <Button @click="submit" :loading="form.processing">Créer et saisir les notes</Button>
      </template>
    </Modal>
  </AppLayout>
</template>

<script setup>
import { ref } from 'vue'
import AppLayout from '@/Layouts/AppLayout.vue'
import Button from '@/Components/UI/Button.vue'
import Badge from '@/Components/UI/Badge.vue'
import Input from '@/Components/UI/Input.vue'
import Select from '@/Components/UI/Select.vue'
import Modal from '@/Components/UI/Modal.vue'
import { Head, useForm, router, Link } from '@inertiajs/vue3'
import {
  PlusIcon, TrashIcon, PencilSquareIcon, ClipboardDocumentListIcon,
} from '@heroicons/vue/24/outline'

const props = defineProps({
  evaluations: Object,
  classes:     Array,
  matieres:    Array,
  periodes:    Array,
  typesEval:   Array,
  anneeActive: Object,
  filters:     Object,
})

const showModal = ref(false)

const form = useForm({
  classe_id:          '',
  matiere_id:         '',
  periode_id:         '',
  type_evaluation_id: '',
  libelle:            '',
  date_eval:          new Date().toISOString().substring(0, 10),
  bareme:             20,
})

const onTypeChange = (e) => {
  const t = props.typesEval.find(t => t.id == e.target.value)
  if (t) form.bareme = t.bareme_defaut
}

const openCreate = () => { form.reset(); form.date_eval = new Date().toISOString().substring(0, 10); form.bareme = 20; showModal.value = true }
const closeModal = () => { showModal.value = false; form.clearErrors() }

const submit = () => {
  form.post(route('evaluations.store'), { onSuccess: closeModal })
}

const applyFilter = (key, val) => {
  router.get(route('evaluations.index'), { ...props.filters, [key]: val, page: 1 }, { preserveState: true })
}

const deleteEval = (ev) => {
  if (!confirm(`Supprimer l'évaluation "${ev.matiere?.libelle}" ?`)) return
  router.delete(route('evaluations.destroy', ev.id))
}

const formatDate = (d) => {
  if (!d) return '—'
  return new Date(d).toLocaleDateString('fr-FR', { day: '2-digit', month: 'short', year: 'numeric' })
}

const statutLabel   = (s) => ({ brouillon: 'Brouillon', soumis: 'Soumis', valide: 'Validé', verrouille: 'Verrouillé' }[s] || s)
const statutVariant = (s) => ({ brouillon: 'default', soumis: 'warning', valide: 'success', verrouille: 'primary' }[s] || 'default')
</script>
