# Libro de Recetas
Recetario personal con una portada pública de recetas, notas y valoraciones de quienes las han probado, y un panel de administración.
El repositorio tiene dos proyectos independientes.

| Carpeta            | Qué es                            | Documentación              |
| -------------------| ----------------------------------| ---------------------------|
| `recetas-backend/` | API REST con Laravel 11 + Sanctum | [recetas-backend/README.md](recetas-backend/README.md)
| `recetas-frontedn/`| SPA con Vue 3 + Vite              | [recetas-frontend/README.md](recetas-frontend/README.md)

## Puesta en marcha rápida
Backend, en `recetas-backend/`:
```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan storage:link
php artisan serve --host=localhost --port=8000
```
Frontend, en `recetas-frontend/`
```bash
npm install
cp .env.example .env.local
npm run dev
```
La API queda en http://localhost:8000 y el frontend en http://localhost:3000.
Variables de entorno, estructura, rutas dela API, test y despliegue están en el README de cada carpeta.

