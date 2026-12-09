import axios, { type AxiosError, type AxiosResponse } from 'axios'
import type { ApiErrorResponse, NormalizedApiError } from '@/types/api'

export interface HttpInterceptorHandlers {
  getToken: () => string | null
  onUnauthorized?: (message: string) => void
  onForbidden?: (message: string, code: string) => void
  onRateLimit?: (payload: {
    message: string
    retryAfter: number
    queued: boolean
    competitionCode?: string
  }) => void
  onServerError?: (message: string) => void
}

export const http = axios.create({
  baseURL: import.meta.env.VITE_API_BASE_URL || 'http://localhost:8000',
  headers: {
    Accept: 'application/json',
    'Content-Type': 'application/json',
  },
})

let requestInterceptorId: number | null = null
let responseInterceptorId: number | null = null

export function normalizeApiError(error: unknown): NormalizedApiError {
  if (isNormalizedApiError(error)) {
    return error
  }

  const axiosError = error as AxiosError<ApiErrorResponse> | undefined
  const response = axiosError?.response

  if (!response) {
    return {
      status: 0,
      code: 'NETWORK_ERROR',
      message: 'No se pudo conectar con el servidor. Verifica tu conexión o si el API está activo.',
      details: null,
      meta: {},
      retryAfter: 0,
      queued: false,
    }
  }

  const payload = response.data?.error
  const meta = (payload?.meta ?? {}) as Record<string, unknown>
  const headerRetryAfter = Number(response.headers?.['retry-after'] ?? 0)
  const metaRetryAfter = Number(meta.retry_after ?? 0)
  const retryAfter = metaRetryAfter > 0 ? metaRetryAfter : headerRetryAfter
  const queued = Boolean(meta.queued ?? false)
  const competitionCode = typeof meta.competition_code === 'string' ? meta.competition_code : undefined

  return {
    status: response.status,
    code: payload?.code ?? `HTTP_${response.status}`,
    message: payload?.message ?? 'Ocurrió un error al procesar la solicitud.',
    details: payload?.details ?? null,
    meta,
    retryAfter,
    queued,
    competitionCode,
  }
}

export function configureHttpInterceptors(handlers: HttpInterceptorHandlers): void {
  if (requestInterceptorId !== null) {
    http.interceptors.request.eject(requestInterceptorId)
  }

  if (responseInterceptorId !== null) {
    http.interceptors.response.eject(responseInterceptorId)
  }

  requestInterceptorId = http.interceptors.request.use((config) => {
    const token = handlers.getToken()
    if (token) {
      config.headers.Authorization = `Bearer ${token}`
    }

    return config
  })

  responseInterceptorId = http.interceptors.response.use(
    (response: AxiosResponse) => response,
    (error: unknown) => {
      const normalized = normalizeApiError(error)

      if (normalized.status === 401) {
        handlers.onUnauthorized?.(normalized.message)
      } else if (normalized.status === 403) {
        handlers.onForbidden?.(normalized.message, normalized.code)
      } else if (normalized.status === 429) {
        handlers.onRateLimit?.({
          message: normalized.message,
          retryAfter: normalized.retryAfter,
          queued: normalized.queued,
          competitionCode: normalized.competitionCode,
        })
      } else if (normalized.status >= 500) {
        handlers.onServerError?.(normalized.message)
      }

      return Promise.reject(normalized)
    },
  )
}

function isNormalizedApiError(error: unknown): error is NormalizedApiError {
  return (
    typeof error === 'object' &&
    error !== null &&
    'status' in error &&
    'code' in error &&
    'message' in error &&
    'retryAfter' in error
  )
}
