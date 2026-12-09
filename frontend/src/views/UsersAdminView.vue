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
import { useUsersStore } from '@/stores/users'
import type { NormalizedApiError, User } from '@/types/api'

const ability = useAbility()
const usersStore = useUsersStore()
const rolesStore = useRolesStore()
const notifications = useNotificationStore()

const search = ref('')
const page = ref(1)

const dialogOpen = ref(false)
const editingUser = ref<User | null>(null)
const formName = ref('')
const formEmail = ref('')
const formPassword = ref('')
const formRoleId = ref<number | null>(null)
const formError = ref<NormalizedApiError | null>(null)

const statusDialogOpen = ref(false)
const targetUser = ref<User | null>(null)

const canCreate = computed(() => ability.can('create', 'User'))
const canUpdate = computed(() => ability.can('update', 'User'))
const canAssignRole = computed(() => ability.can('assign_role', 'User'))
const canDeactivate = computed(() => ability.can('deactivate', 'User'))

const headers: TableHeader[] = [
  { title: 'Nombre', key: 'name' },
  { title: 'Correo', key: 'email' },
  { title: 'Rol', key: 'role' },
  { title: 'Estado', key: 'is_active' },
  { title: 'Acciones', key: 'actions', align: 'end' },
]

async function load(): Promise<void> {
  await usersStore.fetchUsers({
    search: search.value || undefined,
    page: page.value,
    per_page: 15,
  })
}

function openCreate(): void {
  editingUser.value = null
  formName.value = ''
  formEmail.value = ''
  formPassword.value = ''
  formRoleId.value = rolesStore.items[0]?.id ?? null
  formError.value = null
  dialogOpen.value = true
}

function openEdit(user: User): void {
  editingUser.value = user
  formName.value = user.name
  formEmail.value = user.email
  formPassword.value = ''
  formRoleId.value = user.role_id
  formError.value = null
  dialogOpen.value = true
}

async function saveUser(): Promise<void> {
  formError.value = null

  try {
    if (editingUser.value) {
      await usersStore.updateUser(editingUser.value.id, {
        name: formName.value.trim(),
        email: formEmail.value.trim(),
        ...(formPassword.value ? { password: formPassword.value } : {}),
      })

      if (canAssignRole.value && formRoleId.value && formRoleId.value !== editingUser.value.role_id) {
        await usersStore.assignUserRole(editingUser.value.id, formRoleId.value)
      }

      notifications.show('Usuario actualizado correctamente.', 'success')
    } else if (formRoleId.value) {
      await usersStore.createUser({
        name: formName.value.trim(),
        email: formEmail.value.trim(),
        password: formPassword.value,
        role_id: formRoleId.value,
      })

      notifications.show('Usuario creado correctamente.', 'success')
    }

    dialogOpen.value = false
    await load()
  } catch (err) {
    formError.value = normalizeApiError(err)
  }
}

function promptStatusChange(user: User): void {
  targetUser.value = user
  statusDialogOpen.value = true
}

async function confirmStatusChange(): Promise<void> {
  if (!targetUser.value) {
    return
  }

  try {
    const nextState = !targetUser.value.is_active
    await usersStore.updateUserStatus(targetUser.value.id, nextState)
    notifications.show(
      nextState ? 'Usuario activado correctamente.' : 'Usuario desactivado y tokens revocados.',
      'success',
    )
    statusDialogOpen.value = false
    await load()
  } catch (err) {
    usersStore.error = normalizeApiError(err)
  }
}

function applySearch(): void {
  page.value = 1
  load()
}

function onPageChange(nextPage: number): void {
  page.value = nextPage
  load()
}

onMounted(async () => {
  await load()
  if (ability.can('read', 'Role')) {
    await rolesStore.fetchRoles({ per_page: 100 })
  }
})
</script>

