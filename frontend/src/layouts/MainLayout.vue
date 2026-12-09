<script setup lang="ts">
import { computed, ref } from 'vue'
import { useRouter } from 'vue-router'
import { useDisplay } from 'vuetify'
import { useAbility } from '@casl/vue'
import { useAuthStore } from '@/stores/auth'

const router = useRouter()
const authStore = useAuthStore()
const ability = useAbility()
const { mdAndUp } = useDisplay()

const drawer = ref(mdAndUp.value)

interface NavItem {
  title: string
  icon: string
  to: string
  action: string
  subject: string
}

const navItems: NavItem[] = [
  { title: 'Competiciones', icon: 'mdi-trophy-outline', to: '/competitions', action: 'read', subject: 'Competition' },
  { title: 'Equipos', icon: 'mdi-shield-outline', to: '/teams', action: 'read', subject: 'Team' },
  { title: 'Jugadores', icon: 'mdi-account-group-outline', to: '/players', action: 'read', subject: 'Player' },
  { title: 'Usuarios', icon: 'mdi-account-cog-outline', to: '/admin/users', action: 'read', subject: 'User' },
  { title: 'Roles y Permisos', icon: 'mdi-lock-check-outline', to: '/admin/roles', action: 'read', subject: 'Role' },
]

const visibleNavItems = computed(() =>
  navItems.filter((item) => ability.can(item.action, item.subject)),
)

async function handleLogout(): Promise<void> {
  await authStore.logout()
  await router.push('/login')
}
</script>

<template>
  <v-app-bar color="primary" density="comfortable" elevation="1">
    <v-app-bar-nav-icon @click="drawer = !drawer" />
    <v-app-bar-title class="font-weight-bold">
      Football Data Platform
    </v-app-bar-title>

    <template #append>
      <div class="d-flex align-center ga-3 pr-2">
        <div v-if="authStore.user" class="d-none d-sm-flex flex-column text-end">
          <span class="text-body-2 font-weight-medium">{{ authStore.user.name }}</span>
          <span class="text-caption opacity-80">{{ authStore.user.role?.name ?? 'Usuario' }}</span>
        </div>
        <v-btn
          variant="tonal"
          size="small"
          prepend-icon="mdi-logout"
          @click="handleLogout"
        >
          Salir
        </v-btn>
      </div>
    </template>
  </v-app-bar>

  <v-navigation-drawer v-model="drawer" :permanent="mdAndUp" width="248">
    <v-list nav density="comfortable" class="pt-4">
      <v-list-item
        v-for="item in visibleNavItems"
        :key="item.to"
        :to="item.to"
        :prepend-icon="item.icon"
        :title="item.title"
        rounded="lg"
        color="primary"
      />
    </v-list>
  </v-navigation-drawer>

  <v-main class="bg-grey-lighten-4">
    <v-container fluid class="pa-4 pa-md-6">
      <router-view />
    </v-container>
  </v-main>
</template>
