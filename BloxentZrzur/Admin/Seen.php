<?php

namespace Paymenter\Extensions\Others\BloxentZrzur\Admin;

use Paymenter\Extensions\Others\BloxentZrzur\Api;
use Paymenter\Extensions\Others\BloxentZrzur\People;
use Paymenter\Extensions\Others\BloxentZrzur\Problem;
use Paymenter\Extensions\Others\BloxentZrzur\Refused;

/** What the bot sees in the server, for lists to choose from. */
class Seen
{
    /** @return array<string, mixed> */
    private static function server(): array
    {
        return once(function (): array {
            try {
                return Api::ready() ? Api::server() : [];
            } catch (Problem|Refused) {
                return [];
            }
        });
    }

    /** @return array<string, string> */
    public static function channels(): array
    {
        return collect(self::server()['channels'] ?? [])->filter(fn (mixed $one): bool => is_array($one) && ($one['channel_type'] ?? null) === 'TextChannel')->mapWithKeys(fn (array $one): array => [$one['_id'] => '# '.($one['name'] ?? '')])->all();
    }

    /** @return array<string, string> */
    public static function roles(bool $give = false): array
    {
        return collect(self::server()['roles'] ?? [])->filter(fn (mixed $one): bool => is_array($one) && (! $give || People::givable($one)))->map(fn (array $one): string => (string) ($one['name'] ?? ''))->all();
    }
}
