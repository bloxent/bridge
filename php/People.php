<?php

declare(strict_types=1);

namespace Bridge;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Pterodactyl\Contracts\Users\CreatesUsers;
use Pterodactyl\Facades\Activity;
use Pterodactyl\Models\User;

/** Who in the shop is who here. An equal e-mail address proves nothing: two accounts are only one after the person was signed in to both at once. */
final class People
{
    /** Made for a person of the shop who has not confirmed the address yet. Until then the real owner of the address may be somebody else. */
    private const string WAITS = 'waits';

    public static function of(int $person): ?User
    {
        $id = DB::table('bridge_people')->where('person', $person)->where('how', '!=', self::WAITS)->value('user_id');

        return $id === null ? null : User::query()->find($id);
    }

    public static function personOf(User $user): ?int
    {
        $person = DB::table('bridge_people')->where('user_id', $user->id)->where('how', '!=', self::WAITS)->value('person');

        return $person === null ? null : (int) $person;
    }

    /**
     * Whom a new server belongs to. Somebody nobody knows gets an account; it is theirs from the start, because the shop made it for them.
     * An account that was here before gets the server too, but the shop cannot open it until the person connected both.
     *
     * @param  array{id: int, email: string, first?: string|null, last?: string|null, sure?: bool}  $person
     */
    public static function forServer(array $person): User
    {
        if ($user = self::of($person['id'])) {
            return $user;
        }
        if ($user = self::byEmail($person['email'])) {
            return $user;
        }
        for ($try = 1; ; $try++) {
            $name = self::name((string) strstr($person['email'], '@', true), $try);
            try {
                return DB::transaction(function () use ($person, $name): User {
                    $user = app(CreatesUsers::class)->create(['email' => $person['email'], 'username' => $name, 'name_first' => self::called($person['first'] ?? null, $name), 'name_last' => self::called($person['last'] ?? null, '-'), 'root_admin' => false]);
                    self::bind($person['id'], $user, ($person['sure'] ?? false) ? 'made' : self::WAITS);

                    return $user;
                });
            } catch (ValidationException|UniqueConstraintViolationException $trouble) {
                // Somebody took the name in the same moment, or the address.
                if ($user = self::of($person['id']) ?? self::byEmail($person['email'])) {
                    return $user;
                }
                if ($try === 4) {
                    throw $trouble instanceof ValidationException ? new Refused('person', implode(' ', $trouble->validator->errors()->all())) : $trouble;
                }
            }
        }
    }

    /** The database compares loosely ("ä" is "a" to it). */
    private static function byEmail(string $email): ?User
    {
        return User::query()->where('email', $email)->get()->first(fn (User $user): bool => mb_strtolower($user->email) === mb_strtolower($email));
    }

    private static function name(string $wish, int $try): string
    {
        $name = trim(substr((string) preg_replace('/[^a-z0-9_.-]+/', '', strtolower(Str::ascii($wish))), 0, 40), '._-');
        if (strlen($name) < 3) {
            $name = 'player';
        }

        return $try === 1 && ! User::query()->where('username', $name)->exists() ? $name : $name.random_int(1000, 999999);
    }

    private static function called(?string $name, string $otherwise): string
    {
        $name = trim((string) $name);

        return $name === '' ? $otherwise : mb_substr($name, 0, 190);
    }

    /** The address was confirmed in the shop after all: whoever can read its letters could take the account with a new password anyway. */
    public static function confirm(int $person, string $email): void
    {
        $row = DB::table('bridge_people')->where('person', $person)->where('how', self::WAITS)->first();
        if ($row !== null && mb_strtolower((string) User::query()->find($row->user_id)?->email) === mb_strtolower($email)) {
            DB::table('bridge_people')->where('id', $row->id)->update(['how' => 'made', 'updated_at' => now()]);
        }
    }

    public static function bind(int $person, User $user, string $how): void
    {
        DB::table('bridge_people')->where('how', self::WAITS)->where(fn ($query) => $query->where('person', $person)->orWhere('user_id', $user->id))->delete();
        $there = DB::table('bridge_people')->where('person', $person)->orWhere('user_id', $user->id)->get();
        if ($there->contains(fn (object $row): bool => (int) $row->person === $person && (int) $row->user_id === $user->id)) {
            return;
        }
        if ($there->isNotEmpty()) {
            throw new Refused('taken');
        }
        DB::table('bridge_people')->insert(['person' => $person, 'user_id' => $user->id, 'how' => $how, 'created_at' => now(), 'updated_at' => now()]);
        $how === self::WAITS || Activity::event('user:bridge.connect')->subject($user)->actor($user)->log();
    }

    public static function part(User $user): void
    {
        if (DB::table('bridge_people')->where('user_id', $user->id)->delete()) {
            Activity::event('user:bridge.part')->subject($user)->actor($user)->log();
        }
    }

    /** Why the shop may not bring this person in without a question, or null. */
    public static function stops(?User $user): ?string
    {
        return match (true) {
            $user === null => 'join',
            (bool) $user->root_admin => 'admin',
            (bool) $user->use_totp => 'two',
            default => null,
        };
    }
}
