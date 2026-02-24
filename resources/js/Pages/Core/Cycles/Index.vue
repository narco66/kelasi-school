<template>
  <Head title="Cycles" />
  <AppLayout title="Cycles">
    <div class="p-6 space-y-6">
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-xl font-bold text-gray-900 dark:text-white">Cycles</h1>
          <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Pré-primaire, Primaire, Secondaire</p>
        </div>
        <Button @click="openCreate">
          <PlusIcon class="w-4 h-4" />
          Nouveau cycle
        </Button>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div
          v-if="cycles.length === 0"
          class="col-span-3 bg-white dark:bg-gray-900 rounded-2xl border border-dashed border-gray-300 dark:border-gray-700 p-12 text-center"
        >
          <AcademicCapIcon class="w-10 h-10 text-gray-300 dark:text-gray-700 mx-auto mb-3" />
          <p class="text-sm text-gray-500 dark:text-gray-400 mb-3">Aucun cycle configuré</p>
          <Button size="sm" @click="openCreate">Créer le premier cycle</Button>
        </div>

        <div
          v-for="cycle in cycles"
          :key="cycle.id"
          class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-6 hover:shadow-md transition-shadow"
        >
          <div class="flex items-start justify-between mb-4">
            <div class="flex items-center justify-center w-10 h-10 rounded-xl bg-primary-50 dark:bg-primary-900/30">
              <AcademicCapIcon class="w-5 h-5 text-primary-600 dark:text-primary-400" />
            </div>
            <div class="flex gap-1">
              <button @click="openEdit(cycle)" class="p-1.5 rounded-lg text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors">
                <PencilSquareIcon class="w-4 h-4" />
              </button>
              <button @click="deleteCycle(cycle)" class="p-1.5 rounded-lg text-gray-400 hover:bg-red-50 dark:hover:bg-red-900/20 hover:text-red-500 transition-colors">
                <TrashIcon class="w-4 h-4" />
              </button>
            </div>
          </div>
          <h3 class="font-semibold text-gray-900 dark:text-white">{{ cycle.libelle }}</h3>
          <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
            {{ cycle.niveaux_count }} niveau{{ cycle.niveaux_count !== 1 ? 'x' : '' }}
          </p>
          <div class="mt-3">
            <Link :href="route('parametrage.niveaux.index')" class="text-xs text-primary-600 dark:text-primary-400 hover:underline">
              Voir les niveaux →
            </Link>
          </div>
        </div>
      </div>
    </div>

    <Modal :show="showModal" :title="editing ? 'Modifier le cycle' : 'Nouveau cycle'" @close="closeModal">
      <form @submit.prevent="submit" class="space-y-4">
        <Input v-model="form.libelle" label="Libellé" placeholder="ex: Primaire" required :error="form.errors.libelle" />
        <Input v-model="form.ordre" type="number" label="Ordre d'affichage" placeholder="1" :error="form.errors.ordre" />
      </form>
      <template #footer>
        <Button variant="secondary" @click="closeModal">Annuler</Button>
        <Button @click="submit" :loading="form.processing">{{ editing ? 'Mettre à jour' : 'Créer' }}</Button>
      </template>
    </Modal>
  </AppLayout>
</template>

<script setup>
import { ref } from 'vue'
import AppLayout from '@/Layouts/AppLayout.vue'
import Button from '@/Components/UI/Button.vue'
import Input from '@/Components/UI/Input.vue'
import Modal from '@/Components/UI/Modal.vue'
import { Head, Link, useForm, router } from '@inertiajs/vue3'
import { PlusIcon, PencilSquareIcon, TrashIcon, AcademicCapIcon } from '@heroicons/vue/24/outline'

const props = defineProps({ cycles: Array })

const showModal = ref(false)
const editing = ref(null)
const form = useForm({ libelle: '', ordre: '' })

const openCreate = () => { editing.value = null; form.reset(); showModal.value = true }
const openEdit = (c) => { editing.value = c; form.libelle = c.libelle; form.ordre = c.ordre; showModal.value = true }
const closeModal = () => { showModal.value = false; editing.value = null; form.reset(); form.clearErrors() }

const submit = () => {
  if (editing.value) {
    form.patch(route('parametrage.cycles.update', editing.value.id), { onSuccess: closeModal })
  } else {
    form.post(route('parametrage.cycles.store'), { onSuccess: closeModal })
  }
}

const deleteCycle = (cycle) => {
  if (!confirm(`Supprimer le cycle "${cycle.libelle}" ?`)) return
  router.delete(route('parametrage.cycles.destroy', cycle.id))
}
</script>
