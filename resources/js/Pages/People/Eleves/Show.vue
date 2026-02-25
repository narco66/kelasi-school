<template>
  <Head :title="`${eleve.prenom} ${eleve.nom}`" />
  <AppLayout :title="`${eleve.prenom} ${eleve.nom}`">
    <div class="p-6 space-y-6 max-w-5xl mx-auto">

      <!-- Header card -->
      <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-6">
        <div class="flex items-start gap-5">
          <!-- Photo -->
          <div class="relative shrink-0">
            <div class="w-20 h-20 rounded-2xl overflow-hidden bg-primary-100 dark:bg-primary-900 flex items-center justify-center">
              <img v-if="eleve.photo_path" :src="`/storage/${eleve.photo_path}`" :alt="eleve.nom" class="w-full h-full object-cover" />
              <span v-else class="text-2xl font-bold text-primary-700 dark:text-primary-300">
                {{ eleve.prenom[0] }}{{ eleve.nom[0] }}
              </span>
            </div>
            <label class="absolute -bottom-1 -right-1 w-7 h-7 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-full flex items-center justify-center cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
              <CameraIcon class="w-3.5 h-3.5 text-gray-500" />
              <input type="file" accept="image/*" class="hidden" @change="uploadPhoto" />
            </label>
          </div>

          <!-- Info -->
          <div class="flex-1 min-w-0">
            <div class="flex items-start justify-between gap-4">
              <div>
                <h1 class="text-xl font-bold text-gray-900 dark:text-white">
                  {{ eleve.prenom }} {{ eleve.nom }}
                </h1>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5 flex items-center gap-2">
                  <span class="font-mono text-xs bg-gray-100 dark:bg-gray-800 px-2 py-0.5 rounded">{{ eleve.matricule }}</span>
                  <span>·</span>
                  <span>{{ eleve.sexe === 'M' ? 'Garçon' : 'Fille' }}</span>
                  <span v-if="eleve.date_naissance">· {{ formatDate(eleve.date_naissance) }}</span>
                </p>
              </div>
              <Badge :variant="statutVariant(eleve.statut)" class="shrink-0">{{ statutLabel(eleve.statut) }}</Badge>
            </div>
            <div v-if="inscriptionActive" class="mt-3 inline-flex items-center gap-2 px-3 py-1.5 bg-primary-50 dark:bg-primary-900/30 rounded-lg">
              <AcademicCapIcon class="w-4 h-4 text-primary-600 dark:text-primary-400" />
              <span class="text-sm font-medium text-primary-700 dark:text-primary-300">
                {{ inscriptionActive.classe?.libelle }}
              </span>
              <span class="text-xs text-primary-500">· {{ inscriptionActive.annee_scolaire?.code }}</span>
            </div>
          </div>
        </div>
      </div>

      <!-- Tabs -->
      <div class="border-b border-gray-200 dark:border-gray-800">
        <nav class="flex gap-6">
          <button
            v-for="tab in tabs"
            :key="tab.id"
            @click="activeTab = tab.id"
            class="pb-3 text-sm font-medium border-b-2 transition-colors"
            :class="activeTab === tab.id
              ? 'border-primary-600 text-primary-600 dark:text-primary-400'
              : 'border-transparent text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300'"
          >
            {{ tab.label }}
          </button>
        </nav>
      </div>

      <!-- ─── Tab: Informations ─────────────────────────────────────────── -->
      <div v-if="activeTab === 'infos'">
        <form @submit.prevent="saveInfos" class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 divide-y divide-gray-100 dark:divide-gray-800">

          <!-- État civil -->
          <div class="p-6 space-y-4">
            <h2 class="text-xs font-semibold text-gray-400 dark:text-gray-500 uppercase tracking-wider">État civil</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <Input v-model="infoForm.prenom" label="Prénom" required :error="infoForm.errors.prenom" />
              <Input v-model="infoForm.nom" label="Nom" required :error="infoForm.errors.nom" />
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
              <Select v-model="infoForm.sexe" label="Sexe" required :error="infoForm.errors.sexe" placeholder="Choisir">
                <option value="M">Masculin</option>
                <option value="F">Féminin</option>
              </Select>
              <Input v-model="infoForm.date_naissance" type="date" label="Date de naissance" :error="infoForm.errors.date_naissance" />
              <Select v-model="infoForm.statut" label="Statut" :error="infoForm.errors.statut">
                <option value="inscrit">Inscrit</option>
                <option value="transfere">Transféré</option>
                <option value="sorti">Sorti</option>
              </Select>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <Input v-model="infoForm.lieu_naissance" label="Lieu de naissance" :error="infoForm.errors.lieu_naissance" />
              <Input v-model="infoForm.nationalite" label="Nationalité" :error="infoForm.errors.nationalite" />
            </div>
          </div>

          <!-- Adresse & localisation -->
          <div class="p-6 space-y-4">
            <h2 class="text-xs font-semibold text-gray-400 dark:text-gray-500 uppercase tracking-wider">Adresse &amp; localisation</h2>
            <div>
              <label class="text-sm font-medium text-gray-700 dark:text-gray-300 block mb-1.5">Adresse</label>
              <textarea v-model="infoForm.adresse" rows="2"
                class="w-full px-3 py-2 text-sm rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-primary-500 resize-none"
              />
            </div>
            <Input v-model="infoForm.geolocalisation" label="Géolocalisation" placeholder="ex: -4.3217, 15.3222" :error="infoForm.errors.geolocalisation" />
          </div>

          <!-- Informations médicales -->
          <div class="p-6 space-y-4">
            <h2 class="text-xs font-semibold text-gray-400 dark:text-gray-500 uppercase tracking-wider">Informations médicales</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
              <Select v-model="infoForm.groupe_sanguin" label="Groupe sanguin" :error="infoForm.errors.groupe_sanguin" placeholder="—">
                <option value="A+">A+</option>
                <option value="A-">A-</option>
                <option value="B+">B+</option>
                <option value="B-">B-</option>
                <option value="AB+">AB+</option>
                <option value="AB-">AB-</option>
                <option value="O+">O+</option>
                <option value="O-">O-</option>
              </Select>
            </div>
            <div>
              <label class="text-sm font-medium text-gray-700 dark:text-gray-300 block mb-1.5">Allergies</label>
              <textarea v-model="infoForm.allergies" rows="2" placeholder="Lister les allergies connues..."
                class="w-full px-3 py-2 text-sm rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-primary-500 resize-none"
              />
            </div>
            <div>
              <label class="text-sm font-medium text-gray-700 dark:text-gray-300 block mb-1.5">Handicap / Besoins spéciaux</label>
              <textarea v-model="infoForm.handicap" rows="2" placeholder="Décrire les besoins particuliers..."
                class="w-full px-3 py-2 text-sm rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-primary-500 resize-none"
              />
            </div>
            <div>
              <label class="text-sm font-medium text-gray-700 dark:text-gray-300 block mb-1.5">Notes médicales</label>
              <textarea v-model="infoForm.notes_medicales" rows="2" placeholder="Informations médicales complémentaires..."
                class="w-full px-3 py-2 text-sm rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-primary-500 resize-none"
              />
            </div>
          </div>

          <!-- Actions -->
          <div class="px-6 py-4 flex justify-end">
            <Button type="submit" :loading="infoForm.processing">
              <CheckIcon class="w-4 h-4" />
              Enregistrer
            </Button>
          </div>
        </form>
      </div>

      <!-- ─── Tab: Parents / Tuteurs ────────────────────────────────────── -->
      <div v-if="activeTab === 'parents'" class="space-y-4">
        <!-- Linked parents -->
        <div v-if="eleve.parents?.length" class="space-y-3">
          <div
            v-for="p in eleve.parents"
            :key="p.id"
            class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-4 flex items-center gap-4"
          >
            <div class="w-10 h-10 rounded-full bg-purple-100 dark:bg-purple-900/30 flex items-center justify-center shrink-0">
              <UserIcon class="w-5 h-5 text-purple-600 dark:text-purple-400" />
            </div>
            <div class="flex-1 min-w-0">
              <p class="font-semibold text-gray-900 dark:text-white">{{ p.prenom }} {{ p.nom }}</p>
              <div class="flex items-center gap-2 mt-0.5">
                <Badge variant="default" class="text-xs">{{ lienLabel(p.pivot?.lien) }}</Badge>
                <Badge v-if="p.pivot?.est_principal" variant="primary" class="text-xs">Principal</Badge>
                <span class="text-xs text-gray-400">{{ p.telephone || '—' }}</span>
              </div>
            </div>
            <button
              @click="unlinkParent(p)"
              class="p-1.5 rounded-lg text-gray-400 hover:bg-red-50 dark:hover:bg-red-900/20 hover:text-red-500 transition-colors"
              title="Supprimer le lien"
            >
              <XMarkIcon class="w-4 h-4" />
            </button>
          </div>
        </div>

        <!-- Empty state -->
        <div v-else class="bg-white dark:bg-gray-900 rounded-xl border border-dashed border-gray-300 dark:border-gray-700 p-8 text-center">
          <UsersIcon class="w-10 h-10 text-gray-300 dark:text-gray-700 mx-auto mb-3" />
          <p class="text-sm text-gray-500 dark:text-gray-400">Aucun parent/tuteur lié à cet élève</p>
        </div>

        <!-- Link parent form -->
        <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-5">
          <h3 class="text-sm font-semibold text-gray-900 dark:text-white mb-4">Lier un parent / tuteur</h3>
          <form @submit.prevent="linkParent" class="space-y-3">
            <Select v-model="parentForm.parent_id" label="Sélectionner un parent" required :error="parentForm.errors.parent_id" placeholder="Choisir un parent existant">
              <option v-for="p in availableParents" :key="p.id" :value="p.id">
                {{ p.prenom }} {{ p.nom }} {{ p.telephone ? `· ${p.telephone}` : '' }}
              </option>
            </Select>
            <div class="grid grid-cols-2 gap-4">
              <Select v-model="parentForm.lien" label="Lien de parenté" required :error="parentForm.errors.lien">
                <option value="pere">Père</option>
                <option value="mere">Mère</option>
                <option value="tuteur">Tuteur légal</option>
                <option value="autre">Autre</option>
              </Select>
              <div class="flex flex-col gap-2 justify-end pb-1">
                <label class="flex items-center gap-2 cursor-pointer">
                  <input v-model="parentForm.est_principal" type="checkbox" class="rounded border-gray-300 text-primary-600 focus:ring-primary-500" />
                  <span class="text-sm text-gray-700 dark:text-gray-300">Contact principal</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer">
                  <input v-model="parentForm.peut_consulter" type="checkbox" class="rounded border-gray-300 text-primary-600 focus:ring-primary-500" />
                  <span class="text-sm text-gray-700 dark:text-gray-300">Peut consulter le portail</span>
                </label>
              </div>
            </div>
            <div class="flex justify-end">
              <Button type="submit" :loading="parentForm.processing" variant="secondary">
                <LinkIcon class="w-4 h-4" />
                Lier ce parent
              </Button>
            </div>
          </form>
        </div>

        <div class="text-center">
          <Link :href="route('parents.index')" class="text-sm text-primary-600 dark:text-primary-400 hover:underline">
            Gérer tous les parents →
          </Link>
        </div>
      </div>

      <!-- ─── Tab: Compte d'accès ──────────────────────────────────────── -->
      <div v-if="activeTab === 'compte'">
        <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-6 space-y-4">
          <h2 class="text-sm font-semibold text-gray-900 dark:text-white">Compte utilisateur</h2>

          <!-- Already has account -->
          <div v-if="eleve.user_id" class="flex items-center gap-3 p-4 bg-green-50 dark:bg-green-900/20 rounded-xl border border-green-200 dark:border-green-800">
            <CheckCircleIcon class="w-5 h-5 text-green-500 shrink-0" />
            <div>
              <p class="text-sm font-medium text-green-800 dark:text-green-300">Compte actif</p>
              <p class="text-xs text-green-600 dark:text-green-400 mt-0.5">Cet élève dispose d'un accès au portail élève.</p>
            </div>
          </div>

          <!-- No account yet -->
          <template v-else>
            <p class="text-sm text-gray-500 dark:text-gray-400">
              Cet élève n'a pas encore de compte. Saisissez son email pour créer un accès au portail.
            </p>
            <form @submit.prevent="createEleveAccount" class="space-y-3">
              <Input v-model="accountForm.email" type="email" label="Email" required
                placeholder="email@exemple.com"
                :error="accountForm.errors.email"
              />
              <div class="flex justify-end">
                <Button type="submit" :loading="accountForm.processing">
                  <UserPlusIcon class="w-4 h-4" />
                  Créer le compte
                </Button>
              </div>
            </form>
            <p class="text-xs text-gray-400">Le mot de passe provisoire sera : <span class="font-mono font-medium">Kelasi2025!</span></p>
          </template>
        </div>
      </div>

      <!-- ─── Tab: Scolarité / Inscriptions ─────────────────────────────── -->
      <div v-if="activeTab === 'scolarite'" class="space-y-4">
        <!-- Add inscription -->
        <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-5">
          <h3 class="text-sm font-semibold text-gray-900 dark:text-white mb-4">Nouvelle inscription</h3>
          <form @submit.prevent="addInscription" class="space-y-3">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
              <Select v-model="inscForm.annee_scolaire_id" label="Année scolaire" required :error="inscForm.errors.annee_scolaire_id" placeholder="Choisir">
                <option v-for="a in annees" :key="a.id" :value="a.id">{{ a.code }}</option>
              </Select>
              <Select v-model="inscForm.classe_id" label="Classe" required :error="inscForm.errors.classe_id" placeholder="Choisir">
                <option v-for="c in classes" :key="c.id" :value="c.id">{{ c.libelle }}</option>
              </Select>
              <Input v-model="inscForm.date_inscription" type="date" label="Date d'inscription" required :error="inscForm.errors.date_inscription" />
            </div>
            <div>
              <label class="text-sm font-medium text-gray-700 dark:text-gray-300 block mb-1.5">Observations</label>
              <input v-model="inscForm.observations" type="text" placeholder="Optionnel"
                class="w-full px-3 py-2 text-sm rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-primary-500"
              />
            </div>
            <div class="flex justify-end">
              <Button type="submit" :loading="inscForm.processing">
                <PlusIcon class="w-4 h-4" />
                Inscrire
              </Button>
            </div>
          </form>
        </div>

        <!-- History -->
        <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">
          <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-800">
            <h3 class="text-sm font-semibold text-gray-900 dark:text-white">Historique des inscriptions</h3>
          </div>
          <table class="w-full text-sm">
            <thead>
              <tr class="border-b border-gray-200 dark:border-gray-800">
                <th class="text-left px-6 py-3 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Année</th>
                <th class="text-left px-6 py-3 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Classe</th>
                <th class="text-left px-6 py-3 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">N° ordre</th>
                <th class="text-left px-6 py-3 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Date</th>
                <th class="text-left px-6 py-3 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Statut</th>
                <th class="text-right px-6 py-3 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
              <tr v-if="!eleve.inscriptions?.length">
                <td colspan="6" class="px-6 py-8 text-center text-sm text-gray-400">Aucune inscription enregistrée</td>
              </tr>
              <tr
                v-for="insc in eleve.inscriptions"
                :key="insc.id"
                class="hover:bg-gray-50 dark:hover:bg-gray-800/50"
              >
                <td class="px-6 py-3 text-gray-700 dark:text-gray-300">{{ insc.annee_scolaire?.code }}</td>
                <td class="px-6 py-3 font-medium text-gray-900 dark:text-white">
                  {{ insc.classe?.libelle }}
                  <span v-if="insc.classe?.niveau" class="text-xs text-gray-400"> · {{ insc.classe.niveau.libelle }}</span>
                </td>
                <td class="px-6 py-3 font-mono text-xs text-gray-500">{{ insc.numero_ordre || '—' }}</td>
                <td class="px-6 py-3 text-gray-500 dark:text-gray-400">{{ formatDate(insc.date_inscription) }}</td>
                <td class="px-6 py-3">
                  <Badge :variant="inscStatutVariant(insc.statut)">{{ inscStatutLabel(insc.statut) }}</Badge>
                </td>
                <td class="px-6 py-3 text-right">
                  <button
                    v-if="insc.statut === 'active'"
                    @click="cancelInscription(insc)"
                    class="text-xs text-red-500 hover:underline"
                  >Annuler</button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

    </div>
  </AppLayout>
