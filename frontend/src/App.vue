<script setup lang="ts">
import { useNotificationStore } from '@/stores/notifications'

const notifications = useNotificationStore()
</script>

<template>
  <v-app>
    <router-view />

    <v-snackbar
      v-model="notifications.state.visible"
      :color="notifications.state.color"
      location="bottom end"
      :timeout="4500"
    >
      {{ notifications.state.message }}
      <template #actions>
        <v-btn variant="text" @click="notifications.hide()">
          Cerrar
        </v-btn>
      </template>
    </v-snackbar>
  </v-app>
</template>
