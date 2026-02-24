<template>
  <Head title="Matières" />
  <AppLayout title="Matières">
    <div class="p-6 space-y-6">
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-xl font-bold text-gray-900 dark:text-white">Matières</h1>
          <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Catalogue des matières enseignées</p>
        </div>
        <Button @click="openCreate">
          <PlusIcon class="w-4 h-4" />
          Nouvelle matière
        </Button>
      </div>

      <!-- Filter by cycle -->
      <div class="flex items-center gap-2 flex-wrap">
        <button
          v-for="opt in [{ id: null, libelle: 'Toutes' }, ...cycles]"
          :key="opt.id ?? 'all'"
          @click="filterCycle = opt.id"
          class="px-3 py-1.5 rounded-full text-sm font-medium transition-colors"
          :class="filterCycle === opt.id
            ? 'bg-primary-600 text-white'
            : 'bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700'"
        >
          {{ opt.libelle }}
        </button>
      </div>

      <!-- Grid -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
        <div
          v-if="filtered.length === 0"
          class="col-span-full bg-white dark:bg-gray-900 rounded-2xl border border-dashed border-gray-300 dark:border-gray-700 p-12 text-center"
        >
          <BookOpenIcon class="w-10 h-10 text-gray-300 dark:text-gray-700 mx-auto mb-3" />
          <p class="text-sm text-gray-500 dark:text-gray-400 mb-3">Aucune matière configurée</p>
          <Button size="sm" @click="openCreate">Ajouter une matière</Button>
        </div>

        <div
          v-for="m in filtered"
          :key="m.id"
          class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-5 hover:shadow-md transition-shadow"
        >
          <div class="flex items-start justify-between mb-3">
            <!-- color dot -->
            <div
              class="w-10 h-10 rounded-xl flex items-center justify-center text-white text-sm font-bold shrink-0"
              :style="{ backgroundColor: m.couleur || '#6366f1' }"
            >
              {{ m.code.substring(0, 2).toUpperCase() }}
            </div>
            <div class="flex gap-1">
              <button @click="openEdit(m)" class="p-1.5 rounded-lg text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors">
                <PencilSquareIcon class="w-4 h-4" />
              </button>
              <button @click="deleteMatiere(m)" class="p-1.5 rounded-lg text-gray-400 hover:bg-red-50 dark:hover:bg-red-900/20 hover:text-red-500 transition-colors">
                <TrashIcon class="w-4 h-4" />
              </button>
            </div>
          </div>
          <p class="text-xs font-mono text-gray-400 dark:text-gray-500 mb-1">{{ m.code }}</p>
          <h3 class="font-semibold text-gray-900 dark:text-white text-sm leading-tight">{{ m.libelle }}</h3>
          <div class="flex items-center justify-between mt-2">
            <Badge :variant="typeVariant(m.type)" class="text-xs">{{ typeLabel(m.type) }}</Badge>
            <span class="text-xs text-gray-400">{{ m.cycle?.libelle || 'Tous cycles' }}</span>
          </div>
          <p class="text-xs text-gray-400 mt-2">{{ m.affectations_count }} affectation(s)</p>
        </div>
      </div>
    </div>

    <Modal :show="showModal" :title="editing ? 'Modifier la matière' : 'Nouvelle matière'" @close="closeModal">
      <form @submit.prevent="submit" class="space-y-4">
        <div class="grid grid-cols-2 gap-4">
          <Input v-model="form.code" label="Code" placeholder="ex: MATH" required :error="form.errors.code" />
          <Select v-model="form.type" label="Type" :error="form.errors.type" placeholder="Choisir">
            <option value="principale">Principale</option>
            <option value="optionnelle">Optionnelle</option>
            <option value="transversale">Transversale</option>
          </Select>
        </div>
        <Input v-model="form.libelle" label="Libellé" placeholder="ex: Mathématiques" required :error="form.errors.libelle" />
        <Select v-model="form.cycle_id" label="Cycle (optionnel)" :error="form.errors.cycle_id" placeholder="Tous les cycles">
          <option v-for="c in cycles" :key="c.id" :value="c.id">{{ c.libelle }}</option>
        </Select>
        <div>
          <label class="text-sm font-medium text-gray-700 dark:text-gray-300 block mb-1.5">Couleur</label>
          <div class="flex items-center gap-3">
            <input type="color" v-model="form.couleur" class="w-10 h-10 rounded cursor-pointer border border-gray-300" />
            <span class="text-sm text-gray-500">{{ form.couleur }}</span>
            <div class="flex gap-1.5 flex-wrap">
              <button
                v-for="col in colorPresets"
                :key="col"
                type="button"
                @click="form.couleur = col"
                class="w-6 h-6 rounded-full border-2 transition-transform hover:scale-110"
                :style="{ backgroundColor: col }"
                :class="form.couleur === col ? 'border-gray-900 dark:border-white' : 'border-transparent'"
              />
            </div>
          </div>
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
  PlusIcon, PencilSquareIcon, TrashIcon, BookOpenIcon,
} from '@heroicons/vue/24/outline'

const props = defineProps({ matieres: Array, cycles: Array })

const showModal = ref(false)
const editing = ref(null)
const filterCycle = ref(null)

const colorPresets = ['#6366f1', '#0ea5e9', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6', '#ec4899', '#14b8a6']

const form = useForm({
  code:     '',
  libelle:  '',
  cycle_id: '',
  type:     'principale',
  couleur:  '#6366f1',
})

const filtered = computed(() => {
  if (filterCycle.value === null) return props.matieres
  return props.matieres.filter(m => m.cycle_id === filterCycle.value)
})

const typeLabel = (t) => ({ principale: 'Principale', optionnelle: 'Optionnelle', transversale: 'Transversale' }[t] || t || '—')
const typeVariant = (t) => ({ principale: 'primary', optionnelle: 'info', transversale: 'warning' }[t] || 'default')

const openCreate = () => { editing.value = null; form.reset(); form.couleur = '#6366f1'; form.type = 'principale'; showModal.value = true }
const openEdit = (m) => {
  editing.value = m
  form.code = m.code
  form.libelle = m.libelle
  form.cycle_id = m.cycle_id || ''
  form.type = m.type || 'principale'
  form.couleur = m.couleur || '#6366f1'
  showModal.value = true
}
const closeModal = () => { showModal.value = false; editing.value = null; form.reset(); form.clearErrors() }

const submit = () => {
  if (editing.value) {
    form.patch(route('parametrage.matieres.update', editing.value.id), { onSuccess: closeModal })
  } else {
    form.post(route('parametrage.matieres.store'), { onSuccess: closeModal })
  }
}

const deleteMatiere = (m) => {
  if (!confirm(`Supprimer la matière "${m.libelle}" ?`)) return
  router.delete(route('parametrage.matieres.destroy', m.id))
}
</script>
