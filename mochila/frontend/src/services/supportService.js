import api from './api'
import { USE_MOCKS } from './config'
import { delay, envelope } from './mockClient'

export const supportService = {
  // POST /support/contact — envía al buzón de soporte una consulta que el
  // chatbot no supo responder. conversation: [{ from: 'user' | 'bot', text }]
  async contact({ name, email, message, conversation = [] }) {
    if (USE_MOCKS) {
      await delay(400)
      return envelope('Tu consulta fue enviada. Te responderemos por correo lo antes posible.', null)
    }
    const { data } = await api.post('/support/contact', { name, email, message, conversation })
    return envelope(data.message, null)
  },
}
