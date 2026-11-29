# Libro de Recetas — Backend

API REST desarrollada con **Laravel 11 + Sanctum** que gestiona recetas, ingredientes, categorías, dificultades y usuarios. Expone rutas públicas de consulta y un panel de administración protegido.

---

## Requisitos previos

- PHP >= 8.3
- Composer
- SQLite (por defecto) o MySQL/PostgreSQL
- Para los test: extensión `pdo_sqlite`activada en `php.ini`

---

## Instalación y puesta en marcha

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan storage:link     # enlaza storage/app/public → public/storage (imágenes)
php artisan serve --host=localhost --port=8000
```

La API queda disponible en **http://localhost:8000**.

### Variables de entorno clave (`.env`)

| Variable                   | Descripción                                      | Ejemplo                 |
| -------------------------- | ------------------------------------------------ | ----------------------- |
| `APP_URL`                  | URL del propio backend                           | `http://localhost:8000` |
| `DB_CONNECTION`            | Motor de base de datos                           | `sqlite` / `mysql`      |
| `FRONTEND_URL`             | URL del frontend Vue (enlaces de los correos)    | `http://localhost:3000` |
| `CORS_ALLOWED_ORIGINS`     | Orígenes CORS permitidos (separados por comas)   | `http://localhost:3000` |
| `MAIL_*`                   | Configuración de correo (recuperación contraseña)| —                       |
| `FILESYSTEM_DISK`          | Disco de almacenamiento de imágenes              | `public`                |

> **En producción** define `CORS_ALLOWED_ORIGINS` con la URL exacta del frontend (por ejemplo la de Vercel, sin barra final), `FRONTEND_URL` con esa misma URL, y usa un driver de caché real (`CACHE_DRIVER=redis` o `database`). Si `CORS_ALLOWED_ORIGINS` está vacío, el navegador bloqueará todas las peticiones del frontend.

---

## Estructura del proyecto

```
app/
├── Http/
│   ├── Controllers/
│   │   ├── RecetaController.php       # CRUD recetas (admin) + rutas públicas de lectura (con media de notas)
│   │   ├── AnotacionController.php    # Notas: listado público + crear, editar y borrar
│   │   ├── IngredienteController.php  # CRUD ingredientes + listado completo sin paginar
│   │   ├── CategoriaController.php    # CRUD categorías
│   │   ├── DificultadController.php   # CRUD dificultades (con caché permanente)
│   │   ├── UsuarioController.php      # Gestión de usuarios (admin)
│   │   └── Auth/                      # Breeze: login, registro, reset, verificación
│   │
│   ├── Middleware/
│   │   ├── UserIsAdmin.php            # Verifica is_admin=true en el usuario autenticado
│   │   └── EnsureEmailIsVerified.php  # Responde 409 si el correo no está verificado
│   │
│   ├── Requests/
│   │   ├── RecetaRequest.php          # Validación de creación/edición de receta
│   │   ├── AnotacionRequest.php       # Validación de notas + una nota por usuario y receta
│   │   ├── IngredienteRequest.php
│   │   ├── CategoriaRequest.php
│   │   └── UsuarioRequest.php
│   │
│   └── Resources/
│       ├── RecetaCollection.php       # Colección paginada de recetas
│       ├── AnotacionResource.php      # Nota pública: el autor sale sin email
│       ├── CategoriaResource.php / CategoriaCollection.php
│       ├── IngredienteResource.php / IngredienteCollection.php
│       ├── DificultadResource.php / DificultadCollection.php
│       └── UsuarioResource.php / UsuarioCollection.php
│
├── Models/
│   ├── Receta.php              # Relaciones: ingredientes (pivot), categoria, dificultad, anotaciones
│   ├── Anotacion.php           # Nota de un usuario sobre una receta
│   ├── Ingrediente.php
│   ├── RecetaIngrediente.php   # Pivot con campos extra: cantidad, unidad
│   ├── Categoria.php
│   ├── Dificultad.php
│   └── User.php                # Campo extra: is_admin (bool). Relación: anotaciones
│
├── Policies/
│   └── AnotacionPolicy.php     # Editar y borrar notas: solo el autor o un admin
│
└── Traits/
    ├── HasSlug.php             # Genera el slug único a partir del nombre (recetas e ingredientes)
    └── ImageHandler.php        # Sube (nombre sanitizado), convierte a WebP, reemplaza y elimina imágenes

routes/
├── api.php                     # Rutas de la API
└── auth.php                    # Rutas de autenticación Breeze

database/
├── factories/                  # Datos de prueba para los tests
└── migrations/                 # Historial completo del esquema

tests/
└── Feature/
    └── AnotacionTest.php       # Tests de la zona de notas
```

