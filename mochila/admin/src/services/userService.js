import api from './api'

export const userService = {
  async list(params = {}) {
    const { data } = await api.get('/users', { params })
    return data.data
  },

  async create(payload) {
    const { data } = await api.post('/users', payload)
    return data.data
  },

  async update(id, payload) {
    const { data } = await api.put(`/users/${id}`, payload)
    return data.data
  },

  async remove(id) {
    const { data } = await api.delete(`/users/${id}`)
    return data
  },

  async resetPassword(id) {
    const { data } = await api.post(`/users/${id}/reset-password`)
    return data
  },

  async toggleStatus(id) {
    const { data } = await api.patch(`/users/${id}/toggle-status`)
    return data.data
  },

  async updateProfile({ avatarFile, ...payload }, { onProgress } = {}) {
    if (avatarFile) {
      const form = new FormData()
      Object.entries(payload).forEach(([key, value]) => form.append(key, value ?? ''))
      form.append('avatar', avatarFile)
      form.append('_method', 'PUT')
      const onUploadProgress = (evt) => {
        if (onProgress && evt.total) onProgress(Math.round((evt.loaded / evt.total) * 100))
      }
      const { data } = await api.post('/users/profile/update', form, { onUploadProgress })
      return data.data
    }
    const { data } = await api.put('/users/profile/update', payload)
    return data.data
  },

  async changePassword(payload) {
    const { data } = await api.put('/users/profile/password', payload)
    return data
  },
}
