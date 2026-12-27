import { createRouter, createWebHashHistory } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useUiStore } from '@/stores/ui'
import { getToken } from '@/services/api'

const routes = [
  { path: '/', name: 'Home', component: () => import('@/views/Home.vue'), meta: { hideBreadcrumb: true } },
  { path: '/peliculas', name: 'Movies', component: () => import('@/views/CatalogList.vue'), props: { type: 'movie', title: 'PelÃ­culas' }, meta: { breadcrumb: [{ label: 'PelÃ­culas' }] } },
  { path: '/series', name: 'SeriesList', component: () => import('@/views/CatalogList.vue'), props: { type: 'serie', title: 'Series' }, meta: { breadcrumb: [{ label: 'Series' }] } },
  { path: '/musica', name: 'Music', component: () => import('@/views/CatalogList.vue'), props: { type: 'music', title: 'MÃºsica' }, meta: { breadcrumb: [{ label: 'MÃºsica' }] } },
  { path: '/documentos', name: 'Documents', component: () => import('@/views/CatalogList.vue'), props: { type: 'document', title: 'Documentos' }, meta: { breadcrumb: [{ label: 'Documentos' }] } },
  { path: '/archivos', alias: '/compactados', name: 'Archives', component: () => import('@/views/CatalogList.vue'), props: { type: 'archive', title: 'Archivos' }, meta: { breadcrumb: [{ label: 'Archivos' }] } },
  { path: '/radio', name: 'Radio', component: () => import('@/views/Radio.vue'), meta: { breadcrumb: [{ label: 'Radio' }] } },
  { path: '/tv', name: 'Tv', component: () => import('@/views/Tv.vue'), meta: { breadcrumb: [{ label: 'TelevisiÃ³n' }] } },
  // Explorador tipo FTP de Mochila Offline: las categorÃ­as de la mochila,
  // la subida de contenido por la cuenta Gestor y las vistas de archivo.
  { path: '/offline', name: 'OfflineFTP', component: () => import('@/views/OfflineExplorer.vue'), meta: { breadcrumb: [{ label: 'Mochila Offline' }] } },
  // Estanquillo: libros y audiolibros (feed, Panel de Control y Mochila Offline)
  { path: '/estanquillo', name: 'Estanquillo', component: () => import('@/views/Estanquillo.vue'), meta: { breadcrumb: [{ label: 'Estanquillo' }] } },
  { path: '/genero/:slug', name: 'Genre', component: () => import('@/views/CatalogList.vue'), props: true },
  { path: '/colecciones', name: 'Collections', component: () => import('@/views/Collections.vue'), meta: { breadcrumb: [{ label: 'Colecciones' }] } },
  { path: '/coleccion/:slug', name: 'CollectionDetail', component: () => import('@/views/CollectionDetail.vue'), props: true, meta: { breadcrumb: [{ label: 'Colecciones', to: { name: 'Collections' } }] } },
  { path: '/contenido/:slug', name: 'ContentDetail', component: () => import('@/views/ContentDetail.vue'), props: true },
  { path: '/serie/:slug', name: 'SeriesDetail', component: () => import('@/views/SeriesDetail.vue'), props: true },
  { path: '/buscar', name: 'Search', component: () => import('@/views/SearchResults.vue'), meta: { breadcrumb: [{ label: 'BÃºsqueda' }] } },
  { path: '/notificaciones', name: 'Notifications', component: () => import('@/views/Notifications.vue'), meta: { breadcrumb: [{ label: 'Notificaciones' }] } },
  // Panel de Control (marca Mochila, inspirado en admin.picta.cu): gestiona
  // el contenido que se visualiza en la pÃ¡gina principal.
  {
    path: '/panel',
    // Import diferido: evita el ciclo router â†’ AdminLayout â†’ auth â†’ api â†’ router
    component: () => import('@/components/admin/AdminLayout.vue'),
    meta: { requiresAuth: true, hideBreadcrumb: true },
    children: [
      { path: '', name: 'AdminDashboard', component: () => import('@/views/admin/AdminDashboard.vue'), meta: { title: 'Panel de Control' } },
      { path: 'portada', name: 'AdminPortada', component: () => import('@/views/admin/AdminPortada.vue'), meta: { title: 'PÃ¡gina principal' } },
      { path: 'publicaciones', name: 'AdminPublications', component: () => import('@/views/admin/AdminPublications.vue'), meta: { title: 'Publicaciones' } },
      { path: 'publicaciones/adicionar', name: 'AdminPublicationAdd', component: () => import('@/views/admin/AdminPublicationAdd.vue'), meta: { title: 'Adicionar publicaciÃ³n' } },
      { path: 'libros', name: 'AdminBooks', component: () => import('@/views/admin/AdminBooks.vue'), meta: { title: 'Libros' } },
      { path: 'series', name: 'AdminSeries', component: () => import('@/views/admin/AdminSeries.vue'), meta: { title: 'Series' } },
      { path: 'temporadas', name: 'AdminSeasons', component: () => import('@/views/admin/AdminSeasons.vue'), meta: { title: 'Temporadas' } },
      { path: 'listas', name: 'AdminLists', component: () => import('@/views/admin/AdminLists.vue'), meta: { title: 'Listas de reproducciÃ³n' } },
      { path: 'sugerencias', name: 'AdminSuggestions', component: () => import('@/views/admin/AdminSuggestions.vue'), meta: { title: 'Sugerencias de contenido' } },
      { path: 'comentarios', name: 'AdminComments', component: () => import('@/views/admin/AdminComments.vue'), meta: { title: 'Comentarios' } },
    ],
  },
  { path: '/ver/:slug', name: 'Player', component: () => import('@/views/Player.vue'), props: true },
  { path: '/login', name: 'Login', component: () => import('@/views/Login.vue'), meta: { breadcrumb: [{ label: 'Iniciar sesiÃ³n' }] } },
  { path: '/registro', name: 'Register', component: () => import('@/views/Register.vue'), meta: { breadcrumb: [{ label: 'Registro' }] } },
  { path: '/recuperar-contrasena', name: 'ForgotPassword', component: () => import('@/views/ForgotPassword.vue'), meta: { breadcrumb: [{ label: 'Recuperar contraseÃ±a' }] } },
  // Enlace del correo de recuperaciÃ³n (?token&email)
  { path: '/restablecer-contrasena', name: 'ResetPassword', component: () => import('@/views/ResetPassword.vue'), meta: { breadcrumb: [{ label: 'Restablecer contraseÃ±a' }] } },
  // URI de redirecciÃ³n registrada en Google/Facebook (ver FRONTEND_URL del backend)
  { path: '/auth/:provider(google|facebook)/callback', name: 'AuthCallback', component: () => import('@/views/AuthCallback.vue'), props: true, meta: { hideBreadcrumb: true } },
  { path: '/mi-cuenta', name: 'MyAccount', component: () => import('@/views/MyAccount.vue'), meta: { requiresAuth: true, breadcrumb: [{ label: 'Mi cuenta' }] } },
  { path: '/mi-cesta', name: 'MyBasket', component: () => import('@/views/MyBasket.vue'), meta: { requiresAuth: true, breadcrumb: [{ label: 'Mi cesta' }] } },
  { path: '/mis-playlists', name: 'MyPlaylists', component: () => import('@/views/MyPlaylists.vue'), meta: { requiresAuth: true, breadcrumb: [{ label: 'Mis playlists' }] } },
  { path: '/playlist/:id', name: 'PlaylistDetail', component: () => import('@/views/PlaylistDetail.vue'), props: true },
  { path: '/:pathMatch(.*)*', name: 'NotFound', component: () => import('@/views/NotFound.vue'), meta: { breadcrumb: [{ label: 'PÃ¡gina no encontrada' }] } },
]

