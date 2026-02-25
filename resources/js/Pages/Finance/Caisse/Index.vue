<template>
  <Head title="Caisse" />
  <AppLayout title="Caisse">
    <div class="p-6 space-y-6">

      <!-- Header + status -->
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-xl font-bold text-gray-900 dark:text-white">Caisse du jour</h1>
          <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
            {{ today }}
            <span v-if="anneeActive"> · Année {{ anneeActive.code }}</span>
          </p>
        </div>
        <div class="flex items-center gap-3">
          <!-- Status badge -->
          <span v-if="caisseDuJour" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-sm font-medium"
            :class="caisseDuJour.statut === 'ouverte'
              ? 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400'
              : 'bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-400'">
            <span class="w-2 h-2 rounded-full"
              :class="caisseDuJour.statut === 'ouverte' ? 'bg-green-500' : 'bg-gray-400'"></span>
            {{ caisseDuJour.statut === 'ouverte' ? 'OUVERTE' : 'FERMÉE' }}
          </span>

          <!-- Actions -->
          <button v-if="!caisseDuJour && canOuvrir" @click="showOuvrir = true"
            class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-medium rounded-xl bg-green-600 hover:bg-green-700 text-white transition-colors">
            <LockOpenIcon class="w-4 h-4" />
            Ouvrir la caisse
          </button>
          <button v-if="caisseDuJour?.statut === 'ouverte' && canFermer" @click="showFermer = true"
            class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-medium rounded-xl bg-red-600 hover:bg-red-700 text-white transition-colors">
            <LockClosedIcon class="w-4 h-4" />
            Fermer la caisse
          </button>
          <a v-if="caisseDuJour?.statut === 'fermee'"
            :href="route('caisse.rapport', caisseDuJour.id)"
            target="_blank"
            class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-medium rounded-xl bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 hover:bg-gray-200 transition-colors border border-gray-200 dark:border-gray-700">
            <ArrowDownTrayIcon class="w-4 h-4" />
            Rapport PDF
          </a>
        </div>
      </div>

      <!-- Session info (if open/closed today) -->
      <div v-if="caisseDuJour" class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-4">
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-sm">
          <div>
            <p class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-1">Ouvert par</p>
            <p class="font-medium text-gray-900 dark:text-white">
              {{ caisseDuJour.ouvreur?.prenom }} {{ caisseDuJour.ouvreur?.nom }}
            </p>
          </div>
          <div>
            <p class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-1">Fonds d'ouverture</p>
            <p class="font-semibold text-gray-900 dark:text-white">{{ formatMoney(caisseDuJour.montant_ouverture) }}</p>
          </div>
          <div v-if="caisseDuJour.statut === 'fermee'">
            <p class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-1">Fermé par</p>
            <p class="font-medium text-gray-900 dark:text-white">
              {{ caisseDuJour.fermeur?.prenom }} {{ caisseDuJour.fermeur?.nom }}
            </p>
          </div>
          <div v-if="caisseDuJour.statut === 'fermee'">
            <p class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-1">Fonds comptés</p>
            <p class="font-semibold text-gray-900 dark:text-white">{{ formatMoney(caisseDuJour.montant_fermeture) }}</p>
          </div>
        </div>
      </div>

      <!-- No session today -->
      <div v-else class="bg-white dark:bg-gray-900 rounded-2xl border border-dashed border-gray-300 dark:border-gray-700 p-10 text-center">
        <LockClosedIcon class="w-12 h-12 text-gray-300 dark:text-gray-700 mx-auto mb-3" />
        <p class="text-gray-500 dark:text-gray-400 font-medium">Aucune session ouverte aujourd'hui</p>
        <p class="text-sm text-gray-400 mt-1">Ouvrez la caisse pour commencer à enregistrer des paiements.</p>
      </div>

      <!-- Stats cards (session du jour) -->
      <div v-if="caisseDuJour" class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-4 text-center">
          <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Total encaissé</p>
          <p class="text-2xl font-bold text-green-600 dark:text-green-400">{{ formatMoney(totalEncaisse) }}</p>
        </div>
        <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-4 text-center">
          <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Transactions</p>
          <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ paiements.length }}</p>
        </div>
        <div v-for="(amt, mode) in statsByMode" :key="mode"
          class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-4 text-center">
          <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">{{ modeLabel(mode) }}</p>
          <p class="text-lg font-bold text-gray-900 dark:text-white">{{ formatMoney(amt) }}</p>
        </div>
      </div>

      <!-- Paiements du jour -->
      <div v-if="caisseDuJour && paiements.length > 0">
        <h2 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-3">
          Paiements du jour ({{ paiements.length }})
        </h2>
        <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">
          <table class="w-full text-sm">
            <thead>
              <tr class="border-b border-gray-200 dark:border-gray-800">
                <th class="text-left px-6 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">N° Reçu</th>
                <th class="text-left px-6 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">Élève</th>
                <th class="text-left px-6 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">Mode</th>
                <th class="text-right px-6 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">Montant</th>
                <th class="text-left px-6 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">Encaisseur</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
              <tr v-for="p in paiements" :key="p.id" class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                <td class="px-6 py-3 font-mono text-xs text-gray-500">{{ p.numero_recu }}</td>
                <td class="px-6 py-3">
                  <p class="font-medium text-gray-900 dark:text-white">
                    {{ p.facture?.eleve?.prenom }} {{ p.facture?.eleve?.nom }}
                  </p>
                </td>
                <td class="px-6 py-3">
                  <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400">
                    {{ modeLabel(p.mode) }}
                  </span>
                </td>
                <td class="px-6 py-3 text-right font-semibold text-gray-900 dark:text-white">
                  {{ formatMoney(p.montant) }}
                </td>
                <td class="px-6 py-3 text-gray-500 dark:text-gray-400 text-xs">
                  {{ p.encaisseur?.prenom }} {{ p.encaisseur?.nom }}
                </td>
              </tr>
            </tbody>
            <tfoot>
              <tr class="border-t-2 border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/50">
                <td colspan="3" class="px-6 py-3 text-sm font-semibold text-gray-700 dark:text-gray-300">TOTAL</td>
                <td class="px-6 py-3 text-right font-bold text-green-600 dark:text-green-400">{{ formatMoney(totalEncaisse) }}</td>
                <td></td>
              </tr>
            </tfoot>
          </table>
        </div>
      </div>

      <!-- Historique sessions -->
      <div>
        <h2 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-3">Historique des sessions</h2>
        <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">
          <table class="w-full text-sm">
            <thead>
              <tr class="border-b border-gray-200 dark:border-gray-800">
                <th class="text-left px-6 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">Date</th>
                <th class="text-left px-6 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">Ouvert par</th>
                <th class="text-right px-6 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">Fonds ouverture</th>
                <th class="text-right px-6 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">Fonds clôture</th>
                <th class="text-left px-6 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">Statut</th>
                <th class="text-right px-6 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
              <tr v-if="sessions.data.length === 0">
                <td colspan="6" class="px-6 py-10 text-center text-sm text-gray-400">Aucune session</td>
              </tr>
              <tr v-for="s in sessions.data" :key="s.id" class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                <td class="px-6 py-3 font-medium text-gray-900 dark:text-white">
                  {{ formatDate(s.date_ouverture) }}
                </td>
                <td class="px-6 py-3 text-gray-600 dark:text-gray-400">
                  {{ s.ouvreur?.prenom }} {{ s.ouvreur?.nom }}
                </td>
                <td class="px-6 py-3 text-right text-gray-700 dark:text-gray-300">
                  {{ formatMoney(s.montant_ouverture) }}
                </td>
                <td class="px-6 py-3 text-right">
                  <span v-if="s.montant_fermeture !== null" class="text-gray-700 dark:text-gray-300">
                    {{ formatMoney(s.montant_fermeture) }}
                  </span>
                  <span v-else class="text-gray-400 italic text-xs">—</span>
                </td>
                <td class="px-6 py-3">
                  <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-medium"
                    :class="s.statut === 'ouverte'
                      ? 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400'
                      : 'bg-gray-100 dark:bg-gray-800 text-gray-500 dark:text-gray-400'">
                    {{ s.statut === 'ouverte' ? 'Ouverte' : 'Fermée' }}
                  </span>
                </td>
                <td class="px-6 py-3">
                  <div class="flex items-center justify-end gap-1">
                    <a v-if="s.statut === 'fermee'"
                      :href="route('caisse.rapport', s.id)"
                      target="_blank"
                      class="p-1.5 rounded-lg text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-gray-600 transition-colors"
                      title="Rapport PDF">
                      <ArrowDownTrayIcon class="w-4 h-4" />
                    </a>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>

          <!-- Pagination -->
          <div v-if="sessions.last_page > 1" class="px-6 py-3 border-t border-gray-200 dark:border-gray-800 flex items-center justify-between">
            <p class="text-sm text-gray-500 dark:text-gray-400">
              {{ sessions.from }}–{{ sessions.to }} sur {{ sessions.total }}
            </p>
            <div class="flex gap-1">
              <Link v-if="sessions.prev_page_url" :href="sessions.prev_page_url"
                class="px-3 py-1.5 text-sm rounded-lg border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800">
                ← Précédent
              </Link>
              <Link v-if="sessions.next_page_url" :href="sessions.next_page_url"
                class="px-3 py-1.5 text-sm rounded-lg border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800">
                Suivant →
              </Link>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal: Ouvrir caisse -->
    <Modal :show="showOuvrir" title="Ouvrir la caisse" max-width="sm" @close="showOuvrir = false">
      <form @submit.prevent="submitOuvrir" class="space-y-4">
        <p class="text-sm text-gray-500 dark:text-gray-400">
          Renseignez le montant du fonds de caisse au démarrage de la journée.
        </p>
        <div>
          <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
            Fonds d'ouverture (XAF) <span class="text-red-500">*</span>
          </label>
          <input v-model="ouvrirForm.montant_ouverture" type="number" min="0" step="0.01" required placeholder="0"
            class="w-full text-sm bg-white dark:bg-gray-900 border rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary-500"
            :class="ouvrirForm.errors.montant_ouverture ? 'border-red-500' : 'border-gray-300 dark:border-gray-600'" />
          <p v-if="ouvrirForm.errors.montant_ouverture" class="mt-1 text-xs text-red-500">{{ ouvrirForm.errors.montant_ouverture }}</p>
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Notes</label>
          <textarea v-model="ouvrirForm.notes" rows="2" placeholder="Observations..."
            class="w-full text-sm bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary-500 resize-none"></textarea>
        </div>
      </form>
      <template #footer>
        <Button variant="secondary" @click="showOuvrir = false">Annuler</Button>
        <Button @click="submitOuvrir" :loading="ouvrirForm.processing">Ouvrir la caisse</Button>
      </template>
    </Modal>

    <!-- Modal: Fermer caisse -->
    <Modal :show="showFermer" title="Fermer la caisse" max-width="sm" @close="showFermer = false">
      <form @submit.prevent="submitFermer" class="space-y-4">
        <p class="text-sm text-gray-500 dark:text-gray-400">
          Comptez physiquement les espèces en caisse et saisissez le montant total.
        </p>
        <div class="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-lg p-3 text-sm">
          <p class="text-blue-700 dark:text-blue-400">
            Fonds d'ouverture : <strong>{{ formatMoney(caisseDuJour?.montant_ouverture) }}</strong>
          </p>
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
            Fonds comptés (XAF) <span class="text-red-500">*</span>
          </label>
          <input v-model="fermerForm.montant_fermeture" type="number" min="0" step="0.01" required placeholder="0"
            class="w-full text-sm bg-white dark:bg-gray-900 border rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary-500"
            :class="fermerForm.errors.montant_fermeture ? 'border-red-500' : 'border-gray-300 dark:border-gray-600'" />
          <p v-if="fermerForm.errors.montant_fermeture" class="mt-1 text-xs text-red-500">{{ fermerForm.errors.montant_fermeture }}</p>
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Notes de clôture</label>
          <textarea v-model="fermerForm.notes" rows="2" placeholder="Observations, incidents..."
            class="w-full text-sm bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary-500 resize-none"></textarea>
        </div>
      </form>
      <template #footer>
        <Button variant="secondary" @click="showFermer = false">Annuler</Button>
        <Button variant="danger" @click="submitFermer" :loading="fermerForm.processing">Fermer et télécharger rapport</Button>
      </template>
    </Modal>
  </AppLayout>
