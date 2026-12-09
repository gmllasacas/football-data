<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import AppDataTable, { type TableHeader } from '@/components/common/AppDataTable.vue'
import ErrorAlert from '@/components/common/ErrorAlert.vue'
import PageHeader from '@/components/common/PageHeader.vue'
import StatusBadge from '@/components/common/StatusBadge.vue'
import { usePlayersStore } from '@/stores/players'
import type { Player } from '@/types/api'

const router = useRouter()
const store = usePlayersStore()

const search = ref('')
const competitionCode = ref('')
const position = ref('')
const nationality = ref('')
const page = ref(1)

const headers: TableHeader[] = [
  { title: 'Jugador', key: 'name' },
  { title: 'Posición', key: 'position' },
  { title: 'Dorsal', key: 'shirt_number', align: 'center' },
  { title: 'Nacionalidad', key: 'nationality' },
  { title: 'Equipos', key: 'teams' },
]

async function load(): Promise<void> {
  await store.fetchPlayers({
    search: search.value || undefined,
    competition_code: competitionCode.value.trim().toUpperCase() || undefined,
    position: position.value || undefined,
    nationality: nationality.value || undefined,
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
      title="Jugadores"
      subtitle="Listado global de jugadores guardados y los equipos a los que pertenecen."
    />

    <ErrorAlert :error="store.error" />

    <v-card variant="outlined" rounded="lg" class="pa-4 mb-4">
      <v-row align="center" dense>
        <v-col cols="12" sm="6" md="3">
          <v-text-field
            v-model="search"
            label="Nombre del jugador"
            prepend-inner-icon="mdi-magnify"
            variant="outlined"
            density="compact"
            hide-details
            clearable
            @keyup.enter="applyFilters"
          />
        </v-col>
        <v-col cols="12" sm="6" md="2">
          <v-text-field
            v-model="competitionCode"
            label="Liga (ej. PL)"
            variant="outlined"
            density="compact"
            hide-details
            clearable
            @keyup.enter="applyFilters"
          />
        </v-col>
        <v-col cols="12" sm="6" md="3">
          <v-text-field
            v-model="position"
            label="Posición (ej. Winger)"
            variant="outlined"
            density="compact"
            hide-details
            clearable
            @keyup.enter="applyFilters"
          />
        </v-col>
        <v-col cols="12" sm="6" md="2">
          <v-text-field
            v-model="nationality"
            label="Nacionalidad"
            variant="outlined"
            density="compact"
            hide-details
            clearable
            @keyup.enter="applyFilters"
          />
        </v-col>
        <v-col cols="12" md="2" class="d-flex justify-end">
          <v-btn color="primary" variant="flat" block @click="applyFilters">
            Filtrar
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
      empty-title="No hay jugadores registrados"
      empty-description="Importa una liga o ajusta los filtros para visualizar jugadores."
      @update:page="onPageChange"
    >
      <template #item.name="{ item }">
        <span class="font-weight-medium">{{ (item as unknown as Player).name }}</span>
      </template>

      <template #item.shirt_number="{ item }">
        <StatusBadge
          :label="(item as unknown as Player).shirt_number !== null ? `#${(item as unknown as Player).shirt_number}` : '—'"
          variant="neutral"
        />
      </template>

      <template #item.teams="{ item }">
        <div class="d-flex flex-wrap ga-1 py-1">
          <v-chip
            v-for="team in (item as unknown as Player).teams ?? []"
            :key="team.id"
            size="x-small"
            color="primary"
            variant="tonal"
            @click="router.push(`/teams/${team.id}`)"
          >
            {{ team.short_name || team.name }}
          </v-chip>
        </div>
      </template>
    </AppDataTable>
  </div>
</template>