---

## Esquema de base de datos

```
users
  id, name, email, password, is_admin (bool), email_verified_at, timestamps

ingredientes
  id, nombre (unique), descripcion (nullable)

dificultades
  id, nombre

categorias
  id, nombre

recetas
  id, nombre, slug (unique), intro (nullable), instrucciones (text — HTML de TinyMCE),
  imagen (nullable), comensales, tiempo, origen,
  dificultad_id (FK → dificultades),
  categoria_id (FK → categorias, nullable)

receta_ingredientes   ← tabla pivot con datos extra
  id, receta_id (FK → recetas, cascade delete),
  ingrediente_id (FK → ingredientes, set null on delete),
  cantidad, unidad

anotaciones ← notas de los usuarios
  id, receta_id (FK → recetas, caascade, delete),
  texto, valoracion (1-5), fecha_prueba (date), timestamps
  unique (receta_id, user_id) ← una sola nota por usuario y receta
```
Las notas se borran solas al borrar su receta o su usuario (`cascade delete`). La restricción `unique (receta_id, user_id)`garantiza en la propia base de datos que nadie anote dos veces en la misma receta.

`ingrediente_id` usa `ON DELETE SET NULL`: borrar un ingrediente no elimina las recetas donde aparecía, solo desvincula la relación.

---

## API Reference

### Rutas públicas

| Método | Ruta                              | Descripción                                                                                                                  |
| ------ | --------------------------------- | ---------------------------------------------------------------------------------------------------------------------------- |
| GET    | `/api/recetas`                    | Listado paginado (8 por página). Acepta `?buscar=` (nombre o categoría). Cada receta incluye `anotaciones_avg_valoracion` y `anotaciones_count`. |
| GET    | `/api/recetas/{slug}`             | Detalle con ingredientes, categoría, dificultad, y la media y el número de notas.                                            |
| GET    | `/api/recetas/{slug}/anotaciones` | Todas las notas de la receta, de la más reciente a la más antigua, sin paginar. Cada una: `id, texto, valoracion, fecha_prueba, autor { id, name }`. |

> La media (`anotaciones_avg_valoracion`) llega como número en SQLite y como texto en MySQL (`"4.5000"`). Sin notas vale `null`. El frontend la convierte siempre con `Number()`.

### Rutas de notas (usuario registrado)

Protegidas por `auth:sanctum + verified` y limitadas a 10 peticiones por minuto (`throttle:10,1`). Sin sesión responden **401**; con el correo sin verificar, **409**.

| Método | Ruta                              | Descripción                                                                                    |
| ------ | --------------------------------- | ---------------------------------------------------------------------------------------------- |
| POST   | `/api/recetas/{slug}/anotaciones` | Crea la nota del usuario. Si ya tiene una en esa receta, responde 422 con el error en `receta`. |
| PUT    | `/api/anotaciones/{id}`           | Edita una nota. Solo el autor o un admin; si no, **403**.                                       |
| DELETE | `/api/anotaciones/{id}`           | Borra una nota. Solo el autor o un admin; si no, **403**.                                       |

