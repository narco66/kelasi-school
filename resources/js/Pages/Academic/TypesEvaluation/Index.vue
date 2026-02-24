<template>
  <Head title="Types d'évaluation" />
  <AppLayout title="Types d'évaluation">
    <div class="p-6 space-y-6">
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-xl font-bold text-gray-900 dark:text-white">Types d'évaluation</h1>
          <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Contrôles, devoirs, examens et leurs barèmes</p>
        </div>
        <Button @click="openCreate">
          <PlusIcon class="w-4 h-4" />
          Nouveau type
        </Button>
      </div>

      <!-- Info poids -->
      <div v-if="totalPoids !== 1" class="flex items-center gap-2 p-3 rounded-xl bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 text-amber-700 dark:text-amber-400 text-sm">
        <ExclamationTriangleIcon class="w-4 h-4 shrink-0" />
        La somme des poids est de <strong class="mx-1">{{ (totalPoids * 100).toFixed(0) }}%</strong>.
        Elle devrait idéalement être égale à 100% pour un calcul correct.
      </div>

      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        <div
          v-if="types.length === 0"
          class="col-span-full bg-white dark:bg-gray-900 rounded-2xl border border-dashed border-gray-300 dark:border-gray-700 p-12 text-center"
        >
          <ClipboardDocumentListIcon class="w-10 h-10 text-gray-300 dark:text-gray-700 mx-auto mb-3" />
          <p class="text-sm text-gray-500 dark:text-gray-400 mb-3">Aucun type d'évaluation configuré</p>
          <Button size="sm" @click="openCreate">Ajouter un type</Button>
        </div>

        <div
          v-for="t in types"
          :key="t.id"
          class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-5"
        >
          <div class="flex items-start justify-between mb-4">
            <div class="w-10 h-10 rounded-xl bg-primary-50 dark:bg-primary-900/30 flex items-center justify-center">
              <ClipboardDocumentListIcon class="w-5 h-5 text-primary-600 dark:text-primary-400" />
            </div>
            <div class="flex gap-1">
              <button @click="openEdit(t)" class="p-1.5 rounded-lg text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors">
                <PencilSquareIcon class="w-4 h-4" />
              </button>
              <button @click="deleteType(t)" class="p-1.5 rounded-lg text-gray-400 hover:bg-red-50 dark:hover:bg-red-900/20 hover:text-red-500 transition-colors">
                <TrashIcon class="w-4 h-4" />
              </button>
            </div>
          </div>
          <h3 class="font-semibold text-gray-900 dark:text-white">{{ t.libelle }}</h3>
          <div class="mt-3 grid grid-cols-3 gap-2 text-center">
            <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-2">
              <p class="text-xs text-gray-500 dark:text-gray-400">Barème</p>
              <p class="text-sm font-bold text-gray-900 dark:text-white">{{ t.bareme_defaut }}</p>
            </div>
            <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-2">
              <p class="text-xs text-gray-500 dark:text-gray-400">Poids</p>
              <p class="text-sm font-bold text-gray-900 dark:text-white">{{ (t.poids * 100).toFixed(0) }}%</p>
            </div>
            <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-2">
              <p class="text-xs text-gray-500 dark:text-gray-400">Min/pér.</p>
              <p class="text-sm font-bold text-gray-900 dark:text-white">{{ t.nb_min_par_periode ?? '—' }}</p>
            </div>
          </div>
          <p class="text-xs text-gray-400 dark:text-gray-500 mt-3">{{ t.evaluations_count }} évaluation(s)</p>
        </div>
      </div>
    </div>

    <Modal :show="showModal" :title="editing ? 'Modifier le type' : 'Nouveau type d\'évaluation'" @close="closeModal">
      <form @submit.prevent="submit" class="space-y-4">
        <Input v-model="form.libelle" label="Libellé" placeholder="ex: Contrôle continu" required :error="form.errors.libelle" />
        <div class="grid grid-cols-2 gap-4">
          <div>
            <Input v-model="form.bareme_defaut" type="number" label="Barème par défaut" placeholder="20" required :error="form.errors.bareme_defaut" />
            <p class="text-xs text-gray-400 mt-1">Note maximale (ex: 20, 100)</p>
          </div>
          <div>
            <Input v-model="form.poids" type="number" label="Poids (0–1)" placeholder="0.4" step="0.01" required :error="form.errors.poids" />
            <p class="text-xs text-gray-400 mt-1">Ex: 0.4 = 40% dans la moyenne</p>
          </div>
        </div>
        <Input v-model="form.nb_min_par_periode" type="number" label="Nombre minimum par période" placeholder="2" :error="form.errors.nb_min_par_periode" />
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
import Input from '@/Components/UI/Input.vue'
import Modal from '@/Components/UI/Modal.vue'
import { Head, useForm, router } from '@inertiajs/vue3'
import {
  PlusIcon, PencilSquareIcon, TrashIcon,
  ClipboardDocumentListIcon, ExclamationTriangleIcon,
} from '@heroicons/vue/24/outline'

const props = defineProps({ types: Array })

const showModal = ref(false)
const editing = ref(null)

const form = useForm({
  libelle:             '',
  bareme_defaut:       20,
  poids:               0.5,
  nb_min_par_periode:  '',
})

const totalPoids = computed(() => props.types.reduce((sum, t) => sum + parseFloat(t.poids || 0), 0))

const openCreate = () => { editing.value = null; form.reset(); form.bareme_defaut = 20; form.poids = 0.5; showModal.value = true }
const openEdit = (t) => {
  editing.value = t
  form.libelle = t.libelle
  form.bareme_defaut = t.bareme_defaut
  form.poids = t.poids
  form.nb_min_par_periode = t.nb_min_par_periode || ''
  showModal.value = true
}
const closeModal = () => { showModal.value = false; editing.value = null; form.reset(); form.clearErrors() }

const submit = () => {
  if (editing.value) {
    form.patch(route('parametrage.types-evaluation.update', editing.value.id), { onSuccess: closeModal })
  } else {
    form.post(route('parametrage.types-evaluation.store'), { onSuccess: closeModal })
  }
}

const deleteType = (t) => {
  if (!confirm(`Supprimer le type "${t.libelle}" ?`)) return
  router.delete(route('parametrage.types-evaluation.destroy', t.id))
}
</script>