</template>

<script setup>
import { ref, computed } from 'vue'
import AppLayout from '@/Layouts/AppLayout.vue'
import Button from '@/Components/UI/Button.vue'
import Badge from '@/Components/UI/Badge.vue'
import Input from '@/Components/UI/Input.vue'
import Select from '@/Components/UI/Select.vue'
import { Head, useForm, router, Link } from '@inertiajs/vue3'
import {
  CameraIcon, CheckIcon, UserIcon, UsersIcon, XMarkIcon,
  AcademicCapIcon, LinkIcon, PlusIcon, CheckCircleIcon, UserPlusIcon,
} from '@heroicons/vue/24/outline'

const props = defineProps({
  eleve:       Object,
  annees:      Array,
  anneeActive: Object,
  classes:     Array,
  allParents:  Array,
})

const activeTab = ref('infos')

const tabs = [
  { id: 'infos',     label: 'Informations' },
  { id: 'parents',   label: 'Parents / Tuteurs' },
  { id: 'scolarite', label: 'Scolarité' },
  { id: 'compte',    label: 'Compte d\'accès' },
]

// Computed
const inscriptionActive = computed(() =>
  props.eleve.inscriptions?.find(i => i.statut === 'active')
)

const linkedParentIds = computed(() => props.eleve.parents?.map(p => p.id) || [])

