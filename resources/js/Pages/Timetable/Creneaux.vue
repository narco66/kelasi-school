<template>
  <Head title="Créneaux horaires" />
  <AppLayout title="Créneaux horaires">
    <div class="p-6 space-y-6 max-w-3xl">

      <!-- Header -->
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-xl font-bold text-gray-900 dark:text-white">Créneaux horaires</h1>
          <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
            {{ anneeActive ? `Année ${anneeActive.code}` : '—' }}
            · {{ creneaux.length }} créneau(x)
          </p>
        </div>
        <Button @click="openCreate">
          <PlusIcon class="w-4 h-4" />
          Nouveau créneau
        </Button>
      </div>

      <!-- Group by day -->
      <div class="space-y-6">
        <div v-for="day in days" :key="day.num">
          <h3 class="text-sm font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-2 flex items-center gap-2">
            <CalendarDaysIcon class="w-4 h-4" />
            {{ day.label }}
            <span class="font-normal normal-case text-xs bg-gray-100 dark:bg-gray-800 px-1.5 py-0.5 rounded">
              {{ creneauxByDay[day.num]?.length ?? 0 }} créneau(x)
            </span>
          </h3>

          <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 overflow-hidden">
            <div v-if="!creneauxByDay[day.num]?.length" class="px-6 py-4 text-sm text-gray-400 italic">
              Aucun créneau pour ce jour
            </div>
            <table v-else class="w-full text-sm">
              <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                <tr
                  v-for="c in creneauxByDay[day.num]"
                  :key="c.id"
                  class="hover:bg-gray-50 dark:hover:bg-gray-800/30"
                >
                  <td class="px-6 py-3 font-mono text-gray-700 dark:text-gray-300">
                    {{ c.heure_debut.slice(0, 5) }} – {{ c.heure_fin.slice(0, 5) }}
                  </td>
                  <td class="px-6 py-3 text-gray-500 dark:text-gray-400">
                    {{ c.libelle || '—' }}
                  </td>
                  <td class="px-6 py-3 text-right">
                    <div class="flex items-center justify-end gap-1">
                      <button @click="openEdit(c)" class="p-1.5 rounded-lg text-gray-400 hover:bg-blue-50 dark:hover:bg-blue-900/20 hover:text-blue-600 transition-colors">
                        <PencilIcon class="w-4 h-4" />
                      </button>
                      <button @click="deleteCreneau(c)" class="p-1.5 rounded-lg text-gray-400 hover:bg-red-50 dark:hover:bg-red-900/20 hover:text-red-600 transition-colors">
                        <TrashIcon class="w-4 h-4" />
                      </button>
                    </div>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- No creneaux at all -->
      <div v-if="creneaux.length === 0" class="text-center py-16 text-sm text-gray-400">
        <CalendarDaysIcon class="w-12 h-12 text-gray-200 dark:text-gray-700 mx-auto mb-3" />
        <p class="mb-3">Aucun créneau horaire défini</p>
        <Button size="sm" @click="openCreate">
          <PlusIcon class="w-4 h-4" />
          Créer le premier créneau
        </Button>
      </div>
    </div>

    <!-- Modal: Create / Edit -->
    <Modal :show="showModal" :title="editingId ? 'Modifier le créneau' : 'Nouveau créneau'" max-width="sm" @close="closeModal">
      <form @submit.prevent="submitForm" class="space-y-4">
        <Select v-model="form.jour_semaine" label="Jour" required :error="form.errors.jour_semaine" placeholder="Choisir un jour">
          <option value="1">Lundi</option>
          <option value="2">Mardi</option>
          <option value="3">Mercredi</option>
          <option value="4">Jeudi</option>
          <option value="5">Vendredi</option>
          <option value="6">Samedi</option>
        </Select>
        <div class="grid grid-cols-2 gap-3">
          <Input v-model="form.heure_debut" type="time" label="Heure début" required :error="form.errors.heure_debut" />
          <Input v-model="form.heure_fin" type="time" label="Heure fin" required :error="form.errors.heure_fin" />
        </div>
        <Input v-model="form.libelle" label="Libellé (optionnel)" placeholder="Ex : 8h-9h" :error="form.errors.libelle" />
      </form>
      <template #footer>
        <Button variant="secondary" @click="closeModal">Annuler</Button>
        <Button @click="submitForm" :loading="form.processing">
          <CheckIcon class="w-4 h-4" />
          {{ editingId ? 'Enregistrer' : 'Créer' }}
        </Button>
      </template>
    </Modal>

  </AppLayout>
</template>

<script setup>
import { computed, ref } from 'vue'
import AppLayout from '@/Layouts/AppLayout.vue'
import Button from '@/Components/UI/Button.vue'
import Input from '@/Components/UI/Input.vue'
import Select from '@/Components/UI/Select.vue'
import Modal from '@/Components/UI/Modal.vue'
import { Head, useForm, router } from '@inertiajs/vue3'
import {
  PlusIcon, PencilIcon, TrashIcon,
  CalendarDaysIcon, CheckIcon,
} from '@heroicons/vue/24/outline'

const props = defineProps({
  creneaux:    Array,
  anneeActive: Object,
})

const dayList = [
  { num: 1, label: 'Lundi' },
  { num: 2, label: 'Mardi' },
  { num: 3, label: 'Mercredi' },
  { num: 4, label: 'Jeudi' },
  { num: 5, label: 'Vendredi' },
  { num: 6, label: 'Samedi' },
]

const days = computed(() => {
  const presentNums = new Set(props.creneaux.map(c => c.jour_semaine))
  return dayList.filter(d => presentNums.has(d.num) || true) // always show all days
})

const creneauxByDay = computed(() => {
  const g = {}
  for (const c of props.creneaux) {
    if (!g[c.jour_semaine]) g[c.jour_semaine] = []
    g[c.jour_semaine].push(c)
  }
  return g
})

// ── Modal ─────────────────────────────────────────────────────────────────────
const showModal = ref(false)
const editingId = ref(null)

const form = useForm({
  jour_semaine: '',
  heure_debut:  '',
  heure_fin:    '',
  libelle:      '',
})

const openCreate = () => {
  form.reset()
  editingId.value = null
  showModal.value = true
}

const openEdit = (c) => {
  form.jour_semaine = String(c.jour_semaine)
  form.heure_debut  = c.heure_debut.slice(0, 5)
  form.heure_fin    = c.heure_fin.slice(0, 5)
  form.libelle      = c.libelle ?? ''
  editingId.value   = c.id
  showModal.value   = true
}

const closeModal = () => {
  showModal.value = false
  form.clearErrors()
}

const submitForm = () => {
  if (editingId.value) {
    form.patch(route('parametrage.creneaux.update', editingId.value), { onSuccess: closeModal })
  } else {
    form.post(route('parametrage.creneaux.store'), { onSuccess: closeModal })
  }
}

const deleteCreneau = (c) => {
  if (!confirm(`Supprimer le créneau ${c.heure_debut.slice(0, 5)}–${c.heure_fin.slice(0, 5)} ?`)) return
  router.delete(route('parametrage.creneaux.destroy', c.id))
}
</script>
