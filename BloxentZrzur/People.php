<?php

namespace Paymenter\Extensions\Others\BloxentZrzur;

use App\Models\Service;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Cache;
use Paymenter\Extensions\Others\BloxentZrzur\Models\Person;
use Paymenter\Extensions\Others\BloxentZrzur\Models\Role;

/** Who is who, and which roles that gives. */
class People
{
    /** Channels, server, permissions, roles, emojis, stickers, remove, ban, time out, assign, nicknames, avatars, messages, webhooks, mute, deafen, move, mention all, join requests, administrator. */
    private const array POWER = [0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 11, 13, 23, 24, 33, 34, 35, 37, 42, 46];

    /** A word for the chat that proves who sits at this account. Good for ten minutes, and once. */
    public static function code(User $user): string
    {
        $code = '';
        for ($i = 0; $i < 10; $i++) {
            $code .= '23456789ABCDEFGHJKMNPQRSTVWXYZ'[random_int(0, 29)];
        }
        // A new one ends the one before.
        if ($old = Cache::pull("bxzrzur:code-of:$user->id")) {
            Cache::forget("bxzrzur:code:$old");
        }
        Cache::put('bxzrzur:code:'.hash('sha256', $code), $user->id, 600);
        Cache::put("bxzrzur:code-of:$user->id", hash('sha256', $code), 600);

        return substr($code, 0, 5).'-'.substr($code, 5);
    }

    public static function byCode(string $code, string $zrzur, string $name, ?string $locale): Person
    {
        // Ten wrong ones, and this person waits.
        $tries = "bxzrzur:tries:$zrzur";
        Cache::add($tries, 0, 600);
        if ((int) Cache::get($tries) >= 10) {
            throw new Refused('slow');
        }
        $user = User::find(Cache::pull('bxzrzur:code:'.hash('sha256', preg_replace('/[^A-Z0-9]/', '', strtoupper($code)))));
        if (! $user) {
            Cache::increment($tries);
            throw new Refused('wrong_code');
        }

        return self::link($user, $zrzur, $name, $locale);
    }

    public static function link(User $user, string $zrzur, string $name, ?string $locale): Person
    {
        if (Person::where('zrzur_id', $zrzur)->where('user_id', '!=', $user->id)->exists()) {
            throw new Refused('taken');
        }
        $old = Person::where('user_id', $user->id)->first();
        if ($old && $old->zrzur_id !== $zrzur) {
            self::unlink($old);
        }
        try {
            $one = Person::updateOrCreate(['user_id' => $user->id], ['zrzur_id' => $zrzur, 'name' => $name, 'locale' => $locale ?? app()->getLocale()]);
        } catch (UniqueConstraintViolationException) {
            throw new Refused('taken');
        }
        Work::dispatch('roles', $one->id)->afterCommit();

        return $one;
    }

    public static function unlink(Person $one): void
    {
        // The roles go first. When Zrzur is silent the link still ends: people decide that, not a network.
        try {
            self::roles($one, []);
        } catch (Problem|Refused $why) {
            report($why);
        }
        $one->delete();
    }

    /** @return list<string> the roles this customer has earned */
    public static function earned(User $user): array
    {
        $products = Service::where(['user_id' => $user->id, 'status' => Service::STATUS_ACTIVE])->pluck('product_id')->unique()->all();

        return Role::where('is_active', true)->get()->filter(fn (Role $one): bool => $products && (! $one->products || array_intersect($one->products, $products)))->pluck('role')->unique()->values()->all();
    }

    /** Whether the bot may give this role. One with power over the server is never given by a purchase. */
    public static function givable(mixed $role): bool
    {
        $allows = is_numeric($role['permissions']['a'] ?? null) ? (int) $role['permissions']['a'] : 0;

        return is_array($role) && ($role['owner'] ?? null) === null && array_all(self::POWER, fn (int $bit): bool => ($allows & (1 << $bit)) === 0);
    }

    /** Puts on what was earned and takes off what was not. Other roles stay as they are. @param list<string>|null $earned */
    public static function roles(Person $one, ?array $earned = null): void
    {
        $ours = Role::pluck('role')->unique()->all();
        if (! Api::ready() || ! $ours) {
            return;
        }
        $lock = Cache::lock("bxzrzur:roles:$one->zrzur_id", 30);
        if (! $lock->block(5)) {
            throw new Problem(429, 'Busy', 5000);
        }
        try {
            $member = Api::member($one->zrzur_id);
            if (! $member) {
                $one->exists && $one->update(['looked_at' => now(), 'problem' => 'Not in your server.']);

                return;
            }
            $all = Cache::remember('bxzrzur:roles', 60, fn (): array => (array) (Api::server()['roles'] ?? []));
            $has = array_values(array_filter((array) ($member['roles'] ?? []), is_string(...)));
            $wants = array_values(array_filter($earned ?? self::earned($one->user), fn (string $role): bool => self::givable($all[$role] ?? null)));
            $next = array_values(array_unique([...array_diff($has, $ours), ...$wants]));
            if (array_diff($has, $next) || array_diff($next, $has)) {
                Api::wears($one->zrzur_id, $next);
            }
            $one->exists && $one->update(['looked_at' => now(), 'problem' => null]);
        } catch (Problem $why) {
            $one->exists && $one->update(['looked_at' => now(), 'problem' => $why->said()]);
            throw $why;
        } finally {
            $lock->release();
        }
    }
}