const availableParents = computed(() =>
  props.allParents.filter(p => !linkedParentIds.value.includes(p.id))
)

// ─── Forms ────────────────────────────────────────────────────────────────────

const infoForm = useForm({
  prenom:          props.eleve.prenom,
  nom:             props.eleve.nom,
  sexe:            props.eleve.sexe,
  statut:          props.eleve.statut,
  date_naissance:  props.eleve.date_naissance ? props.eleve.date_naissance.substring(0, 10) : '',
  lieu_naissance:  props.eleve.lieu_naissance  || '',
  nationalite:     props.eleve.nationalite     || '',
  adresse:         props.eleve.adresse         || '',
  geolocalisation: props.eleve.geolocalisation || '',
  groupe_sanguin:  props.eleve.groupe_sanguin  || '',
  allergies:       props.eleve.allergies       || '',
  handicap:        props.eleve.handicap        || '',
  notes_medicales: props.eleve.notes_medicales || '',
})

const parentForm = useForm({
  parent_id:      '',
  lien:           'pere',
  est_principal:  false,
  peut_consulter: true,
})

const inscForm = useForm({
  annee_scolaire_id: props.anneeActive?.id || '',
  classe_id:         '',
  date_inscription:  new Date().toISOString().substring(0, 10),
  observations:      '',
})

