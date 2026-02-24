<template>
  <Head title="Salles" />
  <AppLayout title="Salles">
    <div class="p-6 space-y-6">
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-xl font-bold text-gray-900 dark:text-white">Salles</h1>
          <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Gestion des salles de l'établissement</p>
        </div>
        <Button @click="openCreate">
          <PlusIcon class="w-4 h-4" />
          Nouvelle salle
        </Button>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
        <div
          v-if="salles.length === 0"
          class="col-span-full bg-white dark:bg-gray-900 rounded-2xl border border-dashed border-gray-300 dark:border-gray-700 p-12 text-center"
        >
          <BuildingLibraryIcon class="w-10 h-10 text-gray-300 dark:text-gray-700 mx-auto mb-3" />
          <p class="text-sm text-gray-500 dark:text-gray-400 mb-3">Aucune salle configurée</p>
          <Button size="sm" @click="openCreate">Ajouter une salle</Button>
        </div>

        <div
          v-for="salle in salles"
          :key="salle.id"
          class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-5 hover:shadow-md transition-shadow"
        >
          <div class="flex items-start justify-between mb-3">
            <div class="flex items-center justify-center w-10 h-10 rounded-xl shrink-0" :class="typeColor(salle.type_salle)">
              <component :is="typeIcon(salle.type_salle)" class="w-5 h-5" />
            </div>
            <div class="flex gap-1">
              <button @click="toggleDispo(salle)" class="p-1.5 rounded-lg transition-colors" :class="salle.disponible ? 'text-green-500 hover:bg-green-50 dark:hover:bg-green-900/20' : 'text-red-500 hover:bg-red-50 dark:hover:bg-red-900/20'">
                <CheckCircleIcon v-if="salle.disponible" class="w-4 h-4" />
                <XCircleIcon v-else class="w-4 h-4" />
              </button>
              <button @click="openEdit(salle)" class="p-1.5 rounded-lg text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors">
                <PencilSquareIcon class="w-4 h-4" />
              </button>
              <button @click="deleteSalle(salle)" class="p-1.5 rounded-lg text-gray-400 hover:bg-red-50 dark:hover:bg-red-900/20 hover:text-red-500 transition-colors">
                <TrashIcon class="w-4 h-4" />
              </button>
            </div>
          </div>
          <p class="text-xs font-mono text-gray-400 dark:text-gray-500 mb-1">{{ salle.code }}</p>
          <h3 class="font-semibold text-gray-900 dark:text-white text-sm">{{ salle.libelle }}</h3>
          <div class="flex items-center justify-between mt-2">
            <Badge :variant="typeVariant(salle.type_salle)" class="text-xs">{{ typeLabel(salle.type_salle) }}</Badge>
            <span class="text-xs text-gray-400">
              {{ salle.capacite ? `${salle.capacite} places` : 'Capacité N/A' }}
            </span>
          </div>
          <div class="mt-2">
            <span class="text-xs font-medium" :class="salle.disponible ? 'text-green-600 dark:text-green-400' : 'text-red-500'">
              {{ salle.disponible ? '● Disponible' : '○ Indisponible' }}
            </span>
          </div>
        </div>
      </div>
    </div>

    <Modal :show="showModal" :title="editing ? 'Modifier la salle' : 'Nouvelle salle'" @close="closeModal">
      <form @submit.prevent="submit" class="space-y-4">
        <div class="grid grid-cols-2 gap-4">
          <Input v-model="form.code" label="Code" placeholder="ex: S01" required :error="form.errors.code" />
          <Select v-model="form.type_salle" label="Type" required :error="form.errors.type_salle" placeholder="Choisir">
            <option value="standard">Standard</option>
            <option value="labo">Laboratoire</option>
            <option value="informatique">Informatique</option>
            <option value="sport">Sport</option>
            <option value="autre">Autre</option>
          </Select>
        </div>
        <Input v-model="form.libelle" label="Libellé" placeholder="ex: Salle 01" required :error="form.errors.libelle" />
        <div class="grid grid-cols-2 gap-4">
          <Input v-model="form.capacite" type="number" label="Capacité" placeholder="40" :error="form.errors.capacite" />
          <div class="flex flex-col gap-1.5 justify-end">
            <label class="flex items-center gap-2 cursor-pointer">
              <input v-model="form.disponible" type="checkbox" class="rounded border-gray-300 text-primary-600 focus:ring-primary-500" />
              <span class="text-sm text-gray-700 dark:text-gray-300">Disponible</span>
            </label>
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
import { ref } from 'vue'
import AppLayout from '@/Layouts/AppLayout.vue'
import Button from '@/Components/UI/Button.vue'
import Badge from '@/Components/UI/Badge.vue'
import Input from '@/Components/UI/Input.vue'
import Select from '@/Components/UI/Select.vue'
import Modal from '@/Components/UI/Modal.vue'
import { Head, useForm, router } from '@inertiajs/vue3'
import {
  PlusIcon, PencilSquareIcon, TrashIcon, BuildingLibraryIcon,
  CheckCircleIcon, XCircleIcon, ComputerDesktopIcon,
  BeakerIcon, HomeModernIcon,
} from '@heroicons/vue/24/outline'

const props = defineProps({ salles: Array })

const showModal = ref(false)
const editing = ref(null)
const form = useForm({ code: '', libelle: '', type_salle: 'standard', capacite: '', disponible: true })

const typeIcon = (t) => ({ standard: HomeModernIcon, labo: BeakerIcon, informatique: ComputerDesktopIcon, sport: HomeModernIcon, autre: BuildingLibraryIcon }[t] || BuildingLibraryIcon)
const typeColor = (t) => ({ standard: 'bg-blue-50 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400', labo: 'bg-green-50 dark:bg-green-900/30 text-green-600', informatique: 'bg-purple-50 dark:bg-purple-900/30 text-purple-600', sport: 'bg-orange-50 dark:bg-orange-900/30 text-orange-600', autre: 'bg-gray-100 dark:bg-gray-800 text-gray-500' }[t] || 'bg-gray-100 text-gray-500')
const typeVariant = (t) => ({ standard: 'info', labo: 'success', informatique: 'primary', sport: 'warning', autre: 'default' }[t] || 'default')
const typeLabel = (t) => ({ standard: 'Standard', labo: 'Laboratoire', informatique: 'Informatique', sport: 'Sport', autre: 'Autre' }[t] || t)

const openCreate = () => { editing.value = null; form.reset(); form.disponible = true; showModal.value = true }
const openEdit = (s) => { editing.value = s; Object.assign(form, { code: s.code, libelle: s.libelle, type_salle: s.type_salle, capacite: s.capacite || '', disponible: s.disponible }); showModal.value = true }
const closeModal = () => { showModal.value = false; editing.value = null; form.reset(); form.clearErrors() }

const submit = () => {
  if (editing.value) {
    form.patch(route('parametrage.salles.update', editing.value.id), { onSuccess: closeModal })
  } else {
    form.post(route('parametrage.salles.store'), { onSuccess: closeModal })
  }
}

const toggleDispo = (salle) => {
  router.patch(route('parametrage.salles.update', salle.id), { ...salle, disponible: !salle.disponible })
}

const deleteSalle = (s) => {
  if (!confirm(`Supprimer la salle "${s.libelle}" ?`)) return
  router.delete(route('parametrage.salles.destroy', s.id))
}
</script>
