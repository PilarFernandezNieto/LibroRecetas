# Libro de Recetas — Frontend

Aplicación SPA desarrollada con **Vue 3 + Vite** que consume la API REST del backend Laravel. Tiene una portada pública de recetas y un panel de administración completo protegido por autenticación.

---

## Requisitos previos

- Node.js >= 18
- npm
- Backend (`recetas-backend`) corriendo en `http://localhost:8000`

---

## Instalación y puesta en marcha

```bash
npm install
cp .env.example .env.local   # y editar con tus valores
npm run dev
```

El frontend queda disponible en **http://localhost:3000**.

### Variables de entorno (`.env.local`)

| Variable               | Descripción                          | Ejemplo                       |
| ---------------------- | ------------------------------------ | ----------------------------- |
| `VITE_APP_BACKEND_URL` | URL base de la API Laravel           | `http://localhost:8000`       |
| `VITE_APP_NAME`        | Título de la app (usado en `<title>`) | `"Libro de Recetas"`          |
| `VITE_TINYMCE_API_KEY` | Clave pública de TinyMCE             | `3mwpef...`                   |
| `CHOKIDAR_USEPOLLING`  | Fuerza polling para HMR (OneDrive)   | `true`                        |
| `CHOKIDAR_INTERVAL`    | Intervalo de polling en ms           | `300`                         |

> **Nota sobre HMR en OneDrive:** el directorio del proyecto está en OneDrive, lo que interfiere con los file watchers nativos. Tanto `CHOKIDAR_USEPOLLING=true` en `.env.local` como `watch: { usePolling: true }` en `vite.config.js` son necesarios para que el hot-reload funcione.

### Scripts disponibles

| Comando           | Descripción                                               |
| ----------------- | --------------------------------------------------------- |
| `npm run dev`     | Servidor de desarrollo (limpia caché Vite con `--force`)  |
| `npm run build`   | Build de producción en `dist/`                            |
| `npm run preview` | Previsualización del build de producción                  |

---

## Build y despliegue en producción

El frontend se despliega en **Vercel**, en un dominio distinto al de la API (que está en un VPS). Por eso la API usa tokens Bearer y necesita CORS: el `.env` del backend debe tener `CORS_ALLOWED_ORIGINS` y `FRONTEND_URL` con la URL de Vercel. (Los datos concretos del servidor de producción están en notas privadas, no en este repo).

Vite carga las variables de entorno con esta prioridad (mayor a menor): `.env.[modo].local` > `.env.local` > `.env.[modo]` > `.env`. Por eso, si `.env.local` tiene un valor puesto, **gana sobre `.env.production`** aunque hagas build de producción — hay que tenerlo en cuenta antes de compilar para desplegar.

```bash
npm run build
```

Genera `dist/index.html` + `dist/assets/*.js|css` (nombres con hash, cambian en cada build).

### Desplegar en Vercel

1. En el proyecto de Vercel, define las variables de entorno (las `VITE_*` se incrustan en el build):
   - `VITE_APP_BACKEND_URL`: URL de la API, sin barra final.
   - `VITE_APP_NAME` y `VITE_TINYMCE_API_KEY`.
2. Vercel hace el build (`npm run build`, carpeta de salida `dist`) en cada push a la rama configurada.
3. El router usa `createWebHistory`, así que Vercel necesita reescribir todas las rutas a `index.html` (un `vercel.json` con una regla de `rewrites`); si no, recargar en una ruta como `/auth/login` da 404.

