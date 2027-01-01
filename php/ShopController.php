<?php

declare(strict_types=1);

namespace Bridge;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Pterodactyl\Exceptions\Http\Connection\DaemonConnectionException;
use Pterodactyl\Facades\Activity;
use Pterodactyl\Facades\Daemon;
use Pterodactyl\Models\Egg;
use Pterodactyl\Models\Location;
use Pterodactyl\Models\Node;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\User;
use Pterodactyl\Services\Extensions\ExtensionRepository;
use Pterodactyl\Services\Extensions\ExtensionSettings;

/** What the shop may ask. Nothing here is for a browser, and nothing answers without the signature. */
final class ShopController
{
    private const array WORDS = ['hello', 'choices', 'room', 'make', 'look', 'live', 'power', 'command', 'pause', 'resume', 'size', 'end', 'paid', 'give', 'enter', 'join', 'joined', 'part', 'strays', 'adopt', 'desk', 'seasons'];

    public function __invoke(Request $request, string $word): JsonResponse
    {
        $from = 'bridge-wrong:'.$request->ip();
        abort_if(! in_array($word, self::WORDS, true) || RateLimiter::tooManyAttempts($from, 30), 403);
        if (! Pair::signed($request)) {
            RateLimiter::hit($from, 300);
            abort(403);
        }
        $request->replace((array) json_decode($request->getContent(), true));
        try {
            Pair::own((string) ($request->input('from') ?? ($word === 'hello' ? $request->input('shop') : '')));

            return Pair::answer($request, ['ok' => true] + $this->{$word}($request));
        } catch (Refused $no) {
            return Pair::answer($request, ['ok' => false, 'word' => $no->word, 'text' => $no->text]);
        } catch (ValidationException $wrong) {
            return Pair::answer($request, ['ok' => false, 'word' => 'values', 'text' => mb_substr(implode(' ', $wrong->validator->errors()->all()), 0, 400)]);
        }
    }

    /** @return array<string, mixed> */
    private function hello(Request $request): array
    {
        $given = $request->validate(['shop' => ['required', 'string'], 'name' => ['present', 'nullable', 'string']]);
        Pair::met($given['shop'], (string) $given['name']);

        return ['look' => $request->boolean('look') ? $this->design() : null, 'bridge' => app(ExtensionRepository::class)->enabled()->get('bridge')?->version, 'name' => (string) config('app.name'), 'url' => Pair::home()];
    }

    /** The plans of Seasons, so that shop and panel celebrate the same days. @return array<string, mixed> */
    private function seasons(): array
    {
        if (! class_exists(\Seasons\Plans::class) || ! app(ExtensionRepository::class)->enabled()->has('seasons')) {
            return ['seasons' => null];
        }

        return ['seasons' => array_intersect_key(\Seasons\Plans::read(new ExtensionSettings('seasons')), ['half' => 1, 'now' => 1, 'plans' => 1])];
    }

    /** One code for everything: a shop with our theme wears the design of the panel, and gets the code of the theme over this line. */
    private function design(): ?string
    {
        if (! class_exists(\Roost\Shop::class) || ! app(ExtensionRepository::class)->enabled()->has('roost')) {
            return null;
        }

        return rescue(fn (): ?string => app(\Roost\Shop::class)->about()['code'] ?? app(\Roost\Shop::class)->renew()['code']);
    }

    /** @return array<string, mixed> */
    private function choices(): array
    {
        return [
            'eggs' => Egg::query()->with('variables')->orderBy('name')->get()->map(fn (Egg $egg): array => ['id' => $egg->id, 'name' => $egg->name, 'images' => (array) $egg->docker_images,
                'values' => $egg->variables->map(fn ($one): array => ['key' => $one->env_variable, 'name' => $one->name, 'about' => (string) $one->description, 'start' => (string) $one->default_value, 'rules' => is_array($one->rules) ? implode('|', $one->rules) : (string) $one->rules, 'open' => (bool) $one->user_editable])->all()])->all(),
            'nodes' => Node::query()->orderBy('name')->get(['id', 'name', 'location_id', 'public'])->map(fn (Node $node): array => ['id' => $node->id, 'name' => $node->name, 'location' => $node->location_id, 'public' => (bool) $node->public])->all(),
            'locations' => Location::query()->orderBy('short')->get(['id', 'short', 'long'])->map(fn (Location $one): array => ['id' => $one->id, 'name' => $one->long ?: $one->short])->all(),
        ];
    }

