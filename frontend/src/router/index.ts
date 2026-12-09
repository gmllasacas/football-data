import { createRouter, createWebHistory, type RouteRecordRaw } from 'vue-router'
import { appAbility } from '@/abilities/defineAbility'
import MainLayout from '@/layouts/MainLayout.vue'
import { useAuthStore } from '@/stores/auth'

const routes: RouteRecordRaw[] = [
  {
    path: '/login',
    name: 'login',
    component: () => import('@/views/LoginView.vue'),
    meta: { guestOnly: true },
  },
  {
    path: '/',
    component: MainLayout,
    meta: { requiresAuth: true },
    children: [
      {
        path: '',
        redirect: '/competitions',
      },
      {
        path: 'competitions',
        name: 'competitions',
        component: () => import('@/views/CompetitionsView.vue'),
        meta: { action: 'read', subject: 'Competition' },
      },
      {
        path: 'competitions/:code',
        name: 'competition-detail',
        component: () => import('@/views/CompetitionDetailView.vue'),
        meta: { action: 'read', subject: 'Competition' },
      },
      {
        path: 'teams',
        name: 'teams',
        component: () => import('@/views/TeamsView.vue'),
        meta: { action: 'read', subject: 'Team' },
      },
      {
        path: 'teams/:id',
        name: 'team-detail',
        component: () => import('@/views/TeamDetailView.vue'),
        meta: { action: 'read', subject: 'Team' },
      },
      {
        path: 'players',
        name: 'players',
        component: () => import('@/views/PlayersView.vue'),
        meta: { action: 'read', subject: 'Player' },
      },
      {
        path: 'admin/users',
        name: 'admin-users',
        component: () => import('@/views/UsersAdminView.vue'),
        meta: { action: 'read', subject: 'User' },
      },
      {
        path: 'admin/roles',
        name: 'admin-roles',
        component: () => import('@/views/RolesAdminView.vue'),
        meta: { action: 'read', subject: 'Role' },
      },
      {
        path: 'forbidden',
        name: 'forbidden',
        component: () => import('@/views/ForbiddenView.vue'),
      },
    ],
  },
  {
    path: '/:pathMatch(.*)*',
    redirect: '/competitions',
  },
]

const router = createRouter({
  history: createWebHistory(),
  routes,
})

router.beforeEach(async (to) => {
  const authStore = useAuthStore()

  if (authStore.token && !authStore.initialized) {
    try {
      await authStore.fetchMe()
    } catch {
      return { name: 'login' }
    }
  }

  if (to.meta.guestOnly && authStore.isAuthenticated) {
    return { name: 'competitions' }
  }

  if (to.meta.requiresAuth && !authStore.isAuthenticated) {
    return { name: 'login', query: { redirect: to.fullPath } }
  }

  const requiredAction = to.meta.action as string | undefined
  const requiredSubject = to.meta.subject as string | undefined

  if (requiredAction && requiredSubject && !appAbility.can(requiredAction, requiredSubject)) {
    return { name: 'forbidden' }
  }

  return true
})

export default router
