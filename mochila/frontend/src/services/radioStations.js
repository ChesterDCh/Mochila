// Estaciones de radio (feed https://teveo.cu/live/audio).
// Radio Mochila se fija como principal (por defecto); el resto se carga
// en vivo desde teveo; esta lista sirve de respaldo.

// Id de la emisora por defecto (la principal).
export const DEFAULT_STATION_ID = 'mochila'

// Radio Mochila: emisión tomada de http://mochilaradio.cubava.cu/emisora
// (o del fichero-red-emisora del proyecto local).
export const RADIO_MOCHILA = {
  id: 'mochila',
  name: 'Radio Mochila',
  description: 'Radio Mochila en Vivo · Música 24/7',
  stream: 'http://mochilaradio.cubava.cu/radio.ogg',
  cover: '',
  page: 'http://mochilaradio.cubava.cu/emisora',
}

export const RADIO_RELOJ = {
  id: 'reloj',
  name: 'Radio Reloj',
  description: 'Radio Reloj en Vivo · La Habana, Cuba.',
  stream: 'https://icecast.teveo.cu/b3jbfThq',
  cover: '',
  page: 'https://teveo.cu/live/audio',
}

export const FALLBACK_STATIONS = [
  RADIO_MOCHILA,
  RADIO_RELOJ,
  { id: 'PvBecxj34Tqvhkjr', name: 'Aguada Radio', description: 'La emisora Aguada Radio, desde Cienfuegos.', page: 'https://teveo.cu/live/audio/PvBecxj34Tqvhkjr' },
  { id: 'kvYnzPvpsxnMbUH7', name: 'Emisora Radio Coral', description: 'Desde la Sierra Maestra, municipio Guamá.', page: 'https://teveo.cu/live/audio/kvYnzPvpsxnMbUH7' },
  { id: 'dqa3vKbSnzbXSAW7', name: 'La Voz del Litoral', description: 'Santa Cruz del Norte, Mayabeque.', page: 'https://teveo.cu/live/audio/dqa3vKbSnzbXSAW7' },
  { id: '2RERnDm33FgdEuse', name: 'La Voz del Níquel', description: 'Emisora comunitaria de Moa.', page: 'https://teveo.cu/live/audio/2RERnDm33FgdEuse' },
  { id: 'MC8Cyx3scG6ZCBN9', name: 'La Voz del Toa', description: 'Desde Baracoa, fundada en 1953.', page: 'https://teveo.cu/live/audio/MC8Cyx3scG6ZCBN9' },
  { id: 'AupqDcQVMXSdyDH8', name: 'La Voz de Yaguajay CMGB', description: 'La voz de Yaguajay.', page: 'https://teveo.cu/live/audio/AupqDcQVMXSdyDH8' },
  { id: '8zejrxvKXezkSnnK', name: 'Radio 26', description: 'Planta matriz de la red de emisoras de Matanzas.', page: 'https://teveo.cu/live/audio/8zejrxvKXezkSnnK' },
  { id: 'xduZyFpuh42BPsqm', name: 'Radio Amanecer', description: 'Emisora en vivo.', page: 'https://teveo.cu/live/audio/xduZyFpuh42BPsqm' },
  { id: 'ftDcvbJH67UUmwzr', name: 'Radio Angulo CMKO', description: 'Desde Holguín, fundada en 1936.', page: 'https://teveo.cu/live/audio/ftDcvbJH67UUmwzr' },
  { id: 'pKefXEkGFTcJexfp', name: 'Radio Arimao', description: 'La Voz de Manicaragua, Villa Clara.', page: 'https://teveo.cu/live/audio/pKefXEkGFTcJexfp' },
  { id: 'jwTRp2MBqqrdsWy7', name: 'Radio Artemisa', description: 'Desde Artemisa, creada en 1941.', page: 'https://teveo.cu/live/audio/jwTRp2MBqqrdsWy7' },
  { id: 'k7FU9XgFSHzKDrF2', name: 'Radio Bahía', description: 'Desde Caimanera, Guantánamo.', page: 'https://teveo.cu/live/audio/k7FU9XgFSHzKDrF2' },
  { id: '4XRpccu3fEWMvsSG', name: 'Radio Banes CMKM', description: 'Tu emisora amiga desde Banes.', page: 'https://teveo.cu/live/audio/4XRpccu3fEWMvsSG' },
  { id: 'JjcHMBCRcvh58KrC', name: 'Radio Baraguá', description: 'Desde la Sierra, Baraguá.', page: 'https://teveo.cu/live/audio/JjcHMBCRcvh58KrC' },
  { id: 'jXEkk2n9H7PVHymm', name: 'Radio Bayamo CMKX', description: 'Desde Bayamo, Granma.', page: 'https://teveo.cu/live/audio/jXEkk2n9H7PVHymm' },
  { id: 'xHa3ddKEqgmjmrJG', name: 'Radio Cabaiguán CMGI', description: 'La voz de Cabaiguán.', page: 'https://teveo.cu/live/audio/xHa3ddKEqgmjmrJG' },
  { id: 'e9krCrcR5vfDUaTv', name: 'Radio Cabaniguán', description: 'Voz de Historia y Tradiciones, Jobabo.', page: 'https://teveo.cu/live/audio/e9krCrcR5vfDUaTv' },
  { id: 'pnDxJZCt3VKGM3WZ', name: 'Radio Cadena Agramonte', description: 'Desde Camagüey.', page: 'https://teveo.cu/live/audio/pnDxJZCt3VKGM3WZ' },
  { id: 'a32zXB7VAap5cU7s', name: 'Radio Cadena Habana', description: 'Emisora de la Música Cubana.', page: 'https://teveo.cu/live/audio/a32zXB7VAap5cU7s' },
  { id: 'xZNtwTreygVkeWR7', name: 'Radio Caibarién CMHS', description: 'Desde Caibarién, Villa Clara.', page: 'https://teveo.cu/live/audio/xZNtwTreygVkeWR7' },
  { id: 'TzHy29K3Mp7ZHRk7', name: 'Radio Camagüey', description: 'Desde la Ciudad de los Tinajones.', page: 'https://teveo.cu/live/audio/TzHy29K3Mp7ZHRk7' },
  { id: '9d4Nr7UAT3Zqd62z', name: 'Radio Camoa', description: 'Desde San José de las Lajas.', page: 'https://teveo.cu/live/audio/9d4Nr7UAT3Zqd62z' },
  { id: 'G8EgVgtmQ8crpFGd', name: 'Radio Caribe CMBN', description: 'Dice lo que sabe porque sabe lo que dice.', page: 'https://teveo.cu/live/audio/G8EgVgtmQ8crpFGd' },
  { id: 'rUeq2RZBu43BuVGH', name: 'Radio Chambas', description: 'La Voz de la Parranda, Ciego de Ávila.', page: 'https://teveo.cu/live/audio/rUeq2RZBu43BuVGH' },
  { id: 'PSKWmjnpttK2aE6g', name: 'Radio Chaparra', description: 'La Voz de la Comunidad, Jesús Menéndez.', page: 'https://teveo.cu/live/audio/PSKWmjnpttK2aE6g' },
  { id: '4NwXs2ZqJTnD8XZN', name: 'Radio Ciudad Bandera CMGE', description: 'La constante en tu dial, Cárdenas.', page: 'https://teveo.cu/live/audio/4NwXs2ZqJTnD8XZN' },
  { id: 'YSkmHNnyTRvshScG', name: 'Radio Ciudad de La Habana', description: 'La emisora joven de la capital.', page: 'https://teveo.cu/live/audio/YSkmHNnyTRvshScG' },
  { id: 'euDSk4Cw7gWpvDQ4', name: 'Radio Ciudad del Mar', description: 'Desde Cienfuegos.', page: 'https://teveo.cu/live/audio/euDSk4Cw7gWpvDQ4' },
  { id: 'cBuF7RrzKPRNNV5q', name: 'Radio Ciudad Monumento CMNL', description: 'Desde Bayamo, Granma.', page: 'https://teveo.cu/live/audio/cBuF7RrzKPRNNV5q' },
  { id: 'BRrUwEVzQJ5gKDvb', name: 'Radio CMHW', description: 'La Reina Radial del Centro, Villa Clara.', page: 'https://teveo.cu/live/audio/BRrUwEVzQJ5gKDvb' },
  { id: '4RTKaMT2p6YtwaTN', name: 'Radio CMKC', description: 'Digital desde Santiago de Cuba.', page: 'https://teveo.cu/live/audio/4RTKaMT2p6YtwaTN' },
  { id: 'g4bpuTEZNfR3VX7M', name: 'Radio COCO', description: 'El Periódico del Aire. Deportes y música cubana.', page: 'https://teveo.cu/live/audio/g4bpuTEZNfR3VX7M' },
  { id: 'x7Z7QDKP85Qzm9ak', name: 'Radio Cubitas', description: 'Desde Sierra de Cubitas, Camagüey.', page: 'https://teveo.cu/live/audio/x7Z7QDKP85Qzm9ak' },
  { id: 'syUdSyZ6hf3ZcKdg', name: 'Radio Cumanayagua CMFK', description: 'Desde Cumanayagua, Cienfuegos.', page: 'https://teveo.cu/live/audio/syUdSyZ6hf3ZcKdg' },
  { id: 'tzybNafpfEUxrvpG', name: 'Radio Ecos de Sagua CMKA', description: 'El sonido del plan turquino holguinero.', page: 'https://teveo.cu/live/audio/tzybNafpfEUxrvpG' },
  { id: 'DVsB4YMCm5mQ9Db3', name: 'Radio Enciclopedia', description: 'Emisora eminentemente cultural.', page: 'https://teveo.cu/live/audio/DVsB4YMCm5mQ9Db3' },
].map((s) => ({
  ...s,
  stream: s.stream || `https://icecast.teveo.cu/${s.id}`,
  cover: s.cover || '',
}))

