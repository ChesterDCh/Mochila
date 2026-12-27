import { defineStore } from 'pinia'

// Migas de pan de las páginas cuyo título viene de la API (ficha, colección, género...).
// Se guardan junto al path de la ruta para no mostrar las de la página anterior
// mientras la nueva carga; si no coinciden se usa meta.breadcrumb de la ruta.
export const useBreadcrumbStore = defineStore('breadcrumb', {
  state: () => ({
    path: null,
    items: null,
  }),

  actions: {
    set(path, items) {
      this.path = path
      this.items = items.filter(Boolean)
    },
  },
})
