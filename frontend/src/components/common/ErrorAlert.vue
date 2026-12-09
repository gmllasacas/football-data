<script setup lang="ts">
import { computed } from 'vue'
import type { NormalizedApiError } from '@/types/api'

interface Props {
  error: NormalizedApiError | string | null
  title?: string
  closable?: boolean
}

const props = withDefaults(defineProps<Props>(), {
  title: undefined,
  closable: false,
})

const emit = defineEmits<{
  close: []
}>()

const normalized = computed<NormalizedApiError | null>(() => {
  if (!props.error) {
    return null
  }

  if (typeof props.error === 'string') {
    return {
      status: 400,
      code: 'ERROR',
      message: props.error,
      details: null,
      meta: {},
      retryAfter: 0,
      queued: false,
    }
  }

  return props.error
})

const alertType = computed<'warning' | 'error' | 'info'>(() => {
  if (!normalized.value) {
    return 'error'
  }
  if (normalized.value.status === 429) {
    return 'warning'
  }
  return 'error'
})

const resolvedTitle = computed(() => {
  if (props.title) {
    return props.title
  }
  if (!normalized.value) {
    return 'Error'
  }
  if (normalized.value.status === 429) {
    return 'Límite de peticiones alcanzado (10 req/min)'
  }
  if (normalized.value.status === 403) {
    return 'Acceso restringido'
  }
  if (normalized.value.status >= 500) {
    return 'Servicio externo no disponible'
  }
  return 'Ocurrió un problema'
})

const detailMessages = computed<string[]>(() => {
  if (!normalized.value?.details) {
    return []
  }
  return Object.values(normalized.value.details).flat()
})
</script>

<template>
  <v-alert
    v-if="normalized"
    :type="alertType"
    variant="tonal"
    border="start"
    :closable="closable"
    class="mb-4"
    @click:close="emit('close')"
  >
    <div class="font-weight-bold mb-1">
      {{ resolvedTitle }}
    </div>
    <div>{{ normalized.message }}</div>

    <div v-if="normalized.status === 429" class="mt-2 text-body-2">
      <span v-if="normalized.retryAfter > 0">
        Tiempo estimado de espera: <strong>{{ normalized.retryAfter }}</strong> segundos.
      </span>
      <span v-if="normalized.queued" class="d-block mt-1">
        La solicitud quedó en cola para procesarse automáticamente cuando se libere el cupo.
      </span>
    </div>

    <ul v-if="detailMessages.length > 0" class="mt-2 pl-4 text-body-2">
      <li v-for="(item, idx) in detailMessages" :key="idx">
        {{ item }}
      </li>
    </ul>
  </v-alert>
</template>
