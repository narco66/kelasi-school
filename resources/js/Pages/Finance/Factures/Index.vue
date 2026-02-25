<template>
  <Head title="Facturation" />
  <AppLayout title="Facturation">
    <div class="p-6 space-y-6">

      <!-- Header -->
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-xl font-bold text-gray-900 dark:text-white">Facturation</h1>
          <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
            {{ anneeActive ? `Année ${anneeActive.code}` : '—' }}
            · {{ factures.total }} facture(s)
          </p>
        </div>
        <div class="flex items-center gap-2">
          <Button variant="secondary" @click="openBulk" v-if="classes.length">
            <BoltIcon class="w-4 h-4" />
            Générer en lot
          </Button>
          <Button @click="openCreate">
            <PlusIcon class="w-4 h-4" />
            Nouvelle facture
          </Button>
        </div>
      </div>

      <!-- Stats -->
      <div class="grid grid-cols-3 gap-4">
        <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-4">
          <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Total dû</p>
          <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ formatMoney(stats?.total_du) }}</p>
        </div>
        <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-4">
          <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Encaissé</p>
          <p class="text-2xl font-bold text-green-600 dark:text-green-400">{{ formatMoney(stats?.total_paye) }}</p>
        </div>
        <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-4">
          <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Reste à encaisser</p>
          <p class="text-2xl font-bold text-amber-600 dark:text-amber-400">
            {{ formatMoney((stats?.total_du ?? 0) - (stats?.total_paye ?? 0)) }}
          </p>
        </div>
      </div>

      <!-- Filters -->
      <div class="flex items-center gap-3 flex-wrap">
        <div class="relative flex-1 max-w-sm">
          <MagnifyingGlassIcon class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" />
          <input
            type="text"
            :value="filters.search"
            @input="applyFilter('search', $event.target.value)"
            placeholder="Référence, élève..."
            class="w-full pl-9 pr-4 py-2 text-sm bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500 text-gray-700 dark:text-gray-300"
          />
        </div>
        <select
          :value="filters.statut"
          @change="applyFilter('statut', $event.target.value)"
          class="text-sm bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary-500 text-gray-700 dark:text-gray-300"
        >
          <option value="">Tous les statuts</option>
          <option value="brouillon">Brouillon</option>
          <option value="emise">Émise</option>
          <option value="partielle">Partiellement payée</option>
          <option value="payee">Payée</option>
          <option value="annulee">Annulée</option>
        </select>
      </div>

      <!-- Table -->
      <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">
        <table class="w-full text-sm">
          <thead>
            <tr class="border-b border-gray-200 dark:border-gray-800">
              <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Référence</th>
              <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Élève</th>
              <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Date</th>
              <th class="text-right px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Montant dû</th>
              <th class="text-right px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Payé</th>
              <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Statut</th>
              <th class="text-right px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
            <tr v-if="factures.data.length === 0">
              <td colspan="7" class="px-6 py-16 text-center">
                <BanknotesIcon class="w-12 h-12 text-gray-300 dark:text-gray-700 mx-auto mb-3" />
                <p class="text-sm text-gray-500 dark:text-gray-400 mb-3">Aucune facture</p>
                <Button size="sm" @click="openCreate">Créer une facture</Button>
              </td>
            </tr>
            <tr
              v-for="f in factures.data"
              :key="f.id"
              class="hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors"
            >
              <!-- Référence -->
              <td class="px-6 py-3 font-mono text-xs text-gray-600 dark:text-gray-300">{{ f.reference }}</td>
              <!-- Élève -->
              <td class="px-6 py-3">
                <p class="font-medium text-gray-900 dark:text-white">{{ f.eleve?.prenom }} {{ f.eleve?.nom }}</p>
                <p class="text-xs text-gray-400 font-mono">{{ f.eleve?.matricule }}</p>
              </td>
              <!-- Date -->
              <td class="px-6 py-3 text-gray-500 dark:text-gray-400 text-xs">{{ formatDate(f.date_emission) }}</td>
              <!-- Montant dû -->
              <td class="px-6 py-3 text-right font-semibold text-gray-900 dark:text-white text-sm">
                {{ formatMoney(f.montant_du) }}
              </td>
              <!-- Payé -->
              <td class="px-6 py-3 text-right">
                <span class="text-sm" :class="f.montant_paye > 0 ? 'text-green-600 dark:text-green-400 font-medium' : 'text-gray-400'">
                  {{ formatMoney(f.montant_paye) }}
                </span>
              </td>
              <!-- Statut -->
              <td class="px-6 py-3">
                <Badge :variant="factureStatutVariant(f.statut)">{{ factureStatutLabel(f.statut) }}</Badge>
              </td>
              <!-- Actions -->
              <td class="px-6 py-3">
                <div class="flex items-center justify-end gap-1">
                  <Link
                    :href="route('factures.show', f.id)"
                    class="p-1.5 rounded-lg text-gray-400 hover:bg-blue-50 dark:hover:bg-blue-900/20 hover:text-blue-600 transition-colors"
                    title="Voir"
                  >
                    <EyeIcon class="w-4 h-4" />
                  </Link>
                  <a
                    :href="route('factures.pdf', f.id)"
                    target="_blank"
                    class="p-1.5 rounded-lg text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-700 hover:text-gray-600 transition-colors"
                    title="PDF"
                  >
                    <ArrowDownTrayIcon class="w-4 h-4" />
                  </a>
                </div>
              </td>
            </tr>
          </tbody>
        </table>

        <!-- Pagination -->
        <div v-if="factures.last_page > 1" class="px-6 py-3 border-t border-gray-200 dark:border-gray-800 flex items-center justify-between">
          <p class="text-sm text-gray-500 dark:text-gray-400">
            {{ factures.from }}–{{ factures.to }} sur {{ factures.total }}
          </p>
          <div class="flex gap-1">
            <Link v-if="factures.prev_page_url" :href="factures.prev_page_url"
              class="px-3 py-1.5 text-sm rounded-lg border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800">
              ← Précédent
            </Link>
            <Link v-if="factures.next_page_url" :href="factures.next_page_url"
              class="px-3 py-1.5 text-sm rounded-lg border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800">
              Suivant →
            </Link>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal: Créer facture -->
    <Modal :show="showCreate" title="Nouvelle facture" max-width="md" @close="closeCreate">
      <form @submit.prevent="submitCreate" class="space-y-4">
        <Select v-model="form.eleve_id" label="Élève" required :error="form.errors.eleve_id" placeholder="Choisir un élève">
          <option v-for="e in eleves" :key="e.id" :value="e.id">
            {{ e.prenom }} {{ e.nom }} — {{ e.matricule }}
          </option>
        </Select>
        <div class="grid grid-cols-2 gap-4">
          <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Date d'émission <span class="text-red-500">*</span></label>
            <input v-model="form.date_emission" type="date" required
              class="w-full text-sm bg-white dark:bg-gray-900 border rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary-500"
              :class="form.errors.date_emission ? 'border-red-500' : 'border-gray-300 dark:border-gray-600'" />
            <p v-if="form.errors.date_emission" class="mt-1 text-xs text-red-500">{{ form.errors.date_emission }}</p>
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Date d'échéance</label>
            <input v-model="form.date_echeance" type="date"
              class="w-full text-sm bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary-500" />
          </div>
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Remise</label>
          <input v-model="form.montant_remise" type="number" min="0" step="0.01" placeholder="0"
            class="w-full text-sm bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary-500" />
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Notes</label>
          <textarea v-model="form.notes" rows="2" placeholder="Notes internes..."
            class="w-full text-sm bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary-500 resize-none"></textarea>
        </div>
      </form>
      <template #footer>
        <Button variant="secondary" @click="closeCreate">Annuler</Button>
        <Button @click="submitCreate" :loading="form.processing">Créer la facture</Button>
      </template>
    </Modal>

    <!-- Modal: Générer en lot -->
    <Modal :show="showBulk" title="Générer des factures en lot" max-width="md" @close="closeBulk">
      <form @submit.prevent="submitBulk" class="space-y-4">
        <p class="text-sm text-gray-500 dark:text-gray-400">
          Génère une facture pour chaque élève inscrit dans la classe sélectionnée.
          Les élèves ayant déjà une facture non annulée pour cette année seront ignorés.
        </p>

        <Select v-model="bulkForm.classe_id" label="Classe" required :error="bulkForm.errors.classe_id" placeholder="Choisir une classe">
          <option v-for="c in classes" :key="c.id" :value="c.id">
            {{ c.libelle }}
          </option>
        </Select>

        <div class="grid grid-cols-2 gap-4">
          <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Date d'émission <span class="text-red-500">*</span></label>
            <input v-model="bulkForm.date_emission" type="date" required
              class="w-full text-sm bg-white dark:bg-gray-900 border rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary-500"
              :class="bulkForm.errors.date_emission ? 'border-red-500' : 'border-gray-300 dark:border-gray-600'" />
            <p v-if="bulkForm.errors.date_emission" class="mt-1 text-xs text-red-500">{{ bulkForm.errors.date_emission }}</p>
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Date d'échéance</label>
            <input v-model="bulkForm.date_echeance" type="date"
              class="w-full text-sm bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary-500" />
          </div>
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Remise globale (XAF)</label>
          <input v-model="bulkForm.montant_remise" type="number" min="0" step="0.01" placeholder="0"
            class="w-full text-sm bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary-500" />
          <p class="mt-1 text-xs text-gray-400">Appliquée à chaque facture générée</p>
        </div>

        <!-- Result message -->
        <div v-if="bulkResult" class="bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 rounded-lg p-3 text-sm text-green-700 dark:text-green-400">
          {{ bulkResult }}
        </div>
      </form>
      <template #footer>
        <Button variant="secondary" @click="closeBulk">Fermer</Button>
        <Button @click="submitBulk" :loading="bulkForm.processing">Générer</Button>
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
import { PlusIcon, EyeIcon, MagnifyingGlassIcon, BanknotesIcon, BoltIcon, ArrowDownTrayIcon } from '@heroicons/vue/24/outline'

