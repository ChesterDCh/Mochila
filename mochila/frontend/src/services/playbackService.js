import api from './api'
import { USE_MOCKS } from './config'

// Registro de reproducciones para las estadísticas del panel de administración.
// En modo mock no hay backend que las reciba, así que no se envía nada.
export const playbackService = {
  // POST /playback/start — abre una sesión de reproducción y devuelve su id.
  async start({ contentId, episodeId = null, songId = null }) {
    if (USE_MOCKS) return null
    const { data } = await api.post('/playback/start', {
      content_id: contentId,
      episode_id: episodeId,
      song_id: songId,
    })
    return data.data.id
  },

  // PUT /playback/{session} — tiempo reproducido acumulado y posición actual.
  async progress(sessionId, { secondsWatched, position, completed }) {
    if (USE_MOCKS || !sessionId) return
    await api.put(`/playback/${sessionId}`, {
      seconds_watched: secondsWatched,
      position,
      completed,
    })
  },
}
