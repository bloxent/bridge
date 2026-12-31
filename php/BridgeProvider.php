<?php

declare(strict_types=1);

namespace Bridge;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Translation\FileLoader;
use Pterodactyl\Events\Extensions\ExtensionRemoved;
use Pterodactyl\Events\Server\OperationCompleted;
use Pterodactyl\Extensions\ExtensionProvider;
use Pterodactyl\Models\Server;

final class BridgeProvider extends ExtensionProvider
{
    public function boot(): void
    {
        Named::orStop($this->id(), $this->extensionPath());
        $this->loadExtensionTranslations();
        // The activity log of the panel only reads its own language files. This adds ours: resources/activity/<language>/activity.php.
        $loader = $this->app->make('translator')->getLoader();
        if ($loader instanceof FileLoader) {
            $loader->addPath($this->extensionPath('resources', 'activity'));
        }
        // Only for our own addresses: routes nobody asks for make every page of the panel slower.
        if (OwnRoutes::needed($this->id())) {
            RateLimiter::for('bridge', fn (Request $request): Limit => Limit::perMinute(60)->by('bridge|'.($request->user()?->id ?? $request->ip())));
            $this->registerWebRoutes($this->extensionPath('routes', 'web.php'));
            $this->registerApiRoutes();
        }
        // These run inside the panel's own transaction: a service knows its server from the moment it exists, and forgets it when it goes.
        Server::created(static function (Server $server): void {
            if (Maker::$making !== null) {
                Service::query()->whereKey(Maker::$making)->update(['server_id' => $server->id]);
            }
        });
        Server::deleted(static function (Server $server): void {
            $service = Service::query()->where('server_id', $server->id)->value('service');
            if ($service !== null) {
                Service::query()->where('service', $service)->update(['server_id' => null, 'state' => 'gone', 'ours' => false]);
                Maker::$making === null && self::tell((int) $service, 'gone');
            }
        });
        Event::listen(static function (OperationCompleted $done): void {
            if ($done->operation === 'install' && ($id = Server::query()->where('uuid', $done->serverUuid)->value('id')) !== null && ($service = Service::query()->where('server_id', $id)->value('service')) !== null) {
                self::tell((int) $service, $done->successful ? 'ready' : 'failed');
            }
        });
        Event::listen(static function (ExtensionRemoved $removed): void {
            if ($removed->identifier === 'bridge') {
                foreach (['tickets', 'services', 'people', 'pair'] as $one) {
                    Schema::dropIfExists("bridge_$one");
                }
                DB::table('migrations')->where('migration', '2026_12_31_000000_create_bridge_tables')->delete();
            }
        });
    }

    /** Tells the shop after the answer went out. A shop that does not hear it asks by itself every few minutes. */
    private static function tell(int $service, string $what): void
    {
        DB::afterCommit(fn () => app()->terminating(fn () => rescue(fn () => Pair::ask('told', ['service' => $service, 'what' => $what], 6), report: false)));
    }
}
