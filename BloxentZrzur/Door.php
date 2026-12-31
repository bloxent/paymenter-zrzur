<?php

namespace Paymenter\Extensions\Others\BloxentZrzur;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Throwable;

/** The door for Zrzur. Nothing is read, looked up or written before the signature is right. */
class Door
{
    /** v1= and the hex HMAC-SHA256 of "v1:<time>:<body as it came>" */
    public static function sign(string $secret, int $time, string $body): string
    {
        return 'v1='.hash_hmac('sha256', "v1:$time:$body", $secret);
    }

    public function __invoke(Request $request): JsonResponse
    {
        $body = $request->getContent();
        $time = (string) $request->headers->get('X-Zrzur-Timestamp', '');
        $secret = Api::text('secret');
        if (strlen($body) > 524288 || $secret === '' || ! preg_match('/^\d{1,12}$/D', $time) || abs((int) $time - time()) > 300 || ! hash_equals(self::sign($secret, (int) $time, $body), (string) $request->headers->get('X-Zrzur-Signature', ''))) {
            return new JsonResponse(['error' => 'signature'], 401);
        }
        $asked = json_decode($body, true, 64);
        if (! is_array($asked) || ! Api::isId($asked['_id'] ?? null)) {
            return new JsonResponse(['error' => 'unknown request'], 400);
        }
        if (($asked['type'] ?? null) === 'Ping') {
            Cache::forever('bxzrzur:door', now()->timestamp);

            return new JsonResponse(['type' => 'Pong']);
        }
        // The number is inside the signed body: the same one a second time is a copy somebody kept.
        if (! Cache::add('bxzrzur:seen:'.$asked['_id'], 1, 900)) {
            return new JsonResponse(['error' => 'seen before'], 409);
        }
        Cache::forever('bxzrzur:door', now()->timestamp);
        $was = app()->getLocale();
        try {
            app()->setLocale(Talk::locale($asked['locale'] ?? null));
            try {
                $answer = (new Talk($asked))->answer();
            } catch (Refused $why) {
                $answer = Talk::say(__('bxzrzur::t.'.$why->getMessage()));
            } catch (Throwable $e) {
                report($e);
                $answer = Talk::say(__('bxzrzur::t.failed'));
            }

            return new JsonResponse($answer);
        } finally {
            app()->setLocale($was);
        }
    }
}
