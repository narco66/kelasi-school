<template>
  <Head :title="`Facture – ${facture.reference}`" />
  <AppLayout :title="`Facture – ${facture.reference}`">
    <div class="p-6 space-y-6 max-w-4xl mx-auto">

      <!-- Back -->
      <Link :href="route('factures.index')" class="text-sm text-primary-600 dark:text-primary-400 hover:underline">
        ← Retour aux factures
      </Link>

      <!-- Main card -->
      <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">

        <!-- Header -->
        <div class="p-6 border-b border-gray-200 dark:border-gray-800">
          <div class="flex items-start justify-between gap-4">
            <div class="space-y-1">
              <div class="flex items-center gap-2">
                <h1 class="text-xl font-bold text-gray-900 dark:text-white font-mono">{{ facture.reference }}</h1>
                <Badge :variant="factureStatutVariant(facture.statut)">{{ factureStatutLabel(facture.statut) }}</Badge>
              </div>
              <p class="text-sm text-gray-500 dark:text-gray-400 flex items-center gap-3 flex-wrap">
                <span class="font-semibold text-gray-700 dark:text-gray-300">{{ facture.eleve?.prenom }} {{ facture.eleve?.nom }}</span>
                <span>·</span>
                <span class="font-mono text-xs bg-gray-100 dark:bg-gray-800 px-2 py-0.5 rounded">{{ facture.eleve?.matricule }}</span>
                <span>·</span>
                <span>{{ facture.inscription?.classe?.libelle }}</span>
                <span>·</span>
                <span>{{ facture.annee_scolaire?.code }}</span>
              </p>
              <p class="text-xs text-gray-400">
                Émise le {{ formatDate(facture.date_emission) }}
                <span v-if="facture.date_echeance"> · Échéance : {{ formatDate(facture.date_echeance) }}</span>
                <span v-if="facture.user"> · par {{ facture.user?.prenom }} {{ facture.user?.nom }}</span>
              </p>
            </div>

            <!-- Workflow actions -->
            <div class="flex items-center gap-2 shrink-0 flex-wrap justify-end">
              <!-- PDF Facture -->
              <a
                :href="route('factures.pdf', facture.id)"
                target="_blank"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-medium rounded-lg bg-gray-50 dark:bg-gray-800 text-gray-700 dark:text-gray-300 hover:bg-gray-100 border border-gray-200 dark:border-gray-700 transition-colors"
                title="Télécharger PDF"
              >
                <ArrowDownTrayIcon class="w-4 h-4" />
                PDF
              </a>
              <button
                v-if="facture.statut === 'brouillon'"
                @click="emitFacture"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-medium rounded-lg bg-blue-50 dark:bg-blue-900/20 text-blue-700 dark:text-blue-400 hover:bg-blue-100 border border-blue-200 dark:border-blue-800 transition-colors"
              >
                <PaperAirplaneIcon class="w-4 h-4" />
                Émettre
              </button>
              <button
                v-if="['emise', 'partielle'].includes(facture.statut)"
                @click="openPaiement"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-medium rounded-lg bg-green-50 dark:bg-green-900/20 text-green-700 dark:text-green-400 hover:bg-green-100 border border-green-200 dark:border-green-800 transition-colors"
              >
                <BanknotesIcon class="w-4 h-4" />
                Encaisser
              </button>
              <button
                v-if="!['payee', 'annulee'].includes(facture.statut)"
                @click="cancelFacture"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-medium rounded-lg bg-red-50 dark:bg-red-900/20 text-red-700 dark:text-red-400 hover:bg-red-100 border border-red-200 dark:border-red-800 transition-colors"
              >
                <XCircleIcon class="w-4 h-4" />
                Annuler
              </button>
            </div>
          </div>

          <!-- Financial summary -->
          <div class="mt-5 grid grid-cols-4 gap-3">
            <div class="bg-gray-50 dark:bg-gray-800/50 rounded-xl p-3 text-center">
              <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Total frais</p>
              <p class="text-lg font-bold text-gray-900 dark:text-white">{{ formatMoney(facture.montant_total) }}</p>
            </div>
            <div class="bg-gray-50 dark:bg-gray-800/50 rounded-xl p-3 text-center">
              <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Remise</p>
              <p class="text-lg font-bold text-amber-600 dark:text-amber-400">{{ formatMoney(facture.montant_remise) }}</p>
            </div>
            <div class="bg-gray-50 dark:bg-gray-800/50 rounded-xl p-3 text-center">
              <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Net dû</p>
              <p class="text-lg font-bold text-gray-900 dark:text-white">{{ formatMoney(facture.montant_du) }}</p>
            </div>
            <div class="bg-gray-50 dark:bg-gray-800/50 rounded-xl p-3 text-center">
              <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Reste à payer</p>
              <p class="text-lg font-bold" :class="solde > 0 ? 'text-red-600 dark:text-red-400' : 'text-green-600 dark:text-green-400'">
                {{ formatMoney(solde) }}
              </p>
            </div>
          </div>
        </div>

        <!-- Tarifications / frais détail -->
        <div class="p-6 border-b border-gray-200 dark:border-gray-800">
          <h2 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-3">Détail des frais</h2>
          <table class="w-full text-sm">
            <thead>
              <tr class="border-b border-gray-200 dark:border-gray-800">
                <th class="text-left py-2 text-xs font-semibold text-gray-500 uppercase tracking-wider">Frais</th>
                <th class="text-left py-2 text-xs font-semibold text-gray-500 uppercase tracking-wider">Période</th>
                <th class="text-right py-2 text-xs font-semibold text-gray-500 uppercase tracking-wider">Montant</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
              <tr v-if="!tarifications.length">
                <td colspan="3" class="py-4 text-center text-sm text-gray-400">Aucun frais associé</td>
              </tr>
              <tr v-for="t in tarifications" :key="t.id" class="hover:bg-gray-50 dark:hover:bg-gray-800/30">
                <td class="py-2.5">
                  <p class="font-medium text-gray-800 dark:text-gray-200">{{ t.frais?.libelle }}</p>
                  <p v-if="t.frais?.description" class="text-xs text-gray-400">{{ t.frais.description }}</p>
                </td>
                <td class="py-2.5 text-gray-500 dark:text-gray-400 text-xs">
                  {{ t.frais?.periodicite || '—' }}
                </td>
                <td class="py-2.5 text-right font-semibold text-gray-900 dark:text-white">
                  {{ formatMoney(t.montant) }}
                </td>
              </tr>
            </tbody>
            <tfoot>
              <tr class="border-t-2 border-gray-200 dark:border-gray-700">
                <td colspan="2" class="py-2.5 text-sm font-semibold text-gray-700 dark:text-gray-300">Total</td>
                <td class="py-2.5 text-right font-bold text-gray-900 dark:text-white">{{ formatMoney(facture.montant_total) }}</td>
              </tr>
              <tr v-if="facture.montant_remise > 0">
                <td colspan="2" class="py-1 text-sm text-amber-600 dark:text-amber-400">Remise</td>
                <td class="py-1 text-right text-amber-600 dark:text-amber-400 font-medium">- {{ formatMoney(facture.montant_remise) }}</td>
              </tr>
              <tr v-if="facture.montant_remise > 0">
                <td colspan="2" class="py-1.5 text-sm font-bold text-gray-900 dark:text-white">Net à payer</td>
                <td class="py-1.5 text-right font-bold text-gray-900 dark:text-white">{{ formatMoney(facture.montant_du) }}</td>
              </tr>
            </tfoot>
          </table>
        </div>

        <!-- Paiements -->
        <div class="p-6">
          <h2 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-3 flex items-center justify-between">
            <span>Paiements</span>
            <span class="text-xs font-normal text-gray-400">
              {{ paiementsValides.length }} valide(s) · {{ formatMoney(facture.montant_paye) }} encaissé(s)
            </span>
          </h2>

          <div v-if="!facture.paiements?.length" class="text-center py-6 text-sm text-gray-400">
            Aucun paiement enregistré
          </div>
          <div v-else class="space-y-2">
            <div
              v-for="p in facture.paiements"
              :key="p.id"
              class="flex items-center justify-between p-3 rounded-xl transition-colors"
              :class="p.statut === 'annule'
                ? 'bg-red-50 dark:bg-red-900/10 border border-red-100 dark:border-red-900/30 opacity-70'
                : 'bg-gray-50 dark:bg-gray-800/30'"
            >
              <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded-full flex items-center justify-center"
                  :class="p.statut === 'annule'
                    ? 'bg-red-100 dark:bg-red-900/30'
                    : 'bg-green-100 dark:bg-green-900/30'">
                  <BanknotesIcon class="w-4 h-4"
                    :class="p.statut === 'annule' ? 'text-red-500' : 'text-green-600 dark:text-green-400'" />
                </div>
                <div>
                  <div class="flex items-center gap-2">
                    <p class="text-sm font-medium text-gray-900 dark:text-white"
                      :class="p.statut === 'annule' ? 'line-through text-gray-400' : ''">
                      {{ formatMoney(p.montant) }}
                    </p>
                    <span v-if="p.statut === 'annule'"
                      class="inline-flex items-center px-1.5 py-0.5 rounded text-xs font-medium bg-red-100 dark:bg-red-900/40 text-red-700 dark:text-red-400">
                      Annulé
                    </span>
                  </div>
                  <p class="text-xs text-gray-400">
                    {{ formatDate(p.date_paiement) }} · {{ modePaiementLabel(p.mode) }}
                    <span v-if="p.reference_externe"> · Réf. {{ p.reference_externe }}</span>
                  </p>
                </div>
              </div>
              <div class="flex items-center gap-2">
                <div class="text-right mr-1">
                  <p class="text-xs font-mono text-gray-500 dark:text-gray-400">{{ p.numero_recu }}</p>
                  <p v-if="p.encaisseur" class="text-xs text-gray-400">{{ p.encaisseur?.prenom }} {{ p.encaisseur?.nom }}</p>
                </div>
                <!-- Reçu PDF (valide only) -->
                <a
                  v-if="p.statut !== 'annule'"
                  :href="route('paiements.recu', p.id)"
                  target="_blank"
                  class="p-1.5 rounded-lg text-gray-400 hover:bg-blue-50 dark:hover:bg-blue-900/20 hover:text-blue-600 transition-colors"
                  title="Télécharger le reçu PDF"
                >
                  <DocumentArrowDownIcon class="w-4 h-4" />
                </a>
                <!-- Annuler paiement -->
                <button
                  v-if="p.statut !== 'annule' && canCancelPaiement"
                  @click="cancelPaiement(p)"
                  class="p-1.5 rounded-lg text-gray-400 hover:bg-red-50 dark:hover:bg-red-900/20 hover:text-red-600 transition-colors"
                  title="Annuler ce paiement"
                >
                  <XMarkIcon class="w-4 h-4" />
                </button>
              </div>
            </div>
          </div>
        </div>

        <!-- Notes -->
        <div v-if="facture.notes" class="px-6 pb-6">
          <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1">Notes</p>
          <p class="text-sm text-gray-600 dark:text-gray-400">{{ facture.notes }}</p>
        </div>
      </div>
    </div>

    <!-- Modal: Encaisser paiement -->
    <Modal :show="showPaiement" title="Enregistrer un paiement" max-width="sm" @close="closePaiement">
      <form @submit.prevent="submitPaiement" class="space-y-4">
        <div class="bg-gray-50 dark:bg-gray-800/50 rounded-xl p-3 text-sm">
          <p class="text-gray-500 dark:text-gray-400">Reste à payer</p>
          <p class="text-xl font-bold text-gray-900 dark:text-white">{{ formatMoney(solde) }}</p>
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Montant <span class="text-red-500">*</span></label>
          <input v-model="paiementForm.montant" type="number" min="0.01" :max="solde" step="0.01" required
            placeholder="0"
            class="w-full text-sm bg-white dark:bg-gray-900 border rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary-500"
            :class="paiementForm.errors.montant ? 'border-red-500' : 'border-gray-300 dark:border-gray-600'" />
          <p v-if="paiementForm.errors.montant" class="mt-1 text-xs text-red-500">{{ paiementForm.errors.montant }}</p>
        </div>
        <Select v-model="paiementForm.mode" label="Mode de paiement" required :error="paiementForm.errors.mode" placeholder="Choisir">
          <option value="cash">Espèces</option>
          <option value="mobile_money">Mobile Money</option>
          <option value="carte">Carte bancaire</option>
          <option value="virement">Virement</option>
          <option value="cheque">Chèque</option>
        </Select>
        <div>
          <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Date de paiement <span class="text-red-500">*</span></label>
          <input v-model="paiementForm.date_paiement" type="date" required
            class="w-full text-sm bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary-500" />
          <p v-if="paiementForm.errors.date_paiement" class="mt-1 text-xs text-red-500">{{ paiementForm.errors.date_paiement }}</p>
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Référence externe</label>
          <input v-model="paiementForm.reference_externe" type="text" placeholder="N° reçu, transaction..."
            class="w-full text-sm bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary-500" />
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Notes</label>
          <textarea v-model="paiementForm.notes" rows="2"
            class="w-full text-sm bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary-500 resize-none"></textarea>
        </div>
      </form>
      <template #footer>
        <Button variant="secondary" @click="closePaiement">Annuler</Button>
        <Button @click="submitPaiement" :loading="paiementForm.processing">Enregistrer</Button>
      </template>
    </Modal>
  </AppLayout>