Ver [recetas-backend/README.md](../recetas-backend/README.md#despliegue-en-producción) para el despliegue de la API.

---

## Estructura del proyecto

```
src/
├── main.js                  # Punto de entrada: monta Vue, registra plugins
├── queryClient.js           # Instancia singleton de TanStack QueryClient
├── App.vue                  # Componente raíz con RouterView
│
├── router/
│   └── index.js             # Rutas y guards de navegación (auth, verified, is_admin, guest)
│
├── layouts/
│   ├── AuthenticatedLayout.vue   # Layout con navbar para usuarios logueados
│   ├── GuestLayout.vue           # Layout público (portada, ficha receta), con enlace "Inicia sesión"
│   └── AuthLayout.vue            # Layout de formularios de auth (login, registro)
│
├── stores/                  # Estado global con Pinia
│   ├── auth.js              # Usuario autenticado, login (vuelve a la página de origen), logout
│   ├── recetaStore.js       # CRUD de recetas, búsqueda paginada
│   ├── ingredienteStore.js  # CRUD de ingredientes, paginación
│   ├── categoriaStore.js    # CRUD de categorías
│   ├── usuarioStore.js      # Gestión de usuarios (solo admin)
│   └── toastStore.js        # Notificaciones toast globales
│
├── composables/
│   ├── useQueries.js        # TanStack Query: datos estáticos, receta pública y listado de la portada
│   ├── useAnotaciones.js    # TanStack Query: notas de una receta (listar, crear, editar, borrar)
│   └── useImagen.js         # getImagen(): construye la URL pública de una imagen
│
├── utils/
│   └── axios.js             # Instancia Axios configurada (baseURL, token Bearer, timeout)
│
├── components/              # Componentes reutilizables
│   ├── Receta.vue           # Tarjeta de receta (panel admin)
│   ├── RecetaPortada.vue    # Tarjeta de receta (portada pública), con valoración media
│   ├── RecetasForm.vue      # Formulario compartido crear/editar receta
│   ├── AnotacionesSeccion.vue # Sección de notas de la ficha: qué ve cada usuario + lista
│   ├── AnotacionForm.vue    # Formulario compartido crear/editar nota
│   ├── AnotacionItem.vue    # Una nota, con Editar/Borrar para el autor o un admin
│   ├── StarRating.vue       # Estrellas: solo lectura (admite decimales) o para elegir
│   ├── IngredienteForm.vue  # Formulario compartido crear/editar ingrediente
│   ├── Ingrediente.vue      # Fila de ingrediente (panel admin)
│   ├── Categoria.vue        # Fila de categoría
│   ├── Usuario.vue          # Fila de usuario
│   ├── Buscador.vue         # Input de búsqueda reutilizable
│   ├── EditorTiny.vue       # Wrapper de TinyMCE
│   ├── Modal.vue            # Modal genérico
│   ├── EditButton.vue       # Botón de edición estilizado
│   ├── DeleteButton.vue     # Botón de borrado estilizado
│   ├── PrimaryButton.vue    # Botón principal
│   ├── SecondaryButton.vue  # Botón secundario
│   ├── DangerButton.vue     # Botón de acción destructiva
│   ├── GoBackButton.vue     # Volver atrás
│   ├── NewElementLink.vue   # Enlace para crear nuevos elementos
│   ├── InputLabel.vue       # Etiqueta de campo de formulario
│   ├── TextInput.vue        # Input de texto
│   ├── InputError.vue       # Mensaje de error de validación
│   ├── Checkbox.vue         # Checkbox
│   ├── NavLink.vue          # Enlace de navegación activo/inactivo
│   ├── ResponsiveNavLink.vue
│   ├── ResponsiveNavButton.vue
│   ├── Dropdown.vue
│   ├── DropdownButton.vue
│   ├── DropdownLink.vue
│   ├── ApplicationLogo.vue
│   └── Footer.vue
│
└── views/
    ├── Home.vue                  # Portada pública: listado paginado + búsqueda (TanStack Query)
    ├── FichaRecetaPortada.vue    # Detalle público de una receta: media + sección de notas
    ├── Dashboard.vue             # Panel de bienvenida post-login
    │
    ├── admin/
    │   ├── recetas/
    │   │   ├── Recetas.vue       # Listado con búsqueda y paginación
    │   │   ├── NuevaReceta.vue   # Formulario de creación
    │   │   ├── EditarReceta.vue  # Formulario de edición
    │   │   └── FichaReceta.vue   # Vista detalle (panel admin)
    │   ├── ingredientes/
    │   │   ├── Ingredientes.vue
    │   │   ├── NuevoIngrediente.vue
    │   │   └── EditarIngrediente.vue
    │   ├── categorias/
    │   │   ├── Categorias.vue
    │   │   ├── NuevaCategoria.vue
    │   │   └── EditarCategoria.vue
    │   └── usuarios/
    │       ├── Usuarios.vue
    │       └── EditarUsuario.vue
    │
    └── auth/
        ├── Login.vue
        ├── Register.vue
        ├── ForgotPassword.vue
        ├── PasswordReset.vue
        └── VerifyEmail.vue
```

---

## Arquitectura y decisiones de diseño

### Autenticación (Sanctum con tokens Bearer)

La autenticación usa **tokens Bearer**, no cookies de sesión. El flujo es:

1. `login` y `register` (en `src/stores/auth.js`) reciben `{ token, user }` de la API y guardan el token en `localStorage` (clave `auth_token`).
2. Un interceptor de petición de Axios (`src/utils/axios.js`) añade `Authorization: Bearer <token>` a cada petición si hay token.
3. El router verifica el estado de autenticación en cada navegación (`router.beforeEach`) llamando a `auth.fetchUser()` si aún no hay usuario cargado; sin token no se llama a la API.
4. Si la API responde 401, el interceptor de respuesta borra el token y el guard del router redirige al login.
5. `logout` revoca el token en el servidor y lo borra de `localStorage`.
6. Si un guard manda al login, garda la página de destino en la URL (`/auth/login?redirect=/ruta`). Tras inciar sesión, `login`vuelve a ella solo si es una ruta interna (empieza por `/`y no por `//`), para que nadie pueda usar el enlace para mandar a otra web. Sin `redirect`, los admins van al dashboard y el resto a la portada. El enlace `Inicia sesión`de la sección de notas usa el mismo mecanismo para volver a la receta.

Al estar en `localStorage`, el token es accesible desde JavaScript: hay que evitar cualquier vulnerabilidad XSS (de ahí el uso de DOMPurify para el contenido enriquecido).

### Guards de navegación

Las rutas usan el campo `meta.middleware` para declarar sus requisitos:

| Middleware  | Comportamiento si no se cumple          |
| ----------- | --------------------------------------- |
| `auth`      | Redirige a `/auth/login?redirect=<ruta>`|
| `is_admin`  | Redirige a `/` (portada pública)        |
| `verified`  | Redirige a `/auth/verify-email`         |
| `guest`     | Redirige a `/admin/dashboard`           |

### Estado global — Pinia

Cada dominio tiene su propio store. Los stores de CRUD (recetas, ingredientes, categorías, usuarios) siguen este patrón:

- Mantienen la lista paginada actual en `recetas.data` / `recetas.meta`.
- Las búsquedas se hacen en el servidor con debounce (300 ms), nunca en memoria.
- Los errores se notifican vía `toastStore` en lugar de `console.error`.

### Datos del servidor — Pinia o TanStack Query

El proyecto pide datos a la API de dos formas, según el tipo de pantalla:

| Dónde                                                          | Con qué        | Por qué                                                                                                      |
| -------------------------------------------------------------- | -------------- | ------------------------------------------------------------------------------------------------------------ |
| CRUD del panel admin (recetas, ingredientes, categorías, usuarios) | Stores de Pinia | Formularios y listados de gestión                                                                           |
| Datos estáticos (ingredientes, categorías, dificultades)       | TanStack Query | Se guardan en caché y se reutilizan entre pantallas                                                          |
| Zona pública (portada y ficha) y notas                         | TanStack Query | Al guardar una nota, la lista, la media de la ficha y las tarjetas de la portada se actualizan sin recargar |

Todas las queries están en dos composables:

```
src/composables/useQueries.js
    useIngredientesTodos()            → staleTime: 2 min
    useCategorias()                   → staleTime: 5 min
    useDificultades()                 → staleTime: Infinity (datos estáticos)
    useRecetaPublica(slug)            → staleTime: 30 s
    useRecetasPublicas(page, buscar)  → staleTime: 30 s; mantiene la página anterior mientras llega la nueva

src/composables/useAnotaciones.js
    useAnotaciones(slug)              → notas de una receta
    useCrearAnotacion(slug)
    useActualizarAnotacion(slug)
    useEliminarAnotacion(slug)
```

Las claves de caché están centralizadas en `queryKeys` (`useQueries.js`). Al crear, editar o borrar una nota, las mutaciones invalidan tres claves, y TanStack vuelve a pedir esos datos:

- `['anotaciones', slug]`: la lista de notas de la receta
- `['recetas', 'publica', slug]`: la ficha, para actualizar la media
- `['recetas', 'publicas']`: todas las páginas del listado de la portada

Los errores de validación (422) los muestra el formulario con `InputError`; cualquier otro error, un toast.

> Al usar estos composables en un componente, desestructura el resultado: `const { data, isLoading } = useAnotaciones(slug)`. Así los `ref` se desenvuelven solos en la plantilla. Si guardas el objeto entero y escribes `q.isLoading` en la plantilla, el `ref` no se desenvuelve y la condición siempre es verdadera.

La instancia compartida de `QueryClient` está en `src/queryClient.js`. Los stores de Pinia usan ese mismo cliente para invalidar queries cuando crean, editan o borran registros.

### Notas de las recetas
La ficha pública (`FichaRecetaPortada.vue`) muestra la valoración media bajo el título y, al final, la sección de notas.
```
AnotacionesSeccion.vue      decide qué ve cada usuario y pinta la lista de notas
├── AnotacionForm.vue       crear o editar una nota (si recibe una nota, edita)
└── AnotacionItem.vue       una nota, con Editar y Borrar si eres el autor o un admin
    └── StarRating.vue      estrellas de solo lectura o para elegir la valoración
```
Qué ve cada usuario en la sección:
|Usuario|Que ve|
|-------|------|
|Invitado|Enlace "Inicia sesión", que vuelve a la receta tras entrar|
|Con sesión, sin verificar el correo|Aviso con enlace para verificarlo|
|Verficado, sin nota en la receta|Botón "¿Quieres cometnar algo?" que abre el formulario|
|Verificado, con nota|"Ya has dejado tu nota en esta receta"|

Ocultar los botones de editar y borrar es solo visual: los permisos los decide la policy del backend. El texto de las notas se pinta con `{{ }}`y nunca con `v-html`, así que cualquier HTML que escriba un usuario se muestra como texto plano.

### Comunicación con la API

`src/utils/axios.js` configura una instancia global con:
- `baseURL`: leída de `VITE_APP_BACKEND_URL`
- Interceptor de petición: añade la cabecera `Authorization: Bearer <token>` leyendo el token de `localStorage`
- `timeout: 15000 ms`: evita estados de carga permanentes ante peticiones colgadas
- Interceptor de respuesta: captura errores `ECONNABORTED` (timeout) y `ERR_NETWORK` para mostrar un toast en lugar de fallar silenciosamente

### Contenido enriquecido — TinyMCE + DOMPurify

El campo "instrucciones" de las recetas se edita con TinyMCE y se almacena como HTML. Al mostrarlo con `v-html` se sanitiza con **DOMPurify** para prevenir XSS:

```js
const safeInstrucciones = computed(() => DOMPurify.sanitize(receta.instrucciones ?? ''))
```

Esto aplica tanto en `FichaReceta.vue` (admin) como en `FichaRecetaPortada.vue` (pública).

### Imágenes

Las imágenes se suben al backend y se almacenan en `storage/app/public` como WebP. La URL pública se construye mediante el composable `useImagen`:

```js
import { useImagen } from '../composables/useImagen'
const { getImagen } = useImagen()
// getImagen(receta.imagen) → "http://localhost:8000/storage/img/foto-a1b2c3.webp"
```

Todos los componentes que muestran imágenes usan este composable. No hay lógica de URL duplicada.

---

## Rutas de la aplicación

| Ruta                            | Nombre             | Acceso      | Vista                      |
| -----------------------------   | ------------------ | ----------- | -------------------------- |
| `/`                             | `home`             | Público     | Home.vue                   |
| `/ver-receta/:slug`             | `ver-receta`       | Público     | FichaRecetaPortada.vue     |
| `/auth/login`(alias `/intranet`)| `login`            | Guest       | Login.vue                  |
| `/auth/register`                | `register`         | Guest       | Register.vue               |
| `/auth/forgot-password`         | `forgot-password`  | Guest       | ForgotPassword.vue         |
| `/auth/password-reset/:token`   | `password-reset`   | Guest       | PasswordReset.vue          |
| `/auth/verify-email`            | `verify-email`     | Auth        | VerifyEmail.vue            |
| `/admin/dashboard`              | `dashboard`        | Auth+Admin  | Dashboard.vue              |
| `/admin/recetas`                | `recetas`          | Auth+Admin  | admin/recetas/Recetas.vue  |
| `/admin/nueva-receta`           | `nueva-receta`     | Auth+Admin  | NuevaReceta.vue            |
| `/admin/editar-receta/:slug`    | `editar-receta`    | Auth+Admin  | EditarReceta.vue           |
| `/admin/receta/:slug`           | `receta`           | Auth+Admin  | FichaReceta.vue            |
| `/admin/ingredientes`           | `ingredientes`     | Auth+Admin  | Ingredientes.vue           |
| `/admin/categorias`             | `categorias`       | Auth+Admin  | Categorias.vue             |
| `/admin/usuarios`               | `usuarios`         | Auth+Admin  | Usuarios.vue               |

---

## Dependencias principales

| Paquete                  | Uso                                                               |
| ------------------------ | ----------------------------------------------                    |
| `vue` ^3.3               | Framework principal                                               |
| `vue-router` ^4          | Enrutamiento SPA                                                  |
| `pinia` ^2               | Estado global                                                     |
| `@tanstack/vue-query` ^5 | Caché de datos del servidor: datos estáticos, zona pública y notas|
| `axios` ^1               | Cliente HTTP                                                      |
| `tailwindcss` ^3         | CSS utilitario                                                    |
| `flowbite-vue` ^0.1      | Componentes UI sobre Tailwind                                     |
| `@tinymce/tinymce-vue`   | Editor de texto enriquecido                                       |
| `dompurify` ^3           | Sanitización HTML antes de `v-html`                               |
| `vue-sweetalert2`        | Diálogos de confirmación                                          |
| `vue-toast-notification` | Notificaciones toast                                              |
| `laravel-vue-pagination` | Componente de paginación compatible con Laravel                   |

---

## Tecnologías

| Herramienta   | Versión  |
| ------------- | -------- |
| Vue           | ^3.3.4   |
| Vite          | ^4.3.9   |
| Tailwind CSS  | ^3.3.2   |
| Node.js       | >= 18    |
