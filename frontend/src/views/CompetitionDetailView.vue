<script setup lang="ts">
import { computed, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAbility } from '@casl/vue'
import EmptyState from '@/components/common/EmptyState.vue'
import ErrorAlert from '@/components/common/ErrorAlert.vue'
import PageHeader from '@/components/common/PageHeader.vue'
import StatusBadge from '@/components/common/StatusBadge.vue'
import { useCompetitionsStore } from '@/stores/competitions'
import { useNotificationStore } from '@/stores/notifications'

const route = useRoute()
const router = useRouter()
const ability = useAbility()
const store = useCompetitionsStore()
const notifications = useNotificationStore()

const code = computed(() => String(route.params.code ?? '').toUpperCase())
const canImport = computed(() => ability.can('import', 'Competition'))

async function load(refresh = false): Promise<void> {
  const result = await store.fetchCompetitionDetail(code.value, refresh)
  if (result && refresh) {
    notifications.show(`Competición ${result.code} actualizada.`, 'success')
  }
}

onMounted(() => {
  load()
})
</script>

<template>
  <div>
    <PageHeader
      :title="store.current ? `${store.current.name} (${store.current.code})` : `Competición ${code}`"
      subtitle="Detalle de liga y equipos participantes guardados localmente."
    >
      <template #actions>
        <v-btn variant="text" prepend-icon="mdi-arrow-left" @click="router.push('/competitions')">
          Volver
        </v-btn>
        <v-btn
          v-if="canImport"
          color="primary"
          variant="tonal"
          prepend-icon="mdi-refresh"
          :loading="store.loading"
          @click="load(true)"
        >
          Sincronizar liga
        </v-btn>
      </template>
    </PageHeader>

    <ErrorAlert :error="store.error" />

    <v-progress-linear v-if="store.loading" indeterminate color="primary" class="mb-4" />

    <template v-if="store.current">
      <v-card variant="outlined" rounded="lg" class="pa-4 mb-6">
        <v-row align="center">
          <v-col cols="12" sm="8">
            <div class="d-flex flex-wrap align-center ga-3 mb-2">
              <StatusBadge :label="store.current.type ?? 'LEAGUE'" variant="info" />
              <StatusBadge
                :label="store.current.is_imported ? 'Sincronizada' : 'Pendiente'"
                :variant="store.current.is_imported ? 'success' : 'neutral'"
              />
              <span v-if="store.lastMeta.source" class="text-caption text-medium-emphasis">
                Origen: {{ store.lastMeta.source }}
              </span>
            </div>
            <div class="text-body-2 text-medium-emphasis">
              Región: <strong>{{ store.current.area_name ?? '—' }}</strong>
              <span class="mx-2">|</span>
              Temporada: {{ store.current.current_season_start ?? '—' }} al {{ store.current.current_season_end ?? '—' }}
            </div>
          </v-col>
          <v-col cols="12" sm="4" class="text-sm-end">
            <div class="text-caption text-medium-emphasis">
              Equipos guardados
            </div>
            <div class="text-h5 font-weight-bold">
              {{ store.current.teams?.length ?? 0 }}
            </div>
          </v-col>
        </v-row>
      </v-card>

      <EmptyState
        v-if="!store.current.teams || store.current.teams.length === 0"
        title="Sin equipos registrados"
        description="Esta competición aún no tiene equipos importados."
      />

      <v-row v-else>
        <v-col
          v-for="team in store.current.teams"
          :key="team.id"
          cols="12"
          sm="6"
          md="4"
          lg="3"
        >
          <v-card
            variant="outlined"
            rounded="lg"
            class="pa-4 h-100 d-flex flex-column justify-space-between"
            hover
            @click="router.push(`/teams/${team.id}`)"
          >
            <div>
              <div class="d-flex align-center justify-space-between mb-2">
                <span class="text-subtitle-1 font-weight-bold">{{ team.name }}</span>
                <StatusBadge v-if="team.tla" :label="team.tla" variant="info" />
              </div>
              <div class="text-caption text-medium-emphasis">
                Estadio: {{ team.venue ?? '—' }}
              </div>
              <div class="text-caption text-medium-emphasis">
                Fundación: {{ team.founded ?? '—' }}
              </div>
            </div>
            <div class="mt-3 text-caption text-primary font-weight-medium">
              Ver plantilla ({{ team.players_count ?? 0 }} jugadores)
            </div>
          </v-card>
        </v-col>
      </v-row>
    </template>
  </div>
</template>
