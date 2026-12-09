<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useAbility } from '@casl/vue'
import AppDataTable, { type TableHeader } from '@/components/common/AppDataTable.vue'
import ConfirmDialog from '@/components/common/ConfirmDialog.vue'
import ErrorAlert from '@/components/common/ErrorAlert.vue'
import PageHeader from '@/components/common/PageHeader.vue'
import StatusBadge from '@/components/common/StatusBadge.vue'
import { normalizeApiError } from '@/services/http'
import { useNotificationStore } from '@/stores/notifications'
import { useRolesStore } from '@/stores/roles'
import type { NormalizedApiError, Permission, Role } from '@/types/api'

const ability = useAbility()
const store = useRolesStore()
const notifications = useNotificationStore()

const dialogOpen = ref(false)
const editingRole = ref<Role | null>(null)
const formName = ref('')
const formSlug = ref('')
const formDescription = ref('')
const selectedPermissionIds = ref<number[]>([])
const formError = ref<NormalizedApiError | null>(null)

const deleteDialogOpen = ref(false)
const roleToDelete = ref<Role | null>(null)

const canCreate = computed(() => ability.can('create', 'Role'))
const canUpdate = computed(() => ability.can('update', 'Role'))
const canDelete = computed(() => ability.can('delete', 'Role'))
const canAssignPermissions = computed(() => ability.can('assign_permissions', 'Role'))

const headers: TableHeader[] = [
  { title: 'Rol', key: 'name' },
  { title: 'Slug', key: 'slug' },
  { title: 'Tipo', key: 'is_system' },
  { title: 'Permisos', key: 'permissions_count', align: 'center' },
  { title: 'Usuarios', key: 'users_count', align: 'center' },
  { title: 'Acciones', key: 'actions', align: 'end' },
]

const groupedPermissions = computed<Record<string, Permission[]>>(() => {
  return store.permissions.reduce<Record<string, Permission[]>>((acc, permission) => {
    if (!acc[permission.subject]) {
      acc[permission.subject] = []
    }
    acc[permission.subject]!.push(permission)
    return acc
  }, {})
})

function openCreate(): void {
  editingRole.value = null
  formName.value = ''
  formSlug.value = ''
  formDescription.value = ''
  selectedPermissionIds.value = []
  formError.value = null
  dialogOpen.value = true
}

function openEdit(role: Role): void {
  editingRole.value = role
  formName.value = role.name
  formSlug.value = role.slug
  formDescription.value = role.description ?? ''
  selectedPermissionIds.value = (role.permissions ?? []).map((p) => p.id)
  formError.value = null
  dialogOpen.value = true
}

async function saveRole(): Promise<void> {
  formError.value = null

  try {
    if (editingRole.value) {
      await store.updateRole(editingRole.value.id, {
        name: formName.value.trim(),
        slug: editingRole.value.is_system ? undefined : formSlug.value.trim(),
        description: formDescription.value.trim() || null,
      })

      if (canAssignPermissions.value) {
        await store.syncRolePermissions(editingRole.value.id, selectedPermissionIds.value)
      }

      notifications.show('Rol actualizado correctamente.', 'success')
    } else {
      await store.createRole({
        name: formName.value.trim(),
        slug: formSlug.value.trim(),
        description: formDescription.value.trim() || null,
        permission_ids: selectedPermissionIds.value,
      })
      notifications.show('Rol creado correctamente.', 'success')
    }

    dialogOpen.value = false
    await store.fetchRoles({ per_page: 50 })
  } catch (err) {
    formError.value = normalizeApiError(err)
  }
}

function promptDelete(role: Role): void {
  roleToDelete.value = role
  deleteDialogOpen.value = true
}

async function confirmDelete(): Promise<void> {
  if (!roleToDelete.value) {
    return
  }

  try {
    await store.deleteRole(roleToDelete.value.id)
    notifications.show('Rol eliminado correctamente.', 'success')
    deleteDialogOpen.value = false
    await store.fetchRoles({ per_page: 50 })
  } catch (err) {
    store.error = normalizeApiError(err)
    deleteDialogOpen.value = false
  }
}

onMounted(async () => {
  await store.fetchRoles({ per_page: 50 })
  if (ability.can('read', 'Permission')) {
    await store.fetchPermissions()
  }
})
</script>

