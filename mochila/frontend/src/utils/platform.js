import { Capacitor } from '@capacitor/core'

// true dentro de la app Android/iOS empaquetada con Capacitor; false en la web.
export const isNative = Capacitor.isNativePlatform()
