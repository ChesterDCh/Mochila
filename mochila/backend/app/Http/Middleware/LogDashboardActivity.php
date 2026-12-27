<?php

namespace App\Http\Middleware;

use App\Models\ActivityLog;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Bitácora del panel de administración.
 *
 * Registra automáticamente cada acción que modifica datos (POST/PUT/PATCH/DELETE)
 * realizada por un administrador o moderador, sin necesidad de instrumentar cada
 * controlador por separado. Se apoya en el modelo ya resuelto por el route model
 * binding (para editar/eliminar) y en el cuerpo de la respuesta (para crear), así
 * que cualquier endpoint nuevo queda registrado automáticamente.
 */
class LogDashboardActivity
{
    private const MUTATING_METHODS = ['POST', 'PUT', 'PATCH', 'DELETE'];

    // Acciones de autenticación / autogestión de perfil: no son "actividad del panel".
    private const IGNORED_ACTION_METHODS = [
        'login', 'register', 'logout', 'refresh',
        'updateProfile', 'updatePassword', 'deleteAccount',
        // Registro de reproducciones desde el reproductor del front
        'start', 'progress',
        // Métricas de anuncios desde el reproductor del front
        'impression', 'click',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        try {
            $this->log($request, $response);
        } catch (\Throwable $e) {
            Log::error('No se pudo registrar la actividad en la bitácora: ' . $e->getMessage());
        }
    }

    private function log(Request $request, Response $response): void
    {
        if (!in_array($request->method(), self::MUTATING_METHODS, true)) {
            return;
        }

        if ($response->getStatusCode() >= 300) {
            return;
        }

        $user = $request->user();
        if (!$user || !$user->hasAnyRole(['administrador', 'moderador'])) {
            return;
        }

        $route = $request->route();
        if (!$route) {
            return;
        }

        $actionMethod = (string) $route->getActionMethod();
        if (in_array($actionMethod, self::IGNORED_ACTION_METHODS, true)) {
            return;
        }

        $controllerName = $this->resolveControllerName($route);
        $verb = $this->resolveVerb($actionMethod);
        [$subjectType, $subjectId, $subjectLabel] = $this->resolveSubject($route, $response, $verb);
        $resourceLabel = $this->resolveResourceLabel($controllerName, $actionMethod);

        ActivityLog::create([
            'user_id' => $user->id,
            'causer_name' => $user->name,
            'causer_email' => $user->email,
            'action' => $verb,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'subject_label' => $subjectLabel,
            'description' => $this->buildDescription($user->name, $verb, $resourceLabel, $subjectLabel),
            'method' => $request->method(),
            'path' => '/' . ltrim($request->path(), '/'),
            'ip_address' => $request->ip(),
            'properties' => $this->sanitizePayload($request),
        ]);
    }

    private function resolveControllerName($route): string
    {
        $action = $route->getAction('controller');
        if (!$action || !is_string($action)) {
            return '';
        }

        return class_basename(explode('@', $action)[0]);
    }

    /**
     * Para creaciones (incluidas las anidadas como agregar una temporada o un
     * episodio), el registro recién creado que viene en el cuerpo de la
     * respuesta es más preciso que el modelo padre resuelto por la ruta
     * (p. ej. POST /series/{content}/seasons ata el {content}, no la
     * temporada nueva). Para editar/eliminar, el modelo de la ruta ya es el
     * propio recurso afectado, así que se prioriza ese.
     *
     * @return array{0: ?string, 1: ?int, 2: ?string}
     */
    private function resolveSubject($route, Response $response, string $verb): array
    {
        $fromRoute = $this->resolveSubjectFromRoute($route);
        $fromResponse = $this->resolveSubjectFromResponse($response);

        $order = $verb === 'creó' ? [$fromResponse, $fromRoute] : [$fromRoute, $fromResponse];

        $subjectType = $order[0][0] ?? $order[1][0] ?? null;
        $subjectId = $order[0][1] ?? $order[1][1] ?? null;
        $subjectLabel = $order[0][2] ?? $order[1][2] ?? null;

        return [$subjectType, $subjectId, $subjectLabel];
    }

    /**
     * @return array{0: ?string, 1: ?int, 2: ?string}
     */
    private function resolveSubjectFromRoute($route): array
    {
        foreach ($route->parameters() as $param) {
            if ($param instanceof Model) {
                return [class_basename($param), $param->getKey(), $param->title ?? $param->name ?? $param->email ?? null];
            }
        }

        return [null, null, null];
    }

    /**
     * @return array{0: ?string, 1: ?int, 2: ?string}
     */
    private function resolveSubjectFromResponse(Response $response): array
    {
        $decoded = json_decode($response->getContent() ?: '', true);
        $data = $decoded['data'] ?? null;

        if (!is_array($data)) {
            return [null, null, null];
        }

        return [null, $data['id'] ?? null, $data['title'] ?? $data['name'] ?? $data['email'] ?? null];
    }

    private function resolveVerb(string $actionMethod): string
    {
        $method = strtolower($actionMethod);

        return match (true) {
            str_contains($method, 'destroy') || str_contains($method, 'remove') => 'eliminó',
            str_contains($method, 'store') || str_starts_with($method, 'add') => 'creó',
            str_contains($method, 'approve') => 'aprobó',
            str_contains($method, 'setdefault') => 'marcó como predeterminado',
            str_contains($method, 'togglestatus') => 'cambió el estado de',
            str_contains($method, 'resetpassword') => 'reseteó la contraseña de',
            str_contains($method, 'update') => 'actualizó',
            default => $actionMethod,
        };
    }

    private function resolveResourceLabel(string $controller, string $actionMethod): string
    {
        $method = strtolower($actionMethod);

        if ($controller === 'SeriesController') {
            if (str_contains($method, 'season')) return 'temporada';
            if (str_contains($method, 'episode')) return 'episodio';
            return 'serie';
        }

        if ($controller === 'SongController') {
            return str_contains($method, 'track') ? 'canción' : 'álbum musical';
        }

        if ($controller === 'MediaFileController') {
            return 'archivo de media';
        }

        if ($controller === 'CollectionController') {
            return str_contains($method, 'collaborator') ? 'colaborador de colección' : 'colección';
        }

        return match ($controller) {
            'ContentController' => 'contenido',
            'GenreController' => 'género',
            'CommentController' => 'comentario',
            'UserController' => 'usuario',
            'SubtitleController' => 'subtítulo',
            'PlaylistController' => 'playlist',
            'RatingController' => 'valoración',
            'AdController' => str_contains($method, 'settings') ? 'configuración de anuncios' : 'anuncio',
            default => strtolower(str_replace('Controller', '', $controller)) ?: 'recurso',
        };
    }

    private function buildDescription(string $actor, string $verb, string $resourceLabel, ?string $subjectLabel): string
    {
        $description = "{$actor} {$verb} {$resourceLabel}";
        if ($subjectLabel) {
            $description .= ": \"{$subjectLabel}\"";
        }

        return $description;
    }

    private function sanitizePayload(Request $request): ?array
    {
        $data = $request->except([
            'password', 'password_confirmation', 'current_password', '_method',
            'video', 'poster', 'backdrop', 'subtitle', 'avatar',
        ]);

        if (empty($data)) {
            return null;
        }

        $json = json_encode($data);
        if ($json === false || strlen($json) > 5000) {
            return ['_note' => 'Payload omitido (demasiado grande o no serializable)'];
        }

        return $data;
    }
}
