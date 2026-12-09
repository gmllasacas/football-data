import { ref } from 'vue'
import { defineStore } from 'pinia'
import { http, normalizeApiError } from '@/services/http'
import type { ApiSuccessResponse, NormalizedApiError, PaginationMeta, Team } from '@/types/api'

export interface TeamFilters {
  search?: string
  competition_code?: string
  sort_by?: string
  sort_dir?: 'asc' | 'desc'
  page?: number
  per_page?: number
}

export const useTeamsStore = defineStore('teams', () => {
  const items = ref<Team[]>([])
  const current = ref<Team | null>(null)
  const pagination = ref<PaginationMeta>({
    current_page: 1,
    per_page: 15,
    total: 0,
    last_page: 1,
    from: null,
    to: null,
  })
  const loading = ref(false)
  const error = ref<NormalizedApiError | null>(null)

  async function fetchTeams(filters: TeamFilters = {}): Promise<void> {
    loading.value = true
    error.value = null

    try {
      const response = await http.get<ApiSuccessResponse<Team[]>>('/team', {
        params: filters,
      })
      items.value = response.data.data
      if (response.data.meta.pagination) {
        pagination.value = response.data.meta.pagination
      }
    } catch (err) {
      error.value = normalizeApiError(err)
    } finally {
      loading.value = false
    }
  }

  async function fetchTeamDetail(id: number | string): Promise<void> {
    loading.value = true
    error.value = null

    try {
      const response = await http.get<ApiSuccessResponse<Team>>(`/team/${id}`)
      current.value = response.data.data
    } catch (err) {
      current.value = null
      error.value = normalizeApiError(err)
    } finally {
      loading.value = false
    }
  }

  return {
    items,
    current,
    pagination,
    loading,
    error,
    fetchTeams,
    fetchTeamDetail,
  }
})
