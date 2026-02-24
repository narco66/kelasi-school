<template>
  <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-6 hover:shadow-md transition-shadow">
    <div class="flex items-start justify-between">
      <div class="flex-1 min-w-0">
        <p class="text-sm font-medium text-gray-500 dark:text-gray-400 truncate">{{ label }}</p>
        <div class="mt-2">
          <p v-if="!loading" class="text-3xl font-bold text-gray-900 dark:text-white">{{ formattedValue }}</p>
          <div v-else class="h-8 w-24 bg-gray-200 dark:bg-gray-700 rounded animate-pulse mt-1"></div>
        </div>
        <div v-if="trend !== undefined" class="mt-1.5 flex items-center gap-1 text-xs">
          <span :class="trend >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-500 dark:text-red-400'">
            {{ trend >= 0 ? '↑' : '↓' }} {{ Math.abs(trend) }}%
          </span>
          <span class="text-gray-400">vs mois dernier</span>
        </div>
      </div>
      <div
        class="flex items-center justify-center w-12 h-12 rounded-xl shrink-0"
        :class="iconBgClass"
      >
        <component :is="icon" class="w-6 h-6" :class="iconColorClass" />
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  label: String,
  value: [String, Number],
  icon: Object,
  color: { type: String, default: 'primary' },
  trend: Number,
  loading: Boolean,
  format: { type: String, default: 'number' },
  currency: { type: String, default: 'CDF' },
})

const formattedValue = computed(() => {
  if (props.value === null || props.value === undefined) return '—'
  if (props.format === 'currency') {
    return new Intl.NumberFormat('fr-CD', { style: 'currency', currency: props.currency, maximumFractionDigits: 0 }).format(props.value)
  }
  if (props.format === 'percent') return `${props.value}%`
  return new Intl.NumberFormat('fr-FR').format(props.value)
})

const iconBgClass = computed(() => ({
  primary: 'bg-primary-50 dark:bg-primary-900/30',
  green:   'bg-green-50 dark:bg-green-900/30',
  yellow:  'bg-yellow-50 dark:bg-yellow-900/30',
  red:     'bg-red-50 dark:bg-red-900/30',
  blue:    'bg-blue-50 dark:bg-blue-900/30',
}[props.color] || 'bg-gray-50 dark:bg-gray-800'))

const iconColorClass = computed(() => ({
  primary: 'text-primary-600 dark:text-primary-400',
  green:   'text-green-600 dark:text-green-400',
  yellow:  'text-yellow-600 dark:text-yellow-400',
  red:     'text-red-600 dark:text-red-400',
  blue:    'text-blue-600 dark:text-blue-400',
}[props.color] || 'text-gray-600'))
</script>
