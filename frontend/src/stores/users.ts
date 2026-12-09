import { ref } from 'vue'
import { defineStore } from 'pinia'
import { http, normalizeApiError } from '@/services/http'
import type { ApiSuccessResponse, NormalizedApiError, PaginationMeta, User } from '@/types/api'

export interface UserFilters {
  search?: string
  role_id?: number | string
  is_active?: string | boolean
  page?: number
  per_page?: number
}

export interface CreateUserPayload {
  name: string
  email: string
  password: string
  role_id: number
  is_active?: boolean
}

export interface UpdateUserPayload {
  name?: string
  email?: string
  password?: string
  role_id?: number
}

export const useUsersStore = defineStore('users', () => {
  const items = ref<User[]>([])
  const pagination = ref<PaginationMeta>({
    current_page: 1,
    per_page: 15,
    total: 0,
    last_page: 1,
    from: null,
    to: null,
  })
  const loading = ref(false)
  const saving = ref(false)
  const error = ref<NormalizedApiError | null>(null)

  async function fetchUsers(filters: UserFilters = {}): Promise<void> {
    loading.value = true
    error.value = null

    try {
      const response = await http.get<ApiSuccessResponse<User[]>>('/users', {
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

  async function createUser(payload: CreateUserPayload): Promise<User> {
    saving.value = true
    error.value = null

    try {
      const response = await http.post<ApiSuccessResponse<User>>('/users', payload)
      return response.data.data
    } catch (err) {
      error.value = normalizeApiError(err)
      throw error.value
    } finally {
      saving.value = false
    }
  }

  async function updateUser(id: number, payload: UpdateUserPayload): Promise<User> {
    saving.value = true
    error.value = null

    try {
      const response = await http.put<ApiSuccessResponse<User>>(`/users/${id}`, payload)
      return response.data.data
    } catch (err) {
      error.value = normalizeApiError(err)
      throw error.value
    } finally {
      saving.value = false
    }
  }

  async function updateUserStatus(id: number, isActive: boolean): Promise<User> {
    saving.value = true
    error.value = null

    try {
      const response = await http.patch<ApiSuccessResponse<User>>(`/users/${id}/status`, {
        is_active: isActive,
      })
      return response.data.data
    } catch (err) {
      error.value = normalizeApiError(err)
      throw error.value
    } finally {
      saving.value = false
    }
  }

  async function assignUserRole(id: number, roleId: number): Promise<User> {
    saving.value = true
    error.value = null

    try {
      const response = await http.patch<ApiSuccessResponse<User>>(`/users/${id}/role`, {
        role_id: roleId,
      })
      return response.data.data
    } catch (err) {
      error.value = normalizeApiError(err)
      throw error.value
    } finally {
      saving.value = false
    }
  }

  return {
    items,
    pagination,
    loading,
    saving,
    error,
    fetchUsers,
    createUser,
    updateUser,
    updateUserStatus,
    assignUserRole,
  }
})
