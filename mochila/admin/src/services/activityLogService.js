import api from './api'

export const activityLogService = {
  async list(params = {}) {
    const { data } = await api.get('/activity-logs', { params: { page: 1, per_page: 20, ...params } })
    return data.data
  },
}