const props = defineProps({
  factures:    Object,
  anneeActive: Object,
  eleves:      Array,
  classes:     { type: Array, default: () => [] },
  stats:       Object,
  filters:     Object,
})

// ─── Create ──────────────────────────────────────────────────────────────────
const showCreate = ref(false)

const form = useForm({
  eleve_id:          '',
  annee_scolaire_id: props.anneeActive?.id || '',
  date_emission:     new Date().toISOString().substring(0, 10),
  date_echeance:     '',
  montant_remise:    '',
  notes:             '',
})

const openCreate  = () => {
  form.reset()
  form.annee_scolaire_id = props.anneeActive?.id || ''
  form.date_emission     = new Date().toISOString().substring(0, 10)
  showCreate.value = true
}
const closeCreate = () => { showCreate.value = false; form.clearErrors() }

const submitCreate = () => {
  form.post(route('factures.store'), { onSuccess: closeCreate })
}

// ─── Bulk generate ────────────────────────────────────────────────────────────
const showBulk  = ref(false)
const bulkResult = ref(null)

const bulkForm = useForm({
  classe_id:      '',
  date_emission:  new Date().toISOString().substring(0, 10),
  date_echeance:  '',
  montant_remise: '',
})

const openBulk = () => {
  bulkForm.reset()
  bulkForm.date_emission = new Date().toISOString().substring(0, 10)
  bulkResult.value = null
  showBulk.value = true
}
const closeBulk = () => { showBulk.value = false; bulkForm.clearErrors(); bulkResult.value = null }

