<template>
  <Head title="Enseignants" />
  <AppLayout title="Enseignants">
    <div class="p-6 space-y-6">

      <!-- Header -->
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-xl font-bold text-gray-900 dark:text-white">Enseignants</h1>
          <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
            {{ enseignants.total }} enseignant(s) enregistré(s)
          </p>
        </div>
        <Button @click="openCreate">
          <PlusIcon class="w-4 h-4" />
          Ajouter un enseignant
        </Button>
      </div>

      <!-- Search -->
      <div class="flex items-center gap-3">
        <div class="relative flex-1 max-w-sm">
          <MagnifyingGlassIcon class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" />
          <input
            type="text"
            :value="filters.search"
            @input="applyFilter('search', $event.target.value)"
            placeholder="Rechercher..."
            class="w-full pl-9 pr-4 py-2 text-sm bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500 text-gray-700 dark:text-gray-300"
          />
        </div>
      </div>

      <!-- Table -->
      <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">
        <table class="w-full text-sm">
          <thead>
            <tr class="border-b border-gray-200 dark:border-gray-800">
              <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Enseignant</th>
              <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Matricule</th>
              <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Spécialité</th>
              <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Contrat</th>
              <th class="text-center px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Affectations</th>
              <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Email</th>
              <th class="text-right px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
            <tr v-if="enseignants.data.length === 0">
              <td colspan="7" class="px-6 py-16 text-center">
                <AcademicCapIcon class="w-12 h-12 text-gray-300 dark:text-gray-700 mx-auto mb-3" />
                <p class="text-sm text-gray-500 dark:text-gray-400 mb-3">Aucun enseignant enregistré</p>
                <Button size="sm" @click="openCreate">Ajouter un enseignant</Button>
              </td>
            </tr>
            <tr
              v-for="e in enseignants.data"
              :key="e.id"
              class="hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors"
            >
              <!-- Enseignant -->
              <td class="px-6 py-3">
                <div class="flex items-center gap-3">
                  <div class="w-8 h-8 rounded-full bg-primary-100 dark:bg-primary-900/30 flex items-center justify-center shrink-0">
                    <span class="text-xs font-bold text-primary-700 dark:text-primary-400">
                      {{ initials(e.user?.prenom, e.user?.nom) }}
                    </span>
                  </div>
                  <div>
                    <p class="font-medium text-gray-900 dark:text-white">{{ e.user?.prenom }} {{ e.user?.nom }}</p>
                    <p class="text-xs text-gray-400">{{ e.user?.telephone || '—' }}</p>
                  </div>
                </div>
              </td>
              <!-- Matricule -->
              <td class="px-6 py-3 font-mono text-xs text-gray-500 dark:text-gray-400">
                {{ e.matricule || '—' }}
              </td>
              <!-- Spécialité -->
              <td class="px-6 py-3 text-gray-500 dark:text-gray-400 text-sm">
                {{ e.specialite || '—' }}
              </td>
              <!-- Contrat -->
              <td class="px-6 py-3">
                <Badge v-if="e.type_contrat" :variant="contratVariant(e.type_contrat)">
                  {{ contratLabel(e.type_contrat) }}
                </Badge>
                <span v-else class="text-gray-400 text-xs">—</span>
              </td>
              <!-- Affectations -->
              <td class="px-6 py-3 text-center">
                <span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400 text-xs font-bold">
                  {{ e.affectations_count ?? 0 }}
                </span>
              </td>
              <!-- Email -->
              <td class="px-6 py-3 text-gray-500 dark:text-gray-400 text-xs">{{ e.user?.email }}</td>
              <!-- Actions -->
              <td class="px-6 py-3">
                <div class="flex items-center justify-end gap-1">
                  <button
                    @click="openEdit(e)"
                    class="p-1.5 rounded-lg text-gray-400 hover:bg-blue-50 dark:hover:bg-blue-900/20 hover:text-blue-600 transition-colors"
                    title="Modifier"
                  >
                    <PencilIcon class="w-4 h-4" />
                  </button>
                  <button
                    @click="deleteEnseignant(e)"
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
        <div v-if="enseignants.last_page > 1" class="px-6 py-3 border-t border-gray-200 dark:border-gray-800 flex items-center justify-between">
          <p class="text-sm text-gray-500 dark:text-gray-400">
            {{ enseignants.from }}–{{ enseignants.to }} sur {{ enseignants.total }}
          </p>
          <div class="flex gap-1">
            <Link v-if="enseignants.prev_page_url" :href="enseignants.prev_page_url"
              class="px-3 py-1.5 text-sm rounded-lg border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800">
              ← Précédent
            </Link>
            <Link v-if="enseignants.next_page_url" :href="enseignants.next_page_url"
              class="px-3 py-1.5 text-sm rounded-lg border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800">
              Suivant →
            </Link>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal: Créer enseignant -->
    <Modal :show="showCreate" title="Ajouter un enseignant" max-width="lg" @close="closeCreate">
      <form @submit.prevent="submitCreate" class="space-y-4">
        <p class="text-xs text-amber-600 dark:text-amber-400 bg-amber-50 dark:bg-amber-900/20 px-3 py-2 rounded-lg border border-amber-200 dark:border-amber-800">
          Un compte utilisateur sera créé avec le mot de passe temporaire <strong>Kelasi2025!</strong>
        </p>
        <div class="grid grid-cols-2 gap-4">
          <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Prénom <span class="text-red-500">*</span></label>
            <input v-model="form.prenom" type="text" required placeholder="Prénom"
              class="w-full text-sm bg-white dark:bg-gray-900 border rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary-500"
              :class="form.errors.prenom ? 'border-red-500' : 'border-gray-300 dark:border-gray-600'" />
            <p v-if="form.errors.prenom" class="mt-1 text-xs text-red-500">{{ form.errors.prenom }}</p>
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Nom <span class="text-red-500">*</span></label>
            <input v-model="form.nom" type="text" required placeholder="Nom"
              class="w-full text-sm bg-white dark:bg-gray-900 border rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary-500"
              :class="form.errors.nom ? 'border-red-500' : 'border-gray-300 dark:border-gray-600'" />
            <p v-if="form.errors.nom" class="mt-1 text-xs text-red-500">{{ form.errors.nom }}</p>
          </div>
        </div>
        <div class="grid grid-cols-2 gap-4">
          <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Email <span class="text-red-500">*</span></label>
            <input v-model="form.email" type="email" required placeholder="email@exemple.com"
              class="w-full text-sm bg-white dark:bg-gray-900 border rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary-500"
              :class="form.errors.email ? 'border-red-500' : 'border-gray-300 dark:border-gray-600'" />
            <p v-if="form.errors.email" class="mt-1 text-xs text-red-500">{{ form.errors.email }}</p>
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Téléphone</label>
            <input v-model="form.telephone" type="text" placeholder="+243..."
              class="w-full text-sm bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary-500" />
          </div>
        </div>
        <div class="grid grid-cols-2 gap-4">
          <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Matricule</label>
            <input v-model="form.matricule" type="text" placeholder="ENS-0001"
              class="w-full text-sm bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary-500" />
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Spécialité</label>
            <input v-model="form.specialite" type="text" placeholder="Mathématiques..."
              class="w-full text-sm bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary-500" />
          </div>
        </div>
        <div class="grid grid-cols-2 gap-4">
          <Select v-model="form.type_contrat" label="Type de contrat" placeholder="Choisir">
            <option value="permanent">Permanent</option>
            <option value="vacataire">Vacataire</option>
            <option value="contractuel">Contractuel</option>
          </Select>
          <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Date d'embauche</label>
            <input v-model="form.date_embauche" type="date"
              class="w-full text-sm bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary-500" />
          </div>
        </div>
      </form>
      <template #footer>
        <Button variant="secondary" @click="closeCreate">Annuler</Button>
        <Button @click="submitCreate" :loading="form.processing">Créer</Button>
      </template>
    </Modal>

    <!-- Modal: Modifier enseignant -->
    <Modal :show="showEdit" title="Modifier l'enseignant" max-width="lg" @close="closeEdit">
      <form @submit.prevent="submitEdit" class="space-y-4">
        <div class="grid grid-cols-2 gap-4">
          <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Prénom</label>
            <input v-model="editForm.prenom" type="text"
              class="w-full text-sm bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary-500" />
            <p v-if="editForm.errors.prenom" class="mt-1 text-xs text-red-500">{{ editForm.errors.prenom }}</p>
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Nom</label>
            <input v-model="editForm.nom" type="text"
              class="w-full text-sm bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary-500" />
            <p v-if="editForm.errors.nom" class="mt-1 text-xs text-red-500">{{ editForm.errors.nom }}</p>
          </div>
        </div>
        <div class="grid grid-cols-2 gap-4">
          <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Email</label>
            <input v-model="editForm.email" type="email"
              class="w-full text-sm bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary-500" />
            <p v-if="editForm.errors.email" class="mt-1 text-xs text-red-500">{{ editForm.errors.email }}</p>
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Téléphone</label>
            <input v-model="editForm.telephone" type="text"
              class="w-full text-sm bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary-500" />
          </div>
        </div>
        <div class="grid grid-cols-2 gap-4">
          <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Matricule</label>
            <input v-model="editForm.matricule" type="text"
              class="w-full text-sm bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary-500" />
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Spécialité</label>
            <input v-model="editForm.specialite" type="text"
              class="w-full text-sm bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary-500" />
          </div>
        </div>
        <div class="grid grid-cols-2 gap-4">
          <Select v-model="editForm.type_contrat" label="Type de contrat" placeholder="Choisir">
            <option value="permanent">Permanent</option>
            <option value="vacataire">Vacataire</option>
            <option value="contractuel">Contractuel</option>
          </Select>
          <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Date d'embauche</label>
            <input v-model="editForm.date_embauche" type="date"
              class="w-full text-sm bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary-500" />
          </div>
        </div>
      </form>
      <template #footer>
        <Button variant="secondary" @click="closeEdit">Annuler</Button>
        <Button @click="submitEdit" :loading="editForm.processing">Enregistrer</Button>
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
import { PlusIcon, PencilIcon, TrashIcon, MagnifyingGlassIcon, AcademicCapIcon } from '@heroicons/vue/24/outline'

