<script setup lang="ts">
import { useRouter } from 'vue-router'

const router = useRouter()
</script>

<template>
  <v-card variant="outlined" rounded="lg" class="pa-8 text-center mx-auto" max-width="520">
    <v-icon icon="mdi-shield-alert-outline" size="64" color="warning" class="mb-4" />
    <h1 class="text-h5 font-weight-bold mb-2">
      Permisos insuficientes
    </h1>
    <p class="text-body-2 text-medium-emphasis mb-6">
      Tu rol actual no tiene autorización para acceder a esta sección. Si necesitas acceso adicional, contacta a un administrador.
    </p>
    <v-btn color="primary" variant="flat" @click="router.push('/competitions')">
      Volver a Competiciones
    </v-btn>
  </v-card>
</template>
