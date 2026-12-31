<?php

declare(strict_types=1);

namespace Bridge;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Pterodactyl\Contracts\Users\CompletesLogins;
use Pterodactyl\Facades\Activity;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\User;

/** The doors for people: in from the shop, and over to it. */
final class DoorController
{
    private const string WAITS = 'bridge.join';

    private const string OTHER = 'bridge.other';

    private static function to(string $path): RedirectResponse
    {
        return redirect()->away(Pair::home().$path)->withHeaders(['Referrer-Policy' => 'no-referrer', 'Cache-Control' => 'no-store']);
    }

    public function in(Request $request, CompletesLogins $logins): RedirectResponse
    {
        $ticket = Ticket::take('in', (string) $request->query('k'));
        $user = $ticket === null ? null : User::query()->find($ticket['user']);
        if ($user === null) {
            return self::to('/');
        }
        $now = $request->user();
        // Asked again: between the link and the click somebody may have become an administrator or switched on a second factor.
        if (People::stops($user) !== null || $now?->id === $user->id) {
            return self::to($ticket['path']);
        }
        if ($now !== null) {
            // Nobody is put into another account behind their back: they read why, and sign out themselves.
            $request->session()->put(self::OTHER, $user->email);

            return self::to('/');
        }
        $logins->complete($user);
        Activity::event('auth:bridge.in')->withRequestMetadata()->subject($user)->actor($user)->log();

        return self::to($ticket['path']);
    }

    /** The question waits in the session, also through a sign-in, and is asked on the first page. */
    public function join(Request $request): RedirectResponse
    {
        $word = (string) $request->query('k');
        if (Ticket::look('join', $word) !== null) {
            $request->session()->put(self::WAITS, $word);
        }

        return self::to($request->user() === null ? '/auth/login' : '/');
    }

    public function yes(Request $request): JsonResponse
    {
        $ticket = Ticket::take('join', $request->session()->pull(self::WAITS));
        abort_if($ticket === null, 410);
        $shop = Pair::kept()['shop'] ?? abort(410);

        return new JsonResponse(['url' => $shop.'/bridge/joined?c='.Ticket::make('joined', ['person' => $ticket['person'], 'user' => $request->user()->id], 120)]);
    }

    public function no(Request $request): Response
    {
        Ticket::take('join', $request->session()->pull(self::WAITS));

        return response()->noContent();
    }

    /** What stands above the servers: a question that waits, and what is paused or ends soon. */
    public function near(Request $request): JsonResponse
    {
        $user = $request->user();
        $waits = Ticket::look('join', $request->session()->get(self::WAITS));
        $rows = Service::query()->with('server')->where('owner_id', $user->id)->whereNotNull('server_id')->whereNotNull('paid')->get()
            ->filter(fn (Service $row): bool => $row->server?->owner_id === $user->id && ($row->ours || ($row->paid['bill'] ?? null) !== null || ($row->paid['ends'] ?? null) !== null))
            ->take(20)->values();

        return new JsonResponse(['shop' => Pair::kept()['name'] ?? '', 'other' => $request->session()->pull(self::OTHER), 'waits' => $waits === null ? null : ['called' => $waits['called'], 'me' => $user->email], 'services' => $rows->map(self::line(...))->all()]);
    }

    /** @return array<string, mixed> */
    private static function line(Service $row): array
    {
        $paid = $row->paid ?? [];

        return ['service' => $row->service, 'name' => $row->server?->name, 'paused' => $row->ours, 'until' => $paid['until'] ?? null, 'state' => $paid['state'] ?? null, 'ends' => $paid['ends'] ?? null, 'price' => $paid['price'] ?? null, 'bill' => $paid['bill'] ?? null];
    }

    /** On the page of a server, for its owner only: helpers do not see what somebody pays. */
    public function here(Request $request, string $server): JsonResponse
    {
        $server = Server::query()->where('uuid', $server)->where('owner_id', $request->user()->id)->first();
        $row = $server === null ? null : Service::query()->where('server_id', $server->id)->where('owner_id', $server->owner_id)->whereNotNull('paid')->first();

        return new JsonResponse(['service' => $row === null ? null : self::line($row)]);
    }

    /** Over to the shop, signed in there when both accounts are connected. */
    public function shop(Request $request): JsonResponse
    {
        $given = $request->validate(['service' => ['nullable', 'integer'], 'bill' => ['nullable', 'integer']]);
        $shop = Pair::kept()['shop'] ?? abort(404);
        $path = match (true) {
            isset($given['bill']) => '/invoices/'.$given['bill'],
            isset($given['service']) => '/services/'.$given['service'],
            default => '/dashboard',
        };
        $person = People::personOf($request->user());
        $answer = $person === null || $request->user()->root_admin ? null : Pair::ask('enter', ['person' => $person, 'path' => $path], 6);
        $url = is_string($answer['url'] ?? null) && str_starts_with($answer['url'], $shop.'/') ? $answer['url'] : $shop.$path;

        return new JsonResponse(['url' => $url]);
    }
}