<template>
  <div>
    <PageHeader
      title="Gestión de Usuarios"
      subtitle="Administra cuentas, asignación de roles y estado de acceso."
    >
      <template #actions>
        <v-btn
          v-if="canCreate"
          color="primary"
          variant="flat"
          prepend-icon="mdi-account-plus-outline"
          @click="openCreate"
        >
          Nuevo usuario
        </v-btn>
      </template>
    </PageHeader>

    <ErrorAlert :error="usersStore.error" closable @close="usersStore.error = null" />

    <v-card variant="outlined" rounded="lg" class="pa-4 mb-4">
      <v-row align="center" dense>
        <v-col cols="12" sm="8" md="5">
          <v-text-field
            v-model="search"
            label="Buscar por nombre o correo"
            prepend-inner-icon="mdi-magnify"
            variant="outlined"
            density="compact"
            hide-details
            clearable
            @keyup.enter="applySearch"
          />
        </v-col>
        <v-col cols="12" sm="4" md="2">
          <v-btn color="primary" variant="flat" @click="applySearch">
            Buscar
          </v-btn>
        </v-col>
      </v-row>
    </v-card>

    <AppDataTable
      :headers="headers"
      :items="(usersStore.items as unknown as Record<string, unknown>[])"
      :loading="usersStore.loading"
      :page="usersStore.pagination.current_page"
      :per-page="usersStore.pagination.per_page"
      :total="usersStore.pagination.total"
      @update:page="onPageChange"
    >
      <template #item.role="{ item }">
        <StatusBadge :label="(item as unknown as User).role?.name ?? 'Sin rol'" variant="info" />
      </template>

      <template #item.is_active="{ item }">
        <StatusBadge
          :label="(item as unknown as User).is_active ? 'Activo' : 'Inactivo'"
          :variant="(item as unknown as User).is_active ? 'success' : 'error'"
        />
      </template>

      <template #item.actions="{ item }">
        <div class="d-flex justify-end ga-2">
          <v-btn
            v-if="canUpdate || canAssignRole"
            size="small"
            variant="text"
            color="primary"
            @click="openEdit(item as unknown as User)"
          >
            Editar
          </v-btn>
          <v-btn
            v-if="canDeactivate"
            size="small"
            variant="tonal"
            :color="(item as unknown as User).is_active ? 'error' : 'success'"
            @click="promptStatusChange(item as unknown as User)"
          >
            {{ (item as unknown as User).is_active ? 'Desactivar' : 'Activar' }}
          </v-btn>
        </div>
      </template>
    </AppDataTable>

    <v-dialog v-model="dialogOpen" max-width="480">
      <v-card rounded="lg">
        <v-card-title class="pt-5 px-5">
          {{ editingUser ? 'Editar usuario' : 'Crear usuario' }}
        </v-card-title>
        <v-card-text class="px-5">
          <ErrorAlert :error="formError" />
          <v-text-field v-model="formName" label="Nombre" variant="outlined" density="comfortable" class="mb-3" />
          <v-text-field v-model="formEmail" label="Correo electrónico" type="email" variant="outlined" density="comfortable" class="mb-3" />
          <v-text-field
            v-model="formPassword"
            :label="editingUser ? 'Nueva contraseña (opcional)' : 'Contraseña (mín. 8 caracteres)'"
            type="password"
            variant="outlined"
            density="comfortable"
            class="mb-3"
          />
          <v-select
            v-if="rolesStore.items.length > 0 && (!editingUser || canAssignRole)"
            v-model="formRoleId"
            label="Rol asignado"
            :items="rolesStore.items"
            item-title="name"
            item-value="id"
            variant="outlined"
            density="comfortable"
          />
        </v-card-text>
        <v-card-actions class="px-5 pb-4 justify-end">
          <v-btn variant="text" @click="dialogOpen = false">
            Cancelar
          </v-btn>
          <v-btn color="primary" variant="flat" :loading="usersStore.saving" @click="saveUser">
            Guardar
          </v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>

    <ConfirmDialog
      v-model="statusDialogOpen"
      :title="targetUser?.is_active ? 'Desactivar usuario' : 'Activar usuario'"
      :message="
        targetUser?.is_active
          ? `¿Deseas desactivar a ${targetUser?.name}? Sus sesiones activas serán revocadas.`
          : `¿Deseas reactivar el acceso para ${targetUser?.name}?`
      "
      :confirm-color="targetUser?.is_active ? 'error' : 'success'"
      :loading="usersStore.saving"
      @confirm="confirmStatusChange"
    />
  </div>
</template>
