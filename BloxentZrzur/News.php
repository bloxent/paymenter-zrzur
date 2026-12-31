<?php

namespace Paymenter\Extensions\Others\BloxentZrzur;

use App\Classes\Price;
use App\Events;
use App\Models\Currency;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Service;
use App\Models\ServiceCancellation;
use App\Models\Ticket;
use App\Models\TicketMessage;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Paymenter\Extensions\Others\BloxentZrzur\Models\Letter;
use Paymenter\Extensions\Others\BloxentZrzur\Models\Person;
use Paymenter\Extensions\Others\BloxentZrzur\Models\Place;
use Paymenter\Extensions\Others\BloxentZrzur\Models\Role;
use Throwable;

/** What happens in the shop, told to channels and to people. */
class News
{
    public const array EVENTS = ['order' => 'A new order', 'paid' => 'A bill is paid', 'on' => 'A service is turned on', 'off' => 'A service is turned off', 'over' => 'A service has ended', 'leave' => 'Somebody wants to leave', 'ticket' => 'A new ticket', 'answer' => 'A customer answers in a ticket', 'user' => 'Somebody makes an account'];

    /** Minutes until the next try. */
    private const array AGAIN = [1, 3, 10, 30, 120, 480];

    public static function listen(): void
    {
        // None of these may answer false: Laravel would then tell nobody else, not even Paymenter itself.
        Event::listen(Events\Order\Finalized::class, fn ($e) => self::saw('order', $e->order, $e->order->user));
        Event::listen(Events\Invoice\Finalized::class, fn ($e) => $e->invoice->status === Invoice::STATUS_PENDING ? self::person('bill', $e->invoice, $e->invoice->user) : null);
        Event::listen(Events\Invoice\Paid::class, fn ($e) => self::saw('paid', $e->invoice, $e->invoice->user));
        Event::listen([Events\Service\Created::class, Events\Service\Updated::class], function ($e): void {
            $one = $e->service;
            if (! $one->wasRecentlyCreated && ! $one->wasChanged(['status', 'product_id'])) {
                return;
            }
            $event = [Service::STATUS_ACTIVE => 'on', Service::STATUS_SUSPENDED => 'off', Service::STATUS_CANCELLED => 'over'][$one->status] ?? null;
            if ($event && ($one->wasRecentlyCreated || $one->wasChanged('status'))) {
                self::saw($event, $one, $one->user, ':'.now()->format('YmdHi'));
                self::person($event, $one, $one->user, ':'.now()->format('YmdHi'));
            }
            self::quietly(fn () => ($person = Person::where('user_id', $one->user_id)->first()) && Role::exists() ? Work::dispatch('roles', $person->id)->afterCommit() : null);
        });
        Event::listen(Events\ServiceCancellation\Created::class, fn ($e) => self::saw('leave', $e->cancellation, $e->cancellation->service?->user));
        Event::listen(Events\TicketMessage\Created::class, function ($e): void {
            $one = $e->ticketMessage;
            if (! $one->ticket) {
                return;
            }
            if ($one->user_id !== $one->ticket->user_id) {
                self::person('answered', $one, $one->ticket->user);
            } else {
                self::saw(TicketMessage::where('ticket_id', $one->ticket_id)->where('id', '<', $one->id)->exists() ? 'answer' : 'ticket', $one, $one->ticket->user);
            }
        });
        Event::listen(Events\User\Created::class, fn ($e) => self::saw('user', $e->user, $e->user));
    }

    /** Whatever goes wrong here never stops an order. */
    private static function quietly(callable $do): void
    {
        // And it writes only once the order or the payment is safely kept.
        DB::afterCommit(function () use ($do): void {
            try {
                Api::ready() && $do();
            } catch (Throwable $e) {
                report($e);
            }
        });
    }

    private static function put(string $mark, array $with): void
    {
        $one = Letter::firstOrCreate(['mark' => $mark], $with + ['next_at' => now()]);
        $one->wasRecentlyCreated && Work::dispatch('letter', $one->id)->afterCommit();
    }

