<script setup lang="ts">
interface Props {
  title: string
  subtitle?: string
}

defineProps<Props>()
</script>

<template>
  <div class="d-flex flex-wrap align-center justify-space-between ga-3 mb-5">
    <div>
      <h1 class="text-h5 font-weight-bold">
        {{ title }}
      </h1>
      <p v-if="subtitle" class="text-body-2 text-medium-emphasis mt-1 mb-0">
        {{ subtitle }}
      </p>
    </div>
    <div class="d-flex flex-wrap align-center ga-2">
      <slot name="actions" />
    </div>
  </div>
</template>
