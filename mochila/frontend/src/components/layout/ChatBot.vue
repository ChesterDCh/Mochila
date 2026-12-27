<template>
  <!-- Panel del asistente: se abre desde «Asistente de ayuda» en el menú de perfil -->
  <Teleport to="body">
    <Transition name="chat-pop">
      <section v-if="open" class="chat-panel" role="dialog" aria-label="Asistente de ayuda">
        <header class="chat-header">
          <div>
            <p class="chat-title">Asistente Mochila</p>
            <p class="chat-subtitle">Respuestas rápidas sobre la plataforma</p>
          </div>
          <button class="icon-btn" type="button" aria-label="Cerrar chat" @click="open = false">&times;</button>
        </header>

        <div ref="scroller" class="chat-body">
          <div v-for="(msg, i) in messages" :key="i" class="msg" :class="msg.from">
            <p>{{ msg.text }}</p>
            <router-link v-if="msg.link" :to="msg.link.to" class="msg-link" @click="open = false">
              {{ msg.link.label }} →
            </router-link>
          </div>

          <div v-if="!contactOpen && !sent && messages.length === 1" class="suggestions">
            <button v-for="s in suggestions" :key="s" type="button" class="chip" @click="send(s)">{{ s }}</button>
          </div>

          <form v-if="contactOpen" class="contact-form" @submit.prevent="submitContact">
            <p class="contact-intro">Déjanos tus datos y te responderemos por correo.</p>
            <div class="form-field">
              <label for="chat-name">Nombre</label>
              <input id="chat-name" v-model.trim="contact.name" type="text" maxlength="100" required />
            </div>
            <div class="form-field">
              <label for="chat-email">Correo electrónico</label>
              <input id="chat-email" v-model.trim="contact.email" type="email" maxlength="150" required />
            </div>
            <div class="form-field">
              <label for="chat-message">Tu consulta</label>
              <textarea id="chat-message" v-model.trim="contact.message" rows="3" minlength="5" maxlength="2000" required />
            </div>
            <p v-if="contactError" class="form-error">{{ contactError }}</p>
            <div class="contact-actions">
              <button type="button" class="btn btn-ghost btn-chat" @click="contactOpen = false">Cancelar</button>
              <button type="submit" class="btn btn-primary btn-chat" :disabled="sending">
                {{ sending ? 'Enviando…' : 'Enviar correo' }}
              </button>
            </div>
          </form>
        </div>

        <form class="chat-input" @submit.prevent="send(draft)">
          <input v-model="draft" type="text" placeholder="Escribe tu pregunta…" maxlength="500" :disabled="contactOpen" />
          <button class="btn btn-primary btn-chat" type="submit" :disabled="!draft.trim() || contactOpen">Enviar</button>
        </form>
        <button v-if="!contactOpen" type="button" class="contact-link" @click="openContact()">
          ¿No encuentras lo que buscas? Escríbenos un correo
        </button>
      </section>
    </Transition>
  </Teleport>
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useUiStore } from '@/stores/ui'
import { supportService } from '@/services/supportService'
import { findAnswer } from '@/utils/chatbotKnowledge'
import { clearErrors } from '@/utils/errorsUtils'

const auth = useAuthStore()
const ui = useUiStore()
const route = useRoute()

// El estado vive en el store de UI para abrirlo desde el menú de perfil
const open = computed({
  get: () => ui.chatOpen,
  set: (value) => (value ? ui.openChat() : ui.closeChat()),
})

const draft = ref('')
const scroller = ref(null)
const messages = ref([
  { from: 'bot', text: '¡Hola! Soy el asistente de Mochila. Pregúntame sobre películas, series, música, tu cuenta, tus listas o descargas.' },
])
const suggestions = ['¿Cómo me registro?', '¿Cómo descargo una película?', '¿Cómo creo una playlist?', 'Olvidé mi contraseña']

const contactOpen = ref(false)
const sending = ref(false)
const sent = ref(false)
const contactError = ref('')
const contact = reactive({ name: '', email: '', message: '' })
// Última pregunta sin respuesta: se usa para rellenar el mensaje del correo
const lastUnanswered = ref('')

