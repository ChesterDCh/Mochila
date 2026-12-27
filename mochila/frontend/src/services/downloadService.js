import { Browser } from '@capacitor/browser'
import api from './api'
import { isNative } from '@/utils/platform'
import { solveChallenge } from '@/utils/proofOfWork'

/**
 * Pide un enlace de descarga protegido contra robots: primero resuelve el
 * desafío de GET /downloads/challenge (prueba de trabajo, ~1 s) y lo manda en
 * la cabecera X-Pow-Solution. Cada solución sirve para una sola descarga.
 * onStage('verifying' | 'preparing') permite mostrar en qué paso va.
 */
export async function getProtectedDownloadLink(path, { onStage } = {}) {
  onStage?.('verifying')
  const { data: challenge } = await api.get('/downloads/challenge')
  const solution = await solveChallenge(challenge.data)

  onStage?.('preparing')
  const { data } = await api.get(path, { headers: { 'X-Pow-Solution': solution } })
  return data
}

/** Mensaje para el usuario según el error de la descarga (límite, verificación, etc.). */
export function downloadErrorMessage(err) {
  if (err.response?.status === 429) return 'Demasiadas descargas seguidas. Espera un momento e inténtalo de nuevo.'
  return err.response?.data?.message || err.message || 'No se pudo iniciar la descarga'
}

/**
 * Abre el enlace firmado (temporal y relativo) que devuelve el backend: en el
 * navegador dispara la descarga nativa (responde como adjunto, no cambia de
 * página). En la app móvil la página vive en https://localhost, así que se
 * completa con el origen del API y se abre en el navegador del sistema.
 */
export async function openDownloadUrl(url) {
  if (isNative) {
    const apiUrl = new URL(import.meta.env.VITE_URL_API, window.location.href)
    await Browser.open({ url: new URL(url, apiUrl).href })
  } else {
    window.location.assign(url)
  }
}
