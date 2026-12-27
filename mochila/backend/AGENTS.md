# Repository Guidelines

Laravel 12 / PHP 8.2 backend for a streaming platform ("Mochila"). Sanctum for API auth, `spatie/laravel-permission` for roles.

## Project Structure & Module Organization

- `app/Http/Controllers/` — one controller per domain (`AuthController`, `ContentController`, `SeriesController`, `SongController`, `MediaFileController`, `SubtitleController`, `PlaylistController`, `CollectionController`, `GenreController`, `UserController`).
- `app/Models/` — `Content` is the central entity; `Series`/`Songs` extend it, `Seasons` belong to series, `Episodes` to seasons, tracks to songs. `Collection` (with `CollectionCollaborator`) is distinct from `Playlist`.
- `app/Http/Middleware/CheckRole.php` — registered as the `role` alias in `bootstrap/app.php`. Accepts pipe-separated roles (e.g. `role:administrador|moderador`) and delegates to Spatie's `hasAnyRole`.
- `routes/api.php` — all API routes, grouped by domain and gated by `auth:sanctum` + `role:`.
- `database/migrations/` and `database/seeders/` — run `RoleSeeder` before `UserSeeder` (handled by `DatabaseSeeder`). Spatie roles/permissions use `guard_name => 'api'`.
- Root-level domain docs: `API_ENDPOINTS.md`, `ARQUITECTURA.md`, `PERMISOS.md`, `CAMBIOS_PERMISOS.md`, `GUIA_DE_USO.md` — consult these before changing auth or endpoints.

## Build, Test, and Development Commands

- `composer setup` — install, copy `.env`, generate key, migrate, build assets.
- `composer dev` — runs `php artisan serve`, `queue:listen`, `pail`, and `npm run dev` concurrently.
- `composer test` — clears config then `php artisan test`.
- `php artisan test --filter=TestName` — single test or suite.
- `npm run dev` / `npm run build` — Vite (Tailwind v4) assets.
- `./vendor/bin/pint` — format PHP per Laravel Pint.

## Coding Style & Naming Conventions

- 4-space indent, LF, UTF-8, final newline (`.editorconfig`); YAML uses 2 spaces.
- PSR-4: `App\\` → `app/`, `Tests\\` → `tests/`, seeders/factories under `Database\\`.
- Format with Laravel Pint before committing.
- Role strings in routes are Spanish (`administrador`, `moderador`); match existing spellings when adding routes.

## Testing Guidelines

- PHPUnit 11 via `phpunit.xml`; suites `Unit` (`tests/Unit`) and `Feature` (`tests/Feature`).
- Tests run against SQLite `:memory:` with `QUEUE_CONNECTION=sync` and `BCRYPT_ROUNDS=4` — don't hardcode MySQL-only SQL in feature tests.
- Place HTTP/endpoint tests in `tests/Feature`; name files `<Subject>Test.php`.

## Commit & Pull Request Guidelines

- History is short; existing commits are short Spanish imperative/gerund subjects (e.g. `Subiendo correpciones de los roles`). Match that style.
- No PR template in the repo — in PR descriptions, link affected endpoints from `API_ENDPOINTS.md` and note any migration or seeder changes so reviewers know to re-run `php artisan migrate:fresh --seed`.
