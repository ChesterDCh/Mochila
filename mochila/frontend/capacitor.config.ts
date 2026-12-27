import type { CapacitorConfig } from '@capacitor/cli'
import { loadEnv } from 'vite'

// La app se sirve desde https://localhost. Si el API de .env.mobile es http
// (Docker local vía 10.0.2.2 en el emulador) hay que permitir contenido mixto;
// con un API https en producción queda desactivado.
const { VITE_URL_API = '' } = loadEnv('mobile', process.cwd(), 'VITE_')

const config: CapacitorConfig = {
  appId: 'com.mochila.app',
  appName: 'Mochila',
  webDir: 'dist',
  server: {
    androidScheme: 'https',
  },
  android: {
    allowMixedContent: VITE_URL_API.startsWith('http:'),
  },
  plugins: {
    SplashScreen: {
      launchShowDuration: 1000,
      backgroundColor: '#0a0c10',
    },
  },
}

export default config