const photoForm = useForm({ photo: null })

const accountForm = useForm({ email: '' })

// ─── Actions ──────────────────────────────────────────────────────────────────

const saveInfos = () => {
  infoForm.patch(route('eleves.update', props.eleve.id))
}

const uploadPhoto = (e) => {
  const file = e.target.files[0]
  if (!file) return
  const fd = new FormData()
  fd.append('photo', file)
  router.post(route('eleves.photo', props.eleve.id), fd, { forceFormData: true })
}

const linkParent = () => {
  parentForm.post(route('eleves.parents.link', props.eleve.id), {
    onSuccess: () => { parentForm.reset(); parentForm.lien = 'pere'; parentForm.peut_consulter = true }
  })
}

const unlinkParent = (parent) => {
  if (!confirm(`Supprimer le lien avec ${parent.prenom} ${parent.nom} ?`)) return
  router.delete(route('eleves.parents.unlink', { eleve: props.eleve.id, parent: parent.id }))
}

const addInscription = () => {
  inscForm.post(route('eleves.inscriptions.store', props.eleve.id), {
    onSuccess: () => { inscForm.classe_id = ''; inscForm.observations = '' }
  })
}

const cancelInscription = (insc) => {
  if (!confirm('Annuler cette inscription ?')) return
  router.post(route('eleves.inscriptions.cancel', { eleve: props.eleve.id, inscription: insc.id }))
}

const createEleveAccount = () => {
  accountForm.post(route('eleves.creer-compte', props.eleve.id), {
    onSuccess: () => accountForm.reset(),
  })
}

// ─── Helpers ──────────────────────────────────────────────────────────────────

const formatDate = (d) => {
  if (!d) return '—'
  return new Date(d).toLocaleDateString('fr-FR', { day: '2-digit', month: 'long', year: 'numeric' })
}

const statutLabel = (s) => ({ inscrit: 'Inscrit', transfere: 'Transféré', sorti: 'Sorti', diplome: 'Diplômé' }[s] || s)
const statutVariant = (s) => ({ inscrit: 'success', transfere: 'warning', sorti: 'default', diplome: 'primary' }[s] || 'default')

const inscStatutLabel = (s) => ({ active: 'Active', annulee: 'Annulée', cloturee: 'Clôturée' }[s] || s)
const inscStatutVariant = (s) => ({ active: 'success', annulee: 'danger', cloturee: 'default' }[s] || 'default')

const lienLabel = (l) => ({ pere: 'Père', mere: 'Mère', tuteur: 'Tuteur légal', autre: 'Autre' }[l] || l)
</script>
