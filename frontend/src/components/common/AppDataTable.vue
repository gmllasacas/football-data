<script setup lang="ts">
import { computed } from 'vue'
import EmptyState from './EmptyState.vue'

export interface TableHeader {
  title: string
  key: string
  align?: 'start' | 'center' | 'end'
}

interface Props {
  headers: TableHeader[]
  items: Record<string, unknown>[]
  loading?: boolean
  emptyTitle?: string
  emptyDescription?: string
  page?: number
  perPage?: number
  total?: number
}

const props = withDefaults(defineProps<Props>(), {
  loading: false,
  emptyTitle: 'Sin registros disponibles',
  emptyDescription: 'No hay elementos para mostrar con los criterios actuales.',
  page: 1,
  perPage: 15,
  total: 0,
})

const emit = defineEmits<{
  'update:page': [value: number]
  'update:perPage': [value: number]
}>()

const pageCount = computed(() => {
  if (props.total <= 0 || props.perPage <= 0) {
    return 1
  }
  return Math.max(1, Math.ceil(props.total / props.perPage))
})

function onPageChange(nextPage: number): void {
  emit('update:page', nextPage)
}
</script>

<template>
  <v-card variant="outlined" rounded="lg">
    <v-progress-linear
      v-if="loading"
      indeterminate
      color="primary"
      data-testid="table-loading"
    />

    <div v-if="!loading && items.length === 0" class="pa-4">
      <EmptyState :title="emptyTitle" :description="emptyDescription">
        <template #action>
          <slot name="empty-action" />
        </template>
      </EmptyState>
    </div>

    <template v-else>
      <v-table hover class="text-body-2">
        <thead>
          <tr>
            <th
              v-for="header in headers"
              :key="header.key"
              :class="[
                'font-weight-bold text-uppercase text-caption',
                header.align === 'end' ? 'text-end' : header.align === 'center' ? 'text-center' : 'text-start',
              ]"
            >
              {{ header.title }}
            </th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="(item, index) in items" :key="(item.id as string | number) ?? index">
            <td
              v-for="header in headers"
              :key="header.key"
              :class="[
                header.align === 'end' ? 'text-end' : header.align === 'center' ? 'text-center' : 'text-start',
              ]"
            >
              <slot :name="`item.${header.key}`" :item="item">
                {{ item[header.key] ?? '—' }}
              </slot>
            </td>
          </tr>
        </tbody>
      </v-table>

      <v-divider />

      <div class="d-flex flex-wrap align-center justify-space-between ga-2 pa-3">
        <div class="text-caption text-medium-emphasis">
          Total: {{ total }} registros
        </div>
        <v-pagination
          :model-value="page"
          :length="pageCount"
          :total-visible="5"
          density="comfortable"
          size="small"
          @update:model-value="onPageChange"
        />
      </div>
    </template>
  </v-card>
</template>