// Intenta extraer estaciones desde el HTML de teveo (portadas + nombres).
export function parseStationsFromHtml(html) {
  const doc = new DOMParser().parseFromString(html, 'text/html')
  const anchors = [...doc.querySelectorAll('a[href*="/live/audio/"]')]
  const seen = new Set()
  const out = []
  for (const a of anchors) {
    const href = a.getAttribute('href') || ''
    const m = href.match(/\/live\/audio\/([A-Za-z0-9_-]+)/)
    if (!m) continue
    const id = m[1]
    if (seen.has(id)) continue
    const card = a.closest('div') || a.parentElement
    const name = card?.querySelector('h5, h4, h3')?.textContent?.trim() || a.textContent?.trim()
    if (!name || name.length < 2) continue
    seen.add(id)
    const desc = card?.querySelector('p')?.textContent?.trim() || 'Emisora en vivo.'
    // imagen/portada dentro del enlace o tarjeta
    const img = (a.querySelector('img') || card?.querySelector('img'))?.getAttribute('src') || ''
    const cover = img && !img.includes('avatar') ? (img.startsWith('http') ? img : `https://teveo.cu${img}`) : ''
    out.push({
      id,
      name,
      description: desc,
      page: `https://teveo.cu/live/audio/${id}`,
      stream: `https://icecast.teveo.cu/${id}`,
      cover,
    })
  }
  return out
}

// Orden de la lista de emisoras: la principal (por defecto) primero,
// el resto alfabético por nombre.
export function compareStations(a, b) {
  if (a.id === DEFAULT_STATION_ID) return -1
  if (b.id === DEFAULT_STATION_ID) return 1
  return a.name.localeCompare(b.name, 'es')
}

export async function loadStations() {
  const byId = new Map(FALLBACK_STATIONS.map((s) => [s.id, s]))
  try {
    const res = await fetch('https://teveo.cu/live/audio', { mode: 'cors' })
    if (res.ok) {
      const html = await res.text()
      for (const st of parseStationsFromHtml(html)) {
        const prev = byId.get(st.id) || {}
        byId.set(st.id, { ...prev, ...st, cover: st.cover || prev.cover || '' })
      }
    }
  } catch {
    /* respaldo local */
  }
  // Orden: la por defecto (Radio Mochila) primero, el resto alfabético
  return [...byId.values()].sort(compareStations)
}
