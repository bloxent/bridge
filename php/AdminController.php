<?php

declare(strict_types=1);

namespace Bridge;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Pterodactyl\Facades\Activity;

/** For root administrators. */
final class AdminController
{
    public function show(): JsonResponse
    {
        $kept = Pair::kept();

        return new JsonResponse([
            'made' => $kept['made'] ?? null, 'shop' => $kept['shop'] ?? null, 'name' => $kept['name'] ?? null, 'seen' => $kept['seen'] ?? null, 'people' => DB::table('bridge_people')->count(),
            'services' => Service::query()->with(['server.user'])->orderByDesc('id')->limit(500)->get()->map(fn (Service $row): array => [
                'service' => $row->service, 'state' => $row->server === null ? 'gone' : ($row->server->owner_id !== $row->owner_id ? 'moved' : ($row->ours ? 'paused' : 'ready')),
                'name' => $row->server?->name, 'short' => $row->server?->uuidShort, 'owner' => $row->server?->user?->username, 'until' => $row->paid['until'] ?? null, 'ends' => $row->paid['ends'] ?? null])->all(),
        ]);
    }

    /** The code opens every door of the bridge, so it only comes when somebody asks for it. */
    public function code(): JsonResponse
    {
        return new JsonResponse(['code' => Pair::code() ?? abort(404)], headers: ['Cache-Control' => 'no-store']);
    }

    public function renew(): JsonResponse
    {
        Pair::renew();
        Activity::event('admin:bridge.code')->log();

        return $this->code();
    }

    public function drop(): Response
    {
        Pair::drop();
        Activity::event('admin:bridge.drop')->log();

        return response()->noContent();
    }

    public function test(): JsonResponse
    {
        $answer = Pair::ask('hello');

        return new JsonResponse(['good' => ($answer['ok'] ?? false) === true]);
    }
}
