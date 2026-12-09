<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import AppDataTable, { type TableHeader } from '@/components/common/AppDataTable.vue'
import ErrorAlert from '@/components/common/ErrorAlert.vue'
import PageHeader from '@/components/common/PageHeader.vue'
import StatusBadge from '@/components/common/StatusBadge.vue'
import { useTeamsStore } from '@/stores/teams'
import type { Team } from '@/types/api'

const router = useRouter()
const store = useTeamsStore()

const search = ref('')
const competitionCode = ref('')
const page = ref(1)

const headers: TableHeader[] = [
  { title: 'Sigla', key: 'tla' },
  { title: 'Equipo', key: 'name' },
  { title: 'Estadio', key: 'venue' },
  { title: 'Fundación', key: 'founded', align: 'center' },
  { title: 'Jugadores', key: 'players_count', align: 'center' },
  { title: 'Acciones', key: 'actions', align: 'end' },
]

async function load(): Promise<void> {
  await store.fetchTeams({
    search: search.value || undefined,
    competition_code: competitionCode.value.trim().toUpperCase() || undefined,
    page: page.value,
    per_page: 15,
  })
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
</script>

<template>
  <div>
    <PageHeader
      title="Equipos"
      subtitle="Listado de equipos almacenados en la base de datos local."
    />

    <ErrorAlert :error="store.error" />

    <v-card variant="outlined" rounded="lg" class="pa-4 mb-4">
      <v-row align="center" dense>
        <v-col cols="12" sm="6" md="5">
          <v-text-field
            v-model="search"
            label="Buscar por nombre o sigla (TLA)"
            prepend-inner-icon="mdi-magnify"
            variant="outlined"
            density="compact"
            hide-details
            clearable
            @keyup.enter="applyFilters"
          />
        </v-col>
        <v-col cols="12" sm="4" md="4">
          <v-text-field
            v-model="competitionCode"
            label="Filtrar por código de liga (ej. PL, PD)"
            variant="outlined"
            density="compact"
            hide-details
            clearable
            @keyup.enter="applyFilters"
          />
        </v-col>
        <v-col cols="12" sm="2" md="3" class="d-flex justify-end">
          <v-btn color="primary" variant="flat" @click="applyFilters">
            Buscar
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
      empty-title="No hay equipos guardados"
      empty-description="Importa una competición para ver sus equipos aquí."
      @update:page="onPageChange"
    >
      <template #item.tla="{ item }">
        <StatusBadge :label="(item as unknown as Team).tla ?? '—'" variant="info" />
      </template>

      <template #item.name="{ item }">
        <div class="font-weight-medium">
          {{ (item as unknown as Team).name }}
        </div>
        <div v-if="(item as unknown as Team).competitions?.length" class="text-caption text-medium-emphasis">
          {{ (item as unknown as Team).competitions?.map((c) => c.code).join(', ') }}
        </div>
      </template>

      <template #item.actions="{ item }">
        <v-btn
          size="small"
          variant="text"
          color="primary"
          @click="router.push(`/teams/${(item as unknown as Team).id}`)"
        >
          Ver detalle
        </v-btn>
      </template>
    </AppDataTable>
  </div>
</template>
