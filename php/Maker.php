<?php

declare(strict_types=1);

namespace Bridge;

use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Pterodactyl\Contracts\Servers\CreatesServers;
use Pterodactyl\Contracts\Servers\DeletesServers;
use Pterodactyl\Contracts\Servers\TogglesServerSuspension;
use Pterodactyl\Contracts\Servers\UpdatesServerBuild;
use Pterodactyl\Contracts\Servers\UpdatesServerDetails;
use Pterodactyl\Exceptions\DisplayException;
use Pterodactyl\Exceptions\Http\Connection\DaemonConnectionException;
use Pterodactyl\Models\Allocation;
use Pterodactyl\Models\Egg;
use Pterodactyl\Models\Node;
use Pterodactyl\Models\Server;
use Throwable;

/** Makes, pauses, resizes and deletes, only through the panel's own services. Every word may arrive as often as it likes. */
final class Maker
{
    /** The service whose server is being made at this moment. The panel's own transaction writes the server into it. */
    public static ?int $making = null;

    /** @param array<string, mixed> $order */
    public static function make(array $order): Service
    {
        return Lock::hold('service-'.$order['service'], 20, function () use ($order): Service {
            $row = Service::number($order['service']);
            if ($row?->server_id !== null) {
                return $row;
            }
            if ($row?->state === 'gone') {
                // It was there and somebody deleted it. A second one only when the owner of the shop says so.
                if (! ($order['again'] ?? false)) {
                    throw new Refused('gone');
                }
            }
            // One after the other: two at the same moment would both see the last place on a node.
            Lock::hold('making', 25, function () use ($order, $row): void {
                $owner = People::forServer($order['person']);
                $plan = self::plan($order);
                $row = Service::query()->updateOrCreate(['service' => $order['service']], ['person' => $order['person']['id'], 'owner_id' => $owner->id, 'state' => 'making', 'ours' => false]);
                self::$making = $row->id;
                try {
                    app(CreatesServers::class)->create($plan + ['name' => $order['name'], 'owner_id' => $owner->id, 'external_id' => 'bridge-'.$order['service'], 'description' => '']);
                } catch (Throwable $trouble) {
                    // The panel has cleared away what it had begun, if it could.
                    if ($row->refresh()->server_id === null) {
                        $row->delete();
                        throw self::why($trouble);
                    }
                    report($trouble);
                } finally {
                    self::$making = null;
                }
            });
            $row = Service::number($order['service']) ?? throw new Refused('panel');
            $row->update(['state' => 'ready']);

            return $row;
        });
    }

    private static function why(Throwable $trouble): Refused
    {
        if ($trouble instanceof Refused) {
            return $trouble;
        }
        if ($trouble instanceof ValidationException) {
            return new Refused('values', mb_substr(implode(' ', $trouble->validator->errors()->all()), 0, 400));
        }
        if ($trouble instanceof DaemonConnectionException) {
            return new Refused('node');
        }
        $trouble instanceof DisplayException || report($trouble);

        return new Refused('panel', $trouble instanceof DisplayException ? mb_substr($trouble->getMessage(), 0, 400) : '');
    }

    /** @param array<string, mixed> $size @return Collection<int, Node> */
    private static function nodes(array $size, Egg $egg, array $nodes, array $locations): Collection
    {
        if ($nodes !== []) {
            // Chosen by the owner of the shop: then also a node that is not public.
            return Node::query()->whereIn('id', $nodes)->where('maintenance_mode', false)->when($locations !== [], fn ($query) => $query->whereIn('location_id', $locations))->get()
                ->filter(fn (Node $node): bool => $node->isViable($size['memory'], $size['disk']))->values();
        }

        return Node::query()->viableFor($size['memory'], $size['disk'])->inLocations($locations)->forEggTags($egg->tagSlugs())->forDeployTags([])->get()->where('maintenance_mode', false)->values();
    }

    /** @param array<string, mixed> $order @return array<string, mixed> */
    private static function plan(array $order): array
    {
        $size = $order['size'];
        $egg = Egg::query()->with(['variables', 'tags'])->find($order['egg']) ?? throw new Refused('egg');
        $images = array_values((array) $egg->docker_images);
        $image = in_array($order['image'] ?? null, $images, true) ? $order['image'] : ($images[0] ?? throw new Refused('egg'));
        $environment = array_map(strval(...), array_replace($egg->variables->pluck('default_value', 'env_variable')->all(), array_intersect_key($order['values'] ?? [], $egg->variables->keyBy('env_variable')->all())));
        $more = array_values(array_intersect($order['ports'] ?? [], array_keys($environment)));
        $nodes = self::nodes($size, $egg, $order['nodes'] ?? [], $order['locations'] ?? []);
        $nodes->isEmpty() && throw new Refused('no_room');
        $need = 1 + count($more);
        // All ports of a server stand on one address.
        $places = Allocation::query()->whereNull('server_id')->whereIn('node_id', $nodes->pluck('id'))->selectRaw('node_id, ip, count(*) as free')->groupBy('node_id', 'ip')->havingRaw('count(*) >= ?', [$need])->get();
        $place = $places->isEmpty() ? throw new Refused('no_port') : $places->random();
        $ports = Allocation::query()->whereNull('server_id')->where('node_id', $place->node_id)->where('ip', $place->ip)->orderBy('port')->limit($need)->get();
        foreach ($more as $at => $name) {
            $environment[$name] = (string) $ports[$at + 1]->port;
        }

        return [
            'egg_id' => $egg->id, 'image' => $image, 'startup' => $egg->startup, 'environment' => $environment, 'allocation_id' => $ports[0]->id, 'allocation_additional' => $ports->slice(1)->pluck('id')->values()->all(),
            'start_on_completion' => (bool) ($order['start'] ?? true), 'oom_disabled' => false,
        ] + self::limits($size, count($more));
    }