    /** @return array<string, mixed> */
    private static function sizes(): array
    {
        $number = fn (int $most): array => ['sometimes', 'integer', 'min:0', "max:$most"];

        return ['size' => ['required', 'array'], 'size.memory' => ['required', 'integer', 'min:0', 'max:100000000'], 'size.disk' => ['required', 'integer', 'min:0', 'max:1000000000'], 'size.cpu' => ['required', 'integer', 'min:0', 'max:100000'],
            'size.swap' => ['sometimes', 'integer', 'min:-1', 'max:100000000'], 'size.io' => ['sometimes', 'integer', 'min:10', 'max:1000'], 'size.databases' => $number(1000), 'size.ports' => $number(1000), 'size.backups' => $number(1000)];
    }

    /** @return array<string, mixed> */
    private static function where(): array
    {
        return ['egg' => ['required', 'integer'], 'nodes' => ['sometimes', 'array', 'max:500'], 'nodes.*' => ['integer'], 'locations' => ['sometimes', 'array', 'max:500'], 'locations.*' => ['integer'], 'ports' => ['sometimes', 'array', 'max:20'], 'ports.*' => ['string', 'max:100']];
    }

    /** @return array<string, mixed> */
    private static function person(): array
    {
        return ['person' => ['required', 'array'], 'person.id' => ['required', 'integer', 'min:1'], 'person.email' => ['required', 'email', 'max:191'], 'person.sure' => ['sometimes', 'boolean'], 'person.first' => ['nullable', 'string', 'max:191'], 'person.last' => ['nullable', 'string', 'max:191']];
    }

    /** @return array<string, mixed> */
    private function room(Request $request): array
    {
        return ['room' => min(10_000, Maker::room($request->validate(self::sizes() + self::where())))];
    }

    /** @return array<string, mixed> */
    private function make(Request $request): array
    {
        $order = $request->validate(['service' => ['required', 'integer', 'min:1'], 'name' => ['required', 'string', 'max:191'], 'again' => ['sometimes', 'boolean'], 'start' => ['sometimes', 'boolean'], 'image' => ['nullable', 'string', 'max:255'],
            'values' => ['sometimes', 'array', 'max:200'], 'values.*' => ['nullable', 'string', 'max:5000']] + self::sizes() + self::where() + self::person());

        return ['server' => $this->told(Maker::make($order))];
    }

    private function row(Request $request): Service
    {
        return Service::number((int) $request->validate(['service' => ['required', 'integer']])['service']) ?? throw new Refused('unknown');
    }

    /** @return array<string, mixed> */
    private function told(Service $row): array
    {
        $server = $row->server()->with(['allocation', 'node'])->first();
        if ($server === null) {
            return ['state' => 'gone'];
        }
        if ($server->owner_id !== $row->owner_id) {
            return ['state' => 'moved'];
        }

        return [
            'state' => match (true) {
                $server->status === Server::STATUS_INSTALLING => 'installing',
                $server->status === Server::STATUS_INSTALL_FAILED => 'failed',
                $server->isSuspended() => $row->ours ? 'paused' : 'held',
                $server->status === Server::STATUS_RESTORING_BACKUP => 'restoring',
                default => 'ready',
            },
            'id' => $server->id, 'short' => $server->uuidShort, 'name' => $server->name, 'egg' => $server->egg_id,
            'address' => $server->allocation === null ? null : ($server->allocation->ip_alias ?: $server->allocation->ip).':'.$server->allocation->port,
            'size' => ['memory' => $server->memory, 'disk' => $server->disk, 'cpu' => $server->cpu], 'work' => (bool) $server->node->maintenance_mode, 'node' => $server->node->name,
            // Only a shop that finds this offers the other pages of a server.
            'most' => ['databases' => (int) $server->database_limit, 'backups' => (int) $server->backup_limit], 'zone' => (string) config('app.timezone'),
        ];
    }

    /** Many at once, for the clock of the shop. @return array<string, mixed> */
    private function look(Request $request): array
    {
        $ids = $request->validate(['services' => ['required', 'array', 'max:500'], 'services.*' => ['integer']])['services'];
        $rows = Service::query()->whereIn('service', $ids)->get()->keyBy('service');

        return ['servers' => (object) collect($ids)->mapWithKeys(fn (int $id): array => [$id => $rows->has($id) ? $this->told($rows[$id]) : ['state' => 'unknown']])->all()];
    }