function botSay(text, link = null) {
  messages.value.push({ from: 'bot', text, link })
}

function send(text) {
  const question = text.trim()
  if (!question) return
  messages.value.push({ from: 'user', text: question })
  draft.value = ''

  const result = findAnswer(question)
  if (result.type === 'answer') {
    botSay(result.entry.answer, result.entry.link)
  } else if (result.type === 'greeting') {
    botSay('¡Hola! ¿En qué puedo ayudarte?')
  } else if (result.type === 'thanks') {
    botSay('¡De nada! Si tienes otra duda, aquí estoy.')
  } else if (result.type === 'contact') {
    botSay('Claro, te pongo en contacto con nuestro equipo de soporte.')
    openContact()
  } else {
    lastUnanswered.value = question
    botSay('Lo siento, no encontré una respuesta para eso. Puedes enviarnos tu consulta por correo y nuestro equipo te responderá.')
    openContact(question)
  }
}

function openContact(message = lastUnanswered.value) {
  contact.name ||= auth.user?.name || ''
  contact.email ||= auth.user?.email || ''
  contact.message = message || contact.message
  contactError.value = ''
  contactOpen.value = true
}

async function submitContact() {
  sending.value = true
  contactError.value = ''
  try {
    const { message } = await supportService.contact({
      ...contact,
      // Solo los últimos mensajes, para dar contexto a soporte sin exceder el límite del backend
      conversation: messages.value.slice(-20).map(({ from, text }) => ({ from, text: text.slice(0, 1000) })),
    })
    contactOpen.value = false
    sent.value = true
    lastUnanswered.value = ''
    contact.message = ''
    botSay(message)
  } catch (error) {
    contactError.value = clearErrors(error)
  } finally {
    sending.value = false
  }
}

function onKeydown(event) {
  if (event.key === 'Escape' && ui.chatOpen) ui.closeChat()
}

onMounted(() => window.addEventListener('keydown', onKeydown))
onBeforeUnmount(() => window.removeEventListener('keydown', onKeydown))

// Al navegar a otra página se recoge el asistente
watch(
  () => route.fullPath,
  () => {
    if (ui.chatOpen) ui.closeChat()
  },
)

watch(
  () => [messages.value.length, contactOpen.value, ui.chatOpen],
  async () => {
    await nextTick()
    if (scroller.value) scroller.value.scrollTop = scroller.value.scrollHeight
  }
)
</script>

<style scoped>
/* Colores del logo de Mochila: púrpura sobre blanco humo */
.chat-panel {
  --chat-purple: #73398e;
  --chat-purple-dark: #5c2d72;
  --chat-purple-soft: #ece3f1;
  --chat-smoke: #f5f5f5;
  --chat-white: #ffffff;
  --chat-border: #e2dce6;
  --chat-text: #2b2230;
  --chat-text-dim: #6b6070;

  position: fixed;
  right: 1.25rem;
  bottom: 6.1rem;
  z-index: 64;
  width: min(370px, calc(100vw - 2.5rem));
  height: min(560px, calc(100dvh - 8.5rem));
  display: flex;
  flex-direction: column;
  background: var(--chat-smoke);
  color: var(--chat-text);
  border: 1px solid var(--chat-border);
  border-radius: var(--radius-lg);
  box-shadow: 0 18px 48px rgba(0, 0, 0, 0.45);
  overflow: hidden;
  transform-origin: bottom right;
}

.chat-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0.9rem 1rem;
  background: var(--chat-purple);
  color: var(--chat-white);
}

.chat-title {
  font-weight: 800;
}

.chat-subtitle {
  font-size: 0.78rem;
  color: rgba(255, 255, 255, 0.75);
}

.icon-btn {
  background: none;
  border: none;
  color: rgba(255, 255, 255, 0.8);
  font-size: 1.6rem;
  line-height: 1;
  cursor: pointer;
}

.icon-btn:hover {
  color: var(--chat-white);
}

.chat-body {
  flex: 1;
  overflow-y: auto;
  padding: 1rem;
  display: flex;
  flex-direction: column;
  gap: 0.6rem;
}

.msg {
  max-width: 85%;
  padding: 0.55rem 0.8rem;
  border-radius: var(--radius-md);
  font-size: 0.9rem;
  white-space: pre-line;
}

