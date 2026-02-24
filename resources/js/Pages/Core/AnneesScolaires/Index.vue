<template>
  <Head title="Années scolaires" />
  <AppLayout title="Années scolaires">
    <div class="p-6 space-y-6">
      <!-- Header -->
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-xl font-bold text-gray-900 dark:text-white">Années scolaires</h1>
          <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Gérez les années académiques de votre établissement</p>
        </div>
        <Button @click="openCreate">
          <PlusIcon class="w-4 h-4" />
          Nouvelle année
        </Button>
      </div>

      <!-- Table -->
      <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full text-sm">
            <thead>
              <tr class="border-b border-gray-200 dark:border-gray-800">
                <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Code</th>
                <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Période</th>
                <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Classes</th>
                <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Statut</th>
                <th class="text-right px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
              <tr v-if="annees.length === 0">
                <td colspan="5" class="px-6 py-12 text-center">
                  <div class="flex flex-col items-center gap-3">
                    <CalendarDaysIcon class="w-10 h-10 text-gray-300 dark:text-gray-700" />
                    <p class="text-sm text-gray-500 dark:text-gray-400">Aucune année scolaire créée</p>
                    <Button size="sm" @click="openCreate">Créer la première année</Button>
                  </div>
                </td>
              </tr>
              <tr
                v-for="annee in annees"
                :key="annee.id"
                class="hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors"
              >
                <td class="px-6 py-4 font-semibold text-gray-900 dark:text-white">{{ annee.code }}</td>
                <td class="px-6 py-4 text-gray-600 dark:text-gray-400">
                  {{ formatDate(annee.date_debut) }} → {{ formatDate(annee.date_fin) }}
                </td>
                <td class="px-6 py-4 text-gray-600 dark:text-gray-400">{{ annee.classes_count }}</td>
                <td class="px-6 py-4">
                  <Badge :variant="statusVariant(annee.statut)">{{ statusLabel(annee.statut) }}</Badge>
                </td>
                <td class="px-6 py-4">
                  <div class="flex items-center justify-end gap-2">
                    <button
                      v-if="annee.statut !== 'active' && annee.statut !== 'cloturee'"
                      @click="activate(annee)"
                      class="text-xs px-3 py-1.5 rounded-lg bg-green-50 dark:bg-green-900/20 text-green-700 dark:text-green-400 hover:bg-green-100 dark:hover:bg-green-900/40 transition-colors font-medium"
                    >
                      Activer
                    </button>
                    <button
                      v-if="annee.statut === 'active'"
                      @click="cloture(annee)"
                      class="text-xs px-3 py-1.5 rounded-lg bg-orange-50 dark:bg-orange-900/20 text-orange-700 dark:text-orange-400 hover:bg-orange-100 transition-colors font-medium"
                    >
                      Clôturer
                    </button>
                    <button
                      v-if="annee.statut !== 'cloturee'"
                      @click="openEdit(annee)"
                      class="p-1.5 rounded-lg text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors"
                    >
                      <PencilSquareIcon class="w-4 h-4" />
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Create/Edit Modal -->
    <Modal :show="showModal" :title="editing ? 'Modifier l\'année' : 'Nouvelle année scolaire'" @close="closeModal">
      <form @submit.prevent="submit" class="space-y-4">
        <Input
          v-model="form.code"
          label="Code"
          placeholder="ex: 2025-2026"
          required
          :error="form.errors.code"
        />
        <div class="grid grid-cols-2 gap-4">
          <Input
            v-model="form.date_debut"
            type="date"
            label="Date de début"
            required
            :error="form.errors.date_debut"
          />
          <Input
            v-model="form.date_fin"
            type="date"
            label="Date de fin"
            required
            :error="form.errors.date_fin"
          />
        </div>
      </form>
      <template #footer>
        <Button variant="secondary" @click="closeModal">Annuler</Button>
        <Button @click="submit" :loading="form.processing">
          {{ editing ? 'Mettre à jour' : 'Créer' }}
        </Button>
      </template>
    </Modal>

    <!-- Confirm cloture -->
    <Modal :show="showCloture" title="Confirmer la clôture" @close="showCloture = false">
      <p class="text-sm text-gray-600 dark:text-gray-400">
        Êtes-vous sûr de vouloir clôturer l'année <strong>{{ selectedAnnee?.code }}</strong> ?
        Cette action est irréversible.
      </p>
      <template #footer>
        <Button variant="secondary" @click="showCloture = false">Annuler</Button>
        <Button variant="destructive" @click="confirmCloture" :loading="processing">Clôturer</Button>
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
import Modal from '@/Components/UI/Modal.vue'
import { Head, useForm, router } from '@inertiajs/vue3'
import { PlusIcon, PencilSquareIcon, CalendarDaysIcon } from '@heroicons/vue/24/outline'

const props = defineProps({ annees: Array })

const showModal = ref(false)
const showCloture = ref(false)
const editing = ref(null)
const selectedAnnee = ref(null)
const processing = ref(false)

const form = useForm({
  code: '',
  date_debut: '',
  date_fin: '',
})

const statusVariant = (s) => ({ preparee: 'default', active: 'success', cloturee: 'danger' }[s] || 'default')
const statusLabel = (s) => ({ preparee: 'Préparée', active: 'Active', cloturee: 'Clôturée' }[s] || s)
const formatDate = (d) => d ? new Date(d).toLocaleDateString('fr-FR', { day: '2-digit', month: 'short', year: 'numeric' }) : '—'

const openCreate = () => {
  editing.value = null
  form.reset()
  showModal.value = true
}

const openEdit = (annee) => {
  editing.value = annee
  form.code = annee.code
  form.date_debut = annee.date_debut?.split('T')[0] || annee.date_debut
  form.date_fin = annee.date_fin?.split('T')[0] || annee.date_fin
  showModal.value = true
}

const closeModal = () => {
  showModal.value = false
  editing.value = null
  form.reset()
  form.clearErrors()
}

const submit = () => {
  if (editing.value) {
    form.patch(route('parametrage.annees-scolaires.update', editing.value.id), {
      onSuccess: closeModal,
    })
  } else {
    form.post(route('parametrage.annees-scolaires.store'), {
      onSuccess: closeModal,
    })
  }
}

const activate = (annee) => {
  router.post(route('parametrage.annees-scolaires.activate', annee.id))
}

const cloture = (annee) => {
  selectedAnnee.value = annee
  showCloture.value = true
}

const confirmCloture = () => {
  processing.value = true
  router.post(route('parametrage.annees-scolaires.cloture', selectedAnnee.value.id), {}, {
    onFinish: () => {
      processing.value = false
      showCloture.value = false
    }
  })
}
</script>
