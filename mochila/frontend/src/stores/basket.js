import { defineStore } from 'pinia'
import { basketService } from '@/services/basketService'

// Cesta de descargas del usuario: contenidos, canciones, temporadas y episodios guardados
// para descargarlos más tarde. Un "target" es { content_id } | { song_id } | { season_id } | { episode_id }.
function matches(item, target) {
  if (target.song_id) return item.song_id === target.song_id
  if (target.season_id) return item.season_id === target.season_id
  if (target.episode_id) return item.episode_id === target.episode_id
  return item.content_id === target.content_id && !item.song_id && !item.season_id && !item.episode_id
}

export const useBasketStore = defineStore('basket', {
  state: () => ({ items: [], loaded: false }),

  getters: {
    count: (state) => state.items.length,
    has: (state) => (target) => state.items.some((item) => matches(item, target)),
  },

  actions: {
    async load() {
      const { data } = await basketService.list()
      this.items = data
      this.loaded = true
    },

    async add(target) {
      const { data } = await basketService.add(target)
      if (!this.items.some((item) => item.id === data.id)) this.items.unshift(data)
    },

    async remove(id) {
      await basketService.remove(id)
      this.items = this.items.filter((item) => item.id !== id)
    },

    // Agrega o quita, según si ya está
    async toggle(target) {
      const existing = this.items.find((item) => matches(item, target))
      if (existing) await this.remove(existing.id)
      else await this.add(target)
    },

    clear() {
      this.items = []
      this.loaded = false
    },
  },
})
