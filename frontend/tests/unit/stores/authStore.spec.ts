import { beforeEach, describe, expect, test, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { appAbility } from '@/abilities/defineAbility'
import { http } from '@/services/http'
import { useAuthStore } from '@/stores/auth'

describe('Store de autenticación (useAuthStore)', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
    localStorage.clear()
    appAbility.update([])
    vi.restoreAllMocks()
  })

  test('inicia sesión, guarda el token y actualiza las habilidades CASL', async () => {
    const postSpy = vi.spyOn(http, 'post').mockResolvedValue({
      data: {
        success: true,
        message: 'Sesión iniciada correctamente.',
        data: {
          access_token: 'passport-token-123',
          token_type: 'Bearer',
          expires_at: '2026-12-10T00:00:00Z',
          user: {
            id: 1,
            name: 'Administrador',
            email: 'admin@football.local',
            is_active: true,
            role_id: 1,
            role: { id: 1, name: 'Administrador', slug: 'admin' },
          },
          abilities: [
            { action: 'manage', subject: 'all' },
          ],
        },
        meta: {},
      },
    })

    const store = useAuthStore()
    await store.login('admin@football.local', 'Admin123!')

    expect(postSpy).toHaveBeenCalledWith('/auth/login', {
      email: 'admin@football.local',
      password: 'Admin123!',
    })
    expect(store.token).toBe('passport-token-123')
    expect(localStorage.getItem('auth_token')).toBe('passport-token-123')
    expect(store.user?.email).toBe('admin@football.local')
    expect(store.isAuthenticated).toBe(true)
    expect(appAbility.can('import', 'Competition')).toBe(true)
    expect(appAbility.can('create', 'User')).toBe(true)
  })

  test('hidrata el perfil actual mediante fetchMe y sincroniza las habilidades CASL', async () => {
    localStorage.setItem('auth_token', 'viewer-token-456')
    setActivePinia(createPinia())

    const getSpy = vi.spyOn(http, 'get').mockResolvedValue({
      data: {
        success: true,
        message: 'Perfil obtenido correctamente.',
        data: {
          user: {
            id: 2,
            name: 'Usuario Consulta',
            email: 'viewer@football.local',
            is_active: true,
            role_id: 2,
            role: { id: 2, name: 'Solo consulta', slug: 'viewer' },
          },
          abilities: [
            { action: 'read', subject: 'Competition' },
            { action: 'read', subject: 'Team' },
            { action: 'read', subject: 'Player' },
          ],
        },
        meta: {},
      },
    })

    const store = useAuthStore()
    await store.fetchMe()

    expect(getSpy).toHaveBeenCalledWith('/auth/me')
    expect(store.user?.role?.slug).toBe('viewer')
    expect(appAbility.can('read', 'Competition')).toBe(true)
    expect(appAbility.can('import', 'Competition')).toBe(false)
    expect(appAbility.can('read', 'User')).toBe(false)
  })

  test('cierra sesión revocando en API, limpiando localStorage y vaciando reglas CASL', async () => {
    const postSpy = vi.spyOn(http, 'post').mockResolvedValue({
      data: { success: true, message: 'Sesión cerrada.', data: null, meta: {} },
    })

    const store = useAuthStore()
    store.token = 'passport-token-123'
    store.user = {
      id: 1,
      name: 'Administrador',
      email: 'admin@football.local',
      is_active: true,
      role_id: 1,
      role: { id: 1, name: 'Administrador', slug: 'admin' },
    }
    localStorage.setItem('auth_token', 'passport-token-123')
    appAbility.update([{ action: 'manage', subject: 'all' }])

    await store.logout()

    expect(postSpy).toHaveBeenCalledWith('/auth/logout')
    expect(store.token).toBeNull()
    expect(store.user).toBeNull()
    expect(store.isAuthenticated).toBe(false)
    expect(localStorage.getItem('auth_token')).toBeNull()
    expect(appAbility.can('read', 'Competition')).toBe(false)
  })
})
