<script setup lang="ts">
import { ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import ErrorAlert from '@/components/common/ErrorAlert.vue'
import { normalizeApiError } from '@/services/http'
import { useAuthStore } from '@/stores/auth'
import type { NormalizedApiError } from '@/types/api'

const router = useRouter()
const route = useRoute()
const authStore = useAuthStore()

const email = ref('')
const password = ref('')
const showPassword = ref(false)
const formValid = ref(false)
const error = ref<NormalizedApiError | null>(null)

const emailRules = [
  (value: string) => Boolean(value) || 'El correo electrónico es obligatorio.',
  (value: string) => /.+@.+\..+/.test(value) || 'Ingresa un correo electrónico válido.',
]

const passwordRules = [
  (value: string) => Boolean(value) || 'La contraseña es obligatoria.',
]

async function handleSubmit(): Promise<void> {
  if (!formValid.value) {
    return
  }

  error.value = null

  try {
    await authStore.login(email.value.trim(), password.value)
    const redirect = typeof route.query.redirect === 'string' ? route.query.redirect : '/competitions'
    await router.push(redirect)
  } catch (err) {
    error.value = normalizeApiError(err)
  }
}
</script>

<template>
  <v-main class="bg-grey-lighten-4 d-flex align-center justify-center pa-4">
    <v-card width="100%" max-width="420" rounded="xl" elevation="2" class="pa-6 pa-sm-8">
      <div class="text-center mb-6">
        <v-avatar color="primary" size="56" class="mb-3">
          <v-icon icon="mdi-soccer" size="32" />
        </v-avatar>
        <h1 class="text-h5 font-weight-bold">
          Football Data Platform
        </h1>
        <p class="text-body-2 text-medium-emphasis mt-1">
          Inicia sesión para consultar ligas, equipos y jugadores
        </p>
      </div>

      <ErrorAlert :error="error" closable @close="error = null" />

      <v-form v-model="formValid" @submit.prevent="handleSubmit">
        <v-text-field
          v-model="email"
          label="Correo electrónico"
          type="email"
          prepend-inner-icon="mdi-email-outline"
          variant="outlined"
          density="comfortable"
          :rules="emailRules"
          autocomplete="email"
          class="mb-3"
        />

        <v-text-field
          v-model="password"
          label="Contraseña"
          :type="showPassword ? 'text' : 'password'"
          prepend-inner-icon="mdi-lock-outline"
          :append-inner-icon="showPassword ? 'mdi-eye-off' : 'mdi-eye'"
          variant="outlined"
          density="comfortable"
          :rules="passwordRules"
          autocomplete="current-password"
          class="mb-4"
          @click:append-inner="showPassword = !showPassword"
        />

        <v-btn
          type="submit"
          color="primary"
          size="large"
          block
          :loading="authStore.loading"
          :disabled="!formValid"
        >
          Iniciar sesión
        </v-btn>
      </v-form>
    </v-card>
  </v-main>
</template>