<template>
  <div>
    <PageHeader
      title="Roles y Permisos"
      subtitle="Define roles y asigna permisos CASL evaluados en el servidor."
    >
      <template #actions>
        <v-btn
          v-if="canCreate"
          color="primary"
          variant="flat"
          prepend-icon="mdi-shield-plus-outline"
          @click="openCreate"
        >
          Nuevo rol
        </v-btn>
      </template>
    </PageHeader>

    <ErrorAlert :error="store.error" closable @close="store.error = null" />

    <AppDataTable
      :headers="headers"
      :items="(store.items as unknown as Record<string, unknown>[])"
      :loading="store.loading"
      :page="store.pagination.current_page"
      :per-page="store.pagination.per_page"
      :total="store.pagination.total"
    >
      <template #item.is_system="{ item }">
        <StatusBadge
          :label="(item as unknown as Role).is_system ? 'Sistema' : 'Personalizado'"
          :variant="(item as unknown as Role).is_system ? 'info' : 'neutral'"
        />
      </template>

      <template #item.permissions_count="{ item }">
        {{ (item as unknown as Role).permissions?.length ?? 0 }}
      </template>

      <template #item.actions="{ item }">
        <div class="d-flex justify-end ga-2">
          <v-btn
            v-if="canUpdate || canAssignPermissions"
            size="small"
            variant="text"
            color="primary"
            @click="openEdit(item as unknown as Role)"
          >
            Editar / Permisos
          </v-btn>
          <v-btn
            v-if="canDelete && !(item as unknown as Role).is_system"
            size="small"
            variant="tonal"
            color="error"
            @click="promptDelete(item as unknown as Role)"
          >
            Eliminar
          </v-btn>
        </div>
      </template>
    </AppDataTable>

    <v-dialog v-model="dialogOpen" max-width="640" scrollable>
      <v-card rounded="lg">
        <v-card-title class="pt-5 px-5">
          {{ editingRole ? `Editar rol: ${editingRole.name}` : 'Crear nuevo rol' }}
        </v-card-title>
        <v-card-text class="px-5">
          <ErrorAlert :error="formError" />
          <v-row dense>
            <v-col cols="12" sm="6">
              <v-text-field v-model="formName" label="Nombre" variant="outlined" density="comfortable" />
            </v-col>
            <v-col cols="12" sm="6">
              <v-text-field
                v-model="formSlug"
                label="Slug"
                :disabled="Boolean(editingRole?.is_system)"
                variant="outlined"
                density="comfortable"
              />
            </v-col>
          </v-row>
          <v-text-field
            v-model="formDescription"
            label="Descripción"
            variant="outlined"
            density="comfortable"
            class="mb-4"
          />

          <div v-if="store.permissions.length > 0" class="mt-2">
            <div class="text-subtitle-2 font-weight-bold mb-2">
              Matriz de permisos (CASL)
            </div>
            <v-row dense>
              <v-col
                v-for="(perms, subject) in groupedPermissions"
                :key="subject"
                cols="12"
                sm="6"
              >
                <v-card variant="outlined" rounded="md" class="pa-3 h-100">
                  <div class="text-caption font-weight-bold text-primary mb-2">
                    {{ subject }}
                  </div>
                  <v-checkbox
                    v-for="permission in perms"
                    :key="permission.id"
                    v-model="selectedPermissionIds"
                    :value="permission.id"
                    :label="permission.action"
                    density="compact"
                    hide-details
                  />
                </v-card>
              </v-col>
            </v-row>
          </div>
        </v-card-text>
        <v-card-actions class="px-5 pb-4 justify-end">
          <v-btn variant="text" @click="dialogOpen = false">
            Cancelar
          </v-btn>
          <v-btn color="primary" variant="flat" :loading="store.saving" @click="saveRole">
            Guardar
          </v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>

    <ConfirmDialog
      v-model="deleteDialogOpen"
      title="Eliminar rol"
      :message="`¿Deseas eliminar el rol ${roleToDelete?.name}?`"
      confirm-color="error"
      :loading="store.saving"
      @confirm="confirmDelete"
    />
  </div>
</template>
