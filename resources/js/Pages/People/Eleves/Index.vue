<template>
  <Head title="Élèves" />
  <AppLayout title="Élèves">
    <div class="p-6 space-y-6">
      <!-- Header -->
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-xl font-bold text-gray-900 dark:text-white">Élèves</h1>
          <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
            {{ anneeActive ? `Année ${anneeActive.code}` : 'Toutes les années' }}
            · {{ eleves.total }} élève(s)
          </p>
        </div>
        <Button @click="openCreate">
          <PlusIcon class="w-4 h-4" />
          Nouvel élève
        </Button>
      </div>

      <!-- Stats badges -->
      <div class="flex items-center gap-2 flex-wrap">
        <button
          v-for="s in statutOptions"
          :key="s.value"
          @click="filterStatut(s.value)"
          class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-sm font-medium transition-colors"
          :class="filters.statut === s.value
            ? 'bg-primary-600 text-white'
            : 'bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 hover:bg-gray-50'"
        >
          {{ s.label }}
        </button>
      </div>

      <!-- Filters bar -->
      <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800">
        <div class="px-4 py-3 flex items-center gap-3 border-b border-gray-200 dark:border-gray-800">
          <MagnifyingGlassIcon class="w-4 h-4 text-gray-400 shrink-0" />
          <input
            :value="filters.search"
            @input="debouncedSearch"
            type="text"
            placeholder="Rechercher par nom, prénom ou matricule..."
            class="flex-1 text-sm bg-transparent focus:outline-none text-gray-900 dark:text-white placeholder-gray-400"
          />
          <select
            v-if="classes.length"
            :value="filters.classe_id"
            @change="filterClasse"
            class="text-sm bg-transparent border border-gray-300 dark:border-gray-600 rounded-lg px-2 py-1 focus:outline-none focus:ring-2 focus:ring-primary-500 text-gray-700 dark:text-gray-300"
          >
            <option value="">Toutes les classes</option>
            <option v-for="c in classes" :key="c.id" :value="c.id">{{ c.libelle }}</option>
          </select>
        </div>

        <!-- Table -->
        <table class="w-full text-sm">
          <thead>
            <tr class="border-b border-gray-200 dark:border-gray-800">
              <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider w-12"></th>
              <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Élève</th>
              <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Matricule</th>
              <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Classe</th>
              <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Statut</th>
              <th class="text-right px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
            <tr v-if="eleves.data.length === 0">
              <td colspan="6" class="px-6 py-16 text-center">
                <UserGroupIcon class="w-12 h-12 text-gray-300 dark:text-gray-700 mx-auto mb-3" />
                <p class="text-sm text-gray-500 dark:text-gray-400 mb-3">Aucun élève trouvé</p>
                <Button size="sm" @click="openCreate">Inscrire un élève</Button>
              </td>
            </tr>
            <tr
              v-for="eleve in eleves.data"
              :key="eleve.id"
              class="hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors"
            >
              <!-- Photo -->
              <td class="px-4 py-3">
                <div class="w-9 h-9 rounded-full overflow-hidden bg-primary-100 dark:bg-primary-900 flex items-center justify-center shrink-0">
                  <img v-if="eleve.photo_path" :src="`/storage/${eleve.photo_path}`" :alt="eleve.nom" class="w-full h-full object-cover" />
                  <span v-else class="text-xs font-bold text-primary-700 dark:text-primary-300">
                    {{ eleve.prenom[0] }}{{ eleve.nom[0] }}
                  </span>
                </div>
              </td>
              <!-- Nom -->
              <td class="px-6 py-3">
                <p class="font-semibold text-gray-900 dark:text-white">{{ eleve.prenom }} {{ eleve.nom }}</p>
                <p class="text-xs text-gray-400">{{ eleve.sexe === 'M' ? 'Garçon' : 'Fille' }}</p>
              </td>
              <!-- Matricule -->
              <td class="px-6 py-3">
                <span class="font-mono text-xs bg-gray-100 dark:bg-gray-800 px-2 py-0.5 rounded">
                  {{ eleve.matricule || '—' }}
                </span>
              </td>
              <!-- Classe -->
              <td class="px-6 py-3 text-gray-500 dark:text-gray-400">
                {{ eleve.inscription_active?.classe?.libelle || '—' }}
              </td>
              <!-- Statut -->
              <td class="px-6 py-3">
                <Badge :variant="statutVariant(eleve.statut)">{{ statutLabel(eleve.statut) }}</Badge>
              </td>
              <!-- Actions -->
              <td class="px-6 py-3">
                <div class="flex items-center justify-end gap-1">
                  <Link
                    :href="route('eleves.show', eleve.id)"
                    class="p-1.5 rounded-lg text-gray-400 hover:bg-blue-50 dark:hover:bg-blue-900/20 hover:text-blue-600 transition-colors"
                    title="Voir le dossier"
                  >
                    <FolderOpenIcon class="w-4 h-4" />
                  </Link>
                  <button
                    @click="deleteEleve(eleve)"
                    class="p-1.5 rounded-lg text-gray-400 hover:bg-red-50 dark:hover:bg-red-900/20 hover:text-red-500 transition-colors"
                    title="Archiver"
                  >
                    <TrashIcon class="w-4 h-4" />
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>

        <!-- Pagination -->
        <div v-if="eleves.last_page > 1" class="px-6 py-3 border-t border-gray-200 dark:border-gray-800 flex items-center justify-between">
          <p class="text-sm text-gray-500 dark:text-gray-400">
            {{ eleves.from }}–{{ eleves.to }} sur {{ eleves.total }}
          </p>
          <div class="flex gap-1">
            <Link
              v-if="eleves.prev_page_url"
              :href="eleves.prev_page_url"
              class="px-3 py-1.5 text-sm rounded-lg border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800"
            >← Précédent</Link>
            <Link
              v-if="eleves.next_page_url"
              :href="eleves.next_page_url"
              class="px-3 py-1.5 text-sm rounded-lg border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800"
            >Suivant →</Link>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal: Nouvel élève -->
    <Modal :show="showModal" title="Nouvel élève" max-width="xl" @close="closeModal">
      <form @submit.prevent="submit" class="space-y-4">

        <!-- Photo -->
        <div class="flex items-center gap-5">
          <div class="w-20 h-20 rounded-xl border-2 border-dashed border-gray-300 dark:border-gray-600 flex items-center justify-center overflow-hidden bg-gray-50 dark:bg-gray-800 shrink-0">
            <img v-if="photoPreview" :src="photoPreview" alt="Photo" class="w-full h-full object-cover" />
            <UserCircleIcon v-else class="w-10 h-10 text-gray-300 dark:text-gray-600" />
          </div>
          <div>
            <label class="cursor-pointer">
              <span class="inline-flex items-center gap-2 px-3 py-1.5 text-sm font-medium rounded-lg border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors">
                <ArrowUpTrayIcon class="w-4 h-4" />
                Choisir une photo
              </span>
              <input type="file" accept="image/*" class="hidden" @change="handlePhoto" />
            </label>
            <p class="text-xs text-gray-400 mt-1.5">PNG, JPG jusqu'à 2 Mo (optionnel)</p>
          </div>
        </div>

        <!-- Identité -->
        <div class="grid grid-cols-2 gap-4">
          <Input v-model="form.prenom" label="Prénom" required :error="form.errors.prenom" />
          <Input v-model="form.nom" label="Nom" required :error="form.errors.nom" />
        </div>
        <div class="grid grid-cols-3 gap-4">
          <Select v-model="form.sexe" label="Sexe" required :error="form.errors.sexe" placeholder="Choisir">
            <option value="M">Masculin</option>
            <option value="F">Féminin</option>
          </Select>
          <Input v-model="form.date_naissance" type="date" label="Date de naissance" :error="form.errors.date_naissance" />
          <Select v-model="form.statut" label="Statut" :error="form.errors.statut">
            <option value="inscrit">Inscrit</option>
            <option value="transfere">Transféré</option>
            <option value="sorti">Sorti</option>
          </Select>
        </div>
        <div class="grid grid-cols-2 gap-4">
          <Input v-model="form.lieu_naissance" label="Lieu de naissance" :error="form.errors.lieu_naissance" />
          <Input v-model="form.nationalite" label="Nationalité" :error="form.errors.nationalite" />
        </div>
        <div>
          <label class="text-sm font-medium text-gray-700 dark:text-gray-300 block mb-1.5">Adresse</label>
          <textarea
            v-model="form.adresse"
            rows="2"
            class="w-full px-3 py-2 text-sm rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-primary-500 resize-none"
          />
        </div>
      </form>
      <template #footer>
        <Button variant="secondary" @click="closeModal">Annuler</Button>
        <Button @click="submit" :loading="form.processing">Créer et ouvrir le dossier</Button>
      </template>
    </Modal>
  </AppLayout>
