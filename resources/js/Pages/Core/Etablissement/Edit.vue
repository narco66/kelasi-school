<template>
  <Head title="Établissement" />
  <AppLayout title="Établissement">
    <div class="p-6 max-w-4xl mx-auto space-y-6">
      <div>
        <h1 class="text-xl font-bold text-gray-900 dark:text-white">Profil de l'établissement</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Informations institutionnelles et paramètres généraux</p>
      </div>

      <form @submit.prevent="submit">
        <!-- Identité -->
        <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-6 space-y-6">
          <h2 class="text-base font-semibold text-gray-900 dark:text-white flex items-center gap-2">
            <BuildingLibraryIcon class="w-5 h-5 text-primary-500" />
            Identité de l'établissement
          </h2>

          <!-- Logo upload -->
          <div class="flex items-center gap-6">
            <div class="w-20 h-20 rounded-xl border-2 border-dashed border-gray-300 dark:border-gray-600 flex items-center justify-center bg-gray-50 dark:bg-gray-800 overflow-hidden">
              <img v-if="logoPreview" :src="logoPreview" alt="Logo" class="w-full h-full object-cover" />
              <BuildingLibraryIcon v-else class="w-8 h-8 text-gray-400" />
            </div>
            <div>
              <label class="cursor-pointer">
                <span class="inline-flex items-center gap-2 px-3 py-1.5 text-sm font-medium rounded-lg border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors">
                  <ArrowUpTrayIcon class="w-4 h-4" />
                  Changer le logo
                </span>
                <input type="file" accept="image/*" class="hidden" @change="handleLogo" />
              </label>
              <p class="text-xs text-gray-400 mt-1.5">PNG, JPG jusqu'à 2 Mo</p>
            </div>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <Input v-model="form.nom" label="Nom de l'établissement" required :error="form.errors.nom" />
            <Input v-model="form.sigle" label="Sigle" placeholder="ex: EK" :error="form.errors.sigle" />
          </div>

          <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <Input v-model="form.telephone" label="Téléphone" placeholder="+243 81 000 0000" :error="form.errors.telephone" />
            <Input v-model="form.email" type="email" label="Email" :error="form.errors.email" />
            <Input v-model="form.devise" label="Devise" placeholder="XAF" :error="form.errors.devise" />
          </div>
        </div>

        <!-- Adresse -->
        <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-6 space-y-4 mt-4">
          <h2 class="text-base font-semibold text-gray-900 dark:text-white flex items-center gap-2">
            <MapPinIcon class="w-5 h-5 text-primary-500" />
            Localisation
          </h2>
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <Input v-model="form.ville" label="Ville" :error="form.errors.ville" />
            <Input v-model="form.pays" label="Pays" :error="form.errors.pays" />
          </div>
          <div>
            <label class="text-sm font-medium text-gray-700 dark:text-gray-300 block mb-1.5">Adresse complète</label>
            <textarea
              v-model="form.adresse"
              rows="2"
              class="w-full px-3 py-2 text-sm rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent resize-none"
              placeholder="Avenue des Écoles, N°12"
            />
          </div>
        </div>

        <!-- Signataires -->
        <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-6 space-y-4 mt-4">
          <h2 class="text-base font-semibold text-gray-900 dark:text-white flex items-center gap-2">
            <PencilIcon class="w-5 h-5 text-primary-500" />
            Signataires officiels
          </h2>
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <Input v-model="form.signataire_direction" label="Nom du directeur" :error="form.errors.signataire_direction" />
            <Input v-model="form.signataire_titre" label="Titre / Fonction" placeholder="Directeur Général" :error="form.errors.signataire_titre" />
          </div>
        </div>

        <!-- Save -->
        <div class="flex justify-end mt-4">
          <Button type="submit" :loading="form.processing">
            <CheckIcon class="w-4 h-4" />
            Enregistrer les modifications
          </Button>
        </div>
      </form>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref } from 'vue'
import AppLayout from '@/Layouts/AppLayout.vue'
import Button from '@/Components/UI/Button.vue'
import Input from '@/Components/UI/Input.vue'
import { Head, useForm } from '@inertiajs/vue3'
import {
  BuildingLibraryIcon, ArrowUpTrayIcon, MapPinIcon,
  PencilIcon, CheckIcon,
} from '@heroicons/vue/24/outline'

const props = defineProps({ etablissement: Object })

const logoPreview = ref(
  props.etablissement?.logo_path ? `/storage/${props.etablissement.logo_path}` : null
)

const form = useForm({
  nom:                  props.etablissement?.nom || '',
  sigle:                props.etablissement?.sigle || '',
  adresse:              props.etablissement?.adresse || '',
  ville:                props.etablissement?.ville || '',
  pays:                 props.etablissement?.pays || 'RDC',
  telephone:            props.etablissement?.telephone || '',
  email:                props.etablissement?.email || '',
  devise:               props.etablissement?.devise || 'XAF',
  signataire_direction: props.etablissement?.signataire_direction || '',
  signataire_titre:     props.etablissement?.signataire_titre || '',
  logo:                 null,
})

const handleLogo = (e) => {
  const file = e.target.files[0]
  if (!file) return
  form.logo = file
  logoPreview.value = URL.createObjectURL(file)
}

const submit = () => {
  form.patch(route('parametrage.etablissement.update'), {
    forceFormData: true,
  })
}
</script>