    private static function saw(string $event, Model $one, ?User $user, string $more = ''): void
    {
        self::quietly(function () use ($event, $one, $user, $more): void {
            foreach (Place::where('is_active', true)->whereJsonContains('events', $event)->get() as $place) {
                self::put("$place->id:$event:{$one->getKey()}$more", ['event' => $event, 'place_id' => $place->id, 'about_id' => $user?->id, 'body' => self::card($event, $one, $user, $place)]);
            }
        });
    }

    /** To the customer, if they asked for it. */
    private static function person(string $event, Model $one, ?User $user, string $more = ''): void
    {
        self::quietly(function () use ($event, $one, $user, $more): void {
            $person = $user ? Person::where(['user_id' => $user->id, 'direct' => true])->first() : null;
            if (! $person) {
                return;
            }
            $say = fn (string $word, array $with = []): string => __("bxzrzur::t.$word", $with, $person->locale);
            [$with, $link] = match (true) {
                $one instanceof Invoice => [['bill' => self::quiet((string) ($one->number ?: $one->id)), 'sum' => (string) $one->formattedRemaining], route('invoices.show', $one)],
                $one instanceof Service => [['service' => self::quiet((string) $one->product?->name)], route('services.show', $one)],
                $one instanceof TicketMessage => [['subject' => self::quiet((string) $one->ticket->subject)], route('tickets.show', $one->ticket)],
            };
            self::put("u$user->id:$event:{$one->getKey()}$more", ['event' => $event, 'user_id' => $user->id, 'about_id' => $user->id, 'body' => ['content' => $say("to_$event", $with), 'components' => [self::row([self::link($say('open'), $link)])]]]);
        });
    }

    /** @return array<string, mixed> a card for a channel. Names only where the owner wants them. */
    public static function card(string $event, Model $one, ?User $user, Place $place): array
    {
        $say = fn (string $word): string => __("bxzrzur::t.$word", [], Api::text('language') ?: 'en');
        $service = match (true) {
            $one instanceof Service => $one,
            $one instanceof ServiceCancellation => $one->service,
            default => null,
        };
        $ticket = $one instanceof TicketMessage ? $one->ticket : null;
        [$sum, $money] = match (true) {
            $one instanceof Order => [$one->services->sum(fn (Service $each): float => $each->price * $each->quantity), $one->currency_code],
            $one instanceof Invoice => [(float) $one->total, $one->currency_code],
            default => [null, null],
        };
        $fields = array_filter([
            'f_product' => $one instanceof Order ? $one->services->map(fn (Service $each) => $each->product?->name)->filter()->unique()->implode(', ') : $service?->product?->name,
            'f_sum' => $sum === null ? null : (string) (new Price(['price' => $sum, 'currency' => Currency::find($money) ?? Currency::first()]))->formatted->price,
            'f_subject' => $ticket && $place->who ? $ticket->subject : null,
            'f_department' => $ticket?->department,
            'f_why' => $one instanceof ServiceCancellation && $place->who ? $one->reason : null,
            'f_who' => $place->who ? $user?->name : null,
        ], fn (?string $said): bool => trim((string) $said) !== '');
        $admin = match (true) {
            (bool) $ticket => "/admin/tickets/$ticket->id/edit",
            (bool) $service => "/admin/services/services/$service->id/edit",
            $one instanceof Invoice => "/admin/invoices/$one->id/edit",
            $one instanceof Order => "/admin/orders/$one->id/edit",
            default => "/admin/users/{$one->getKey()}/edit",
        };
        $colour = ['off' => '#C98A2B', 'over' => '#C0504D', 'leave' => '#C0504D', 'ticket' => '#3E7CB8', 'answer' => '#3E7CB8'][$event] ?? '#2E9E6B';

        return array_filter(['content' => $place->mention ? "<%{$place->mention}>" : null]) + [
            'embeds' => [['title' => $say("e_$event").($ticket || $one instanceof Invoice ? ' #'.($ticket->id ?? ($one->number ?: $one->id)) : ''), 'colour' => $colour, 'fields' => array_map(fn (string $key, string $said): array => ['name' => $say($key), 'value' => $key === 'f_sum' ? $said : mb_substr(self::quiet($said), 0, 900), 'inline' => mb_strlen($said) < 40], array_keys($fields), $fields)]],
            'components' => [self::row(array_filter([$ticket ? ['type' => 'Button', 'style' => 'Primary', 'label' => $say('read'), 'custom_id' => "t:$ticket->id"] : null, self::link($say('open'), url($admin))]))],
        ];
    }

