<?php

namespace Paymenter\Extensions\Others\BloxentZrzur;

use Illuminate\Support\Facades\Cache;
use Throwable;

/** The part of the API of Zrzur this shop needs. */
class Api
{
    /** @var array<string, mixed> the settings of the owner */
    public static array $is = [];

    public static function text(string $key): string
    {
        return trim((string) (self::$is[$key] ?? ''));
    }

    public static function base(string $which = 'api'): string
    {
        return rtrim(self::text($which) ?: "https://$which.zrzur.com", '/');
    }

    public static function ready(): bool
    {
        return self::text('token') !== '' && self::isId(self::text('server'));
    }

    public static function isId(mixed $one): bool
    {
        return is_string($one) && preg_match('/^[0-9A-HJKMNP-TV-Z]{26}$/D', $one) === 1;
    }

    /** @return array<string, mixed> */
    public static function me(): array
    {
        return self::call('GET', '/users/@me');
    }

    /** The number of the bot itself. Asked once a day. */
    public static function bot(): string
    {
        return Cache::remember('bxzrzur:bot:'.hash('sha256', self::text('token')), 86400, function (): string {
            $id = self::me()['_id'] ?? null;

            return self::isId($id) ? $id : throw new Problem(502, 'NoBot');
        });
    }

    /** @return array<string, mixed> with its channels and roles */
    public static function server(): array
    {
        return self::call('GET', '/servers/'.self::text('server').'?include_channels=true');
    }

    /** @return array<string, mixed>|null null when this person is not in the server */
    public static function member(string $person): ?array
    {
        try {
            return self::call('GET', '/servers/'.self::text('server')."/members/$person");
        } catch (Problem $why) {
            return $why->status === 404 ? null : throw $why;
        }
    }

    /** @param list<string> $roles all roles this person wears from now on */
    public static function wears(string $person, array $roles): void
    {
        self::call('PATCH', '/servers/'.self::text('server')."/members/$person", ['roles' => $roles]);
    }

    /** @param array<string, mixed> $message  With the same $once a second time Zrzur says DuplicateNonce instead of sending. */
    public static function send(string $channel, array $message, string $once): void
    {
        self::call('POST', "/channels/$channel/messages", $message, ['Idempotency-Key' => $once]);
    }

    /** The private conversation. Zrzur refuses it when the person does not want it. */
    public static function direct(string $person): string
    {
        $channel = self::call('GET', "/users/$person/dm")['_id'] ?? null;

        return self::isId($channel) ? $channel : throw new Problem(502, 'NoChannel');
    }

    /** @param list<array<string, mixed>> $commands */
    public static function commands(array $commands): void
    {
        self::call('PUT', '/applications/'.self::bot().'/servers/'.self::text('server').'/commands', $commands);
    }

    /** Who said yes at the consent page of Zrzur. @return array{id: string, name: string} */
    public static function who(string $code, string $back, string $verifier): array
    {
        try {
            $token = Outside::to(self::base().'/oauth2/token', 10, (bool) (self::$is['inside'] ?? false))->acceptJson()->asForm()
                ->post(self::base().'/oauth2/token', ['grant_type' => 'authorization_code', 'client_id' => self::bot(), 'client_secret' => self::text('client'), 'code' => $code, 'redirect_uri' => $back, 'code_verifier' => $verifier])->throw()->json('access_token');
            $one = Outside::to(self::base().'/oauth2/@me', 10, (bool) (self::$is['inside'] ?? false))->acceptJson()->withToken((string) $token)->get(self::base().'/oauth2/@me')->throw()->json();
        } catch (Problem $why) {
            throw $why;
        } catch (Throwable) {
            throw new Problem(0, 'NoAnswer');
        }

        // The field is called _id or id, by the version.
        return self::isId($id = $one['_id'] ?? $one['id'] ?? null) ? ['id' => $id, 'name' => self::name($one)] : throw new Problem(502, 'NoPerson');
    }

    /** @param array<string, mixed> $one a person of Zrzur */
    public static function name(array $one): string
    {
        return mb_substr(trim(preg_replace('/[\p{C}\s]+/u', ' ', (string) (($one['display_name'] ?? '') ?: ($one['username'] ?? '')))), 0, 60);
    }

    /** @param array<mixed>|null $body @param array<string, string> $headers @return array<mixed> */
    private static function call(string $method, string $path, ?array $body = null, array $headers = []): array
    {
        $pause = (int) Cache::get('bxzrzur:pause', 0) - (int) (microtime(true) * 1000);
        if ($pause > 0) {
            throw new Problem(429, 'RateLimited', $pause);
        }
        try {
            $answer = Outside::to(self::base().$path, 8, (bool) (self::$is['inside'] ?? false))->acceptJson()->withHeaders($headers + ['x-bot-token' => self::text('token')])
                ->send($method, self::base().$path, $body === null ? [] : ['json' => $body]);
        } catch (Refused $why) {
            throw $why;
        } catch (Throwable) {
            throw new Problem(0, 'NoAnswer');
        }
        $data = json_decode($answer->body(), true);
        $data = is_array($data) ? $data : [];
        if ($answer->successful()) {
            return $data;
        }
        $wait = is_numeric($data['retry_after'] ?? null) ? (int) $data['retry_after'] : 0;
        if ($answer->status() === 429 && ($data['global'] ?? false) === true) {
            Cache::put('bxzrzur:pause', (int) (microtime(true) * 1000) + $wait, intdiv($wait, 1000) + 1);
        }
        throw new Problem($answer->status(), is_string($data['type'] ?? null) ? mb_substr($data['type'], 0, 60) : 'Unknown', $wait);
    }
}