</template>

<script setup>
import { ref } from 'vue'
import { useDebounceFn } from '@vueuse/core'
import AppLayout from '@/Layouts/AppLayout.vue'
import Button from '@/Components/UI/Button.vue'
import Badge from '@/Components/UI/Badge.vue'
import Input from '@/Components/UI/Input.vue'
import Select from '@/Components/UI/Select.vue'
import Modal from '@/Components/UI/Modal.vue'
import { Head, useForm, router, Link } from '@inertiajs/vue3'
import {
  PlusIcon, TrashIcon, UserGroupIcon,
  MagnifyingGlassIcon, FolderOpenIcon,
  UserCircleIcon, ArrowUpTrayIcon,
} from '@heroicons/vue/24/outline'

const props = defineProps({
  eleves:      Object,
  anneeActive: Object,
  classes:     Array,
  filters:     Object,
})

const showModal   = ref(false)
const photoPreview = ref(null)

const form = useForm({
  prenom:          '',
  nom:             '',
  sexe:            '',
  date_naissance:  '',
  lieu_naissance:  '',
  nationalite:     '',
  adresse:         '',
  statut:          'inscrit',
  photo:           null,
})

const statutOptions = [
  { value: '', label: 'Tous' },
  { value: 'inscrit', label: 'Inscrits' },
  { value: 'transfere', label: 'Transférés' },
  { value: 'sorti', label: 'Sortis' },
]