    /** @param array<string, mixed> $size @return array<string, mixed> */
    private static function limits(array $size, int $more): array
    {
        return ['memory' => $size['memory'], 'disk' => $size['disk'], 'cpu' => $size['cpu'], 'swap' => $size['swap'] ?? 0, 'io' => $size['io'] ?? 500,
            'database_limit' => $size['databases'] ?? 0, 'backup_limit' => $size['backups'] ?? 0, 'allocation_limit' => ($size['ports'] ?? 0) + $more];
    }

    /** How many servers of this size still fit. @param array<string, mixed> $order */
    public static function room(array $order): int
    {
        $size = $order['size'];
        $egg = Egg::query()->with('tags')->find($order['egg']) ?? throw new Refused('egg');
        $need = 1 + count($order['ports'] ?? []);
        $most = 0;
        foreach (self::nodes($size, $egg, $order['nodes'] ?? [], $order['locations'] ?? []) as $node) {
            $used = Server::query()->where('node_id', $node->id)->selectRaw('coalesce(sum(memory), 0) as memory, coalesce(sum(disk), 0) as disk')->first();
            $ports = Allocation::query()->whereNull('server_id')->where('node_id', $node->id)->selectRaw('ip, count(*) as free')->groupBy('ip')->pluck('free')->sum(fn ($free): int => intdiv((int) $free, $need));
            $fits = fn (string $what): int => $size[$what] <= 0 ? PHP_INT_MAX : max(0, (int) floor(($node->$what * (1 + $node->{$what.'_overallocate'} / 100) - $used->$what) / $size[$what]));
            $most += min($ports, $fits('memory'), $fits('disk'));
        }

        return $most;
    }

    public static function pause(Service $row): void
    {
        self::settled($row, function (Service $row, Server $server): void {
            if (! $server->isSuspended()) {
                // First written down: whoever is cut off in between still knows who it was.
                $row->update(['ours' => true]);
                app(TogglesServerSuspension::class)->toggle($server, TogglesServerSuspension::ACTION_SUSPEND);
            }
        });
    }

    /** An administrator who paused it had a reason of their own: money does not open it. */
    public static function resume(Service $row): void
    {
        self::settled($row, function (Service $row, Server $server): void {
            if ($server->isSuspended() && ! $row->ours) {
                throw new Refused('held');
            }
            if ($server->isSuspended()) {
                app(TogglesServerSuspension::class)->toggle($server, TogglesServerSuspension::ACTION_UNSUSPEND);
            }
            $row->update(['ours' => false]);
        });
    }

    /** @param array<string, mixed> $size */
    public static function resize(Service $row, array $size): void
    {
        self::settled($row, function (Service $row, Server $server) use ($size): void {
            $node = Node::query()->find($server->node_id) ?? throw new Refused('gone');
            $used = Server::query()->where('node_id', $node->id)->whereKeyNot($server->id)->selectRaw('coalesce(sum(memory), 0) as memory, coalesce(sum(disk), 0) as disk')->first();
            foreach (['memory', 'disk'] as $what) {
                if ($size[$what] > $server->$what && $used->$what + $size[$what] > $node->$what * (1 + $node->{$what.'_overallocate'} / 100)) {
                    throw new Refused('no_room');
                }
            }
            // Ports it has already are not taken away.
            $more = max(0, $server->allocations()->count() - 1 - ($size['ports'] ?? 0));
            app(UpdatesServerBuild::class)->update($server, self::limits($size, $more));
        });
    }

    /** @param array<string, mixed> $person */
    public static function give(Service $row, array $person): void
    {
        self::settled($row, function (Service $row, Server $server) use ($person): void {
            $owner = People::forServer($person);
            if ($row->person === $person['id'] && $server->owner_id === $owner->id) {
                return;
            }
            $row->mine();
            app(UpdatesServerDetails::class)->update($server, ['name' => $server->name, 'owner_id' => $owner->id, 'external_id' => $server->external_id, 'description' => $server->description ?? '']);
            $row->update(['person' => $person['id'], 'owner_id' => $owner->id]);
        });
    }

    /** Only the server that was made for this service, and only when it was not given to somebody else in the panel. */
    public static function end(Service $row): void
    {
        Lock::hold('service-'.$row->service, 20, function () use ($row): void {
            $server = $row->refresh()->server()->first();
            if ($server === null) {
                $row->update(['state' => 'gone']);

                return;
            }
            $server = $row->mine();
            if ($server->transfer !== null) {
                throw new Refused('busy');
            }
            try {
                app(DeletesServers::class)->delete($server);
            } catch (Throwable $trouble) {
                throw self::why($trouble);
            }
        });
    }

    private static function settled(Service $row, callable $work): void
    {
        Lock::hold('service-'.$row->service, 20, function () use ($row, $work): void {
            $server = $row->refresh()->server()->first() ?? throw new Refused('gone');
            if ($server->transfer !== null || in_array($server->status, [Server::STATUS_INSTALLING, Server::STATUS_RESTORING_BACKUP], true)) {
                throw new Refused('busy');
            }
            try {
                $work($row, $server);
            } catch (Throwable $trouble) {
                throw self::why($trouble);
            }
        });
    }
}