</template>

<script setup>
import { ref, computed } from 'vue'
import AppLayout from '@/Layouts/AppLayout.vue'
import Button from '@/Components/UI/Button.vue'
import Badge from '@/Components/UI/Badge.vue'
import Select from '@/Components/UI/Select.vue'
import Modal from '@/Components/UI/Modal.vue'
import { Head, useForm, router, Link } from '@inertiajs/vue3'
import {
  PaperAirplaneIcon, BanknotesIcon, XCircleIcon,
  ArrowDownTrayIcon, DocumentArrowDownIcon, XMarkIcon,
} from '@heroicons/vue/24/outline'

const props = defineProps({
  facture:           Object,
  tarifications:     Array,
  canCancelPaiement: { type: Boolean, default: false },
})

const solde = computed(() => Math.max(0, (props.facture.montant_du ?? 0) - (props.facture.montant_paye ?? 0)))
const paiementsValides = computed(() => (props.facture.paiements ?? []).filter(p => p.statut !== 'annule'))

// ─── Workflow: Émettre ────────────────────────────────────────────────────────
const emitFacture = () => {
  router.post(route('factures.emit', props.facture.id))
}

// ─── Workflow: Annuler facture ────────────────────────────────────────────────
const cancelFacture = () => {
  if (!confirm('Annuler cette facture ? Cette action est irréversible.')) return
  router.post(route('factures.cancel', props.facture.id))
}

