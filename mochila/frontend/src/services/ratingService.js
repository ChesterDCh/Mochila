import api from './api'
import { USE_MOCKS } from './config'
import { delay, envelope } from './mockClient'
import { contents, mockRatingsCountByContentId, mockUserRatings } from '@/mocks/data'

export const ratingService = {
  // GET /content/{content}/ratings/me — mi valoración (1-10) o null.
  async getMyRating(contentId) {
    if (USE_MOCKS) {
      await delay(80)
      return envelope('Valoración obtenida exitosamente', mockUserRatings[contentId] ?? null)
    }
    const { data } = await api.get(`/content/${contentId}/ratings/me`)
    return envelope(data.message, data.data?.rating ?? null)
  },

  // POST /content/{content}/ratings — crea o actualiza mi valoración (escala 1-10).
  async rate(contentId, rating) {
    if (USE_MOCKS) {
      await delay(150)
      const content = contents.find((c) => c.id === contentId)
      const prevCount = mockRatingsCountByContentId[contentId] ?? 0
      const prevUserRating = mockUserRatings[contentId]
      const prevTotal = (content.rating || 0) * prevCount

      let newCount = prevCount
      let newTotal = prevTotal
      if (prevUserRating != null) {
        newTotal = prevTotal - prevUserRating + rating
      } else {
        newTotal = prevTotal + rating
        newCount = prevCount + 1
      }

      mockUserRatings[contentId] = rating
      mockRatingsCountByContentId[contentId] = newCount
      content.rating = Math.round((newTotal / newCount) * 10) / 10

      return envelope('Valoración registrada exitosamente', {
        rating,
        content_rating: content.rating,
        ratings_count: newCount,
      })
    }
    const { data } = await api.post(`/content/${contentId}/ratings`, { rating })
    return envelope(data.message, {
      rating: data.data.rating.rating,
      content_rating: data.data.content_rating,
      ratings_count: data.data.ratings_count,
    })
  },

  // DELETE /content/{content}/ratings — elimina mi valoración.
  async removeRating(contentId) {
    if (USE_MOCKS) {
      await delay(120)
      const content = contents.find((c) => c.id === contentId)
      const prevCount = mockRatingsCountByContentId[contentId] ?? 0
      const prevUserRating = mockUserRatings[contentId]
      if (prevUserRating == null) {
        return envelope('No tienes una valoración registrada para este contenido', null)
      }

      const newCount = Math.max(0, prevCount - 1)
      const newTotal = (content.rating || 0) * prevCount - prevUserRating
      content.rating = newCount > 0 ? Math.round((newTotal / newCount) * 10) / 10 : 0
      mockRatingsCountByContentId[contentId] = newCount
      delete mockUserRatings[contentId]

      return envelope('Valoración eliminada exitosamente', {
        content_rating: content.rating,
        ratings_count: newCount,
      })
    }
    const { data } = await api.delete(`/content/${contentId}/ratings`)
    return envelope(data.message, {
      content_rating: data.data.content_rating,
      ratings_count: data.data.ratings_count,
    })
  },
}