Campos de la nota, todos obligatorios: `texto` (máx. 2000 caracteres), `valoracion` (entero de 1 a 5) y `fecha_prueba` (fecha, no futura).

### Rutas de autenticación

Gestionadas por Laravel Breeze. Throttle `6,1` (6 intentos/minuto) en todas.

| Método | Ruta                               | Middleware   | Acción                          |
| ------ | ---------------------------------- | ------------ | ------------------------------- |
| POST   | `/register`                        | guest        | Crear cuenta                    |
| POST   | `/login`                           | guest        | Iniciar sesión                  |
| POST   | `/logout`                          | auth         | Cerrar sesión                   |
| POST   | `/forgot-password`                 | guest        | Enviar email de recuperación    |
| POST   | `/reset-password`                  | guest        | Establecer nueva contraseña     |
| GET    | `/verify-email/{id}/{hash}`        | auth, signed | Verificar email                 |
| POST   | `/email/verification-notification` | auth         | Reenviar email de verificación  |

### Rutas de administración (`/api/admin/...`)

Protegidas por `auth:sanctum + verified + is_admin`.

| Método | Ruta                            | Descripción                                                  |
| ------ | --------------------------------| ------------------------------------------------------------ |
| GET    | `/admin/recetas`                | Listado paginado + `?buscar=`                                |
| POST   | `/admin/recetas`                | Crear receta (multipart/form-data con imagen opcional)       |
| GET    | `/admin/recetas/{slug}`           | Detalle                                                      |
| POST   | `/admin/recetas/{slug}`           | Actualizar (POST con `_method=PUT` — necesario por multipart)|
| DELETE | `/admin/recetas/{slug}`           | Eliminar receta e imagen del disco                           |
| GET    | `/admin/ingredientes`           | Listado paginado + `?buscar=`                                |
| GET    | `/admin/ingredientes-todos`     | Lista completa sin paginar (para `<select>` del formulario)  |
| POST   | `/admin/ingredientes`           | Crear                                                        |
| PUT    | `/admin/ingredientes/{slug}`      | Actualizar                                                   |
| DELETE | `/admin/ingredientes/{slug}`      | Eliminar                                                     |
| CRUD   | `/admin/categorias`             | Igual que ingredientes                                       |
| CRUD   | `/admin/dificultades`           | Igual que ingredientes                                       |
| CRUD   | `/admin/usuarios`               | Gestión de usuarios                                          |

---

## Autenticación — Sanctum con tokens Bearer

Este backend usa **tokens Bearer** (Sanctum personal access tokens), sin cookies de sesión ni CSRF, de modo que el frontend puede estar en otro dominio. El flujo desde el frontend es:

1. `POST /api/login` (o `POST /api/register`) devuelve `{ token, user }`.
2. El frontend guarda el token en `localStorage` y lo envía en cada petición con la cabecera `Authorization: Bearer <token>`.
3. `POST /api/logout` revoca el token con el que se hizo la petición.

Las rutas protegidas usan el middleware `auth:sanctum`. La única ruta que se usa sin Bearer es `GET /api/verify-email/{id}/{hash}`: el enlace del correo lo abre directamente el navegador, así que se protege con una URL firmada (`signed`) y con la comprobación del `hash`.

Para que el navegador permita las peticiones desde otro dominio, `CORS_ALLOWED_ORIGINS` debe contener la URL del frontend (sin barra final).

---

## Imágenes — Trait `ImageHandler`

`app/Traits/ImageHandler.php` centraliza toda la gestión de imágenes:

- **`guardarImagen($file)`**: sube el archivo usando el nombre original del explorador. Lo sanitiza: transliteración de acentos (`iconv`), minúsculas, elimina caracteres especiales y añade un sufijo único de 6 caracteres para evitar colisiones (`foto-tomate-a1b2c3.jpg`).
- **`convertToWebp($path)`**: convierte la imagen subida a WebP con calidad 80 (usando `intervention/image` v3 + GD) y elimina el archivo original. Devuelve la URL pública del `.webp`.
- **`borraImagen($url)`**: elimina el archivo del disco dado su URL o ruta relativa, independientemente del formato.

