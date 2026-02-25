<template>
  <Head title="Parents & Tuteurs" />
  <AppLayout title="Parents & Tuteurs">
    <div class="p-6 space-y-6">
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-xl font-bold text-gray-900 dark:text-white">Parents & Tuteurs</h1>
          <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">{{ parents.total }} contact(s) enregistré(s)</p>
        </div>
        <Button @click="openCreate">
          <PlusIcon class="w-4 h-4" />
          Nouveau parent
        </Button>
      </div>

      <!-- Search -->
      <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800">
        <div class="px-4 py-3 flex items-center gap-3 border-b border-gray-200 dark:border-gray-800">
          <MagnifyingGlassIcon class="w-4 h-4 text-gray-400 shrink-0" />
          <input
            :value="filters.search"
            @input="debouncedSearch"
            type="text"
            placeholder="Rechercher par nom, prénom ou téléphone..."
            class="flex-1 text-sm bg-transparent focus:outline-none text-gray-900 dark:text-white placeholder-gray-400"
          />
        </div>

        <table class="w-full text-sm">
          <thead>
            <tr class="border-b border-gray-200 dark:border-gray-800">
              <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Parent / Tuteur</th>
              <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Contact</th>
              <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Profession</th>
              <th class="text-center px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Enfants</th>
              <th class="text-center px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Compte</th>
              <th class="text-right px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
            <tr v-if="parents.data.length === 0">
              <td colspan="6" class="px-6 py-16 text-center">
                <UsersIcon class="w-12 h-12 text-gray-300 dark:text-gray-700 mx-auto mb-3" />
                <p class="text-sm text-gray-500 dark:text-gray-400 mb-3">Aucun parent trouvé</p>
                <Button size="sm" @click="openCreate">Ajouter un parent</Button>
              </td>
            </tr>
            <tr
              v-for="p in parents.data"
              :key="p.id"
              class="hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors"
            >
              <td class="px-6 py-4">
                <div class="flex items-center gap-3">
                  <div class="w-9 h-9 rounded-full bg-purple-100 dark:bg-purple-900/30 flex items-center justify-center shrink-0">
                    <span class="text-xs font-bold text-purple-700 dark:text-purple-300">
                      {{ p.prenom[0] }}{{ p.nom[0] }}
                    </span>
                  </div>
                  <div>
                    <p class="font-semibold text-gray-900 dark:text-white">{{ p.prenom }} {{ p.nom }}</p>
                    <p v-if="p.adresse" class="text-xs text-gray-400 truncate max-w-xs">{{ p.adresse }}</p>
                  </div>
                </div>
              </td>
              <td class="px-6 py-4">
                <p class="text-gray-700 dark:text-gray-300">{{ p.telephone || '—' }}</p>
                <p v-if="p.telephone2" class="text-xs text-gray-400">{{ p.telephone2 }}</p>
                <p v-if="p.email" class="text-xs text-gray-400">{{ p.email }}</p>
              </td>
              <td class="px-6 py-4 text-gray-500 dark:text-gray-400">{{ p.profession || '—' }}</td>
              <td class="px-6 py-4 text-center">
                <span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-primary-100 dark:bg-primary-900/30 text-primary-700 dark:text-primary-300 text-xs font-bold">
                  {{ p.eleves_count }}
                </span>
              </td>
              <td class="px-6 py-4 text-center">
                <span v-if="p.user_id" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400">
                  <CheckCircleIcon class="w-3.5 h-3.5" /> Compte
                </span>
                <button
                  v-else-if="p.email"
                  @click="createAccount(p)"
                  class="p-1.5 rounded-lg text-gray-400 hover:bg-primary-50 dark:hover:bg-primary-900/20 hover:text-primary-600 dark:hover:text-primary-400 transition-colors"
                  title="Créer un compte utilisateur"
                >
                  <UserPlusIcon class="w-4 h-4" />
                </button>
                <span v-else class="text-gray-300 dark:text-gray-600 text-xs" title="Aucun email">—</span>
              </td>
              <td class="px-6 py-4">
                <div class="flex items-center justify-end gap-1">
                  <button @click="openEdit(p)" class="p-1.5 rounded-lg text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors">
                    <PencilSquareIcon class="w-4 h-4" />
                  </button>
                  <button @click="deleteParent(p)" class="p-1.5 rounded-lg text-gray-400 hover:bg-red-50 dark:hover:bg-red-900/20 hover:text-red-500 transition-colors">
                    <TrashIcon class="w-4 h-4" />
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>

        <!-- Pagination -->
        <div v-if="parents.last_page > 1" class="px-6 py-3 border-t border-gray-200 dark:border-gray-800 flex items-center justify-between">
          <p class="text-sm text-gray-500 dark:text-gray-400">
            {{ parents.from }}–{{ parents.to }} sur {{ parents.total }}
          </p>
          <div class="flex gap-1">
            <Link v-if="parents.prev_page_url" :href="parents.prev_page_url"
              class="px-3 py-1.5 text-sm rounded-lg border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800">
              ← Précédent
            </Link>
            <Link v-if="parents.next_page_url" :href="parents.next_page_url"
              class="px-3 py-1.5 text-sm rounded-lg border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800">
              Suivant →
            </Link>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal create/edit -->
    <Modal :show="showModal" :title="editing ? 'Modifier le parent' : 'Nouveau parent / tuteur'" max-width="xl" @close="closeModal">
      <form @submit.prevent="submit" class="space-y-4">
        <div class="grid grid-cols-2 gap-4">
          <Input v-model="form.prenom" label="Prénom" required :error="form.errors.prenom" />
          <Input v-model="form.nom" label="Nom" required :error="form.errors.nom" />
        </div>
        <div class="grid grid-cols-2 gap-4">
          <Input v-model="form.telephone" label="Téléphone principal" placeholder="+243 81 000 0000" :error="form.errors.telephone" />
          <Input v-model="form.telephone2" label="Téléphone secondaire" :error="form.errors.telephone2" />
        </div>
        <div class="grid grid-cols-2 gap-4">
          <Input v-model="form.email" type="email" label="Email" :error="form.errors.email" />
          <Input v-model="form.profession" label="Profession" :error="form.errors.profession" />
        </div>
        <div>
          <label class="text-sm font-medium text-gray-700 dark:text-gray-300 block mb-1.5">Adresse</label>
          <textarea v-model="form.adresse" rows="2"
            class="w-full px-3 py-2 text-sm rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-primary-500 resize-none"
          />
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
import { useDebounceFn } from '@vueuse/core'
import AppLayout from '@/Layouts/AppLayout.vue'
import Button from '@/Components/UI/Button.vue'
import Input from '@/Components/UI/Input.vue'
import Modal from '@/Components/UI/Modal.vue'
import { Head, useForm, router, Link } from '@inertiajs/vue3'
import {
  PlusIcon, PencilSquareIcon, TrashIcon, UsersIcon, MagnifyingGlassIcon,
  UserPlusIcon, CheckCircleIcon,
} from '@heroicons/vue/24/outline'

