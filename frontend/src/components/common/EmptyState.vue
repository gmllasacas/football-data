<script setup lang="ts">
interface Props {
  title?: string
  description?: string
  icon?: string
}

withDefaults(defineProps<Props>(), {
  title: 'No se encontraron resultados',
  description: 'Intenta ajustar los filtros o realizar una nueva búsqueda.',
  icon: 'mdi-database-search-outline',
})
</script>

<template>
  <v-sheet
    border
    rounded="lg"
    class="pa-8 text-center d-flex flex-column align-center justify-center bg-surface"
  >
    <v-icon :icon="icon" size="48" color="medium-emphasis" class="mb-3" />
    <div class="text-subtitle-1 font-weight-medium mb-1">
      {{ title }}
    </div>
    <div class="text-body-2 text-medium-emphasis mb-4">
      {{ description }}
    </div>
    <slot name="action" />
  </v-sheet>
</template>
