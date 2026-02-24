<template>
  <Head title="Bulletins" />
  <AppLayout title="Bulletins">
    <div class="p-6 space-y-6">

      <!-- Header -->
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-xl font-bold text-gray-900 dark:text-white">Bulletins</h1>
          <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
            {{ anneeActive ? `Année ${anneeActive.code}` : '—' }}
            · {{ bulletins.total }} bulletin(s)
          </p>
        </div>
        <Button @click="openGenerate">
          <SparklesIcon class="w-4 h-4" />
          Générer les bulletins
        </Button>
      </div>

      <!-- Filters -->
      <div class="flex items-center gap-3 flex-wrap">
        <select
          :value="filters.classe_id"
          @change="applyFilter('classe_id', $event.target.value)"
          class="text-sm bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 rounded-lg px-3 py-1.5 focus:outline-none focus:ring-2 focus:ring-primary-500 text-gray-700 dark:text-gray-300"
        >
          <option value="">Toutes les classes</option>
          <option v-for="c in classes" :key="c.id" :value="c.id">{{ c.libelle }}</option>
        </select>

        <select
          :value="filters.type"
          @change="applyFilter('type', $event.target.value)"
          class="text-sm bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 rounded-lg px-3 py-1.5 focus:outline-none focus:ring-2 focus:ring-primary-500 text-gray-700 dark:text-gray-300"
        >
          <option value="">Tous les types</option>
          <option value="periodique">Périodiques</option>
          <option value="annuel">Annuels</option>
        </select>

        <select
          v-if="filters.type !== 'annuel'"
          :value="filters.periode_id"
          @change="applyFilter('periode_id', $event.target.value)"
          class="text-sm bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 rounded-lg px-3 py-1.5 focus:outline-none focus:ring-2 focus:ring-primary-500 text-gray-700 dark:text-gray-300"
        >
          <option value="">Toutes les périodes</option>
          <option v-for="p in periodes" :key="p.id" :value="p.id">{{ p.libelle }}</option>
        </select>
      </div>

      <!-- Table -->
      <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">
        <table class="w-full text-sm">
          <thead>
            <tr class="border-b border-gray-200 dark:border-gray-800">
              <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Élève</th>
              <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Classe</th>
              <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Période / Type</th>
              <th class="text-center px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Moyenne</th>
              <th class="text-center px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Rang</th>
              <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Statut</th>
              <th class="text-right px-6 py-3.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
            <tr v-if="bulletins.data.length === 0">
              <td colspan="7" class="px-6 py-16 text-center">
                <DocumentTextIcon class="w-12 h-12 text-gray-300 dark:text-gray-700 mx-auto mb-3" />
                <p class="text-sm text-gray-500 dark:text-gray-400 mb-3">Aucun bulletin généré</p>
                <Button size="sm" @click="openGenerate">Générer les bulletins</Button>
              </td>
            </tr>
            <tr
              v-for="b in bulletins.data"
              :key="b.id"
              class="hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors"
            >
              <!-- Élève -->
              <td class="px-6 py-3">
                <p class="font-medium text-gray-900 dark:text-white">{{ b.eleve?.prenom }} {{ b.eleve?.nom }}</p>
                <p class="text-xs text-gray-400 font-mono">{{ b.eleve?.matricule }}</p>
              </td>
              <!-- Classe -->
              <td class="px-6 py-3 text-gray-500 dark:text-gray-400">{{ b.classe?.libelle }}</td>
              <!-- Période / Type -->
              <td class="px-6 py-3 text-gray-500 dark:text-gray-400 text-xs">
                <span v-if="b.type === 'annuel'" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-medium bg-indigo-100 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-400">
                  Annuel
                </span>
                <span v-else>{{ b.periode?.libelle ?? '—' }}</span>
              </td>
              <!-- Moyenne -->
              <td class="px-6 py-3 text-center">
                <span
                  class="inline-block px-2 py-0.5 rounded-lg text-sm font-bold"
                  :class="moyenneClass(b.moyenne_generale)"
                >
                  {{ b.moyenne_generale !== null ? Number(b.moyenne_generale).toFixed(2) : '—' }}
                </span>
              </td>
              <!-- Rang -->
              <td class="px-6 py-3 text-center text-sm text-gray-600 dark:text-gray-400">
                <span v-if="b.rang_general">{{ b.rang_general }}<sup>{{ b.rang_general === 1 ? 'er' : 'e' }}</sup> / {{ b.effectif_classe }}</span>
                <span v-else>—</span>
              </td>
              <!-- Statut -->
              <td class="px-6 py-3">
                <Badge :variant="bulletinStatutVariant(b.statut)">{{ bulletinStatutLabel(b.statut) }}</Badge>
              </td>
              <!-- Actions -->
              <td class="px-6 py-3">
                <div class="flex items-center justify-end gap-1">
                  <Link
                    :href="route('bulletins.show', b.id)"
                    class="p-1.5 rounded-lg text-gray-400 hover:bg-blue-50 dark:hover:bg-blue-900/20 hover:text-blue-600 transition-colors"
                    title="Voir le bulletin"
                  >
                    <EyeIcon class="w-4 h-4" />
                  </Link>
                  <a
                    :href="route('bulletins.pdf', b.id)"
                    target="_blank"
                    class="p-1.5 rounded-lg text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-gray-600 transition-colors"
                    title="Télécharger PDF"
                  >
                    <DocumentArrowDownIcon class="w-4 h-4" />
                  </a>
                </div>
              </td>
            </tr>
          </tbody>
        </table>

        <!-- Pagination -->
        <div v-if="bulletins.last_page > 1" class="px-6 py-3 border-t border-gray-200 dark:border-gray-800 flex items-center justify-between">
          <p class="text-sm text-gray-500 dark:text-gray-400">
            {{ bulletins.from }}–{{ bulletins.to }} sur {{ bulletins.total }}
          </p>
          <div class="flex gap-1">
            <Link v-if="bulletins.prev_page_url" :href="bulletins.prev_page_url"
              class="px-3 py-1.5 text-sm rounded-lg border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800">
              ← Précédent
            </Link>
            <Link v-if="bulletins.next_page_url" :href="bulletins.next_page_url"
              class="px-3 py-1.5 text-sm rounded-lg border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800">
              Suivant →
            </Link>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal: Générer bulletins -->
    <Modal :show="showGenerate" title="Générer les bulletins" max-width="md" @close="closeGenerate">
      <form @submit.prevent="submitGenerate" class="space-y-4">

        <!-- Type tabs -->
        <div class="flex rounded-lg border border-gray-200 dark:border-gray-700 overflow-hidden">
          <button
            type="button"
            @click="genForm.type = 'periodique'"
            class="flex-1 px-4 py-2 text-sm font-medium transition-colors"
            :class="genForm.type === 'periodique'
              ? 'bg-primary-600 text-white'
              : 'bg-white dark:bg-gray-900 text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-800'"
          >
            Périodique
          </button>
          <button
            type="button"
            @click="genForm.type = 'annuel'"
            class="flex-1 px-4 py-2 text-sm font-medium transition-colors"
            :class="genForm.type === 'annuel'
              ? 'bg-indigo-600 text-white'
              : 'bg-white dark:bg-gray-900 text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-800'"
          >
            Annuel
          </button>
        </div>

        <p class="text-sm text-gray-500 dark:text-gray-400">
          <template v-if="genForm.type === 'periodique'">
            Les moyennes seront calculées à partir des évaluations <strong>validées ou verrouillées</strong> de la classe et de la période choisies.
          </template>
          <template v-else>
            Le bulletin annuel calcule la <strong>moyenne des périodes</strong> à partir des bulletins périodiques existants.
          </template>
        </p>

        <Select v-model="genForm.classe_id" label="Classe" required :error="genForm.errors.classe_id" placeholder="Choisir une classe">
          <option v-for="c in classes" :key="c.id" :value="c.id">{{ c.libelle }}</option>
        </Select>

        <Select
          v-if="genForm.type === 'periodique'"
          v-model="genForm.periode_id"
          label="Période"
          required
          :error="genForm.errors.periode_id"
          placeholder="Choisir une période"
        >
          <option v-for="p in periodes" :key="p.id" :value="p.id">{{ p.libelle }}</option>
        </Select>
      </form>
      <template #footer>
        <Button variant="secondary" @click="closeGenerate">Annuler</Button>
        <Button @click="submitGenerate" :loading="genForm.processing">
          <SparklesIcon class="w-4 h-4" />
          Générer
        </Button>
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
import {
  SparklesIcon, EyeIcon, DocumentTextIcon, DocumentArrowDownIcon,
} from '@heroicons/vue/24/outline'

