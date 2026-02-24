<template>
  <div class="flex flex-col gap-1.5">
    <label v-if="label" :for="id" class="text-sm font-medium text-gray-700 dark:text-gray-300">
      {{ label }}
      <span v-if="required" class="text-red-500 ml-0.5">*</span>
    </label>
    <textarea
      :id="id"
      v-bind="$attrs"
      :value="modelValue"
      :rows="rows ?? 3"
      @input="$emit('update:modelValue', $event.target.value)"
      class="w-full px-3 py-2 text-sm rounded-lg border bg-white dark:bg-gray-900 text-gray-900 dark:text-white placeholder-gray-400 transition-colors focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent resize-y"
      :class="error
        ? 'border-red-300 dark:border-red-700 focus:ring-red-500'
        : 'border-gray-300 dark:border-gray-600 hover:border-gray-400 dark:hover:border-gray-500'"
    />
    <p v-if="error" class="text-xs text-red-600 dark:text-red-400">{{ error }}</p>
    <p v-else-if="hint" class="text-xs text-gray-500 dark:text-gray-400">{{ hint }}</p>
  </div>
</template>

<script setup>
defineOptions({ inheritAttrs: false })
defineProps({
  modelValue: String,
  label: String,
  id: String,
  rows: Number,
  error: String,
  hint: String,
  required: Boolean,
})
defineEmits(['update:modelValue'])
</script>
