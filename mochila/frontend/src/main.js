import { createApp } from 'vue'
import { createPinia } from 'pinia'
import { App as CapacitorApp } from '@capacitor/app'
import { StatusBar, Style } from '@capacitor/status-bar'
import App from './App.vue'
import router from './router'
import { isNative } from './utils/platform'
import { useUiStore } from './stores/ui'
import './style.css'

const app = createApp(App)
const pinia = createPinia()

app.use(pinia)
// Aplica el tema guardado (claro/oscuro) antes de montar
useUiStore(pinia).initTheme()
app.use(router)

app.mount('#app')

// App móvil (Capacitor): el botón "atrás" de Android navega en el historial
// del router y solo cierra la app desde la primera pantalla.
if (isNative) {
  CapacitorApp.addListener('backButton', ({ canGoBack }) => {
    if (canGoBack) router.back()
    else CapacitorApp.exitApp()
  })
  StatusBar.setStyle({ style: Style.Dark }).catch(() => {})
  StatusBar.setBackgroundColor({ color: '#080b14' }).catch(() => {})
}
