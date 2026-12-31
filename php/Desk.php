<?php

declare(strict_types=1);

namespace Bridge;

use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Facade;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\User;

/**
 * Files, databases, backups, schedules, helpers and settings of one server, for the page in the shop. Nothing is done here: the panel answers its
 * own questions as the owner of the server, with its own rights, limits and records. Only what stands in this list can be asked.
 */
final class Desk
{
    /** The biggest text that is opened in the shop. */
    public const int TEXT = 1_048_576;

    private const array WAYS = [
        'files' => ['GET', 'files/list', ['directory']],
        'read' => ['GET', 'files/contents', ['file']],
        'write' => ['POST', 'files/write', ['file']],
        'folder' => ['POST', 'files/create-folder', ['root', 'name']],
        'rename' => ['PUT', 'files/rename', ['root', 'files']],
        'copy' => ['POST', 'files/copy', ['location']],
        'delete' => ['POST', 'files/delete', ['root', 'files']],
        'pack' => ['POST', 'files/compress', ['root', 'files']],
        'unpack' => ['POST', 'files/decompress', ['root', 'file']],
        'fetch' => ['GET', 'files/download', ['file']],
        'bring' => ['GET', 'files/upload', []],
        'databases' => ['GET', 'databases', ['include']],
        'database_make' => ['POST', 'databases', ['database', 'remote']],
        'database_word' => ['POST', 'databases/{id}/rotate-password', []],
        'database_end' => ['DELETE', 'databases/{id}', []],
        'backups' => ['GET', 'backups', ['page', 'per_page']],
        'backup_make' => ['POST', 'backups', ['name', 'ignored', 'is_locked']],
        'backup_lock' => ['POST', 'backups/{id}/lock', []],
        'backup_back' => ['POST', 'backups/{id}/restore', ['truncate']],
        'backup_fetch' => ['GET', 'backups/{id}/download', []],
        'backup_end' => ['DELETE', 'backups/{id}', []],
        'schedules' => ['GET', 'schedules', []],
        'schedule_make' => ['POST', 'schedules', ['name', 'is_active', 'minute', 'hour', 'day_of_month', 'month', 'day_of_week', 'only_when_online']],
        'schedule_change' => ['POST', 'schedules/{id}', ['name', 'is_active', 'minute', 'hour', 'day_of_month', 'month', 'day_of_week', 'only_when_online']],
        'schedule_run' => ['POST', 'schedules/{id}/execute', []],
        'schedule_end' => ['DELETE', 'schedules/{id}', []],
        'task_make' => ['POST', 'schedules/{id}/tasks', ['action', 'payload', 'time_offset', 'continue_on_failure']],
        'task_end' => ['DELETE', 'schedules/{id}/tasks/{task}', []],
        'helpers' => ['GET', 'users', []],
        'helper_make' => ['POST', 'users', ['email', 'permissions']],
        'helper_change' => ['POST', 'users/{id}', ['permissions']],
        'helper_end' => ['DELETE', 'users/{id}', []],
        'whole' => ['GET', '', []],
        'image' => ['PUT', 'settings/docker-image', ['docker_image']],
        'startup' => ['GET', 'startup', []],
        'startup_set' => ['PUT', 'startup/variable', ['key', 'value']],
        'name' => ['POST', 'settings/rename', ['name', 'description']],
        'again' => ['POST', 'settings/reinstall', []],
    ];

    /**
     * @param  array<string, mixed>  $with
     * @return array<string, mixed>
     */
    public static function ask(Server $server, string $what, array $with, ?string $ip): array
    {
        [$method, $path, $takes] = self::WAYS[$what] ?? throw new Refused('unknown');
        $path = (string) preg_replace_callback('/\{(\w+)\}/', function (array $is) use ($with): string {
            $id = $with[$is[1]] ?? null;

            return is_scalar($id) && preg_match('/^[A-Za-z0-9-]{1,64}$/D', (string) $id) === 1 ? (string) $id : throw new Refused('unknown');
        }, $path);
        $given = array_intersect_key($with, array_flip($takes));
        $text = null;
        if ($what === 'write') {
            // Text travels packed: it may hold anything, and must arrive as it was written.
            $text = is_string($with['text'] ?? null) ? base64_decode($with['text'], true) : false;
            if ($text === false || strlen($text) > self::TEXT) {
                throw new Refused('big');
            }
        }
        if ($what === 'fetch') {
            $given['file'] = rawurlencode((string) ($given['file'] ?? ''));
        }
        [$code, $said] = self::panel($server, $method, $path, $given, $text, $ip);
        if ($code >= 400) {
            $detail = json_decode($said, true)['errors'][0]['detail'] ?? '';
            throw new Refused(match (true) {
                $code === 429 => 'slow', $code >= 500 => 'node', $code === 404 => 'away', default => 'no',
            }, $code < 500 && is_string($detail) ? mb_substr($detail, 0, 400) : '');
        }
        if ($what === 'read') {
            if (strlen($said) > self::TEXT) {
                throw new Refused('big');
            }

            return ['text' => base64_encode($said), 'plain' => mb_check_encoding($said, 'UTF-8') && ! str_contains($said, "\0")];
        }

        return ['data' => (array) json_decode($said, true)];
    }

    /**
     * One question to the panel itself, inside this one. Afterwards everything is as it was before.
     *
     * @param  array<string, mixed>  $given
     * @return array{int, string}
     */
    private static function panel(Server $server, string $method, string $path, array $given, ?string $text, ?string $ip): array
    {
        $owner = $server->user()->first();
        $owner instanceof User || throw new Refused('gone');
        [$app, $outer] = [app(), app('request')];
        $query = $method === 'GET' || $text !== null ? $given : [];
        $inner = Request::create('/api/client/servers/'.$server->uuidShort.($path === '' ? '' : '/'.$path).($query === [] ? '' : '?'.http_build_query($query)), $method, [], [], [], [
            'HTTP_ACCEPT' => 'application/json', 'CONTENT_TYPE' => $text === null ? 'application/json' : 'text/plain', 'HTTP_USER_AGENT' => 'Bridge',
            'REMOTE_ADDR' => $ip ?? (string) $outer->ip(), 'HTTP_HOST' => $outer->getHttpHost(), 'HTTPS' => $outer->isSecure() ? 'on' : 'off',
        ], $text ?? ($method === 'GET' ? null : (string) json_encode($given === [] ? (object) [] : $given)));
        $guards = app('auth');
        try {
            $guards->forgetGuards();
            $guards->guard('web')->setUser($owner);
            $app->instance('request', $inner);
            Facade::clearResolvedInstance('request');
            $answer = $app->make(Router::class)->dispatch($inner);

            return [$answer->getStatusCode(), (string) $answer->getContent()];
        } finally {
            $app->instance('request', $outer);
            Facade::clearResolvedInstance('request');
            $guards->forgetGuards();
        }
    }
}