const router = createRouter({
  history: createWebHashHistory(),
  routes,
  scrollBehavior(to, from, savedPosition) {
    if (savedPosition) return savedPosition
    return { top: 0 }
  },
})

router.beforeEach(async (to, from) => {
  // Efecto de carga con el icono de la mochila al cambiar de pÃ¡gina
  if (from.name) {
    try {
      useUiStore().beginLoading('Cargandoâ€¦')
    } catch {
      /* el store aÃºn no estÃ¡ disponible en la navegaciÃ³n inicial */
    }
  }
  if (!to.meta.requiresAuth) return true
  const auth = useAuthStore()
  if (auth.isAuthenticated) return true
  // Al abrir o recargar directamente una ruta privada, la sesiÃ³n guardada aÃºn
  // no se ha validado: se comprueba antes de mandar al login.
  if (!auth.ready && getToken()) {
    await auth.fetchCurrentUser()
    if (auth.isAuthenticated) return true
  }
  return { name: 'Login', query: { redirect: to.fullPath } }
})

router.afterEach((to, from) => {
  if (!from.name) return
  try {
    useUiStore().endLoading(420)
  } catch {
    /* sin store no hay loader que ocultar */
  }
})

router.onError(() => {
  try {
    useUiStore().endLoading(0)
  } catch {
    /* nada que hacer */
  }
})

export default router
