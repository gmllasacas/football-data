import { ref } from 'vue'
import { defineStore } from 'pinia'
import { http, normalizeApiError } from '@/services/http'
import type { ApiSuccessResponse, NormalizedApiError, PaginationMeta, Player } from '@/types/api'

export interface PlayerFilters {
  search?: string
  team_id?: number | string
  competition_code?: string
  position?: string
  nationality?: string
  sort_by?: string
  sort_dir?: 'asc' | 'desc'
  page?: number
  per_page?: number
}

export const usePlayersStore = defineStore('players', () => {
  const items = ref<Player[]>([])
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

  async function fetchPlayers(filters: PlayerFilters = {}): Promise<void> {
    loading.value = true
    error.value = null

    try {
      const response = await http.get<ApiSuccessResponse<Player[]>>('/players', {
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

  return {
    items,
    pagination,
    loading,
    error,
    fetchPlayers,
  }
})
