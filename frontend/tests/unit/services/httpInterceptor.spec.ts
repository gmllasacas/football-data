import type { AxiosAdapter, InternalAxiosRequestConfig } from 'axios'
import { beforeEach, describe, expect, test, vi } from 'vitest'
import { configureHttpInterceptors, http, normalizeApiError } from '@/services/http'

describe('Interceptores HTTP y normalización de errores', () => {
  const onUnauthorized = vi.fn()
  const onForbidden = vi.fn()
  const onRateLimit = vi.fn()
  const onServerError = vi.fn()

  beforeEach(() => {
    vi.clearAllMocks()
    configureHttpInterceptors({
      getToken: () => 'token-secreto-test',
      onUnauthorized,
      onForbidden,
      onRateLimit,
      onServerError,
    })
  })

  test('adjunta el token Bearer en las cabeceras de petición cuando existe sesión', async () => {
    let capturedAuthHeader: string | undefined

    const adapter: AxiosAdapter = async (config: InternalAxiosRequestConfig) => {
      capturedAuthHeader = config.headers.Authorization as string | undefined
      return {
        data: { success: true, message: 'OK', data: {}, meta: {} },
        status: 200,
        statusText: 'OK',
        headers: {},
        config,
      }
    }

    await http.get('/competitions', { adapter })

    expect(capturedAuthHeader).toBe('Bearer token-secreto-test')
  })

  test('invoca onUnauthorized cuando la API responde 401 UNAUTHENTICATED', async () => {
    const adapter: AxiosAdapter = async (config) => {
      throw {
        isAxiosError: true,
        config,
        response: {
          status: 401,
          headers: {},
          data: {
            success: false,
            error: {
              code: 'UNAUTHENTICATED',
              message: 'Sesión vencida o inválida.',
              details: null,
              meta: {},
            },
          },
        },
      }
    }

    await expect(http.get('/auth/me', { adapter })).rejects.toMatchObject({
      status: 401,
      code: 'UNAUTHENTICATED',
      message: 'Sesión vencida o inválida.',
    })

    expect(onUnauthorized).toHaveBeenCalledWith('Sesión vencida o inválida.')
  })

  test('invoca onForbidden con código USER_INACTIVE o FORBIDDEN cuando responde 403', async () => {
    const adapter: AxiosAdapter = async (config) => {
      throw {
        isAxiosError: true,
        config,
        response: {
          status: 403,
          headers: {},
          data: {
            success: false,
            error: {
              code: 'USER_INACTIVE',
              message: 'Tu usuario se encuentra desactivado.',
              details: null,
              meta: {},
            },
          },
        },
      }
    }

    await expect(http.get('/competitions', { adapter })).rejects.toMatchObject({
      status: 403,
      code: 'USER_INACTIVE',
    })

    expect(onForbidden).toHaveBeenCalledWith('Tu usuario se encuentra desactivado.', 'USER_INACTIVE')
  })

  test('invoca onRateLimit extrayendo retry_after, queued y competition_code cuando responde 429', async () => {
    const adapter: AxiosAdapter = async (config) => {
      throw {
        isAxiosError: true,
        config,
        response: {
          status: 429,
          headers: { 'retry-after': '45' },
          data: {
            success: false,
            error: {
              code: 'RATE_LIMIT_EXCEEDED',
              message: 'Se alcanzó el límite de 10 peticiones por minuto.',
              details: null,
              meta: {
                retry_after: 45,
                queued: true,
                competition_code: 'PD',
              },
            },
          },
        },
      }
    }

    await expect(http.get('/competitions/PD', { adapter })).rejects.toMatchObject({
      status: 429,
      code: 'RATE_LIMIT_EXCEEDED',
      retryAfter: 45,
      queued: true,
      competitionCode: 'PD',
    })

    expect(onRateLimit).toHaveBeenCalledWith({
      message: 'Se alcanzó el límite de 10 peticiones por minuto.',
      retryAfter: 45,
      queued: true,
      competitionCode: 'PD',
    })
  })

  test('invoca onServerError y normaliza cuando la API responde 502 o 503', async () => {
    const adapter: AxiosAdapter = async (config) => {
      throw {
        isAxiosError: true,
        config,
        response: {
          status: 503,
          headers: {},
          data: {
            success: false,
            error: {
              code: 'UPSTREAM_UNAVAILABLE',
              message: 'football-data.org no está disponible en este momento.',
              details: null,
              meta: {},
            },
          },
        },
      }
    }

    await expect(http.get('/competitions/BL1', { adapter })).rejects.toMatchObject({
      status: 503,
      code: 'UPSTREAM_UNAVAILABLE',
    })

    expect(onServerError).toHaveBeenCalledWith('football-data.org no está disponible en este momento.')

    const fallbackNormalized = normalizeApiError(new Error('Network Error'))
    expect(fallbackNormalized.code).toBe('NETWORK_ERROR')
  })
})