    /** @return array<string, mixed> */
    private function live(Request $request): array
    {
        $row = $this->row($request);
        $server = $row->mine();
        $told = $this->told($row);
        $out = ['server' => $told, 'door' => People::stops($this->who($request))];
        if ($told['state'] !== 'ready' || $told['work']) {
            return $out;
        }

        return $out + Cache::remember("bridge-live:$server->id:".($request->boolean('lines') ? 1 : 0), 2, function () use ($server, $request): array {
            try {
                $details = Daemon::server($server)->details();
                $use = $details['utilization'] ?? [];
                $now = ['state' => $details['state'] ?? 'offline', 'memory' => $use['memory_bytes'] ?? 0, 'cpu' => round((float) ($use['cpu_absolute'] ?? 0), 1), 'disk' => $use['disk_bytes'] ?? 0, 'uptime' => $use['uptime'] ?? 0];

                return ['now' => $now, 'lines' => $request->boolean('lines') && $now['state'] !== 'offline' ? array_map(fn (string $line): string => mb_strcut(mb_scrub($line), 0, 2000), Daemon::server($server)->logs(80)) : []];
            } catch (DaemonConnectionException) {
                return ['now' => null, 'lines' => []];
            }
        });
    }

    /** Buttons and commands work only on a server that may run. */
    private function awake(Request $request): Server
    {
        $row = $this->row($request);
        $server = $row->mine();
        if ($this->told($row)['state'] !== 'ready') {
            throw new Refused('busy');
        }

        return $server;
    }

    /** @return array<string, mixed> */
    private function power(Request $request): array
    {
        $server = $this->awake($request);
        $what = $request->validate(['what' => ['required', 'in:start,stop,restart,kill']])['what'];
        $this->tell($server, fn () => Daemon::server($server)->power($what));
        Activity::event('server:bridge.'.$what)->subject($server)->log();

        return [];
    }

    /** @return array<string, mixed> */
    private function command(Request $request): array
    {
        $server = $this->awake($request);
        $line = $request->validate(['line' => ['required', 'string', 'max:500', 'not_regex:/[\r\n\0]/']])['line'];
        $this->tell($server, fn () => Daemon::server($server)->commands($line));
        Activity::event('server:bridge.command')->subject($server)->property('command', $line)->log();

        return [];
    }

    /** The other pages of a server: files, databases, backups and the rest. @return array<string, mixed> */
    private function desk(Request $request): array
    {
        $given = $request->validate(['what' => ['required', 'string', 'max:40'], 'with' => ['sometimes', 'array'], 'ip' => ['sometimes', 'nullable', 'ip']]);

        $server = $this->awake($request);
        if ($given['what'] === 'sftp') {
            // The name of an account is only told to somebody who is known to be its owner.
            $user = $this->who($request);

            return ['host' => $server->node->fqdn, 'port' => $server->node->daemonSFTP, 'most' => $server->node->upload_size, 'user' => $user?->id === $server->owner_id ? $user->username.'.'.$server->uuidShort : null];
        }

        return Desk::ask($server, $given['what'], $request->input('with', []), $given['ip'] ?? null);
    }

    private function tell(Server $server, callable $do): void
    {
        try {
            $do();
            Cache::forget("bridge-live:$server->id:0");
            Cache::forget("bridge-live:$server->id:1");
        } catch (DaemonConnectionException) {
            throw new Refused('node');
        }
    }

    /** @return array<string, mixed> */
    private function pause(Request $request): array
    {
        Maker::pause($this->row($request));

        return [];
    }

    /** @return array<string, mixed> */
    private function resume(Request $request): array
    {
        Maker::resume($this->row($request));

        return [];
    }

    /** @return array<string, mixed> */
    private function size(Request $request): array
    {
        Maker::resize($this->row($request), $request->validate(self::sizes())['size']);

        return [];
    }

    /** @return array<string, mixed> */
    private function end(Request $request): array
    {
        Maker::end($this->row($request));

        return [];
    }

    /** Until when things are paid. What was said later counts, whatever arrives last. @return array<string, mixed> */
    private function paid(Request $request): array
    {
        $given = $request->validate(['all' => ['required', 'array', 'max:500'], 'all.*.service' => ['required', 'integer'], 'all.*.at' => ['required', 'integer'], 'all.*.until' => ['present', 'nullable', 'integer'],
            'all.*.state' => ['required', 'in:active,suspended,cancelled,pending,ending'], 'all.*.ends' => ['present', 'nullable', 'integer'], 'all.*.price' => ['present', 'nullable', 'string', 'max:60'], 'all.*.bill' => ['present', 'nullable', 'integer']])['all'];
        foreach ($given as $one) {
            DB::transaction(function () use ($one): void {
                $row = Service::query()->where('service', $one['service'])->lockForUpdate()->first();
                if ($row !== null && ($row->paid['at'] ?? 0) <= $one['at']) {
                    $row->update(['paid' => array_diff_key($one, ['service' => 1])]);
                }
            });
        }

        return [];
    }

