<?php

declare(strict_types=1);

namespace Bridge;

use Illuminate\Support\Facades\DB;

/** One at a time. The lock lives in the connection to the database: when the process dies in the middle, it is free again at once. */
final class Lock
{
    public static function hold(string $what, int $seconds, callable $work): mixed
    {
        // Names are shared by all databases of a database server, and are at most 64 characters long.
        $name = 'bridge-'.substr(sha1((string) DB::connection()->getDatabaseName()), 0, 12).'-'.$what;
        if ((int) (DB::selectOne('select get_lock(?, ?) as got', [$name, $seconds], false)->got ?? 0) !== 1) {
            throw new Refused('busy');
        }
        try {
            return $work();
        } finally {
            DB::selectOne('select release_lock(?) as done', [$name], false);
        }
    }
}
