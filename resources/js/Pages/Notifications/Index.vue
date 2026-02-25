<template>
  <Head title="Notifications" />
  <AppLayout title="Notifications">
    <div class="p-6 space-y-6">

      <!-- Header -->
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-xl font-bold text-gray-900 dark:text-white">Notifications</h1>
          <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Toutes vos notifications in-app</p>
        </div>
        <Button v-if="hasUnread" variant="secondary" @click="markAllRead" :loading="marking">
          Tout marquer lu
        </Button>
      </div>

      <!-- List -->
      <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">
        <div v-if="notifications.data.length === 0" class="px-6 py-16 text-center">
          <BellIcon class="w-12 h-12 text-gray-300 dark:text-gray-700 mx-auto mb-3" />
          <p class="text-sm text-gray-500 dark:text-gray-400">Aucune notification</p>
        </div>

        <ul class="divide-y divide-gray-100 dark:divide-gray-800">
          <li
            v-for="n in notifications.data"
            :key="n.id"
            @click="handleClick(n)"
            class="flex items-start gap-4 px-6 py-4 hover:bg-gray-50 dark:hover:bg-gray-800 cursor-pointer transition-colors"
            :class="isUnread(n) ? 'bg-primary-50/30 dark:bg-primary-900/10' : ''"
          >
            <!-- Unread dot -->
            <span
              class="mt-2 w-2 h-2 rounded-full shrink-0"
              :class="isUnread(n) ? 'bg-primary-500' : 'bg-gray-200 dark:bg-gray-700'"
            />

            <div class="flex-1 min-w-0">
              <div class="flex items-start justify-between gap-2">
                <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ n.titre }}</p>
                <span class="text-xs text-gray-400 dark:text-gray-500 shrink-0">{{ timeAgo(n.created_at) }}</span>
              </div>
              <p class="text-sm text-gray-600 dark:text-gray-400 mt-0.5">{{ n.message }}</p>
              <span
                v-if="isUnread(n)"
                class="inline-flex mt-1.5 items-center px-1.5 py-0.5 rounded text-xs font-medium bg-primary-100 text-primary-700 dark:bg-primary-900/30 dark:text-primary-400"
              >
                Non lue
              </span>
            </div>
          </li>
        </ul>

        <!-- Pagination -->
        <div v-if="notifications.last_page > 1" class="flex items-center justify-between px-6 py-4 border-t border-gray-100 dark:border-gray-800">
          <p class="text-sm text-gray-500 dark:text-gray-400">
            Page {{ notifications.current_page }} / {{ notifications.last_page }}
          </p>
          <div class="flex gap-2">
            <Button
              v-if="notifications.prev_page_url"
              variant="secondary" size="sm"
              @click="router.get(notifications.prev_page_url)"
            >
              Précédent
            </Button>
            <Button
              v-if="notifications.next_page_url"
              variant="secondary" size="sm"
              @click="router.get(notifications.next_page_url)"
            >
              Suivant
            </Button>
          </div>
        </div>
      </div>

    </div>
  </AppLayout>
</template>

<script setup>
import { computed, ref } from 'vue'
import { Head, router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import Button from '@/Components/UI/Button.vue'
import { BellIcon } from '@heroicons/vue/24/outline'

const props = defineProps({
  notifications: Object,
})

const marking = ref(false)

const isUnread = (n) => n.statut === 'queued' || n.statut === 'sent'

const hasUnread = computed(() => props.notifications.data.some(isUnread))

const timeAgo = (dateStr) => {
  if (!dateStr) return ''
  const diff = Date.now() - new Date(dateStr).getTime()
  const mins = Math.floor(diff / 60000)
  if (mins < 1) return "À l'instant"
  if (mins < 60) return `il y a ${mins} min`
  const hrs = Math.floor(mins / 60)
  if (hrs < 24) return `il y a ${hrs}h`
  const days = Math.floor(hrs / 24)
  if (days < 30) return `il y a ${days}j`
  return new Date(dateStr).toLocaleDateString('fr-FR', { day: '2-digit', month: 'short', year: 'numeric' })
}

const handleClick = (n) => {
  router.post(route('notifications.read', n.id), {}, { preserveScroll: true })
}

const markAllRead = () => {
  marking.value = true
  router.post(route('notifications.read-all'), {}, {
    onFinish: () => { marking.value = false },
  })
}
</script>
