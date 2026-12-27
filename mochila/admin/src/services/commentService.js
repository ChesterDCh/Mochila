import api from './api'

export const commentService = {
  async list(status = 'pending', page = 1) {
    const { data } = await api.get('/moderacion/comentarios', { params: { status, page } })
    return data.data
  },

  async approve(id) {
    const { data } = await api.patch(`/comments/${id}/approve`)
    return data.data
  },

  async remove(id) {
    const { data } = await api.delete(`/comments/${id}`)
    return data
  },
}