const props = defineProps({
  bulletins:   Object,
  classes:     Array,
  periodes:    Array,
  anneeActive: Object,
  filters:     Object,
})

const showGenerate = ref(false)

const genForm = useForm({
  type:              'periodique',
  classe_id:         '',
  annee_scolaire_id: props.anneeActive?.id || '',
  periode_id:        '',
})

const openGenerate  = () => {
  genForm.reset()
  genForm.type = 'periodique'
  genForm.annee_scolaire_id = props.anneeActive?.id || ''
  showGenerate.value = true
}
const closeGenerate = () => { showGenerate.value = false; genForm.clearErrors() }

const submitGenerate = () => {
  if (genForm.type === 'annuel') {
    genForm.post(route('bulletins.generate-annuel'), { onSuccess: closeGenerate })
  } else {
    genForm.post(route('bulletins.generate'), { onSuccess: closeGenerate })
  }
}

const applyFilter = (key, val) => {
  router.get(route('bulletins.index'), { ...props.filters, [key]: val, page: 1 }, { preserveState: true })
}

const moyenneClass = (m) => {
  if (m === null) return 'text-gray-400'
  const v = parseFloat(m)
  if (v >= 16) return 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400'
  if (v >= 12) return 'bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400'
  if (v >= 10) return 'bg-amber-100 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400'
  return 'bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400'
}

const bulletinStatutLabel   = (s) => ({ previsualise: 'Aperçu', valide: 'Validé', verrouille: 'Verrouillé' }[s] || s)
const bulletinStatutVariant = (s) => ({ previsualise: 'default', valide: 'success', verrouille: 'primary' }[s] || 'default')
</script>
