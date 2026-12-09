import { createApp } from 'vue'
import { createPinia } from 'pinia'
import { abilitiesPlugin } from '@casl/vue'
import { appAbility } from '@/abilities/defineAbility'
import { vuetify } from '@/plugins/vuetify'
import router from '@/router'
import { configureHttpInterceptors } from '@/services/http'
import { useAuthStore } from '@/stores/auth'
import { useNotificationStore } from '@/stores/notifications'
import App from './App.vue'

const app = createApp(App)
const pinia = createPinia()

app.use(pinia)
app.use(vuetify)
app.use(abilitiesPlugin, appAbility, { useGlobalProperties: true })

const authStore = useAuthStore(pinia)
const notificationStore = useNotificationStore(pinia)

configureHttpInterceptors({
  getToken: () => authStore.token,
  onUnauthorized: (message) => {
    const wasLoggedIn = Boolean(authStore.token)
    authStore.clearSession()
    if (wasLoggedIn && router.currentRoute.value.name !== 'login') {
      notificationStore.show(message || 'Tu sesión ha expirado. Inicia sesión nuevamente.', 'warning')
      void router.push({ name: 'login' })
    }
  },
  onForbidden: (message, code) => {
    if (code === 'USER_INACTIVE') {
      authStore.clearSession()
      notificationStore.show(message, 'error')
      void router.push({ name: 'login' })
      return
    }
    notificationStore.show(message, 'warning')
  },
  onRateLimit: ({ message, retryAfter }) => {
    const suffix = retryAfter > 0 ? ` (reintento en ${retryAfter}s)` : ''
    notificationStore.show(`${message}${suffix}`, 'warning')
  },
  onServerError: (message) => {
    notificationStore.show(message, 'error')
  },
})

app.use(router)
app.mount('#app')