.msg.bot {
  align-self: flex-start;
  background: var(--chat-white);
  color: var(--chat-text);
  border: 1px solid var(--chat-border);
  border-bottom-left-radius: 2px;
}

.msg.user {
  align-self: flex-end;
  background: var(--chat-purple);
  color: var(--chat-white);
  border-bottom-right-radius: 2px;
}

.msg-link {
  display: inline-block;
  margin-top: 0.35rem;
  color: var(--chat-purple);
  font-weight: 700;
  font-size: 0.85rem;
}

.msg-link:hover {
  text-decoration: underline;
}

.suggestions {
  display: flex;
  flex-wrap: wrap;
  gap: 0.4rem;
}

.chip {
  background: var(--chat-white);
  border: 1px solid var(--chat-purple);
  border-radius: 999px;
  color: var(--chat-purple);
  padding: 0.3rem 0.7rem;
  font-size: 0.8rem;
  cursor: pointer;
}

.chip:hover {
  background: var(--chat-purple);
  color: var(--chat-white);
}

.contact-form {
  background: var(--chat-white);
  border: 1px solid var(--chat-border);
  border-radius: var(--radius-md);
  padding: 0.9rem;
}

.contact-intro {
  font-size: 0.85rem;
  color: var(--chat-text-dim);
  margin-bottom: 0.8rem;
}

.contact-form .form-field {
  margin-bottom: 0.7rem;
}

.contact-form .form-field label {
  color: var(--chat-text-dim);
}

.contact-form .form-field input,
.contact-form .form-field textarea {
  background: var(--chat-smoke);
  border-color: var(--chat-border);
  color: var(--chat-text);
}

.contact-form .form-field input:focus,
.contact-form .form-field textarea:focus {
  border-color: var(--chat-purple);
}

.contact-form textarea {
  resize: vertical;
  font-family: inherit;
}

.contact-actions {
  display: flex;
  justify-content: flex-end;
  gap: 0.5rem;
  margin-top: 0.4rem;
}

.chat-input {
  display: flex;
  gap: 0.5rem;
  padding: 0.75rem;
  background: var(--chat-white);
  border-top: 1px solid var(--chat-border);
}

.chat-input input {
  flex: 1;
  min-width: 0;
  background: var(--chat-smoke);
  border: 1px solid var(--chat-border);
  border-radius: var(--radius-sm);
  padding: 0.55rem 0.75rem;
  color: var(--chat-text);
}

.chat-input input::placeholder {
  color: #9a90a0;
}

.chat-input input:focus {
  outline: none;
  border-color: var(--chat-purple);
}

.btn-chat {
  padding: 0.5rem 0.9rem;
  font-size: 0.85rem;
}

.btn-chat.btn-primary {
  background: var(--chat-purple);
  color: var(--chat-white);
}

.btn-chat.btn-primary:hover {
  background: var(--chat-purple-dark);
}

.btn-chat.btn-ghost {
  background: transparent;
  color: var(--chat-text-dim);
}

.btn-chat.btn-ghost:hover {
  background: var(--chat-purple-soft);
  color: var(--chat-purple);
}

.contact-link {
  background: var(--chat-white);
  border: none;
  color: var(--chat-text-dim);
  font-size: 0.78rem;
  padding: 0 0.75rem 0.7rem;
  text-align: left;
  cursor: pointer;
}

.contact-link:hover {
  color: var(--chat-purple);
}

.chat-pop-enter-active,
.chat-pop-leave-active {
  transition: opacity 0.2s ease, transform 0.2s ease;
}

.chat-pop-enter-from,
.chat-pop-leave-to {
  opacity: 0;
  transform: translateY(14px) scale(0.97);
}

@media (max-width: 480px) {
  .chat-panel {
    right: 0.75rem;
    bottom: 5.5rem;
    width: calc(100vw - 1.5rem);
    height: min(560px, calc(100dvh - 7.5rem));
  }
}

@media (prefers-reduced-motion: reduce) {
  .chat-pop-enter-active,
  .chat-pop-leave-active {
    transition-duration: 0.01s;
  }
}
</style>
