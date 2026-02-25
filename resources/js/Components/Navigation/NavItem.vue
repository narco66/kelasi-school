<template>
  <div v-if="isComingSoon" :title="collapsed ? item.label : ''" class="relative group">
    <div
      class="flex items-center gap-3 px-3 py-2 rounded-lg text-gray-400 dark:text-gray-500 cursor-not-allowed"
      :class="collapsed ? 'justify-center' : ''"
    >
      <component :is="item.icon" class="w-5 h-5 shrink-0" />
      <span v-if="!collapsed" class="text-sm truncate">{{ item.label }}</span>
      <span v-if="!collapsed" class="ml-auto text-xs bg-gray-100 dark:bg-gray-800 text-gray-400 px-1.5 py-0.5 rounded">Bientôt</span>
    </div>
    <div v-if="collapsed" class="absolute left-full ml-2 top-1/2 -translate-y-1/2 px-2 py-1 bg-gray-900 text-white text-xs rounded opacity-0 group-hover:opacity-100 transition-opacity whitespace-nowrap z-50 pointer-events-none">
      {{ item.label }} <span class="text-gray-400">(bientôt)</span>
    </div>
  </div>

  <div v-else :title="collapsed ? item.label : ''" class="relative group">
    <Link
      :href="routeExists(item.route) ? route(item.route) : '#'"
      class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm transition-colors"
      :class="[
        collapsed ? 'justify-center' : '',
        isActive(item.route)
          ? 'bg-primary-50 dark:bg-primary-900/30 text-primary-700 dark:text-primary-400 font-medium'
          : 'text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-gray-900 dark:hover:text-white'
      ]"
    >
      <component :is="item.icon" class="w-5 h-5 shrink-0" />
      <span v-if="!collapsed" class="truncate">{{ item.label }}</span>
    </Link>
    <div v-if="collapsed" class="absolute left-full ml-2 top-1/2 -translate-y-1/2 px-2 py-1 bg-gray-900 text-white text-xs rounded opacity-0 group-hover:opacity-100 transition-opacity whitespace-nowrap z-50 pointer-events-none">
      {{ item.label }}
    </div>
  </div>
</template>

<script setup>
import { usePage } from '@inertiajs/vue3'

const props = defineProps({
  item: Object,
  collapsed: Boolean,
})

const page = usePage()

const routeExists = (routeName) => {
  try {
    route(routeName)
    return true
  } catch {
    return false
  }
}

const isComingSoon = (() => {
  try {
    return Boolean(props.item?.comingSoon) && !routeExists(props.item?.route)
  } catch {
    return Boolean(props.item?.comingSoon)
  }
})()

const isActive = (routeName) => {
  try {
    return page.url.startsWith(new URL(route(routeName)).pathname)
  } catch {
    return false
  }
}
</script>