    public static function row(array $some): array
    {
        return ['type' => 'ActionRow', 'components' => array_values($some)];
    }

    public static function link(string $label, string $to): array
    {
        return ['type' => 'Button', 'style' => 'Link', 'label' => mb_substr($label, 0, 80), 'url' => $to];
    }

    /** What people wrote must not call anybody, link anywhere or look like us. */
    public static function quiet(string $said): string
    {
        $said = preg_replace('/\p{C}+/u', ' ', $said) ?? '';

        return preg_replace('/([\\\\`*_{}\[\]()#+\-.!|<>~@%:\/])/', '\\\\$1', trim($said));
    }

    public static function send(Letter $one): void
    {
        if (! Letter::whereKey($one->id)->where('state', 'waiting')->where('next_at', '<=', now())->update(['state' => 'sending', 'updated_at' => now()])) {
            return;
        }
        $one->refresh();
        try {
            if ($one->user_id) {
                $person = Person::where(['user_id' => $one->user_id, 'direct' => true])->first() ?? throw new Refused('They do not want messages any more.');
                $channel = Api::direct($person->zrzur_id);
            } else {
                $channel = $one->place?->is_active ? $one->place->channel : throw new Refused('This channel was turned off.');
            }
            Api::send($channel, $one->body, "bxshop-$one->id");
        } catch (Refused $why) {
            $one->update(['state' => 'failed', 'error' => mb_substr($why->getMessage(), 0, 200)]);

            return;
        } catch (Problem $why) {
            if ($why->type !== 'DuplicateNonce') {
                // A pause is no try. A no stays a no.
                $slow = $why->status === 429;
                $wait = $slow ? now()->addSeconds(max(5, intdiv($why->wait, 1000) + 1)) : (in_array($why->status, [400, 401, 403, 404], true) || ! isset(self::AGAIN[$one->tries]) ? null : now()->addMinutes(self::AGAIN[$one->tries]));
                $one->update(['state' => $wait ? 'waiting' : 'failed', 'tries' => $one->tries + ($slow ? 0 : 1), 'next_at' => $wait ?? now(), 'error' => $why->said()]);

                return;
            }
        }
        $one->update(['state' => 'done', 'tries' => $one->tries + 1, 'error' => null]);
    }

    /** Once a minute. */
    public static function clock(): void
    {
        if (! Api::ready()) {
            return;
        }
        $end = now()->addSeconds(45);
        Letter::where('state', 'sending')->where('updated_at', '<', now()->subMinutes(10))->update(['state' => 'waiting']);
        $here = [];
        foreach (Letter::where('state', 'waiting')->where('next_at', '<=', now())->orderBy('id')->limit(200)->get() as $one) {
            // Zrzur takes ten in ten seconds for one channel. Seven a minute leave room for people.
            $to = $one->place_id ?? "u$one->user_id";
            if (now()->gt($end) || ($here[$to] = ($here[$to] ?? 0) + 1) > 7) {
                continue;
            }
            self::send($one);
        }
        if (! Role::exists()) {
            return;
        }
        // Everybody is looked at once a day: somebody may have joined the server, or a role was changed by hand.
        foreach (Person::with('user')->where(fn ($some) => $some->whereNull('looked_at')->orWhere('looked_at', '<', now()->subDay()))->orderBy('looked_at')->limit(20)->get() as $person) {
            if (now()->gt($end)) {
                return;
            }
            try {
                People::roles($person);
            } catch (Problem $why) {
                if ($why->status === 429 || $why->status === 0) {
                    return;
                }
            } catch (Refused) {
                return;
            }
        }
    }

    public static function tidy(): void
    {
        Letter::whereIn('state', ['done', 'failed'])->where('updated_at', '<', now()->subDays(30))->delete();
    }
}
