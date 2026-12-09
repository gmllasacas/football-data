import { ref } from 'vue'
import { defineStore } from 'pinia'
import { http, normalizeApiError } from '@/services/http'
import type {
  ApiMeta,
  ApiSuccessResponse,
  Competition,
  ImportJobStatus,
  NormalizedApiError,
  PaginationMeta,
} from '@/types/api'

export interface CompetitionFilters {
  search?: string
  type?: string
  area?: string
  imported_only?: boolean
  refresh?: boolean
  page?: number
  per_page?: number
}

export const useCompetitionsStore = defineStore('competitions', () => {
  const items = ref<Competition[]>([])
  const current = ref<Competition | null>(null)
  const importStatus = ref<ImportJobStatus | null>(null)
  const pagination = ref<PaginationMeta>({
    current_page: 1,
    per_page: 15,
    total: 0,
    last_page: 1,
    from: null,
    to: null,
  })
  const lastMeta = ref<ApiMeta>({})
  const loading = ref(false)
  const importingCode = ref<string | null>(null)
  const error = ref<NormalizedApiError | null>(null)

  async function fetchCompetitions(filters: CompetitionFilters = {}): Promise<void> {
    loading.value = true
    error.value = null

    try {
      const response = await http.get<ApiSuccessResponse<Competition[]>>('/competitions', {
        params: filters,
      })

      items.value = response.data.data
      lastMeta.value = response.data.meta
      if (response.data.meta.pagination) {
        pagination.value = response.data.meta.pagination
      }
    } catch (err) {
      error.value = normalizeApiError(err)
    } finally {
      loading.value = false
    }
  }

  async function fetchCompetitionDetail(code: string, refresh = false): Promise<Competition | null> {
    loading.value = true
    if (refresh) {
      importingCode.value = code.toUpperCase()
    }
    error.value = null

    try {
      const response = await http.get<ApiSuccessResponse<Competition>>(
        `/competitions/${encodeURIComponent(code.toUpperCase())}`,
        { params: refresh ? { refresh: true } : undefined },
      )

      current.value = response.data.data
      lastMeta.value = response.data.meta
      return current.value
    } catch (err) {
      error.value = normalizeApiError(err)
      return null
    } finally {
      loading.value = false
      importingCode.value = null
    }
  }

  async function fetchImportStatus(code: string): Promise<ImportJobStatus | null> {
    try {
      const response = await http.get<ApiSuccessResponse<ImportJobStatus>>(
        `/competitions/${encodeURIComponent(code.toUpperCase())}/import-status`,
      )
      importStatus.value = response.data.data
      return importStatus.value
    } catch {
      return null
    }
  }

  return {
    items,
    current,
    importStatus,
    pagination,
    lastMeta,
    loading,
    importingCode,
    error,
    fetchCompetitions,
    fetchCompetitionDetail,
    fetchImportStatus,
  }
})