const props = defineProps({
  enseignants: Object,
  filters:     Object,
})

// ─── Create ──────────────────────────────────────────────────────────────────
const showCreate = ref(false)

const form = useForm({
  prenom:        '',
  nom:           '',
  email:         '',
  telephone:     '',
  matricule:     '',
  specialite:    '',
  type_contrat:  '',
  date_embauche: '',
})

const openCreate  = () => { form.reset(); showCreate.value = true }
const closeCreate = () => { showCreate.value = false; form.clearErrors() }

const submitCreate = () => {
  form.post(route('enseignants.store'), { onSuccess: closeCreate })
}

// ─── Edit ────────────────────────────────────────────────────────────────────
const showEdit    = ref(false)
const editTarget  = ref(null)

const editForm = useForm({
  prenom: '', nom: '', email: '', telephone: '',
  matricule: '', specialite: '', type_contrat: '', date_embauche: '',
})

const openEdit = (e) => {
  editTarget.value = e
  editForm.prenom        = e.user?.prenom || ''
  editForm.nom           = e.user?.nom || ''
  editForm.email         = e.user?.email || ''
  editForm.telephone     = e.user?.telephone || ''
  editForm.matricule     = e.matricule || ''
  editForm.specialite    = e.specialite || ''
  editForm.type_contrat  = e.type_contrat || ''
  editForm.date_embauche = e.date_embauche ? e.date_embauche.substring(0, 10) : ''
  showEdit.value = true
}
const closeEdit = () => { showEdit.value = false; editForm.clearErrors() }

const submitEdit = () => {
  editForm.patch(route('enseignants.update', editTarget.value.id), {
    onSuccess: closeEdit,
  })
}

// ─── Delete ──────────────────────────────────────────────────────────────────
const deleteEnseignant = (e) => {
  if (!confirm(`Supprimer l'enseignant ${e.user?.prenom} ${e.user?.nom} ? Cette action supprimera également son compte.`)) return
  router.delete(route('enseignants.destroy', e.id))
}

// ─── Filters ─────────────────────────────────────────────────────────────────
const applyFilter = (key, val) => {
  router.get(route('enseignants.index'), { ...props.filters, [key]: val, page: 1 }, { preserveState: true })
}

// ─── Helpers ─────────────────────────────────────────────────────────────────
const initials = (prenom, nom) => {
  return ((prenom?.[0] || '') + (nom?.[0] || '')).toUpperCase()
}

const contratLabel   = (t) => ({ permanent: 'Permanent', vacataire: 'Vacataire', contractuel: 'Contractuel' }[t] || t)
const contratVariant = (t) => ({ permanent: 'success', vacataire: 'warning', contractuel: 'default' }[t] || 'default')
</script>
