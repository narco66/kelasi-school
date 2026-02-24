<template>
  <Head title="Périodes" />
  <AppLayout title="Périodes">
    <div class="p-6 space-y-6">
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-xl font-bold text-gray-900 dark:text-white">Périodes</h1>
          <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Trimestres, semestres ou périodes d'évaluation</p>
        </div>
        <Button @click="openCreate">
          <PlusIcon class="w-4 h-4" />
          Nouvelle période
        </Button>
      </div>

      <!-- Année filter -->
      <div class="flex items-center gap-2 flex-wrap">
        <button
          v-for="a in annees"
          :key="a.id"
          @click="filterAnnee = a.id"
          class="px-3 py-1.5 rounded-full text-sm font-medium transition-colors"
          :class="filterAnnee === a.id
            ? 'bg-primary-600 text-white'
            : 'bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700'"
        >
          {{ a.code }}
          <span v-if="a.est_active" class="ml-1 text-xs">●</span>
        </button>
      </div>

      <!-- List -->
      <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">
        <table class="w-full text-sm">
          <thead>
            <tr class="border-b border-gray-200 dark:border-gray-800">
              <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Période</th>
              <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Début</th>
              <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Fin</th>
              <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Rang</th>
              <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Statut</th>
              <th class="text-right px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
            <tr v-if="filtered.length === 0">
              <td colspan="6" class="px-6 py-12 text-center">
                <CalendarDaysIcon class="w-10 h-10 text-gray-300 dark:text-gray-700 mx-auto mb-3" />
                <p class="text-sm text-gray-500 dark:text-gray-400">Aucune période pour cette année</p>
              </td>
            </tr>
            <tr
              v-for="p in filtered"
              :key="p.id"
              class="hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors"
            >
              <td class="px-6 py-4 font-semibold text-gray-900 dark:text-white">{{ p.libelle }}</td>
              <td class="px-6 py-4 text-gray-500 dark:text-gray-400">{{ formatDate(p.date_debut) }}</td>
              <td class="px-6 py-4 text-gray-500 dark:text-gray-400">{{ formatDate(p.date_fin) }}</td>
              <td class="px-6 py-4 text-gray-500 dark:text-gray-400">{{ p.rang || '—' }}</td>
              <td class="px-6 py-4">
                <Badge :variant="p.est_active ? 'success' : 'default'">
                  {{ p.est_active ? 'Active' : 'Inactive' }}
                </Badge>
              </td>
              <td class="px-6 py-4 flex items-center justify-end gap-2">
                <button
                  v-if="!p.est_active"
                  @click="activatePeriode(p)"
                  class="p-1.5 rounded-lg text-gray-400 hover:bg-green-50 dark:hover:bg-green-900/20 hover:text-green-600 transition-colors"
                  title="Activer cette période"
                >
                  <CheckCircleIcon class="w-4 h-4" />
                </button>
                <button @click="openEdit(p)" class="p-1.5 rounded-lg text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors">
                  <PencilSquareIcon class="w-4 h-4" />
                </button>
                <button @click="deletePeriode(p)" class="p-1.5 rounded-lg text-gray-400 hover:bg-red-50 dark:hover:bg-red-900/20 hover:text-red-500 transition-colors">
                  <TrashIcon class="w-4 h-4" />
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <Modal :show="showModal" :title="editing ? 'Modifier la période' : 'Nouvelle période'" @close="closeModal">
      <form @submit.prevent="submit" class="space-y-4">
        <Select v-model="form.annee_scolaire_id" label="Année scolaire" required :error="form.errors.annee_scolaire_id" placeholder="Choisir">
          <option v-for="a in annees" :key="a.id" :value="a.id">{{ a.code }}</option>
        </Select>
        <div class="grid grid-cols-2 gap-4">
          <Input v-model="form.libelle" label="Libellé" placeholder="ex: 1er Trimestre" required :error="form.errors.libelle" />
          <Input v-model="form.rang" type="number" label="Rang" placeholder="1" :error="form.errors.rang" />
        </div>
        <div class="grid grid-cols-2 gap-4">
          <Input v-model="form.date_debut" type="date" label="Date de début" required :error="form.errors.date_debut" />
          <Input v-model="form.date_fin" type="date" label="Date de fin" required :error="form.errors.date_fin" />
        </div>
      </form>
      <template #footer>
        <Button variant="secondary" @click="closeModal">Annuler</Button>
        <Button @click="submit" :loading="form.processing">{{ editing ? 'Mettre à jour' : 'Créer' }}</Button>
      </template>
    </Modal>
  </AppLayout>
</template>

<script setup>
import { ref, computed } from 'vue'
import AppLayout from '@/Layouts/AppLayout.vue'
import Button from '@/Components/UI/Button.vue'
import Badge from '@/Components/UI/Badge.vue'
import Input from '@/Components/UI/Input.vue'
import Select from '@/Components/UI/Select.vue'
import Modal from '@/Components/UI/Modal.vue'
import { Head, useForm, router } from '@inertiajs/vue3'
import {
  PlusIcon, PencilSquareIcon, TrashIcon, CalendarDaysIcon, CheckCircleIcon,
} from '@heroicons/vue/24/outline'

const props = defineProps({
  periodes: Array,
  annees: Array,
  anneeActiveId: Number,
})

const showModal = ref(false)
const editing = ref(null)
const filterAnnee = ref(props.anneeActiveId ?? props.annees?.[0]?.id ?? null)

const form = useForm({
  annee_scolaire_id: filterAnnee.value || '',
  libelle:           '',
  date_debut:        '',
  date_fin:          '',
  rang:              '',
})

const filtered = computed(() =>
  props.periodes.filter(p => p.annee_scolaire_id === filterAnnee.value)
)

const formatDate = (d) => {
  if (!d) return '—'
  return new Date(d).toLocaleDateString('fr-FR', { day: '2-digit', month: 'short', year: 'numeric' })
}

const openCreate = () => {
  editing.value = null
  form.reset()
  form.annee_scolaire_id = filterAnnee.value || ''
  showModal.value = true
}

const openEdit = (p) => {
  editing.value = p
  form.annee_scolaire_id = p.annee_scolaire_id
  form.libelle = p.libelle
  form.date_debut = p.date_debut ? p.date_debut.substring(0, 10) : ''
  form.date_fin = p.date_fin ? p.date_fin.substring(0, 10) : ''
  form.rang = p.rang || ''
  showModal.value = true
}

const closeModal = () => { showModal.value = false; editing.value = null; form.reset(); form.clearErrors() }

const submit = () => {
  if (editing.value) {
    form.patch(route('parametrage.periodes.update', editing.value.id), { onSuccess: closeModal })
  } else {
    form.post(route('parametrage.periodes.store'), { onSuccess: closeModal })
  }
}

const activatePeriode = (p) => {
  router.post(route('parametrage.periodes.activate', p.id))
}

const deletePeriode = (p) => {
  if (!confirm(`Supprimer la période "${p.libelle}" ?`)) return
  router.delete(route('parametrage.periodes.destroy', p.id))
}
</script>