const statutLabel   = (s) => ({ inscrit: 'Inscrit', transfere: 'Transféré', sorti: 'Sorti' }[s] || s)
const statutVariant = (s) => ({ inscrit: 'success', transfere: 'warning', sorti: 'default' }[s] || 'default')

const handlePhoto = (e) => {
  const file = e.target.files[0]
  if (!file) return
  form.photo = file
  photoPreview.value = URL.createObjectURL(file)
}

const openCreate = () => {
  form.reset()
  form.statut = 'inscrit'
  photoPreview.value = null
  showModal.value = true
}
const closeModal = () => { showModal.value = false; form.clearErrors(); photoPreview.value = null }

const submit = () => {
  form.post(route('eleves.store'), {
    forceFormData: true,
    onSuccess: closeModal,
  })
}

const filterStatut = (val) => {
  router.get(route('eleves.index'), { ...props.filters, statut: val, page: 1 }, { preserveState: true })
}

const filterClasse = (e) => {
  router.get(route('eleves.index'), { ...props.filters, classe_id: e.target.value, page: 1 }, { preserveState: true })
}

const debouncedSearch = useDebounceFn((e) => {
  router.get(route('eleves.index'), { ...props.filters, search: e.target.value, page: 1 }, { preserveState: true })
}, 350)

const deleteEleve = (eleve) => {
  if (!confirm(`Archiver l'élève "${eleve.prenom} ${eleve.nom}" ?`)) return
  router.delete(route('eleves.destroy', eleve.id))
}
</script>
