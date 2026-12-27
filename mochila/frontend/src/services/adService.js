import api from './api'
import { USE_MOCKS } from './config'
import { delay, envelope } from './mockClient'
import { mockAd } from '@/mocks/data'

export const adService = {
  // GET /content/{content}/ad — anuncio para el siguiente corte publicitario del video (data: null si no toca).
  async getForContent(slug) {
    if (USE_MOCKS) {
      await delay()
      return envelope('Anuncio obtenido exitosamente', mockAd)
    }
    const { data } = await api.get(`/content/${slug}/ad`)
    return data
  },

  // POST /ads/{ad}/impression — el anuncio empezó a mostrarse.
  async trackImpression(id) {
    if (USE_MOCKS) return
    await api.post(`/ads/${id}/impression`)
  },

  // POST /ads/{ad}/click — el visitante abrió el enlace del anuncio.
  async trackClick(id) {
    if (USE_MOCKS) return
    await api.post(`/ads/${id}/click`)
  },
}