// ─── Annuler paiement ─────────────────────────────────────────────────────────
const cancelPaiement = (p) => {
  if (!confirm(`Annuler le paiement de ${formatMoney(p.montant)} ? Cette action est irréversible.`)) return
  router.post(route('factures.paiements.annuler', [props.facture.id, p.id]))
}

// ─── Paiement ─────────────────────────────────────────────────────────────────
const showPaiement = ref(false)

const paiementForm = useForm({
  montant:            '',
  mode:               'cash',
  date_paiement:      new Date().toISOString().substring(0, 10),
  reference_externe:  '',
  notes:              '',
})

const openPaiement  = () => { paiementForm.reset(); paiementForm.mode = 'cash'; paiementForm.date_paiement = new Date().toISOString().substring(0, 10); showPaiement.value = true }
const closePaiement = () => { showPaiement.value = false; paiementForm.clearErrors() }

const submitPaiement = () => {
  paiementForm.post(route('factures.paiements.store', props.facture.id), {
    onSuccess: closePaiement,
  })
}

// ─── Helpers ─────────────────────────────────────────────────────────────────
const formatDate = (d) => {
  if (!d) return '—'
  return new Date(d).toLocaleDateString('fr-FR', { day: '2-digit', month: 'long', year: 'numeric' })
}

const formatMoney = (v) => {
  if (v === null || v === undefined) return '—'
  return new Intl.NumberFormat('fr-CM', { style: 'currency', currency: 'XAF', maximumFractionDigits: 0 }).format(v)
}

const modePaiementLabel = (m) => ({
  cash: 'Espèces', mobile_money: 'Mobile Money', carte: 'Carte', virement: 'Virement', cheque: 'Chèque',
}[m] || m)

const factureStatutLabel   = (s) => ({
  brouillon: 'Brouillon', emise: 'Émise', partielle: 'Partielle', payee: 'Payée', annulee: 'Annulée',
}[s] || s)
const factureStatutVariant = (s) => ({
  brouillon: 'default', emise: 'primary', partielle: 'warning', payee: 'success', annulee: 'danger',
}[s] || 'default')
</script>
