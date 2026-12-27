import { sha256Hex } from './sha256'

/**
 * Resuelve el desafío anti-robot de las descargas (backend ProofOfWorkService):
 * encuentra n tal que sha256(salt + n) === challenge y devuelve la solución en
 * base64, lista para la cabecera X-Pow-Solution. Tarda ~1 s.
 */
export async function solveChallenge(challenge) {
  const number = await findNumber(challenge)
  if (number === null) throw new Error('No se pudo completar la verificación anti-robot')

  return btoa(JSON.stringify({ ...challenge, number }))
}

function findNumber(challenge) {
  if (typeof Worker === 'undefined') return Promise.resolve(searchInline(challenge))

  return new Promise((resolve) => {
    let worker
    try {
      worker = new Worker(new URL('./proofOfWork.worker.js', import.meta.url), { type: 'module' })
    } catch {
      resolve(searchInline(challenge))
      return
    }
    worker.onmessage = ({ data }) => {
      worker.terminate()
      resolve(data.number)
    }
    worker.onerror = () => {
      worker.terminate()
      resolve(searchInline(challenge))
    }
    worker.postMessage({ salt: challenge.salt, challenge: challenge.challenge, maxnumber: challenge.maxnumber })
  })
}

function searchInline({ salt, challenge, maxnumber }) {
  for (let n = 0; n <= maxnumber; n++) {
    if (sha256Hex(salt + n) === challenge) return n
  }
  return null
}
