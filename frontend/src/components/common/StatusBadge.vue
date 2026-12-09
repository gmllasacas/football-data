<script setup lang="ts">
import { computed } from 'vue'

interface Props {
  label: string
  variant?: 'success' | 'warning' | 'error' | 'info' | 'neutral'
}

const props = withDefaults(defineProps<Props>(), {
  variant: 'neutral',
})

const color = computed(() => {
  switch (props.variant) {
    case 'success':
      return 'success'
    case 'warning':
      return 'warning'
    case 'error':
      return 'error'
    case 'info':
      return 'info'
    default:
      return 'default'
  }
})
</script>

<template>
  <v-chip :color="color" size="small" variant="tonal" label>
    {{ label }}
  </v-chip>
</template>