El pipeline en cada controller es: `guardarImagen()` → `convertToWebp()`. Al actualizar, `borraImagen()` se llama antes de subir la nueva.

Requiere haber ejecutado `php artisan storage:link` para que las imágenes sean accesibles en `public/storage`.

---

## Caché

`DificultadController` usa `Cache::rememberForever('dificultades', ...)` porque las dificultades son datos estáticos. Si modificas los registros de dificultades directamente en la BD, limpia la caché:

```bash
php artisan cache:clear
```

---

## Tests

Los tests usan PHPUnit y una base de datos **SQLite en memoria**, configurada en `phpunit.xml`: se crea al empezar cada test y desaparece al terminar, así que nunca tocan la base de datos de desarrollo. Requieren la extensión `pdo_sqlite` activada en `php.ini`.

```bash
php artisan test --filter=AnotacionTest
```

`tests/Feature/AnotacionTest.php` cubre la zona de notas: listado público, quién puede crear notas, validación de los campos (con data providers), quién puede editarlas y borrarlas, el borrado en cascada y la media en el detalle y en el listado. Los datos de prueba se crean con las factories de `database/factories/`.

> Los tests de `tests/Feature/Auth/` vienen de Breeze y están pensados para el login con sesión, no con token, así que fallan si ejecutas `php artisan test` sin filtro. Pendiente de actualizar.


---

## Comandos Artisan útiles

```bash
php artisan migrate:fresh          # Reinicia la BD (borra todo y vuelve a migrar)
php artisan storage:link           # Crea el enlace simbólico para imágenes
php artisan cache:clear            # Limpia caché (necesario si modificas dificultades)
php artisan route:list --path=api  # Lista todas las rutas de la API
php artisan tinker                 # Consola interactiva de Laravel
php artisan test --filter=AnotacionTest # Ejecuta los test de las notas
```

---

## Despliegue en producción

La API está desplegada en un VPS (Ubuntu + Apache) y se actualiza con **git** desde el propio servidor. El **frontedn se despliega aparte en Vercel**, en otro dominio, por lo que se se usan tokens Bearer y CORS. En el `.env`del servidor deben estar `CORS_ALLOWED_ORIGINS`y `FRONTEND_URL`con la URL exacta del frontend en Verce (sin barra final); sin ellas, el navegador bloquea las peticiones. Ver [recetas-frontend/README.md](../recetas-frontend//README.md#build-y-despliegue-en-producción) para el despliegue del frontend.

Los datos concretos del servidor (dominio, rutas, proveedor) están documentadas aparte en notas privadas, no en este repo público.

### Flujo - con cambios de backend

```bash
./deploy.sh
```
El script ([`deploy.sh](deploy.sh)) hace `git pull`, instala dependencias si ha cambiado `composer.lock`, ejecuta las migraciones pendientes y limpia las cachés de Laravel. Si el `git pull`no puede aplicarse limpiamente (por ejemplo, porque hay cambios hechos a manos en el servidor), se detiene sin tocar nada más.


⚠️ El `.env` del servidor no está en git y tiene sus propios valores de producción (`APP_ENV=production`, `CORS_ALLOWED_ORIGINS`, `FRONTEND_URL`, etc.). `git pull`no lo toca; no lo sustituyas nunca por el de local, porque rompería el CORS y los enlaces de los correos.

---

## Tecnologías

| Herramienta     | Versión |
| --------------- | ------- |
| Laravel         | ^11.31  |
| Laravel Sanctum | ^4.0    |
| Laravel Breeze  | ^2.3    |
| PHP             | ^8.3    |
