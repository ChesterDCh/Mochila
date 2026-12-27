// Los servicios consumen el backend real (Laravel) por defecto. Para trabajar
// sin backend, arrancar Vite con VITE_USE_MOCKS=true: cada servicio en
// src/services/*Service.js responde entonces con los datos de src/mocks/data.js.
export const USE_MOCKS = import.meta.env.VITE_USE_MOCKS === 'true'
