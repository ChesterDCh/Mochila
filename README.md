# Mochila

**Mochila** — *…para la familia*. Nuevo lavado de cara de Mochila: sitio web (Vue 3 + Vite), panel de administración, radio y TV en línea, y una app **Android nativa** (Java + framework, sin WebView) con reproductores nativos y explorador de **Mochila Offline**.

- 🌐 Web: <https://chesterdch.github.io/Mochila/> (GitHub Pages, `main` / raíz)
- 📦 APK Android: [`Mochila-debug.apk`](./Mochila-debug.apk) (v1.0.8, paquete `cu.cubava.mochila`)
- 🏷️ Release en GitHub: [**Mochila 27.1.0**](https://github.com/ChesterDCh/Mochila/releases/tag/27.1.0) con el activo `Mochila-27.1.0.apk` actualizado a **v1.0.7** (`versionCode 8`, paquete `cu.cubava.mochila`); la etiqueta `27.1.0` apunta al commit actual.

---

## Secciones de la web

La web se sirve como sitio estático en la raíz del repositorio (`index.html` + `assets/`, compilado con `VITE_USE_MOCKS=true` y router en modo hash para funcionar en GitHub Pages sin reescrituras).

| Sección | Captura |
|---------|---------|
| **Mochila Offline** (explorador tipo FTP, iconos de categorías) | ![Mochila Offline](screenshots/mochila-offline.png) |
| **Estanquillo** (libros y audiolibros) | ![Estanquillo](screenshots/estanquillo.png) |
| **De mi terruño** | ![De mi terruño](screenshots/de-mi-terruno.png) |
| **Aplicaciones** | ![Aplicaciones](screenshots/aplicaciones.png) |
| **Educación para todos** | ![Educación para todos](screenshots/educacion-para-todos.png) |
| **Me dicen Cuba** | ![Me dicen Cuba](screenshots/me-dicen-cuba.png) |
| **Somos el mundo** | ![Somos el mundo](screenshots/somos-el-mundo.png) |
| **Utilísimo** | ![Utilísimo](screenshots/utilisimo.png) |

Referencias móviles del diseño original:

| Categorías | Vistas |
|------------|--------|
| ![Mochila Offline categorías](screenshots/mochila-offline-categorias.png) | ![Mochila Offline vistas](screenshots/mochila-offline-vistas.png) |

Otras secciones de la web: **Inicio** (feed de publicaciones), **Radio** (Radio Reloj y estaciones de Teveo con favoritos), **TV** (canales en vivo de Teveo), **Películas y series**, **Música**, **Documentos**, **Estanquillo**, **Mis descargas (Cesta)** y **Panel de administración** (`/panel`).

---

## App Android nativa

App nativa en Java + framework de Android (sin WebView, sin Compose ni Gradle), en [`android-manual/`](./android-manual). Se compila con el toolchain local (`aapt2`, `javac`, `d8`, `apksigner`) y el APK resultante es [`Mochila-debug.apk`](./Mochila-debug.apk). Versión actual: **1.0.8** (`versionCode 9`). Desde la versión 1.0.7 el **paquete/aplicación es `cu.cubava.mochila`** (antes `cu.mochila.app`); por el cambio de identidad, Android lo instala como una app nueva y no actualiza la instalación anterior.

### Iconos

- **Icono de la app**: imagen **Logo** (`Proyecto Mochila/Mochila offline/logo.png`) sobre fondo morado, como icono adaptativo (`mipmap-anydpi-v26` con `ic_launcher_foreground` + `ic_launcher_background`) y mipmaps clásicos en todas las densidades.
- **Iconos de carpetas de Mochila Offline**: Aplicaciones, De mi terruño, Educación para todos, Estanquillo, Me dicen Cuba, Somos el mundo y Utilísimo (originales), más Ludox (generado) y respaldos para carpetas/archivos genéricos. El script que los genera es [`android-manual/tools/make_icons.py`](./android-manual/tools/make_icons.py).
- **Menú lateral e inicio**: insignias circulares vectoriales con el glifo oscuro, igual que el menú lateral de la web: Inicio (morado), Radio (rojo), Televisión (azul), Música (cian), Películas y Series (rosa), Documentos (verde), Mochila Offline (naranja), Mis descargas (amarillo) y Mi cuenta (azul). Los iconos de **Radio, TV y Música** de la pantalla de inicio usan estos mismos glifos; **la cesta** es un dibujo vectorial propio y minimalista (cesta con asa, borde y dos trazos interiores) acorde al resto.
- **Barra superior**: iconos de trazo morado como la web (menú, sol/luna, panel de control y perfil). El **botón de tema** muestra la **luna** en modo claro (cambia a oscuro) y el **sol** en modo oscuro (cambia a claro), igual que la cabecera web.
- **Fuente de los glifos**: los SVG del menú lateral de la web (`mochila/frontend/src/assets/icons/nav-*.svg`), el `BasketIcon.vue` y los glifos de `GlyphIcon.vue` (`sun`, `moon`, `tv`, `offline`, `user`, `menu`), portados a `VectorDrawable` en `android-manual/app/src/main/res/drawable/` (`nav_*.xml`, `ic_*.xml`) y replicados en `android/app/src/main/res/drawable/`.
- **EcuRed y Súmate**: el logo de EcuRed (`ecured-logo.png`) y el icono de Súmate (`sumate.png`) de `Proyecto Mochila/Mochila Online/` se copian a `android-manual/app/src/main/res/drawable-nodpi/` como `ecured_logo.png` y `sumate.png` (y se replican en `android/app/src/main/res/drawable-nodpi/`).
- **EcuRed renovado, Ludox, Servicios y redes sociales**: el logo a color de EcuRed (`200px_Logotipo.png` → `ecured_logo.png`, sin tintar), el gamepad de Ludox (`a-jugar.png`), el glifo de Servicios (`servicios.png`), el icono circular de Facebook (`Facebook.png` → `facebook.png`) y el glifo de WhatsApp (`Whatsapp Icono.avif` convertido a `whatsapp_glyph.png`, con fondo transparente y el teléfono listo para tintar sobre el círculo verde) viven en `drawable-nodpi/`; el logo de Joven Club (`logo-JC.svg` → `logo_jc.xml`, vector tintable) está en `drawable/`. Todos los recursos se replican en `android/app/src/main/res/`.

| Pantalla de carga (estilo app de iPhone) | Inicio de la app (claro) |
|------------------------------------------|--------------------------|
| ![Cargando Mochila](screenshots/android-splash.png) | ![Inicio app](screenshots/android-launcher.png) |

| Menú lateral (sin sección Cuenta) | Servicios Joven Club (47 servicios en tarjetas) |
|-----------------------------------|--------------------------------------------------|
| ![Menú lateral](screenshots/android-drawer.png) | ![Servicios](screenshots/android-servicios.png) |

| Campanita de notificaciones (panel tipo tendedera) | «Nuestras Redes Sociales» en el menú |
|-----------------------------------------------------|---------------------------------------|
| ![Notificaciones](screenshots/android-notificaciones.png) | ![Redes sociales](screenshots/android-redes.png) |

| Panel de control | Mis descargas (cesta) |
|------------------|----------------------|
| ![Panel](screenshots/android-panel.png) | ![Cesta](screenshots/android-basket.png) |

| Mochila Offline nativo | Radio nativa |
|------------------------|--------------|
| ![Offline app](screenshots/android-offline.png) | ![Radio app](screenshots/android-radio.png) |

| Inicio de sesión nativo | Mochila Offline: trabajador (añadir) |
|-------------------------|---------------------------------------|
| ![Inicio de sesión](screenshots/android-login.png) | ![Offline trabajador](screenshots/android-offline-add.png) |

| Mochila Offline: cliente (solo visualizar y descargar) |
|---------------------------------------------------------|
| ![Offline cliente](screenshots/android-offline-cliente.png) |

### Funciones nativas

- **Pantalla de carga de inicio** al estilo de la app de iPhone: fondo degradado claro (u oscuro según el tema), icono de Mochila sobre una tarjeta oscura redondeada rodeado de **anillos rosa/violeta animados**, nombre «mochila» en negrita, eslogan «…para la familia» con degradado morado→rosa→ámbar, barra de progreso fina indeterminada y texto «Cargando…». Durante la carga se oculta la barra superior para que la pantalla sea completa.
- **La marca Mochila abre la web**: al tocar el logo/nombre del encabezado del Inicio, la fila de marca del menú lateral o el conjunto del splash se abre <https://mochila.cubava.cu> en el navegador.
- **Campanita de notificaciones** en la barra superior, **justo a la izquierda del botón de tema**: el botón **solo es visible si existe al menos una notificación** (la app incluye los mismos 6 avisos base que el store de notificaciones de la web; el backend aún no expone endpoint propio). La campanita muestra una insignia roja con la cantidad de no leídas y, al presionarla, **cuelga un panel tipo tendedera** con cabecera («Notificaciones» + píldora de nuevas + «Marcar leídas» + ✕), lista desplazable con icono por tipo (película, serie, música, radio, colección/documento), título, tiempo y punto morado en las no leídas, y pie «Ver todas las notificaciones →» que abre <https://mochila.cubava.cu/#/notificaciones>. Tocar un aviso lo marca leído, cierra el panel y navega a la sección correspondiente (Video, Música, Radio o Documentos); las lecturas se persisten en SharedPreferences (`notif_read`). El panel se cierra con ✕, tocando fuera (scrim) o con el botón Atrás.
- Pantalla de inicio tipo launcher con **12 accesos en 4 filas**: Radio, TV, Música, Video, Documentos, Mochila Offline, Mis descargas, **EcuRed** (logo a color, abre <https://www.ecured.cu/EcuRed:Enciclopedia_cubana>), **Ludox** (gamepad cian, abre <http://ludox.cubava.cu/>), **Servicios** (abre la pantalla nativa de servicios), **Facebook** (abre <https://www.facebook.com/PalacioCentral2>) y **WhatsApp** (abre el canal <https://whatsapp.com/channel/0029VatUaG0Bqbr08kGUBS2M>). Entre la cuadrícula y el pie se muestra el **logo de Joven Club** (tintado según el tema y clicable a <https://www.jovenclub.cu>). Al fondo, el pie **«Desarrollado por Yesterman Duboys para JovenClub.»**.
- **Servicios Joven Club** (pantalla nativa sin WebView, con título de barra «Servicios»): tarjetas con categoría, audiencia, título y descripción de los **47 servicios** publicados en <https://www.jovenclub.cu/nuestros-servicios/>; tocar la tarjeta o «Ver servicio ›» abre la ficha del servicio y «Solicitar ›» abre el formulario de solicitud correspondiente. El enlace final abre la página web completa y el botón Atrás vuelve al Inicio.
- **Inicio de sesión nativo** (sin WebView): el botón de perfil abre la pantalla «Inicia sesión» con correo, contraseña, recuperación de contraseña y registro (enlaces a la web), botón «Entrar» y cuentas demo (modo mock, cualquier contraseña):
  - `correotrabajador@jovenclub.cu` — **Trabajador JovenClub**: puede añadir, modificar y subir contenido a Mochila Offline.
  - `usuariocliente@cubava.cu` — **Usuario Cliente**: solo puede visualizar y descargar contenido.
  La sesión se guarda en el dispositivo y se puede cerrar desde «Mi cuenta» o el panel de control.
- Reproductores nativos: `MediaPlayer` para radio/música y `VideoView` para video.
- **Mochila Offline** nativo con el árbol de 8 carpetas raíz (inmutables), navegación con migas de pan y permisos por cuenta:
  - El **Trabajador JovenClub** ve dentro de las subcarpetas el botón **«Añadir Nueva Carpeta o Archivo»** con el icono de Súmate (crea carpetas y archivos en la carpeta actual) y puede **Eliminar** contenido no raíz.
  - El **Usuario Cliente** solo ve **Descargar** en los archivos (las descargas aparecen en «Mis descargas»); no puede añadir ni eliminar.
  - Los invitados sin sesión tienen solo lectura.
- Menú lateral con la sección **Explorar** y el elemento activo resaltado. El contenido del menú vive dentro de un **ScrollView** para que nada se corte en pantallas pequeñas e incluye dos **listas desplegables** con sus iconos: **Servicios Joven Club** (EcuRed, Ludox y Servicios) y **Nuestras Redes Sociales** (Facebook, WhatsApp y Joven Club). Los enlaces externos cierran el menú antes de abrir el navegador o la app correspondiente, y al desplegar una lista el menú se desplaza solo para mostrar sus elementos.
- **La sección Cuenta se quitó del menú lateral izquierdo** (antes decía «Iniciar sesión»/«Mi cuenta / Perfil»): el acceso de cuenta permanece en el **panel de control derecho** (botón de filtros de la barra superior) y en el **icono de perfil** de la barra superior; ahí se muestra el usuario, «Mi cuenta / Perfil», «Mis descargas» y «Cerrar sesión».
- Panel de control con cabecera del usuario identificado (nombre, correo y rol), «Mi cuenta / Perfil», «Mis descargas» y «Cerrar sesión». Ya no incluye la sección Apariencia (modo claro/oscuro): el tema se cambia únicamente con el **botón de sol y luna** de la barra superior.
- Botón de tema **luna/sol** en la barra superior (único control de tema).
- Gestos: deslizar de **izquierda a derecha** abre el menú lateral y de **derecha a izquierda** el panel de control; deslizar de nuevo en el mismo sentido o tocar fuera los cierra. El botón Atrás también cierra los paneles o vuelve del login y de Servicios al inicio.
- Tema automático (claro/oscuro) según la batería y el ahorro de energía como estado inicial; solo se redibuja la pantalla cuando el tema cambia realmente.
- TV: abre el canal en vivo de Teveo.

### Instalar la APK por ADB

```powershell
adb install -r -d -t Mochila-debug.apk
```

Si el dispositivo rechaza la instalación (`INSTALL_FAILED_VERIFICATION_FAILURE`), desactiva la verificación:

```powershell
adb shell settings put global verifier_verify_adb_installs 0
adb shell settings put global package_verifier_enable 0
adb install -r -d -t Mochila-debug.apk
```

> Nota: si hay varias instalaciones de `adb` en el PC (p. ej. la de PhoenixSuit 1.0.31 y otra 1.0.41), usa siempre la más nueva; si no, los dos servidores se reinician mutuamente y los toques/capturas fallan.

---

## Estructura del repositorio

| Ruta | Contenido |
|------|-----------|
| `index.html`, `assets/`, `logo.png`, `.nojekyll` | Sitio web estático publicado en GitHub Pages |
| `screenshots/` | Capturas usadas en este README |
| `Mochila-debug.apk` | APK final de Mochila (instalable en Android 8.0+) |
| `android-manual/` | Proyecto Android nativo en Java compilado a mano (genera la APK) |
| `android/` | Versión Android Compose/Gradle (referencia, requiere AGP) |
| `mochila/` | Código fuente completo: `frontend/` (Vue 3), `admin/` (panel `/panel`), `backend/` (Laravel 12), `docker/`, `radio/` |

---

## Desarrollo

### Web (Vue 3 + Vite)

```bash
cd mochila/frontend
npm install
npm run build        # con VITE_USE_MOCKS=true para el sitio estático
```

El feed real de Estanquillo (`estanquillo.cubava.cu`) no es accesible desde este entorno, por lo que la web usa mocks (`src/mocks/estanquilloFeed.js`).

### Panel de administración

El panel `/panel` está en `mochila/admin`. Si no hay Docker ni acceso al registry de npm, puede servirse su build estático:

```bash
cd mochila/admin/dist
python -m http.server 5174 --bind 127.0.0.1
# abrir http://127.0.0.1:5174
```

### App Android

```bash
cd android-manual
python tools/make_icons.py   # regenera los iconos raster desde "Proyecto Mochila/Mochila offline"
```

Los iconos vectoriales (`nav_*.xml`, `ic_*.xml`) viven en `android-manual/app/src/main/res/drawable/`. La compilación manual usa `aapt2 compile/link` (`--min-sdk-version 26 --target-sdk-version 28`), `javac -encoding UTF-8`, `d8`, `jar` y `apksigner` con el keystore de depuración. El resultado queda en `android-manual/build/apk/Mochila-debug.apk` y se copia a la raíz del repo.

---

## Notas

- El backend Laravel y los servicios Docker descritos en [`mochila/README.md`](./mochila/README.md) no están levantados en este entorno; la web pública funciona con mocks.
- Para publicar la web: activar GitHub Pages en **Settings → Pages → Deploy from a branch: `main` / (root)**.
