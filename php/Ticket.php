<?php

declare(strict_types=1);

namespace Bridge;

use Illuminate\Support\Facades\DB;

/** A link that holds for a moment and counts once. */
final class Ticket
{
    /** @param array<string, mixed> $data */
    public static function make(string $kind, array $data, int $seconds): string
    {
        DB::table('bridge_tickets')->where('ends', '<', time())->delete();
        $word = bin2hex(random_bytes(32));
        DB::table('bridge_tickets')->insert(['mark' => hash('sha256', $word), 'kind' => $kind, 'data' => json_encode($data, JSON_THROW_ON_ERROR), 'ends' => time() + $seconds]);

        return $word;
    }

    /** @return array<string, mixed>|null */
    public static function look(string $kind, ?string $word): ?array
    {
        $row = $word === null ? null : DB::table('bridge_tickets')->where('mark', hash('sha256', $word))->where('kind', $kind)->where('ends', '>=', time())->first();

        return $row === null ? null : (array) json_decode($row->data, true);
    }

    /** Two at the same moment: only the one whose row it was gets it. @return array<string, mixed>|null */
    public static function take(string $kind, ?string $word): ?array
    {
        $data = self::look($kind, $word);

        return $data !== null && DB::table('bridge_tickets')->where('mark', hash('sha256', (string) $word))->delete() === 1 ? $data : null;
    }
}
