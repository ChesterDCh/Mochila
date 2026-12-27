import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const routes = [
  { path: '/login', name: 'Login', component: () => import('@/views/Login.vue') },
  {
    path: '/',
    component: () => import('@/layouts/AdminLayout.vue'),
    meta: { requiresAuth: true },
    children: [
      { path: '', name: 'Dashboard', component: () => import('@/views/DashboardHome.vue') },
      { path: 'perfil', name: 'Profile', component: () => import('@/views/Profile.vue') },
      { path: 'peliculas', name: 'Movies', component: () => import('@/views/content/MovieList.vue') },
      { path: 'series', name: 'Series', component: () => import('@/views/content/SeriesList.vue') },
      { path: 'colecciones', name: 'Collections', component: () => import('@/views/collections/CollectionList.vue') },
      { path: 'generos', name: 'Genres', component: () => import('@/views/genres/GenreList.vue') },
      { path: 'musica', name: 'Music', component: () => import('@/views/music/MusicManager.vue') },
      // Documentos (PDF, Word…) y compactados (ZIP/RAR/7z con contraseña): la misma vista
      { path: 'documentos', name: 'Documents', component: () => import('@/views/documents/DocumentList.vue'), props: { type: 'document' } },
      { path: 'compactados', name: 'Archives', component: () => import('@/views/documents/DocumentList.vue'), props: { type: 'archive' } },
      { path: 'radio', name: 'Radio', component: () => import('@/views/radio/RadioManager.vue') },
      {
        path: 'anuncios',
        name: 'Ads',
        component: () => import('@/views/ads/AdList.vue'),
        meta: { roles: ['administrador'] },
      },
      { path: 'comentarios', name: 'Comments', component: () => import('@/views/comments/CommentModeration.vue') },
      {
        path: 'usuarios',
        name: 'Users',
        component: () => import('@/views/users/UserList.vue'),
        meta: { roles: ['administrador'] },
      },
      {
        path: 'bitacora',
        name: 'ActivityLog',
        component: () => import('@/views/activity/ActivityLog.vue'),
        meta: { roles: ['administrador'] },
      },
    ],
  },
  { path: '/sin-permiso', name: 'NotAllowed', component: () => import('@/views/NotAllowed.vue') },
  { path: '/:pathMatch(.*)*', name: 'NotFound', component: () => import('@/views/NotFound.vue') },
]

const router = createRouter({
  history: createWebHistory(),
  routes,
})

router.beforeEach(async (to) => {
  const auth = useAuthStore()

  if (!auth.ready) {
    await auth.fetchCurrentUser()
  }

  if (!to.meta.requiresAuth) return true

  if (!auth.isAuthenticated) {
    return { name: 'Login', query: { redirect: to.fullPath } }
  }

  const requiredRoles = to.meta.roles
  if (requiredRoles && !requiredRoles.some((r) => auth.roleNames.includes(r))) {
    return { name: 'NotAllowed' }
  }

  return true
})

export default router
