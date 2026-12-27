# 📘 Manual de usuario — Panel de administración de Mochila

Guía para **administradores** y **moderadores** que gestionan el contenido de la plataforma desde el panel de administración.

> ⚠️ La plataforma está en desarrollo: algunas pantallas pueden cambiar.

---

## Índice

1. [Roles y permisos](#1-roles-y-permisos)
2. [Acceso al panel](#2-acceso-al-panel)
3. [Partes de la pantalla](#3-partes-de-la-pantalla)
4. [Dashboard](#4-dashboard)
5. [Películas](#5-películas)
6. [Series, temporadas y episodios](#6-series-temporadas-y-episodios)
7. [Colecciones](#7-colecciones)
8. [Géneros](#8-géneros)
9. [Música](#9-música)
10. [Radio](#10-radio)
11. [Comentarios](#11-comentarios)
12. [Usuarios (solo administrador)](#12-usuarios-solo-administrador)
13. [Bitácora (solo administrador)](#13-bitácora-solo-administrador)
14. [Mi perfil](#14-mi-perfil)
15. [Preguntas frecuentes](#15-preguntas-frecuentes)

---

## 1. Roles y permisos

En la plataforma hay tres roles. Solo **administradores** y **moderadores** pueden entrar al panel; los **clientes** usan el sitio público.

| Función                                           | Moderador | Administrador |
|---------------------------------------------------|:---------:|:-------------:|
| Ver el dashboard (tarjetas generales y disco)     | ✅        | ✅            |
| Estadísticas de reproducciones, visitas y descargas, y exportar PDF | ❌ | ✅ |
| Crear, editar y eliminar películas y series       | ✅        | ✅            |
| Subir videos y subtítulos                         | ✅        | ✅            |
| Crear colecciones                                 | ✅        | ✅            |
| Editar o eliminar colecciones **propias**         | ✅        | ✅            |
| Editar o eliminar colecciones **de otros**        | ❌        | ✅            |
| Gestionar géneros                                 | ✅        | ✅            |
| Gestionar la radio                                | ✅        | ✅            |
| Moderar comentarios                               | ✅        | ✅            |
| Gestionar usuarios                                | ❌        | ✅            |
| Consultar la bitácora                             | ❌        | ✅            |

Si un moderador intenta abrir una sección reservada al administrador, verá la página **"Sin permiso"**.

---

## 2. Acceso al panel

1. Abre el panel en el navegador (en desarrollo: **http://localhost:5174**).
2. Escribe tu **correo electrónico** y tu **contraseña**.
3. Pulsa **Entrar**.

- Si tu cuenta es de cliente, el panel no te dejará entrar.
- Si tu cuenta está **desactivada**, pide a un administrador que la active.
- ¿Olvidaste la contraseña? Un administrador puede generarte una nueva (ver [Usuarios](#12-usuarios-solo-administrador)); te llegará por correo.

Para salir, pulsa **Salir** en la esquina superior derecha.

---

## 3. Partes de la pantalla

- **Menú lateral** (izquierda): Dashboard, Películas, Series, Colecciones, Géneros, Radio, Comentarios, Usuarios\*, Bitácora\* y Mi perfil.
  \* Solo aparecen para el administrador.
- **Barra superior**: tu foto y nombre (enlace a *Mi perfil*), una etiqueta con tu rol (**Administrador** en rojo, **Moderador** en amarillo) y el botón **Salir**.
- En el **móvil**, el menú se abre y se cierra con el botón ☰ de la esquina superior izquierda.

En las tablas, los botones de acción solo muestran un icono. Pasa el ratón por encima para ver qué hace cada uno (*Editar*, *Eliminar*, *Video*…). Antes de eliminar algo, el panel siempre pide confirmación.

---

## 4. Dashboard

Es la pantalla de inicio. Muestra:

- **Géneros**: total de géneros creados.
- **Comentarios pendientes**: comentarios que esperan revisión.
- **Usuarios** *(solo administrador)*: total de usuarios registrados.
- **Almacenamiento**: porcentaje de disco ocupado, espacio libre y el límite configurado. La barra cambia a amarillo cuando faltan menos de 5 puntos para el límite y a rojo cuando lo alcanza.

> 🔴 Si aparece el aviso **"El disco alcanzó el límite…"**, las **subidas de contenido quedan bloqueadas** hasta que se libere espacio (por ejemplo, eliminando videos que ya no se usan). Los administradores y moderadores también reciben un aviso por correo.

### Estadísticas (solo administrador)

1. Elige el **periodo**: *7 días*, *30 días*, *90 días*, *Año* (y selecciona cuál) o *Rango* (fechas desde/hasta). El periodo se aplica a todas las estadísticas.
2. Revisa las secciones:
   - **Reproducciones**: total, usuarios únicos, tiempo reproducido y reproducciones completadas; gráfico por día o mes; contenidos más reproducidos, reproducciones por tipo, usuarios más activos y últimas reproducciones. Puedes filtrar por tipo (*Películas*, *Series*, *Álbumes*, *Música*).
   - **Visitas a colecciones**: visitas y visitantes únicos.
   - **Descargas**: número de descargas, usuarios únicos, contenidos distintos y volumen descargado.
3. Con el botón **Ver tabla** cada gráfico se muestra como tabla.
4. Pulsa **Exportar PDF** para descargar un informe del periodo seleccionado. El PDF incluye todos los contenidos del periodo, no solo los 10 primeros.

---

## 5. Películas

La tabla muestra el título, los géneros, el año, quién la creó, si tiene video, las reacciones y el estado (*Activa*/*Inactiva*).

### Crear o editar una película

1. Pulsa **Nueva película** (o el icono ✏️ *Editar* en una fila).
2. Completa los campos:
   - **Título** y **Descripción**.
   - **Géneros**: puedes elegir varios.
   - **Año de estreno**.
   - **Banner** *(obligatorio)*: imagen horizontal (máx. 8 MB).
   - **Activo**: si está apagado, la película no se muestra en el sitio público.
3. Pulsa **Guardar**.

### Subir el video

1. Pulsa el icono 🎥 **Video** en la fila de la película.
2. Si es el primer video, elige la **Calidad** (*original*, 360p, 480p, 720p, 1080p, 1440p, 2160p, 4K).
3. Selecciona el archivo (**MP4, MOV, AVI, MKV, WEBM o M4V**, hasta **4 GB**) y pulsa **Subir video** (o **Reemplazar video** si ya tenía uno). No cierres la ventana mientras avanza la barra de progreso.

> Una película solo puede tener **un video**: si subes otro, **reemplaza** al actual.

Después de subirlo, el sistema convierte el video automáticamente a varias calidades (streaming adaptativo, **HLS**). La columna **HLS** muestra cómo va la conversión:

| Estado          | Significado                                             |
|-----------------|---------------------------------------------------------|
| **En cola**     | Espera su turno para convertirse                        |
| **Convirtiendo**| Se está procesando (puede tardar según la duración)     |
| **Listo**       | Disponible en calidad adaptativa                        |
| **Falló**       | Hubo un error; avisa al equipo técnico                  |

### Subtítulos

En la misma ventana de video, en el apartado de subtítulos:

1. Escribe el **Idioma** con su código corto (`es`, `en`, `fr`…).
2. Marca **Predeterminado** si debe activarse por defecto.
3. Selecciona el archivo (**SRT, VTT, ASS, SSA o TXT**, máx. 2 MB) y pulsa **Subir subtítulo**.

Puedes cambiar el subtítulo predeterminado con **Hacer predeterminado**, verlo con **Ver** o borrarlo con 🗑️.

### Otras acciones

- ▶️ **Ver**: reproduce la película (solo si ya tiene video).
- 🗑️ **Eliminar**: borra la película.

---

## 6. Series, temporadas y episodios

Una serie se organiza en **temporadas**, y cada temporada contiene **episodios**. Cada episodio lleva su propio video y sus subtítulos.

### Crear o editar una serie

1. Pulsa **Nueva serie**.
2. Completa **Título**, **Descripción**, **Géneros**, **Año de estreno**, **Póster** *(obligatorio, imagen vertical, máx. 5 MB)*, **Banner** *(obligatorio, máx. 8 MB)* y **Activo**.
3. Pulsa **Guardar**.

### Temporadas

1. En la fila de la serie, pulsa **Temporadas y episodios**.
2. Pulsa **Nueva temporada** e indica el **Número de temporada**, el **Título**, la **Descripción** y, si quieres, la **URL del póster**.
3. Desde aquí también puedes editar o eliminar temporadas.

### Episodios

1. Dentro de una temporada, agrega un **Nuevo episodio** con su **Número**, **Título** y **Descripción**.
   La miniatura es opcional: **se genera automáticamente al subir el video**.
2. Con el botón **Video y subtítulos** del episodio, sube su video y sus subtítulos igual que en una película (ver [Subir el video](#subir-el-video)).

> ⚠️ Si eliminas una serie o una temporada, también se borra todo lo que contiene.

---

## 7. Colecciones

Las colecciones agrupan contenidos para mostrarlos en el sitio público (por ejemplo, "Clásicos del cine" o "Estrenos").

### Crear o editar una colección

1. Pulsa **Nueva colección**.
2. Completa los campos:
   - **Nombre** y **Descripción**.
   - **Tipo de contenido**: limita qué se puede agregar (películas, series, música, álbumes). Si lo dejas vacío, la colección es **Mixta**.
   - **Posición**: orden en que aparece en el sitio (1 = primera).
   - **Imagen** (máx. 5 MB) y **Banner** (máx. 8 MB).
   - **Activa**: si está apagado, la colección no se muestra en el sitio.
3. Pulsa **Guardar**.

### Gestionar el contenido de una colección

1. Pulsa el botón **Contenido** en la fila.
2. En **Agregar contenido**, busca por título, selecciónalo y pulsa **Agregar**.
3. Usa ⬆️ **Subir** y ⬇️ **Bajar** para ordenarlo, o **Quitar** para sacarlo de la colección. Quitarlo de la colección **no** borra el contenido.

La columna **Visitas** indica cuántas veces se ha visto la colección en el sitio.

> Un moderador solo puede editar o eliminar las colecciones que **él mismo creó**. El administrador puede gestionarlas todas.

---

## 8. Géneros

Los géneros sirven para clasificar películas y series (Acción, Drama, Comedia…).

1. Pulsa **Nuevo género**.
2. Escribe el **Nombre** (no se puede repetir), el **Slug** *(opcional, se genera solo a partir del nombre)*, la **Descripción** y la **URL del ícono**.
3. Pulsa **Guardar**.

La columna **Contenidos** indica cuántos títulos tienen ese género. Antes de eliminar un género, revisa si todavía se usa.

---

## 9. Música

Álbumes de música que los usuarios escuchan en la sección **Música** del sitio público. Cada pista puede ser un **audio** (MP3, M4A, OGG, WAV, FLAC, AAC u Opus) o un **video musical** (MP4, WebM, MKV, MOV o M4V).

### Subir una carpeta (carpeta = álbum)

1. Pulsa **Subir carpeta** y elige una carpeta de tu equipo.
2. Cada carpeta (o subcarpeta) con canciones se convierte en un **álbum**: su nombre es el título del álbum y cada archivo es una pista, en el orden de los nombres de archivo (`01 - …`, `02 - …`).
3. Si la carpeta tiene una imagen `cover.jpg`, `folder.jpg` o `front.jpg`, se usa como portada. Si no la tiene y alguna pista es un video, la portada se toma de un fotograma del video.
4. En la vista previa puedes corregir el título del álbum, el artista, el género *(opcional)* y el título de cada pista. Luego pulsa **Subir**.
5. Espera a que termine la barra de cada archivo. Los videos musicales se convierten además a calidad adaptativa (HLS) en segundo plano.

### Gestionar los álbumes

- **Activo**: interruptor para mostrar u ocultar el álbum en el sitio.
- 🎧 **Pistas**: lista de canciones del álbum; puedes editar el título y el artista o eliminar una pista **y su archivo**.
- ⬆️ **Agregar pistas**: sube más archivos a un álbum existente (van al final).
- 🗑️ **Eliminar**: borra el álbum con todas sus pistas **y sus archivos**.

### Lo que ve el usuario

En la ficha del álbum el usuario pulsa **Reproducir álbum** o cualquier canción. La música sigue sonando en un reproductor flotante mientras navega, y los videos musicales se abren en el reproductor de video. Solo suena una cosa a la vez: al empezar la radio o un video, la música se pausa. Con su cuenta, el usuario guarda canciones en sus **listas de música** con el botón **+** y las ve y reordena en **Mis playlists → Música**.

---

## 10. Radio

Emisora de música 24/7 que se escucha en el sitio público.

### Panel de estado

- **● EN VIVO / FUERA DEL AIRE**: si la radio está emitiendo y qué pista suena (título y artista). Si está fuera del aire, se indica el motivo: *emisora apagada*, *no hay pistas activas* o *conectando con Icecast*.
- **Oyentes**: personas escuchando en este momento. **Pico**: máximo de oyentes. **Pistas activas**: pistas en la playlist.
- **Emisora**: interruptor **Encendida / Apagada**.
- **Orden**: **Aleatorio** o **Secuencial**.
- **Siguiente pista**: salta a la próxima canción.
- Reproductor para escuchar la emisión desde el panel.

### Subir pistas

1. Pulsa **Subir pistas** y elige uno o varios archivos (**MP3, OGG, WAV, FLAC, M4A, AAC u Opus**).
2. Espera a que termine la barra de cada archivo: el sistema los convierte automáticamente al formato de la radio.
3. El título y el artista se toman de los datos del archivo; puedes corregirlos después.

### Gestionar la playlist

- **Activa**: interruptor para incluir o excluir la pista de la emisión.
- ⬆️ **Subir** / ⬇️ **Bajar**: cambia el orden (se usa en modo *Secuencial*).
- ✏️ **Editar**: cambia el título o el artista.
- 🗑️ **Eliminar**: borra la pista **y su archivo**.
- La pista que está sonando aparece marcada con ▶.

Los cambios se aplican **sin cortar la emisión**: se tienen en cuenta al terminar la pista actual.

---

## 11. Comentarios

Los comentarios que escriben los usuarios en el sitio **no se publican hasta que un administrador o moderador los aprueba**.

1. Usa los filtros **Pendientes**, **Aprobados** o **Todos**.
2. Revisa el usuario, el contenido comentado y el texto.
3. Pulsa ✅ **Aprobar** para publicarlo o 🗑️ **Eliminar** para borrarlo.

El número de comentarios pendientes también aparece en el Dashboard.

---

## 12. Usuarios (solo administrador)

### Buscar

Filtra por **nombre o correo**, por **Rol** (*Administrador*, *Moderador*, *Cliente*) y por **Estado** (*Activo*, *Inactivo*), y pulsa **Buscar**.

### Crear un usuario del equipo

1. Pulsa **Nuevo usuario**.
2. Indica el **Nombre**, el **Correo**, la **Contraseña** (mínimo 8 caracteres), el **Rol** (*Administrador* o *Moderador*) y si queda **Activo**.
3. Pulsa **Guardar**.

> Desde el panel solo se crean cuentas de **administrador** y **moderador**. Los clientes se registran ellos mismos en el sitio público.

### Acciones sobre un usuario

| Acción                | Qué hace                                                                       |
|-----------------------|--------------------------------------------------------------------------------|
| ✏️ **Editar**         | Cambia nombre, correo, rol y estado. A un cliente **no se le puede cambiar el rol**. |
| **Desactivar/Activar**| Bloquea o desbloquea el acceso del usuario sin borrar su cuenta.               |
| 🔑 **Resetear clave** | Genera una contraseña nueva y **se la envía por correo** al usuario.           |
| 🗑️ **Eliminar**       | Borra la cuenta. No puedes eliminar tu propia cuenta desde aquí.               |

> 💡 Si una persona deja el equipo temporalmente, es mejor **desactivarla** que eliminarla.

---

## 13. Bitácora (solo administrador)

Registro de las acciones realizadas en la plataforma: quién hizo qué y cuándo.

1. Filtra por texto de la **descripción**, por **Acción** (*Creó*, *Actualizó*, *Eliminó*, *Aprobó*) y por fechas **Desde** / **Hasta**.
2. Pulsa **Buscar**.
3. En cada fila verás la **Fecha**, el **Usuario**, la **Acción**, la **Descripción** y la **Ruta**. Pulsa **Detalle** para ver toda la información de esa acción.

Es útil para auditar cambios o averiguar quién modificó o borró un contenido.

---

## 14. Mi perfil

- **Datos personales**: cambia tu **foto de perfil**, tu **nombre** y tu **correo**, y pulsa **Guardar cambios**.
- **Cambiar contraseña**: escribe la **contraseña actual**, la **nueva** y su **confirmación**, y pulsa **Cambiar contraseña**.

---

## 15. Preguntas frecuentes

**Subí un video pero no puedo reproducirlo en calidad adaptativa.**
Revisa la columna **HLS**. Si dice *En cola* o *Convirtiendo*, espera; los videos largos tardan más. Si dice *Falló*, avisa al equipo técnico.

**No me deja subir contenido.**
Probablemente el disco llegó a su límite (aviso rojo en el Dashboard). Hay que liberar espacio. También comprueba que el archivo tenga un formato admitido y no supere los 4 GB.

**Una película no aparece en el sitio público.**
Comprueba que esté marcada como **Activa** y que tenga video. Si debe verse dentro de una colección, revisa que también esté agregada y que la colección esté **Activa**.

**La radio dice "FUERA DEL AIRE".**
Revisa que el interruptor **Emisora** esté en *Encendida* y que haya al menos una pista **Activa**. Si sigue sin emitir, avisa al equipo técnico.

**No veo las secciones Usuarios ni Bitácora.**
Son exclusivas del rol **Administrador**.

**No puedo editar una colección.**
Los moderadores solo pueden editar las colecciones que ellos crearon.

**Un comentario no aparece en el sitio.**
Está pendiente de aprobación: apruébalo en la sección **Comentarios**.

---

Para la instalación técnica de la plataforma, consulta el [`README.md`](README.md).
