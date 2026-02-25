<template>
  <Head title="Tarifications" />
  <AppLayout title="Tarifications des frais">
    <div class="p-6 space-y-6">

      <!-- Header -->
      <div class="flex items-center justify-between">
        <div>
          <div class="flex items-center gap-2 text-sm text-gray-500 dark:text-gray-400 mb-1">
            <Link :href="route('parametrage.frais.index')" class="hover:text-primary-600 dark:hover:text-primary-400">
              Frais scolaires
            </Link>
            <span>›</span>
            <span class="text-gray-900 dark:text-white font-medium">Tarifications</span>
          </div>
          <h1 class="text-xl font-bold text-gray-900 dark:text-white">Tarifications</h1>
          <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
            Montants par frais, année scolaire et niveau/classe
          </p>
        </div>
        <Button @click="openCreate">
          <PlusIcon class="w-4 h-4" />
          Nouvelle tarification
        </Button>
      </div>

      <!-- Filters -->
      <div class="flex items-center gap-3 flex-wrap">
        <select
          :value="filters.frais_id"
          @change="applyFilter('frais_id', $event.target.value)"
          class="text-sm bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary-500 text-gray-700 dark:text-gray-300"
        >
          <option value="">Tous les frais</option>
          <option v-for="f in fraisList" :key="f.id" :value="f.id">{{ f.libelle }}</option>
        </select>
        <select
          :value="filters.annee_id"
          @change="applyFilter('annee_id', $event.target.value)"
          class="text-sm bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary-500 text-gray-700 dark:text-gray-300"
        >
          <option value="">Toutes les années</option>
          <option v-for="a in annees" :key="a.id" :value="a.id">{{ a.code }}</option>
        </select>
      </div>

      <!-- Table -->
      <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">
        <table class="w-full text-sm">
          <thead>
            <tr class="border-b border-gray-200 dark:border-gray-800">
              <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Frais</th>
              <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Année</th>
              <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Portée</th>
              <th class="text-right px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Montant</th>
              <th class="text-center px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Obligatoire</th>
              <th class="text-right px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
            <tr v-if="tarifications.length === 0">
              <td colspan="6" class="px-6 py-12 text-center">
                <AdjustmentsHorizontalIcon class="w-10 h-10 text-gray-300 dark:text-gray-700 mx-auto mb-3" />
                <p class="text-sm text-gray-500 dark:text-gray-400 mb-3">Aucune tarification</p>
                <Button size="sm" @click="openCreate">Ajouter</Button>
              </td>
            </tr>
            <tr
              v-for="t in tarifications"
              :key="t.id"
              class="hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors"
            >
              <!-- Frais -->
              <td class="px-6 py-3">
                <p class="font-medium text-gray-900 dark:text-white">{{ t.frais?.libelle }}</p>
              </td>
              <!-- Année -->
              <td class="px-6 py-3">
                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium"
                  :class="t.annee_scolaire?.statut === 'active'
                    ? 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400'
                    : 'bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-400'">
                  {{ t.annee_scolaire?.code }}
                </span>
              </td>
              <!-- Portée -->
              <td class="px-6 py-3 text-gray-600 dark:text-gray-400 text-xs">
                <span v-if="t.classe">
                  <span class="font-medium text-gray-800 dark:text-gray-200">Classe :</span> {{ t.classe.libelle }}
                </span>
                <span v-else-if="t.niveau">
                  <span class="font-medium text-gray-800 dark:text-gray-200">Niveau :</span> {{ t.niveau.libelle }}
                </span>
                <span v-else class="text-gray-400 italic">Tous niveaux</span>
              </td>
              <!-- Montant -->
              <td class="px-6 py-3 text-right font-semibold text-gray-900 dark:text-white">
                {{ formatMoney(t.montant) }}
              </td>
              <!-- Obligatoire -->
              <td class="px-6 py-3 text-center">
                <CheckCircleIcon v-if="t.obligatoire" class="w-5 h-5 text-green-500 mx-auto" />
                <span v-else class="text-gray-300 dark:text-gray-600">—</span>
              </td>
              <!-- Actions -->
              <td class="px-6 py-3">
                <div class="flex items-center justify-end gap-1">
                  <button @click="openEdit(t)"
                    class="p-1.5 rounded-lg text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors">
                    <PencilSquareIcon class="w-4 h-4" />
                  </button>
                  <button @click="deleteTarification(t)"
                    class="p-1.5 rounded-lg text-gray-400 hover:bg-red-50 dark:hover:bg-red-900/20 hover:text-red-500 transition-colors">
                    <TrashIcon class="w-4 h-4" />
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Modal: Créer / Modifier -->
    <Modal :show="showModal" :title="editing ? 'Modifier la tarification' : 'Nouvelle tarification'" max-width="md" @close="closeModal">
      <form @submit.prevent="submit" class="space-y-4">
        <Select v-model="form.frais_id" label="Frais" required :error="form.errors.frais_id" placeholder="Choisir un frais">
          <option v-for="f in fraisList" :key="f.id" :value="f.id">{{ f.libelle }}</option>
        </Select>

        <Select v-model="form.annee_scolaire_id" label="Année scolaire" required :error="form.errors.annee_scolaire_id" placeholder="Choisir une année">
          <option v-for="a in annees" :key="a.id" :value="a.id">
            {{ a.code }}{{ a.statut === 'active' ? ' (active)' : '' }}
          </option>
        </Select>

        <div class="grid grid-cols-2 gap-4">
          <Select v-model="form.niveau_id" label="Niveau (optionnel)" :error="form.errors.niveau_id" placeholder="Tous les niveaux">
            <option value="">Tous les niveaux</option>
            <option v-for="n in niveaux" :key="n.id" :value="n.id">{{ n.libelle }}</option>
          </Select>
          <Select v-model="form.classe_id" label="Classe (optionnel)" :error="form.errors.classe_id" placeholder="Tous les classes">
            <option value="">Toutes les classes</option>
            <option v-for="c in classes" :key="c.id" :value="c.id">{{ c.libelle }}</option>
          </Select>
        </div>
        <p class="text-xs text-gray-400 -mt-2">La classe est plus prioritaire que le niveau.</p>

        <div>
          <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Montant (XAF) <span class="text-red-500">*</span></label>
          <input v-model="form.montant" type="number" min="0" step="0.01" required placeholder="0"
            class="w-full text-sm bg-white dark:bg-gray-900 border rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary-500"
            :class="form.errors.montant ? 'border-red-500' : 'border-gray-300 dark:border-gray-600'" />
          <p v-if="form.errors.montant" class="mt-1 text-xs text-red-500">{{ form.errors.montant }}</p>
        </div>

        <label class="flex items-center gap-2 cursor-pointer">
          <input v-model="form.obligatoire" type="checkbox" class="rounded border-gray-300 text-primary-600 focus:ring-primary-500" />
          <span class="text-sm text-gray-700 dark:text-gray-300">Frais obligatoire</span>
        </label>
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
import Select from '@/Components/UI/Select.vue'
import Modal from '@/Components/UI/Modal.vue'
import { Head, useForm, router, Link } from '@inertiajs/vue3'
import {
  PlusIcon, PencilSquareIcon, TrashIcon, CheckCircleIcon,
  AdjustmentsHorizontalIcon,
} from '@heroicons/vue/24/outline'

