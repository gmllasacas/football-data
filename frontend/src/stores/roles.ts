import { ref } from 'vue'
import { defineStore } from 'pinia'
import { http, normalizeApiError } from '@/services/http'
import type { ApiSuccessResponse, NormalizedApiError, PaginationMeta, Permission, Role } from '@/types/api'

export interface RolePayload {
  name: string
  slug?: string
  description?: string | null
  permission_ids?: number[]
}

export const useRolesStore = defineStore('roles', () => {
  const items = ref<Role[]>([])
  const permissions = ref<Permission[]>([])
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

  async function fetchRoles(params: { search?: string; page?: number; per_page?: number } = {}): Promise<void> {
    loading.value = true
    error.value = null

    try {
      const response = await http.get<ApiSuccessResponse<Role[]>>('/roles', { params })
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

  async function fetchPermissions(): Promise<void> {
    try {
      const response = await http.get<ApiSuccessResponse<Permission[]>>('/permissions')
      permissions.value = response.data.data
    } catch (err) {
      error.value = normalizeApiError(err)
    }
  }

  async function createRole(payload: RolePayload): Promise<Role> {
    saving.value = true
    error.value = null

    try {
      const response = await http.post<ApiSuccessResponse<Role>>('/roles', payload)
      return response.data.data
    } catch (err) {
      error.value = normalizeApiError(err)
      throw error.value
    } finally {
      saving.value = false
    }
  }

  async function updateRole(id: number, payload: RolePayload): Promise<Role> {
    saving.value = true
    error.value = null

    try {
      const response = await http.put<ApiSuccessResponse<Role>>(`/roles/${id}`, payload)
      return response.data.data
    } catch (err) {
      error.value = normalizeApiError(err)
      throw error.value
    } finally {
      saving.value = false
    }
  }

  async function syncRolePermissions(id: number, permissionIds: number[]): Promise<Role> {
    saving.value = true
    error.value = null

    try {
      const response = await http.put<ApiSuccessResponse<Role>>(`/roles/${id}/permissions`, {
        permission_ids: permissionIds,
      })
      return response.data.data
    } catch (err) {
      error.value = normalizeApiError(err)
      throw error.value
    } finally {
      saving.value = false
    }
  }

  async function deleteRole(id: number): Promise<void> {
    saving.value = true
    error.value = null

    try {
      await http.delete(`/roles/${id}`)
    } catch (err) {
      error.value = normalizeApiError(err)
      throw error.value
    } finally {
      saving.value = false
    }
  }

  return {
    items,
    permissions,
    pagination,
    loading,
    saving,
    error,
    fetchRoles,
    fetchPermissions,
    createRole,
    updateRole,
    syncRolePermissions,
    deleteRole,
  }
})
