<template>
  <Head title="Niveaux" />
  <AppLayout title="Niveaux">
    <div class="p-6 space-y-6">
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-xl font-bold text-gray-900 dark:text-white">Niveaux</h1>
          <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">CP, CE1, 6e, Terminale...</p>
        </div>
        <Button @click="openCreate">
          <PlusIcon class="w-4 h-4" />
          Nouveau niveau
        </Button>
      </div>

      <!-- Filter by cycle -->
      <div class="flex gap-2 flex-wrap">
        <button
          @click="filterCycle = null"
          class="px-3 py-1.5 text-xs font-medium rounded-full transition-colors"
          :class="filterCycle === null ? 'bg-primary-600 text-white' : 'bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-400 hover:bg-gray-200 dark:hover:bg-gray-700'"
        >Tous</button>
        <button
          v-for="cycle in cycles"
          :key="cycle.id"
          @click="filterCycle = cycle.id"
          class="px-3 py-1.5 text-xs font-medium rounded-full transition-colors"
          :class="filterCycle === cycle.id ? 'bg-primary-600 text-white' : 'bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-400 hover:bg-gray-200 dark:hover:bg-gray-700'"
        >{{ cycle.libelle }}</button>
      </div>

      <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">
        <table class="w-full text-sm">
          <thead>
            <tr class="border-b border-gray-200 dark:border-gray-800">
              <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Niveau</th>
              <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Cycle</th>
              <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Ordre</th>
              <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Classes</th>
              <th class="text-right px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
            <tr v-if="filteredNiveaux.length === 0">
              <td colspan="5" class="px-6 py-12 text-center text-sm text-gray-400">Aucun niveau trouvé</td>
            </tr>
            <tr
              v-for="niveau in filteredNiveaux"
              :key="niveau.id"
              class="hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors"
            >
              <td class="px-6 py-4 font-medium text-gray-900 dark:text-white">{{ niveau.libelle }}</td>
              <td class="px-6 py-4">
                <Badge variant="primary">{{ niveau.cycle?.libelle }}</Badge>
              </td>
              <td class="px-6 py-4 text-gray-500 dark:text-gray-400">{{ niveau.ordre }}</td>
              <td class="px-6 py-4 text-gray-500 dark:text-gray-400">{{ niveau.classes_count }}</td>
              <td class="px-6 py-4 flex items-center justify-end gap-2">
                <button @click="openEdit(niveau)" class="p-1.5 rounded-lg text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors">
                  <PencilSquareIcon class="w-4 h-4" />
                </button>
                <button @click="deleteNiveau(niveau)" class="p-1.5 rounded-lg text-gray-400 hover:bg-red-50 dark:hover:bg-red-900/20 hover:text-red-500 transition-colors">
                  <TrashIcon class="w-4 h-4" />
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <Modal :show="showModal" :title="editing ? 'Modifier le niveau' : 'Nouveau niveau'" @close="closeModal">
      <form @submit.prevent="submit" class="space-y-4">
        <Select v-model="form.cycle_id" label="Cycle" required :error="form.errors.cycle_id" placeholder="Choisir un cycle">
          <option v-for="c in cycles" :key="c.id" :value="c.id">{{ c.libelle }}</option>
        </Select>
        <Input v-model="form.libelle" label="Libellé" placeholder="ex: CE1" required :error="form.errors.libelle" />
        <Input v-model="form.ordre" type="number" label="Ordre" :error="form.errors.ordre" />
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
import { PlusIcon, PencilSquareIcon, TrashIcon } from '@heroicons/vue/24/outline'

const props = defineProps({ niveaux: Array, cycles: Array })

const showModal = ref(false)
const editing = ref(null)
const filterCycle = ref(null)
const form = useForm({ cycle_id: '', libelle: '', ordre: '' })

const filteredNiveaux = computed(() =>
  filterCycle.value ? props.niveaux.filter(n => n.cycle_id === filterCycle.value) : props.niveaux
)

const openCreate = () => { editing.value = null; form.reset(); showModal.value = true }
const openEdit = (n) => { editing.value = n; form.cycle_id = n.cycle_id; form.libelle = n.libelle; form.ordre = n.ordre; showModal.value = true }
const closeModal = () => { showModal.value = false; editing.value = null; form.reset(); form.clearErrors() }

const submit = () => {
  if (editing.value) {
    form.patch(route('parametrage.niveaux.update', editing.value.id), { onSuccess: closeModal })
  } else {
    form.post(route('parametrage.niveaux.store'), { onSuccess: closeModal })
  }
}

const deleteNiveau = (n) => {
  if (!confirm(`Supprimer le niveau "${n.libelle}" ?`)) return
  router.delete(route('parametrage.niveaux.destroy', n.id))
}
</script>