const props = defineProps({
  fraisList:     Array,
  annees:        Array,
  niveaux:       Array,
  classes:       Array,
  tarifications: Array,
  filters:       Object,
})

const showModal = ref(false)
const editing   = ref(null)

const form = useForm({
  frais_id:          props.filters?.frais_id || '',
  annee_scolaire_id: '',
  niveau_id:         '',
  classe_id:         '',
  montant:           '',
  obligatoire:       true,
})

const openCreate = () => {
  editing.value = null
  form.reset()
  form.frais_id    = props.filters?.frais_id || ''
  form.obligatoire = true
  // Pre-select active year
  const active = props.annees.find(a => a.statut === 'active')
  if (active) form.annee_scolaire_id = active.id
  showModal.value = true
}

const openEdit = (t) => {
  editing.value         = t
  form.frais_id         = t.frais_id
  form.annee_scolaire_id = t.annee_scolaire_id
  form.niveau_id        = t.niveau_id ?? ''
  form.classe_id        = t.classe_id ?? ''
  form.montant          = t.montant
  form.obligatoire      = t.obligatoire
  showModal.value = true
}

const closeModal = () => { showModal.value = false; editing.value = null; form.clearErrors() }

const submit = () => {
  if (editing.value) {
    form.patch(route('parametrage.tarifications.update', editing.value.id), { onSuccess: closeModal })
  } else {
    form.post(route('parametrage.tarifications.store'), { onSuccess: closeModal })
  }
}

const deleteTarification = (t) => {
  if (!confirm('Supprimer cette tarification ?')) return
  router.delete(route('parametrage.tarifications.destroy', t.id))
}

const applyFilter = (key, val) => {
  router.get(route('parametrage.tarifications.index'), { ...props.filters, [key]: val }, { preserveState: true })
}

const formatMoney = (v) => {
  if (v === null || v === undefined) return '—'
  return new Intl.NumberFormat('fr-CM', { style: 'currency', currency: 'XAF', maximumFractionDigits: 0 }).format(v)
}
</script>
