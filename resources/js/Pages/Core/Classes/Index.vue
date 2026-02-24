<template>
  <Head title="Classes" />
  <AppLayout title="Classes">
    <div class="p-6 space-y-6">
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-xl font-bold text-gray-900 dark:text-white">Classes</h1>
          <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
            {{ anneeActive ? `Année ${anneeActive.code}` : 'Toutes les années' }}
          </p>
        </div>
        <Button @click="openCreate">
          <PlusIcon class="w-4 h-4" />
          Nouvelle classe
        </Button>
      </div>

      <!-- Stats -->
      <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-4 text-center">
          <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ classes.length }}</p>
          <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Classes totales</p>
        </div>
        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-4 text-center">
          <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ totalEleves }}</p>
          <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Élèves inscrits</p>
        </div>
      </div>

      <!-- Table -->
      <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-800 flex items-center gap-3">
          <input
            v-model="search"
            type="text"
            placeholder="Rechercher une classe..."
            class="flex-1 text-sm px-3 py-1.5 rounded-lg border border-gray-300 dark:border-gray-600 bg-transparent focus:outline-none focus:ring-2 focus:ring-primary-500"
          />
        </div>

        <table class="w-full text-sm">
          <thead>
            <tr class="border-b border-gray-200 dark:border-gray-800">
              <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Classe</th>
              <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Niveau / Cycle</th>
              <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Prof principal</th>
              <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Effectif</th>
              <th class="text-right px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
            <tr v-if="filteredClasses.length === 0">
              <td colspan="5" class="px-6 py-12 text-center">
                <UserGroupIcon class="w-10 h-10 text-gray-300 dark:text-gray-700 mx-auto mb-3" />
                <p class="text-sm text-gray-500 dark:text-gray-400">Aucune classe trouvée</p>
              </td>
            </tr>
            <tr
              v-for="classe in filteredClasses"
              :key="classe.id"
              class="hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors"
            >
              <td class="px-6 py-4 font-semibold text-gray-900 dark:text-white">{{ classe.libelle }}</td>
              <td class="px-6 py-4 text-gray-500 dark:text-gray-400">
                {{ classe.niveau?.libelle }}
                <span class="text-gray-400 dark:text-gray-600"> / {{ classe.niveau?.cycle?.libelle }}</span>
              </td>
              <td class="px-6 py-4 text-gray-500 dark:text-gray-400">
                {{ classe.prof_principal ? `${classe.prof_principal.prenom} ${classe.prof_principal.nom}` : '—' }}
              </td>
              <td class="px-6 py-4">
                <span class="font-medium text-gray-900 dark:text-white">{{ classe.effectif }}</span>
                <span v-if="classe.capacite" class="text-gray-400 text-xs"> / {{ classe.capacite }}</span>
              </td>
              <td class="px-6 py-4 flex items-center justify-end gap-2">
                <button @click="openEdit(classe)" class="p-1.5 rounded-lg text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors">
                  <PencilSquareIcon class="w-4 h-4" />
                </button>
                <button @click="deleteClasse(classe)" class="p-1.5 rounded-lg text-gray-400 hover:bg-red-50 dark:hover:bg-red-900/20 hover:text-red-500 transition-colors">
                  <TrashIcon class="w-4 h-4" />
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <Modal :show="showModal" :title="editing ? 'Modifier la classe' : 'Nouvelle classe'" max-width="xl" @close="closeModal">
      <form @submit.prevent="submit" class="space-y-4">
        <div class="grid grid-cols-2 gap-4">
          <Select v-model="form.annee_scolaire_id" label="Année scolaire" required :error="form.errors.annee_scolaire_id" placeholder="Choisir">
            <option v-for="a in annees" :key="a.id" :value="a.id">{{ a.code }}</option>
          </Select>
          <Select v-model="form.niveau_id" label="Niveau" required :error="form.errors.niveau_id" placeholder="Choisir">
            <option v-for="n in niveaux" :key="n.id" :value="n.id">{{ n.libelle }} ({{ n.cycle?.libelle }})</option>
          </Select>
        </div>
        <div class="grid grid-cols-2 gap-4">
          <Input v-model="form.libelle" label="Libellé" placeholder="ex: 6e A" required :error="form.errors.libelle" />
          <Input v-model="form.capacite" type="number" label="Capacité" placeholder="35" :error="form.errors.capacite" />
        </div>
        <Select v-model="form.prof_principal_user_id" label="Professeur principal" placeholder="Aucun (optionnel)" :error="form.errors.prof_principal_user_id">
          <option v-for="p in professeurs" :key="p.id" :value="p.id">{{ p.prenom }} {{ p.nom }}</option>
        </Select>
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
import Select from '@/Components/UI/Select.vue'
import Modal from '@/Components/UI/Modal.vue'
import { Head, useForm, router } from '@inertiajs/vue3'
import { PlusIcon, PencilSquareIcon, TrashIcon, UserGroupIcon } from '@heroicons/vue/24/outline'

const props = defineProps({
  classes: Array,
  niveaux: Array,
  annees: Array,
  anneeActive: Object,
  professeurs: Array,
})

const showModal = ref(false)
const editing = ref(null)
const search = ref('')

const form = useForm({
  annee_scolaire_id: props.anneeActive?.id || '',
  niveau_id: '',
  libelle: '',
  capacite: '',
  prof_principal_user_id: '',
})

const totalEleves = computed(() => props.classes.reduce((sum, c) => sum + (c.effectif || 0), 0))

const filteredClasses = computed(() => {
  if (!search.value) return props.classes
  const q = search.value.toLowerCase()
  return props.classes.filter(c =>
    c.libelle.toLowerCase().includes(q) ||
    c.niveau?.libelle.toLowerCase().includes(q)
  )
})

const openCreate = () => {
  editing.value = null
  form.reset()
  form.annee_scolaire_id = props.anneeActive?.id || ''
  showModal.value = true
}

const openEdit = (c) => {
  editing.value = c
  form.annee_scolaire_id = c.annee_scolaire_id
  form.niveau_id = c.niveau_id
  form.libelle = c.libelle
  form.capacite = c.capacite || ''
  form.prof_principal_user_id = c.prof_principal_user_id || ''
  showModal.value = true
}

const closeModal = () => { showModal.value = false; editing.value = null; form.reset(); form.clearErrors() }

const submit = () => {
  if (editing.value) {
    form.patch(route('parametrage.classes.update', editing.value.id), { onSuccess: closeModal })
  } else {
    form.post(route('parametrage.classes.store'), { onSuccess: closeModal })
  }
}

const deleteClasse = (c) => {
  if (!confirm(`Supprimer la classe "${c.libelle}" ?`)) return
  router.delete(route('parametrage.classes.destroy', c.id))
}
</script>