    /** Who of the shop looks at it, as somebody here. */
    private function who(Request $request): ?User
    {
        $person = $request->validate(['person' => ['required', 'array'], 'person.id' => ['required', 'integer'], 'person.email' => ['required', 'string', 'max:191'], 'person.sure' => ['required', 'boolean']])['person'];
        $person['sure'] && People::confirm($person['id'], $person['email']);

        return People::of($person['id']);
    }

    /** The service belongs to somebody else in the shop now, so the server does too. @return array<string, mixed> */
    private function give(Request $request): array
    {
        Maker::give($this->row($request), $request->validate(self::person())['person']);

        return [];
    }

    /** A link into the panel. Without a question only for whoever connected both, never for administrators or past a second factor. @return array<string, mixed> */
    private function enter(Request $request): array
    {
        $given = $request->validate(['service' => ['nullable', 'integer']]);
        $server = isset($given['service']) ? Service::number($given['service'])?->server()->first() : null;
        $path = $server === null || $server->isSuspended() ? '/' : '/server/'.$server->uuidShort;
        $user = $this->who($request);
        if ($stops = People::stops($user)) {
            return ['url' => Pair::home().$path, 'why' => $stops];
        }

        return ['url' => Pair::home().'/extensions/bridge/in?k='.Ticket::make('in', ['user' => $user->id, 'path' => $path], 60), 'why' => null];
    }

    /** The first half of connecting two accounts that are there: a link to the panel, where the person signs in. @return array<string, mixed> */
    private function join(Request $request): array
    {
        $given = $request->validate(['person' => ['required', 'integer', 'min:1'], 'called' => ['required', 'string', 'max:200']]);
        if (People::of($given['person']) !== null) {
            throw new Refused('taken');
        }

        return ['url' => Pair::home().'/extensions/bridge/join?k='.Ticket::make('join', $given, 900)];
    }

    /** The second half: the same person came back to the shop, signed in there. @return array<string, mixed> */
    private function joined(Request $request): array
    {
        $given = $request->validate(['person' => ['required', 'integer', 'min:1'], 'code' => ['required', 'string', 'size:64']]);
        $ticket = Ticket::take('joined', $given['code']);
        $user = $ticket !== null && $ticket['person'] === $given['person'] ? User::query()->find($ticket['user']) : null;
        People::bind($given['person'], $user ?? throw new Refused('late'), 'joined');

        return [];
    }

    /** @return array<string, mixed> */
    private function part(Request $request): array
    {
        $user = People::of((int) $request->validate(['person' => ['required', 'integer']])['person']);
        $user === null || People::part($user);

        return [];
    }

    /** Servers that belong to no service yet, for moving in. @return array<string, mixed> */
    private function strays(Request $request): array
    {
        $after = (int) ($request->validate(['after' => ['sometimes', 'integer']])['after'] ?? 0);

        return ['servers' => Server::query()->with('user')->whereNotIn('id', Service::query()->whereNotNull('server_id')->select('server_id'))->where('id', '>', $after)->orderBy('id')->limit(500)->get()
            ->map(fn (Server $server): array => ['id' => $server->id, 'short' => $server->uuidShort, 'name' => $server->name, 'external' => $server->external_id, 'email' => $server->user?->email, 'egg' => $server->egg_id, 'memory' => $server->memory, 'disk' => $server->disk, 'cpu' => $server->cpu, 'paused' => $server->isSuspended()])->all()];
    }

    /** The owner of the shop says that this server is the one of this service. Nothing on the server changes. @return array<string, mixed> */
    private function adopt(Request $request): array
    {
        $given = $request->validate(['service' => ['required', 'integer', 'min:1'], 'server' => ['required', 'integer'], 'paused' => ['required', 'boolean']] + self::person());

        return Lock::hold('service-'.$given['service'], 20, function () use ($given): array {
            $server = Server::query()->find($given['server']) ?? throw new Refused('gone');
            $row = Service::number($given['service']);
            if ($row?->server_id === $server->id) {
                return ['server' => $this->told($row)];
            }
            if ($row?->server_id !== null || Service::query()->where('server_id', $server->id)->exists()) {
                throw new Refused('taken');
            }
            // Of other people nothing is taken over by a number alone.
            if (mb_strtolower((string) $server->user?->email) !== mb_strtolower($given['person']['email']) && People::of($given['person']['id'])?->id !== $server->owner_id) {
                throw new Refused('moved');
            }
            $row = Service::query()->updateOrCreate(['service' => $given['service']], ['person' => $given['person']['id'], 'server_id' => $server->id, 'owner_id' => $server->owner_id, 'state' => 'ready', 'ours' => $given['paused'] && $server->isSuspended()]);

            return ['server' => $this->told($row)];
        });
    }
}
