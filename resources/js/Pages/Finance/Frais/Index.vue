<template>
  <Head title="Frais scolaires" />
  <AppLayout title="Frais scolaires">
    <div class="p-6 space-y-6">
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-xl font-bold text-gray-900 dark:text-white">Frais scolaires</h1>
          <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Catalogue des frais facturables</p>
        </div>
        <Button @click="openCreate">
          <PlusIcon class="w-4 h-4" />
          Nouveau frais
        </Button>
      </div>

      <!-- Stats -->
      <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-4 text-center">
          <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ frais.length }}</p>
          <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Types de frais</p>
        </div>
        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-4 text-center">
          <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ frais.filter(f => f.obligatoire).length }}</p>
          <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Obligatoires</p>
        </div>
      </div>

      <!-- Table -->
      <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">
        <table class="w-full text-sm">
          <thead>
            <tr class="border-b border-gray-200 dark:border-gray-800">
              <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Code</th>
              <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Libellé</th>
              <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Périodicité</th>
              <th class="text-right px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Montant défaut</th>
              <th class="text-center px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Obligatoire</th>
              <th class="text-right px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
            <tr v-if="frais.length === 0">
              <td colspan="6" class="px-6 py-12 text-center">
                <BanknotesIcon class="w-10 h-10 text-gray-300 dark:text-gray-700 mx-auto mb-3" />
                <p class="text-sm text-gray-500 dark:text-gray-400">Aucun frais configuré</p>
              </td>
            </tr>
            <tr
              v-for="f in frais"
              :key="f.id"
              class="hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors"
            >
              <td class="px-6 py-4">
                <span class="font-mono text-xs bg-gray-100 dark:bg-gray-800 px-2 py-0.5 rounded">{{ f.code }}</span>
              </td>
              <td class="px-6 py-4">
                <p class="font-medium text-gray-900 dark:text-white">{{ f.libelle }}</p>
                <p v-if="f.compte_comptable" class="text-xs text-gray-400">{{ f.compte_comptable }}</p>
              </td>
              <td class="px-6 py-4">
                <Badge :variant="periodiciteVariant(f.periodicite)">{{ periodiciteLabel(f.periodicite) }}</Badge>
              </td>
              <td class="px-6 py-4 text-right font-medium text-gray-900 dark:text-white">
                {{ f.montant_defaut ? formatMontant(f.montant_defaut) : '—' }}
              </td>
              <td class="px-6 py-4 text-center">
                <CheckCircleIcon v-if="f.obligatoire" class="w-5 h-5 text-green-500 mx-auto" />
                <span v-else class="text-gray-300 dark:text-gray-600">—</span>
              </td>
              <td class="px-6 py-4 flex items-center justify-end gap-2">
                <Link
                  :href="route('parametrage.tarifications.index', { frais_id: f.id })"
                  class="p-1.5 rounded-lg text-gray-400 hover:bg-indigo-50 dark:hover:bg-indigo-900/20 hover:text-indigo-600 transition-colors"
                  title="Tarifications"
                >
                  <AdjustmentsHorizontalIcon class="w-4 h-4" />
                </Link>
                <button @click="openEdit(f)" class="p-1.5 rounded-lg text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors">
                  <PencilSquareIcon class="w-4 h-4" />
                </button>
                <button @click="deleteFrais(f)" class="p-1.5 rounded-lg text-gray-400 hover:bg-red-50 dark:hover:bg-red-900/20 hover:text-red-500 transition-colors">
                  <TrashIcon class="w-4 h-4" />
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <Modal :show="showModal" :title="editing ? 'Modifier le frais' : 'Nouveau frais'" max-width="xl" @close="closeModal">
      <form @submit.prevent="submit" class="space-y-4">
        <div class="grid grid-cols-2 gap-4">
          <Input v-model="form.code" label="Code" placeholder="ex: SCO-2025" required :error="form.errors.code" />
          <Select v-model="form.periodicite" label="Périodicité" required :error="form.errors.periodicite" placeholder="Choisir">
            <option value="mensuel">Mensuel</option>
            <option value="trimestriel">Trimestriel</option>
            <option value="semestriel">Semestriel</option>
            <option value="annuel">Annuel</option>
            <option value="unique">Paiement unique</option>
          </Select>
        </div>
        <Input v-model="form.libelle" label="Libellé" placeholder="ex: Frais de scolarité 2025" required :error="form.errors.libelle" />
        <div class="grid grid-cols-2 gap-4">
          <Input v-model="form.montant_defaut" type="number" label="Montant par défaut (XAF)" placeholder="50000" :error="form.errors.montant_defaut" />
          <Input v-model="form.compte_comptable" label="Compte comptable" placeholder="ex: 7011" :error="form.errors.compte_comptable" />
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
import Badge from '@/Components/UI/Badge.vue'
import Input from '@/Components/UI/Input.vue'
import Select from '@/Components/UI/Select.vue'
import Modal from '@/Components/UI/Modal.vue'
import { Head, useForm, router, Link } from '@inertiajs/vue3'
import {
  PlusIcon, PencilSquareIcon, TrashIcon, BanknotesIcon, CheckCircleIcon,
  AdjustmentsHorizontalIcon,
} from '@heroicons/vue/24/outline'

const props = defineProps({ frais: Array })

const showModal = ref(false)
const editing = ref(null)

const form = useForm({
  code:             '',
  libelle:          '',
  periodicite:      'annuel',
  montant_defaut:   '',
  obligatoire:      true,
  compte_comptable: '',
})

const periodiciteLabel = (p) => ({
  mensuel: 'Mensuel', trimestriel: 'Trimestriel', semestriel: 'Semestriel',
  annuel: 'Annuel', unique: 'Unique',
}[p] || p)

const periodiciteVariant = (p) => ({
  mensuel: 'info', trimestriel: 'primary', semestriel: 'warning', annuel: 'success', unique: 'default',
}[p] || 'default')

const formatMontant = (v) => new Intl.NumberFormat('fr-CM', { style: 'currency', currency: 'XAF', maximumFractionDigits: 0 }).format(v)

const openCreate = () => {
  editing.value = null
  form.reset()
  form.obligatoire = true
  form.periodicite = 'annuel'
  showModal.value = true
}
const openEdit = (f) => {
  editing.value = f
  form.code = f.code
  form.libelle = f.libelle
  form.periodicite = f.periodicite
  form.montant_defaut = f.montant_defaut || ''
  form.obligatoire = f.obligatoire
  form.compte_comptable = f.compte_comptable || ''
  showModal.value = true
}
const closeModal = () => { showModal.value = false; editing.value = null; form.reset(); form.clearErrors() }

const submit = () => {
  if (editing.value) {
    form.patch(route('parametrage.frais.update', editing.value.id), { onSuccess: closeModal })
  } else {
    form.post(route('parametrage.frais.store'), { onSuccess: closeModal })
  }
}

const deleteFrais = (f) => {
  if (!confirm(`Supprimer le frais "${f.libelle}" ?`)) return
  router.delete(route('parametrage.frais.destroy', f.id))
}
</script>
