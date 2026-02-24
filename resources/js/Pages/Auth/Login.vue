<template>
  <Head title="Connexion" />

  <div class="min-h-screen flex items-center justify-center bg-gradient-to-br from-primary-950 via-primary-900 to-gray-900 p-4">
    <!-- Background decoration -->
    <div class="absolute inset-0 overflow-hidden pointer-events-none">
      <div class="absolute -top-40 -right-40 w-96 h-96 bg-primary-500/10 rounded-full blur-3xl"></div>
      <div class="absolute -bottom-40 -left-40 w-96 h-96 bg-primary-700/10 rounded-full blur-3xl"></div>
    </div>

    <div class="relative w-full max-w-sm">
      <!-- Logo -->
      <div class="text-center mb-8">
        <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-primary-600 text-white text-2xl font-bold shadow-xl mb-4">
          K
        </div>
        <h1 class="text-2xl font-bold text-white">Kelasi School</h1>
        <p class="text-primary-300 text-sm mt-1">Système de gestion scolaire</p>
      </div>

      <!-- Card -->
      <div class="bg-white/10 backdrop-blur-md border border-white/20 rounded-2xl p-8 shadow-2xl">
        <h2 class="text-lg font-semibold text-white mb-6">Connexion</h2>

        <form @submit.prevent="submit" class="space-y-4">
          <!-- Email -->
          <div>
            <label class="text-sm font-medium text-primary-200 mb-1.5 block">Email</label>
            <input
              v-model="form.email"
              type="email"
              autocomplete="email"
              required
              class="w-full px-4 py-2.5 rounded-xl bg-white/10 border border-white/20 text-white placeholder-white/40 focus:outline-none focus:ring-2 focus:ring-primary-400 focus:border-transparent transition-colors text-sm"
              placeholder="admin@kelasi.school"
            />
            <p v-if="form.errors.email" class="text-red-400 text-xs mt-1">{{ form.errors.email }}</p>
          </div>

          <!-- Password -->
          <div>
            <label class="text-sm font-medium text-primary-200 mb-1.5 block">Mot de passe</label>
            <input
              v-model="form.password"
              type="password"
              autocomplete="current-password"
              required
              class="w-full px-4 py-2.5 rounded-xl bg-white/10 border border-white/20 text-white placeholder-white/40 focus:outline-none focus:ring-2 focus:ring-primary-400 focus:border-transparent transition-colors text-sm"
              placeholder="••••••••"
            />
          </div>

          <!-- Remember -->
          <div class="flex items-center gap-2">
            <input v-model="form.remember" type="checkbox" id="remember" class="rounded border-white/30 bg-white/10 text-primary-500 focus:ring-primary-400" />
            <label for="remember" class="text-sm text-primary-300">Se souvenir de moi</label>
          </div>

          <!-- Submit -->
          <button
            type="submit"
            :disabled="form.processing"
            class="w-full py-2.5 px-4 bg-primary-600 hover:bg-primary-500 disabled:opacity-50 text-white font-medium rounded-xl transition-colors text-sm flex items-center justify-center gap-2"
          >
            <svg v-if="form.processing" class="animate-spin h-4 w-4" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
            </svg>
            {{ form.processing ? 'Connexion...' : 'Se connecter' }}
          </button>
        </form>

        <!-- Demo credentials -->
        <div class="mt-6 pt-4 border-t border-white/10">
          <p class="text-xs text-center text-primary-400 mb-2">Comptes de démonstration</p>
          <div class="space-y-1">
            <button v-for="demo in demoAccounts" :key="demo.email"
              @click="fillDemo(demo)"
              class="w-full text-left px-3 py-1.5 rounded-lg hover:bg-white/10 transition-colors text-xs text-primary-300 flex items-center justify-between"
            >
              <span>{{ demo.label }}</span>
              <span class="text-primary-500">{{ demo.email }}</span>
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { useForm, Head } from '@inertiajs/vue3'

const form = useForm({
  email: '',
  password: '',
  remember: false,
})

const demoAccounts = [
  { label: 'Super Admin', email: 'admin@kelasi.school' },
  { label: 'Direction', email: 'direction@kelasi.school' },
  { label: 'Enseignant', email: 'prof@kelasi.school' },
  { label: 'Comptable', email: 'comptable@kelasi.school' },
]

const fillDemo = (demo) => {
  form.email = demo.email
  form.password = 'password'
}

const submit = () => {
  form.post(route('login.store'), {
    onFinish: () => form.reset('password'),
  })
}
</script>
