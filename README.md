# Mochila

**Mochila** â€” *â€¦para la familia*. Nuevo lavado de cara de Mochila: sitio web (Vue 3 + Vite), panel de administraciÃ³n, radio y TV en lÃ­nea, y una app **Android nativa** (Java + framework, sin WebView) con reproductores nativos y explorador de **Mochila Offline**.

- ðŸŒ Web: <https://chesterdch.github.io/Mochila/> (GitHub Pages, `main` / raÃ­z)
- ðŸ“¦ APK Android: [`Mochila-debug.apk`](./Mochila-debug.apk)

---

## Secciones de la web

La web se sirve como sitio estÃ¡tico en la raÃ­z del repositorio (`index.html` + `assets/`, compilado con `VITE_USE_MOCKS=true` y router en modo hash para funcionar en GitHub Pages sin reescrituras).

| SecciÃ³n | Captura |
|---------|---------|
| **Mochila Offline** (explorador tipo FTP, iconos de categorÃ­as) | ![Mochila Offline](screenshots/mochila-offline.png) |
| **Estanquillo** (libros y audiolibros) | ![Estanquillo](screenshots/estanquillo.png) |
| **De mi terruÃ±o** | ![De mi terruÃ±o](screenshots/de-mi-terruno.png) |
| **Aplicaciones** | ![Aplicaciones](screenshots/aplicaciones.png) |
| **EducaciÃ³n para todos** | ![EducaciÃ³n para todos](screenshots/educacion-para-todos.png) |
| **Me dicen Cuba** | ![Me dicen Cuba](screenshots/me-dicen-cuba.png) |
| **Somos el mundo** | ![Somos el mundo](screenshots/somos-el-mundo.png) |
| **UtilÃ­simo** | ![UtilÃ­simo](screenshots/utilisimo.png) |

Referencias mÃ³viles del diseÃ±o original:

| CategorÃ­as | Vistas |
|------------|--------|
| ![Mochila Offline categorÃ­as](screenshots/mochila-offline-categorias.png) | ![Mochila Offline vistas](screenshots/mochila-offline-vistas.png) |

Otras secciones de la web: **Inicio** (feed de publicaciones), **Radio** (Radio Reloj y estaciones de Teveo con favoritos), **TV** (canales en vivo de Teveo), **PelÃ­culas y series**, **MÃºsica**, **Documentos**, **Estanquillo**, **Mis descargas (Cesta)** y **Panel de administraciÃ³n** (`/panel`).

---

## App Android nativa

App nativa en Java + framework de Android (sin WebView, sin Compose ni Gradle), en [`android-manual/`](./android-manual). Se compila con el toolchain local (`aapt2`, `javac`, `d8`, `apksigner`) y el APK resultante es [`Mochila-debug.apk`](./Mochila-debug.apk).

### Iconos

Los iconos de la APK salen de las imÃ¡genes de `Proyecto Mochila/Mochila offline`:

- **Icono de la app**: imagen **Logo** (`logo.png`) sobre fondo morado, como icono adaptativo (`mipmap-anydpi-v26` con `ic_launcher_foreground` + `ic_launcher_background`) y mipmaps clÃ¡sicos en todas las densidades.
- **Iconos de carpetas de Mochila Offline**: Aplicaciones, De mi terruÃ±o, EducaciÃ³n para todos, Estanquillo, Me dicen Cuba, Somos el mundo y UtilÃ­simo (originales), mÃ¡s Ludox (generado) y respaldos para carpetas/archivos genÃ©ricos.
- El script que los genera es [`android-manual/tools/make_icons.py`](./android-manual/tools/make_icons.py).

| Inicio de la app | Mochila Offline nativo |
|------------------|------------------------|
| ![Inicio app](screenshots/android-launcher.png) | ![Offline app](screenshots/android-offline.png) |

### Funciones nativas

- Pantalla de inicio tipo launcher con accesos a Radio, TV, MÃºsica, Video, Documentos, Mochila Offline y Mis descargas.
- Reproductores nativos: `MediaPlayer` para radio/mÃºsica y `VideoView` para video.
- **Mochila Offline** nativo con el Ã¡rbol de 8 carpetas raÃ­z (inmutables), navegaciÃ³n con migas de pan y eliminaciÃ³n de contenido descargado.
- Gestos: menÃº lateral (izquierda â†’ derecha) y panel de control (derecha â†’ izquierda).
- Tema automÃ¡tico (claro/oscuro) segÃºn la baterÃ­a y el ahorro de energÃ­a.
- TV: abre el canal en vivo de Teveo.

### Instalar la APK por ADB

```powershell
adb install -r -d -t Mochila-debug.apk
```

Si el dispositivo rechaza la instalaciÃ³n (`INSTALL_FAILED_VERIFICATION_FAILURE`), desactiva la verificaciÃ³n:

```powershell
adb shell settings put global verifier_verify_adb_installs 0
adb shell settings put global package_verifier_enable 0
adb install -r -d -t Mochila-debug.apk
```

---

## Estructura del repositorio

| Ruta | Contenido |
|------|-----------|
| `index.html`, `assets/`, `logo.png`, `.nojekyll` | Sitio web estÃ¡tico publicado en GitHub Pages |
| `screenshots/` | Capturas usadas en este README |
| `Mochila-debug.apk` | APK final de Mochila (instalable en Android 8.0+) |
| `android-manual/` | Proyecto Android nativo en Java compilado a mano (genera la APK) |
| `android/` | VersiÃ³n Android Compose/Gradle (referencia, requiere AGP) |
| `mochila/` | CÃ³digo fuente completo: `frontend/` (Vue 3), `admin/` (panel `/panel`), `backend/` (Laravel 12), `docker/`, `radio/` |

---

## Desarrollo

### Web (Vue 3 + Vite)

```bash
cd mochila/frontend
npm install
npm run build        # con VITE_USE_MOCKS=true para el sitio estÃ¡tico
```

El feed real de Estanquillo (`estanquillo.cubava.cu`) no es accesible desde este entorno, por lo que la web usa mocks (`src/mocks/estanquilloFeed.js`).

### Panel de administraciÃ³n

El panel `/panel` estÃ¡ en `mochila/admin`. Si no hay Docker ni acceso al registry de npm, puede servirse su build estÃ¡tico:

```bash
cd mochila/admin/dist
python -m http.server 5174 --bind 127.0.0.1
# abrir http://127.0.0.1:5174
```

### App Android

```bash
cd android-manual
python tools/make_icons.py   # regenera los iconos desde "Proyecto Mochila/Mochila offline"
```

La compilaciÃ³n manual usa `aapt2 compile/link` (`--min-sdk-version 26 --target-sdk-version 28`), `javac -encoding UTF-8`, `d8`, `jar` y `apksigner` con el keystore de depuraciÃ³n. El resultado queda en `android-manual/build/apk/Mochila-debug.apk` y se copia a la raÃ­z del repo.

---

## Notas

- El backend Laravel y los servicios Docker descritos en [`mochila/README.md`](./mochila/README.md) no estÃ¡n levantados en este entorno; la web pÃºblica funciona con mocks.
- Para publicar la web: activar GitHub Pages en **Settings â†’ Pages â†’ Deploy from a branch: `main` / (root)**.
