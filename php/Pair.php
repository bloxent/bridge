<?php

declare(strict_types=1);

namespace Bridge;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Throwable;

/** The connection to one shop: a secret both know. Every message is signed with it, holds for five minutes and counts once; so does every answer. */
final class Pair
{
    private const string ADDRESS = '~^https?://[^\s/?#@]+(?:/[^\s?#@]*)?$~iD';

    /** @return array{secret?: string, shop?: string, name?: string, seen?: int, made?: int} */
    public static function kept(): array
    {
        $data = DB::table('bridge_pair')->where('id', 1)->value('data');
        try {
            return is_string($data) ? (array) json_decode(Crypt::decryptString($data), true) : [];
        } catch (DecryptException) {
            // The key of the panel was changed: the shop has to be connected anew.
            return [];
        }
    }

    /** @param array<string, mixed> $data */
    private static function keep(array $data): void
    {
        DB::table('bridge_pair')->upsert([['id' => 1, 'data' => Crypt::encryptString((string) json_encode($data))]], ['id'], ['data']);
    }

    /** What the owner puts into the shop. */
    public static function code(): ?string
    {
        $secret = self::kept()['secret'] ?? null;

        return $secret === null ? null : 'bridge1.'.rtrim(strtr(base64_encode((string) json_encode(['u' => self::home(), 's' => $secret], JSON_UNESCAPED_SLASHES)), '+/', '-_'), '=');
    }

    public static function home(): string
    {
        return rtrim((string) config('app.url'), '/');
    }

    public static function renew(): void
    {
        self::keep(['secret' => bin2hex(random_bytes(32)), 'made' => time()]);
    }

    public static function drop(): void
    {
        DB::table('bridge_pair')->delete();
        DB::table('bridge_tickets')->delete();
    }

    public static function signed(Request $request): bool
    {
        $secret = self::kept()['secret'] ?? null;
        [$time, $once, $sign] = array_map(fn (string $name): string => (string) $request->header("X-Bridge-$name"), ['Time', 'Once', 'Sign']);
        if ($secret === null || strlen($request->getContent()) > 1_600_000 || ! ctype_digit($time) || abs(time() - (int) $time) > 300 || preg_match('/^[0-9a-f]{32}$/D', $once) !== 1) {
            return false;
        }

        return hash_equals(self::sign($secret, 'POST', self::path($request->path()), $time, $once, $request->getContent()), $sign) && Cache::add("bridge-once:$once", true, 900);
    }

    /** From "/extensions/bridge" or "/bridge" on: a panel may live in a folder that only its web server knows. */
    private static function path(string $path): string
    {
        return '/'.ltrim((string) strrchr('/'.trim($path, '/'), '/'), '/');
    }

    private static function sign(string $secret, string ...$parts): string
    {
        $parts[] = hash('sha256', (string) array_pop($parts));

        return hash_hmac('sha256', implode("\n", $parts), $secret);
    }

    /** @param array<string, mixed> $data */
    public static function answer(Request $request, array $data): JsonResponse
    {
        $answer = new JsonResponse($data);
        $answer->headers->set('X-Bridge-Answer', self::sign((string) (self::kept()['secret'] ?? ''), 'ANSWER', (string) $request->header('X-Bridge-Once'), (string) $answer->getContent()));

        return $answer;
    }

    /** A copy of the shop knows the secret too. It must not answer for the shop, and above all not end its servers. */
    public static function own(string $from): void
    {
        $shop = self::kept()['shop'] ?? null;
        $bare = fn (string $address): string => (string) preg_replace('~^https?://(www\.)?~i', '', strtolower(rtrim($address, '/')));
        if ($shop !== null && $from !== '' && $bare($from) !== $bare($shop)) {
            throw new Refused('other', "This panel belongs to another shop already: $shop. If this shop takes its place, or has moved, make a new code in the panel under Bridge and put it in here.");
        }
    }

    /** The shop says where it is with its signed questions. */
    public static function met(string $shop, string $name): void
    {
        $shop = rtrim($shop, '/');
        if (strlen($shop) > 300 || preg_match(self::ADDRESS, $shop) !== 1) {
            throw new Refused('address');
        }
        $kept = self::kept();
        $new = ['shop' => $shop, 'name' => mb_substr(trim($name), 0, 60)];
        if (array_intersect_key($kept, $new) != $new || ($kept['seen'] ?? 0) < time() - 60) {
            self::keep(['seen' => time()] + $new + $kept);
        }
    }

    /**
     * Asks the shop. Null when it does not answer, or when the answer is not its own.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>|null
     */
    public static function ask(string $word, array $data = [], int $seconds = 10): ?array
    {
        $kept = self::kept();
        if (! isset($kept['secret'], $kept['shop'])) {
            return null;
        }
        $body = json_encode($data === [] ? (object) [] : $data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
        [$time, $once] = [(string) time(), bin2hex(random_bytes(16))];
        try {
            $answer = Http::connectTimeout(4)->timeout($seconds)->withoutRedirecting()->acceptJson()->withBody($body, 'application/json')
                ->withHeaders(['X-Bridge-Time' => $time, 'X-Bridge-Once' => $once, 'X-Bridge-Sign' => self::sign($kept['secret'], 'POST', "/$word", $time, $once, $body)])
                ->post($kept['shop'].'/bridge/shop/'.$word);
        } catch (Throwable) {
            return null;
        }

        return $answer->successful() && strlen($answer->body()) < 900_000 && hash_equals(self::sign($kept['secret'], 'ANSWER', $once, $answer->body()), (string) $answer->header('X-Bridge-Answer')) ? $answer->json() : null;
    }
}
