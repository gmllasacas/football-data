<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAbility } from '@casl/vue'
import AppDataTable, { type TableHeader } from '@/components/common/AppDataTable.vue'
import ErrorAlert from '@/components/common/ErrorAlert.vue'
import PageHeader from '@/components/common/PageHeader.vue'
import StatusBadge from '@/components/common/StatusBadge.vue'
import { useCompetitionsStore } from '@/stores/competitions'
import { useNotificationStore } from '@/stores/notifications'
import type { Competition } from '@/types/api'

const router = useRouter()
const ability = useAbility()
const store = useCompetitionsStore()
const notifications = useNotificationStore()

const search = ref('')
const typeFilter = ref<string | null>(null)
const importedOnly = ref(false)
const importCode = ref('')
const page = ref(1)
const pollingCode = ref<string | null>(null)
let pollTimer: ReturnType<typeof setInterval> | null = null

const canImport = computed(() => ability.can('import', 'Competition'))

const headers: TableHeader[] = [
  { title: 'Código', key: 'code' },
  { title: 'Competición', key: 'name' },
  { title: 'Región', key: 'area_name' },
  { title: 'Tipo', key: 'type' },
  { title: 'Estado', key: 'is_imported' },
  { title: 'Equipos', key: 'teams_count', align: 'center' },
  { title: 'Acciones', key: 'actions', align: 'end' },
]

async function load(refresh = false): Promise<void> {
  await store.fetchCompetitions({
    search: search.value || undefined,
    type: typeFilter.value || undefined,
    imported_only: importedOnly.value ? true : undefined,
    refresh: refresh || undefined,
    page: page.value,
    per_page: 15,
  })
}

async function handleImportByCode(rawCode?: string, refresh = false): Promise<void> {
  const code = (rawCode ?? importCode.value).trim().toUpperCase()
  if (!code) {
    return
  }

  const result = await store.fetchCompetitionDetail(code, refresh)
  if (result) {
    importCode.value = ''
    notifications.show(`Competición ${result.code} sincronizada correctamente.`, 'success')
    await load()
    return
  }

  if (store.error?.status === 429 && store.error.queued) {
    startPollingStatus(code)
  }
}

function startPollingStatus(code: string): void {
  stopPolling()
  pollingCode.value = code

  pollTimer = setInterval(async () => {
    const status = await store.fetchImportStatus(code)
    if (!status) {
      return
    }
    if (status.status === 'completed') {
      stopPolling()
      notifications.show(`Importación en cola de ${code} completada.`, 'success')
      store.error = null
      await load()
    } else if (status.status === 'failed') {
      stopPolling()
      notifications.show(`Error en importación en cola de ${code}: ${status.error_message ?? 'fallo interno'}`, 'error')
    }
  }, 5000)
}

function stopPolling(): void {
  if (pollTimer !== null) {
    clearInterval(pollTimer)
    pollTimer = null
  }
  pollingCode.value = null
}

function applyFilters(): void {
  page.value = 1
  load()
}

function onPageChange(nextPage: number): void {
  page.value = nextPage
  load()
}

onMounted(() => {
  load()
})

onBeforeUnmount(() => {
  stopPolling()
})
</script>

<template>
  <div>
    <PageHeader
      title="Competiciones"
      subtitle="Consulta las ligas disponibles e importa equipos y jugadores a la base local."
    >
      <template #actions>
        <v-btn
          v-if="canImport"
          color="primary"
          variant="tonal"
          prepend-icon="mdi-refresh"
          :loading="store.loading"
          @click="load(true)"
        >
          Actualizar catálogo
        </v-btn>
      </template>
    </PageHeader>

    <ErrorAlert :error="store.error" closable @close="store.error = null" />

    <v-alert
      v-if="pollingCode"
      type="info"
      variant="tonal"
      class="mb-4"
    >
      Consultando automáticamente el estado de la importación en cola para <strong>{{ pollingCode }}</strong>...
    </v-alert>

    <v-card variant="outlined" rounded="lg" class="pa-4 mb-4">
      <v-row align="center" dense>
        <v-col cols="12" sm="6" md="4">
          <v-text-field
            v-model="search"
            label="Buscar por nombre o código"
            prepend-inner-icon="mdi-magnify"
            variant="outlined"
            density="compact"
            hide-details
            clearable
            @keyup.enter="applyFilters"
          />
        </v-col>
        <v-col cols="12" sm="6" md="3">
          <v-select
            v-model="typeFilter"
            label="Tipo"
            :items="['LEAGUE', 'CUP']"
            variant="outlined"
            density="compact"
            hide-details
            clearable
            @update:model-value="applyFilters"
          />
        </v-col>
        <v-col cols="12" sm="6" md="2">
          <v-checkbox
            v-model="importedOnly"
            label="Solo importadas"
            density="compact"
            hide-details
            @update:model-value="applyFilters"
          />
        </v-col>
        <v-col cols="12" sm="6" md="3" class="d-flex justify-end ga-2">
          <v-btn color="primary" variant="flat" @click="applyFilters">
            Filtrar
          </v-btn>
        </v-col>
      </v-row>

      <v-row v-if="canImport" align="center" dense class="mt-3 pt-3 border-t">
        <v-col cols="12" sm="8" md="4">
          <v-text-field
            v-model="importCode"
            label="Importar liga por código (ej. PL, PD, CL)"
            prepend-inner-icon="mdi-cloud-download-outline"
            variant="outlined"
            density="compact"
            hide-details
            @keyup.enter="handleImportByCode()"
          />
        </v-col>
        <v-col cols="12" sm="4" md="3">
          <v-btn
            color="secondary"
            variant="flat"
            :loading="Boolean(store.importingCode)"
            :disabled="!importCode.trim()"
            @click="handleImportByCode()"
          >
            Importar código
          </v-btn>
        </v-col>
      </v-row>
    </v-card>

    <AppDataTable
      :headers="headers"
      :items="(store.items as unknown as Record<string, unknown>[])"
      :loading="store.loading"
      :page="store.pagination.current_page"
      :per-page="store.pagination.per_page"
      :total="store.pagination.total"
      empty-title="No hay competiciones disponibles"
      empty-description="Aún no hay competiciones guardadas o ningún resultado coincide con el filtro."
      @update:page="onPageChange"
    >
      <template #item.code="{ item }">
        <span class="font-weight-bold">{{ (item as unknown as Competition).code }}</span>
      </template>

      <template #item.is_imported="{ item }">
        <StatusBadge
          :label="(item as unknown as Competition).is_imported ? 'Importada' : 'Disponible'"
          :variant="(item as unknown as Competition).is_imported ? 'success' : 'neutral'"
        />
      </template>

      <template #item.actions="{ item }">
        <div class="d-flex justify-end ga-2">
          <v-btn
            v-if="(item as unknown as Competition).is_imported || canImport"
            size="small"
            variant="text"
            color="primary"
            @click="router.push(`/competitions/${(item as unknown as Competition).code}`)"
          >
            {{ (item as unknown as Competition).is_imported ? 'Ver detalle' : 'Importar y ver' }}
          </v-btn>
          <v-btn
            v-if="canImport && (item as unknown as Competition).is_imported"
            size="small"
            variant="tonal"
            color="secondary"
            :loading="store.importingCode === (item as unknown as Competition).code"
            @click="handleImportByCode((item as unknown as Competition).code, true)"
          >
            Refrescar
          </v-btn>
        </div>
      </template>
    </AppDataTable>
  </div>
</template>
