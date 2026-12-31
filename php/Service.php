<?php

declare(strict_types=1);

namespace Bridge;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Pterodactyl\Models\Server;

/**
 * A service of the shop and its server.
 *
 * @property int $service
 * @property int $person
 * @property int|null $server_id
 * @property int|null $owner_id
 * @property string $state making, ready or gone
 * @property bool $ours paused because the shop said so
 * @property array<string, mixed>|null $paid
 */
final class Service extends Model
{
    protected $table = 'bridge_services';

    protected $guarded = [];

    protected $casts = ['service' => 'integer', 'person' => 'integer', 'server_id' => 'integer', 'owner_id' => 'integer', 'ours' => 'boolean', 'paid' => 'array'];

    /** @return BelongsTo<Server, $this> */
    public function server(): BelongsTo
    {
        return $this->belongsTo(Server::class);
    }

    public static function number(int $service): ?self
    {
        return self::query()->where('service', $service)->first();
    }

    /** Its server, when it is there and still belongs to whom it was made for. */
    public function mine(): Server
    {
        $server = $this->server()->first() ?? throw new Refused('gone');
        if ($server->owner_id !== $this->owner_id) {
            throw new Refused('moved');
        }

        return $server;
    }
}
