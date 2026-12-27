// Busca el número secreto del desafío anti-robot (ver utils/proofOfWork.js)
// fuera del hilo principal, para que la página no se congele mientras tanto.
import { sha256Hex } from './sha256'

self.onmessage = ({ data: { salt, challenge, maxnumber } }) => {
  for (let n = 0; n <= maxnumber; n++) {
    if (sha256Hex(salt + n) === challenge) {
      self.postMessage({ number: n })
      return
    }
  }
  self.postMessage({ number: null })
}