</template>

<script setup>
import { ref, computed } from 'vue'
import AppLayout from '@/Layouts/AppLayout.vue'
import Button from '@/Components/UI/Button.vue'
import Modal from '@/Components/UI/Modal.vue'
import { Head, useForm, Link } from '@inertiajs/vue3'
import {
  LockOpenIcon, LockClosedIcon, ArrowDownTrayIcon,
} from '@heroicons/vue/24/outline'

const props = defineProps({
  caisseDuJour: Object,
  paiements:    Array,
  statsByMode:  Object,
  sessions:     Object,
  anneeActive:  Object,
  canOuvrir:    { type: Boolean, default: false },
  canFermer:    { type: Boolean, default: false },
})

const showOuvrir = ref(false)
const showFermer = ref(false)

const today = new Date().toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' })

const totalEncaisse = computed(() => props.paiements.reduce((sum, p) => sum + parseFloat(p.montant || 0), 0))

// ─── Ouvrir ───────────────────────────────────────────────────────────────────
const ouvrirForm = useForm({
  montant_ouverture: '',
  notes:             '',
})

const submitOuvrir = () => {
  ouvrirForm.post(route('caisse.ouvrir'), {
    onSuccess: () => { showOuvrir.value = false; ouvrirForm.reset() },
  })
}

// ─── Fermer ───────────────────────────────────────────────────────────────────
const fermerForm = useForm({
  montant_fermeture: '',
  notes:             '',
})

const submitFermer = () => {
  fermerForm.post(route('caisse.fermer', props.caisseDuJour.id), {
    onSuccess: () => { showFermer.value = false; fermerForm.reset() },
  })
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

const modeLabel = (m) => ({
  cash: 'Espèces', mobile_money: 'Mobile Money', carte: 'Carte', virement: 'Virement', cheque: 'Chèque',
}[m] || m)
</script>