const submitBulk = () => {
  bulkForm.post(route('factures.generate-bulk'), {
    onSuccess: (page) => {
      const flash = page.props?.flash
      bulkResult.value = flash?.success ?? 'Génération terminée.'
      bulkForm.reset()
      bulkForm.date_emission = new Date().toISOString().substring(0, 10)
    },
  })
}

// ─── Filters ─────────────────────────────────────────────────────────────────
const applyFilter = (key, val) => {
  router.get(route('factures.index'), { ...props.filters, [key]: val, page: 1 }, { preserveState: true })
}

// ─── Helpers ─────────────────────────────────────────────────────────────────
const formatDate = (d) => {
  if (!d) return '—'
  return new Date(d).toLocaleDateString('fr-FR', { day: '2-digit', month: 'short', year: 'numeric' })
}

const formatMoney = (v) => {
  if (v === null || v === undefined) return '—'
  return new Intl.NumberFormat('fr-CM', { style: 'currency', currency: 'XAF', maximumFractionDigits: 0 }).format(v)
}

const factureStatutLabel   = (s) => ({
  brouillon: 'Brouillon', emise: 'Émise', partielle: 'Partielle', payee: 'Payée', annulee: 'Annulée',
}[s] || s)
const factureStatutVariant = (s) => ({
  brouillon: 'default', emise: 'primary', partielle: 'warning', payee: 'success', annulee: 'danger',
}[s] || 'default')
</script>
