import { computed, ref } from 'vue'
import { defineStore } from 'pinia'
import { updateAbilityRules } from '@/abilities/defineAbility'
import { http } from '@/services/http'
import type { ApiSuccessResponse, CaslRule, User } from '@/types/api'

interface LoginPayload {
  access_token: string
  token_type: string
  expires_at: string | null
  user: User
  abilities: CaslRule[]
}

interface MePayload {
  user: User
  abilities: CaslRule[]
}

const TOKEN_STORAGE_KEY = 'auth_token'

export const useAuthStore = defineStore('auth', () => {
  const token = ref<string | null>(localStorage.getItem(TOKEN_STORAGE_KEY))
  const user = ref<User | null>(null)
  const abilities = ref<CaslRule[]>([])
  const loading = ref(false)
  const initialized = ref(false)

  const isAuthenticated = computed(() => Boolean(token.value))
  const roleSlug = computed(() => user.value?.role?.slug ?? null)

  function applySession(newToken: string | null, newUser: User | null, newAbilities: CaslRule[]): void {
    token.value = newToken
    user.value = newUser
    abilities.value = newAbilities

    if (newToken) {
      localStorage.setItem(TOKEN_STORAGE_KEY, newToken)
    } else {
      localStorage.removeItem(TOKEN_STORAGE_KEY)
    }

    updateAbilityRules(newAbilities)
    initialized.value = true
  }

  function clearSession(): void {
    applySession(null, null, [])
  }

  async function login(email: string, password: string): Promise<void> {
    loading.value = true
    try {
      const response = await http.post<ApiSuccessResponse<LoginPayload>>('/auth/login', {
        email,
        password,
      })

      const payload = response.data.data
      applySession(payload.access_token, payload.user, payload.abilities)
    } finally {
      loading.value = false
    }
  }

  async function fetchMe(): Promise<void> {
    if (!token.value) {
      initialized.value = true
      return
    }

    loading.value = true
    try {
      const response = await http.get<ApiSuccessResponse<MePayload>>('/auth/me')
      const payload = response.data.data
      applySession(token.value, payload.user, payload.abilities)
    } catch (error) {
      clearSession()
      throw error
    } finally {
      loading.value = false
    }
  }

  async function logout(): Promise<void> {
    loading.value = true
    try {
      if (token.value) {
        await http.post('/auth/logout').catch(() => undefined)
      }
    } finally {
      clearSession()
      loading.value = false
    }
  }

  return {
    token,
    user,
    abilities,
    loading,
    initialized,
    isAuthenticated,
    roleSlug,
    login,
    fetchMe,
    logout,
    clearSession,
  }
})
