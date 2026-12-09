<script setup lang="ts">
import { computed, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import EmptyState from '@/components/common/EmptyState.vue'
import ErrorAlert from '@/components/common/ErrorAlert.vue'
import PageHeader from '@/components/common/PageHeader.vue'
import StatusBadge from '@/components/common/StatusBadge.vue'
import { useTeamsStore } from '@/stores/teams'

const route = useRoute()
const router = useRouter()
const store = useTeamsStore()

const teamId = computed(() => String(route.params.id ?? ''))

onMounted(() => {
  store.fetchTeamDetail(teamId.value)
})
</script>

<template>
  <div>
    <PageHeader
      :title="store.current ? store.current.name : 'Detalle de equipo'"
      subtitle="Información del club y plantilla de jugadores registrada."
    >
      <template #actions>
        <v-btn variant="text" prepend-icon="mdi-arrow-left" @click="router.push('/teams')">
          Volver a Equipos
        </v-btn>
      </template>
    </PageHeader>

    <ErrorAlert :error="store.error" />

    <v-progress-linear v-if="store.loading" indeterminate color="primary" class="mb-4" />

    <template v-if="store.current">
      <v-card variant="outlined" rounded="lg" class="pa-5 mb-6">
        <v-row>
          <v-col cols="12" md="8">
            <div class="d-flex flex-wrap align-center ga-2 mb-3">
              <StatusBadge v-if="store.current.tla" :label="store.current.tla" variant="info" />
              <v-chip
                v-for="competition in store.current.competitions ?? []"
                :key="competition.id"
                size="small"
                variant="outlined"
                color="primary"
                @click="router.push(`/competitions/${competition.code}`)"
              >
                {{ competition.name }} ({{ competition.code }})
              </v-chip>
            </div>
            <div class="text-body-2 mb-1">
              <strong>Estadio:</strong> {{ store.current.venue ?? '—' }}
            </div>
            <div class="text-body-2 mb-1">
              <strong>Colores:</strong> {{ store.current.club_colors ?? '—' }}
            </div>
            <div class="text-body-2 mb-1">
              <strong>Fundación:</strong> {{ store.current.founded ?? '—' }}
            </div>
            <div class="text-body-2">
              <strong>Dirección:</strong> {{ store.current.address ?? '—' }}
            </div>
          </v-col>
          <v-col cols="12" md="4" class="text-md-end">
            <div class="text-caption text-medium-emphasis">
              Total en plantilla
            </div>
            <div class="text-h4 font-weight-bold mb-2">
              {{ store.current.players?.length ?? 0 }}
            </div>
            <v-btn
              v-if="store.current.website"
              :href="store.current.website"
              target="_blank"
              rel="noopener noreferrer"
              size="small"
              variant="tonal"
              prepend-icon="mdi-open-in-new"
            >
              Sitio web
            </v-btn>
          </v-col>
        </v-row>
      </v-card>

      <EmptyState
        v-if="!store.current.players || store.current.players.length === 0"
        title="Sin jugadores registrados"
        description="Este equipo no tiene jugadores cargados actualmente."
      />

      <v-card v-else variant="outlined" rounded="lg">
        <v-card-title class="text-subtitle-1 font-weight-bold">
          Plantilla del equipo
        </v-card-title>
        <v-divider />
        <v-table hover class="text-body-2">
          <thead>
            <tr>
              <th>Dorsal</th>
              <th>Nombre</th>
              <th>Posición</th>
              <th>Nacionalidad</th>
              <th>Nacimiento</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="player in store.current.players" :key="player.id">
              <td>
                <StatusBadge :label="player.shirt_number !== null ? `#${player.shirt_number}` : '—'" variant="neutral" />
              </td>
              <td class="font-weight-medium">
                {{ player.name }}
              </td>
              <td>{{ player.position ?? '—' }}</td>
              <td>{{ player.nationality ?? '—' }}</td>
              <td>{{ player.date_of_birth ?? '—' }}</td>
            </tr>
          </tbody>
        </v-table>
      </v-card>
    </template>
  </div>
</template>
