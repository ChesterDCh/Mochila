import api from './api'
import { USE_MOCKS } from './config'
import { delay, envelope } from './mockClient'

// Reacciones en memoria para el modo mock, por video ("contenido:episodio")
const mockReactions = {}
const mockSummary = (contentId, episodeId) =>
  (mockReactions[`${contentId}:${episodeId ?? ''}`] ||= { likes: 0, dislikes: 0, my_reaction: null })

// Las reacciones son por video: en series se indica el episodio (episodeId);
// en películas y canciones va null.
export const reactionService = {
  // GET /content/{content}/reactions?episode_id= — { likes, dislikes, my_reaction: 'like'|'dislike'|null }
  async get(contentId, episodeId = null) {
    if (USE_MOCKS) {
      await delay(80)
      return envelope('Reacciones obtenidas exitosamente', { ...mockSummary(contentId, episodeId) })
    }
    const params = episodeId ? { episode_id: episodeId } : {}
    const { data } = await api.get(`/content/${contentId}/reactions`, { params })
    return data
  },

  // POST /content/{content}/reactions — type: 'like' | 'dislike' | 'none' (quitar)
  async react(contentId, episodeId, type) {
    if (USE_MOCKS) {
      await delay(120)
      const s = mockSummary(contentId, episodeId)
      if (s.my_reaction) s[`${s.my_reaction}s`]--
      s.my_reaction = type === 'none' ? null : type
      if (s.my_reaction) s[`${s.my_reaction}s`]++
      return envelope('Reacción registrada exitosamente', { ...s })
    }
    const { data } = await api.post(`/content/${contentId}/reactions`, { type, episode_id: episodeId })
    return data
  },
}
