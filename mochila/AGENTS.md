# Repository Guidelines

Docker-based full-stack app ("Mochila"): a Laravel 12 / PHP 8.2 API in `backend/` and a separate Vue 3 / Vite SPA in `frontend/`. See `backend/AGENTS.md` for backend-specific conventions (routes, models, auth/roles, PHP testing).

## Project Structure & Module Organization

- `backend/` — Laravel API. Its own `resources/js|css`, `vite.config.js`, and `package.json` are Laravel's default asset pipeline for `welcome.blade.php`; they are not the application UI.
- `frontend/` — the actual app UI: a Vue 3 SPA (Vite, Vue Router, Pinia, Element Plus, Axios) that consumes the Laravel API and runs in its own container.
- `docker/` — nginx config (`conf.d/default.conf` for the backend, `frontend.conf` for the SPA), PHP-FPM, and MySQL config referenced by `docker-compose.yml`.
- `docker-compose.yml` / `docker-compose.override.yml` define the `php`, `nginx`, `mysql`, `redis`, and `frontend` services.
- Root `*.md` files (`START_HERE.md`, `DOCKER_SETUP.md`, `FRONTEND_SETUP.md`, `PROYECTO_COMPLETO.md`) are Spanish-language onboarding docs; consult them for Docker networking/port details before changing compose files.

## Build, Test, and Development Commands

- `make dev-setup` — build images, start containers, run migrations (first-time setup).
- `make up` / `make down` / `make restart` / `make logs-follow` — container lifecycle.
- `make artisan CMD='migrate'`, `make composer CMD='install'`, `make npm CMD='install'` — run a command inside the corresponding container.
- `make migrate` / `make seed` / `make db-reset` — database tasks.
- `make test` — runs `php artisan test` inside the `php` container.
- Frontend outside Docker: `cd frontend && npm run dev` / `npm run build` / `npm run preview` / `npm run lint`.
- Backend outside Docker: see `backend/AGENTS.md` (`composer setup`, `composer dev`, `composer test`, `./vendor/bin/pint`).

## Coding Style & Naming Conventions

- Backend: Laravel Pint formatting, PSR-4 autoloading — details in `backend/AGENTS.md`.
- Frontend: ESLint (`plugin:vue/vue3-essential`, `eslint:recommended`, Prettier skip-formatting) via `npm run lint`; components use Vue 3 Composition API. `frontend/tsconfig.json` enables `strict` mode, but the codebase is currently plain `.js`/`.vue` with no `.ts` files.
- Root docs and much of the code/commit context are in Spanish; match existing language when editing shared docs.

## Testing Guidelines

- Backend: PHPUnit via `backend/phpunit.xml` — see `backend/AGENTS.md` for suite layout and DB setup.
- Frontend: no test runner is configured in `frontend/package.json`.
