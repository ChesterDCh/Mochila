import { defineStore } from 'pinia'
import { genreService } from '@/services/genreService'

export const useCatalogStore = defineStore('catalog', {
  state: () => ({
    genres: [],
    loaded: false,
  }),

  actions: {
    async ensureGenres() {
      if (this.loaded) return this.genres
      const { data } = await genreService.list()
      this.genres = data
      this.loaded = true
      return this.genres
    },
  },
})