const props = defineProps({
  parents: Object,
  filters: Object,
})

const showModal = ref(false)
const editing = ref(null)

const form = useForm({
  prenom:     '',
  nom:        '',
  telephone:  '',
  telephone2: '',
  email:      '',
  adresse:    '',
  profession: '',
})

const openCreate = () => { editing.value = null; form.reset(); showModal.value = true }
const openEdit = (p) => {
  editing.value = p
  form.prenom = p.prenom
  form.nom = p.nom
  form.telephone = p.telephone || ''
  form.telephone2 = p.telephone2 || ''
  form.email = p.email || ''
  form.adresse = p.adresse || ''
  form.profession = p.profession || ''
  showModal.value = true
}
const closeModal = () => { showModal.value = false; editing.value = null; form.reset(); form.clearErrors() }

const submit = () => {
  if (editing.value) {
    form.patch(route('parents.update', editing.value.id), { onSuccess: closeModal })
  } else {
    form.post(route('parents.store'), { onSuccess: closeModal })
  }
}

const deleteParent = (p) => {
  if (!confirm(`Supprimer ${p.prenom} ${p.nom} ?`)) return
  router.delete(route('parents.destroy', p.id))
}

const debouncedSearch = useDebounceFn((e) => {
  router.get(route('parents.index'), { ...props.filters, search: e.target.value, page: 1 }, { preserveState: true })
}, 350)

const createAccount = (p) => {
  if (!confirm(`Créer un compte utilisateur pour ${p.prenom} ${p.nom} ?\nEmail : ${p.email}\nMot de passe provisoire : Kelasi2025!`)) return
  router.post(route('parents.creer-compte', p.id))
}
</script>
