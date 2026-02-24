<template>
  <Teleport to="body">
    <div class="fixed top-4 right-4 z-50 flex flex-col gap-2 max-w-sm w-full">
      <TransitionGroup name="toast">
        <div
          v-for="toast in toasts"
          :key="toast.id"
          class="flex items-start gap-3 p-4 rounded-xl shadow-lg border text-sm"
          :class="toastClass(toast.type)"
        >
          <component :is="toastIcon(toast.type)" class="w-5 h-5 mt-0.5 shrink-0" />
          <p class="flex-1">{{ toast.message }}</p>
          <button @click="remove(toast.id)" class="opacity-60 hover:opacity-100 transition-opacity">
            <XMarkIcon class="w-4 h-4" />
          </button>
        </div>
      </TransitionGroup>
    </div>
  </Teleport>
</template>

<script setup>
import { ref, watch } from 'vue'
import { usePage } from '@inertiajs/vue3'
import {
  CheckCircleIcon, ExclamationTriangleIcon, InformationCircleIcon,
  XCircleIcon, XMarkIcon,
} from '@heroicons/vue/24/outline'

const page = usePage()
const toasts = ref([])

let nextId = 0

const addToast = (message, type) => {
  const id = ++nextId
  toasts.value.push({ id, message, type })
  setTimeout(() => remove(id), 4000)
}

const remove = (id) => {
  toasts.value = toasts.value.filter(t => t.id !== id)
}

const toastClass = (type) => ({
  success: 'bg-green-50 border-green-200 text-green-800 dark:bg-green-900/30 dark:border-green-800 dark:text-green-300',
  error: 'bg-red-50 border-red-200 text-red-800 dark:bg-red-900/30 dark:border-red-800 dark:text-red-300',
  warning: 'bg-yellow-50 border-yellow-200 text-yellow-800 dark:bg-yellow-900/30 dark:border-yellow-800 dark:text-yellow-300',
  info: 'bg-blue-50 border-blue-200 text-blue-800 dark:bg-blue-900/30 dark:border-blue-800 dark:text-blue-300',
}[type] || '')

const toastIcon = (type) => ({
  success: CheckCircleIcon,
  error: XCircleIcon,
  warning: ExclamationTriangleIcon,
  info: InformationCircleIcon,
}[type] || InformationCircleIcon)

watch(
  () => page.props.flash,
  (flash) => {
    if (!flash) return
    if (flash.success) addToast(flash.success, 'success')
    if (flash.error) addToast(flash.error, 'error')
    if (flash.warning) addToast(flash.warning, 'warning')
    if (flash.info) addToast(flash.info, 'info')
  },
  { deep: true, immediate: true }
)
</script>

<style scoped>
.toast-enter-active { transition: all 0.3s ease; }
.toast-leave-active { transition: all 0.2s ease; }
.toast-enter-from { opacity: 0; transform: translateX(100%); }
.toast-leave-to { opacity: 0; transform: translateX(100%); }
</style>
