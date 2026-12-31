<?php

namespace Paymenter\Extensions\Others\BloxentZrzur;

use App\Models\Invoice;
use App\Models\Service;
use App\Models\Ticket;
use App\Models\TicketMessage;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Paymenter\Extensions\Others\BloxentZrzur\Models\Person;

/** Commands, buttons and forms. Every answer is only for the one who asked. */
class Talk
{
    /** ours => theirs */
    private const array TONGUES = ['ar' => 'ar', 'de' => 'de', 'es' => 'es', 'fr' => 'fr', 'ru' => 'ru', 'zh' => 'zh-Hans'];

    public function __construct(private readonly array $asked) {}

    public static function locale(mixed $wanted): string
    {
        $short = strtolower(substr(is_string($wanted) ? $wanted : '', 0, 2));

        return isset(self::TONGUES[$short]) ? $short : 'en';
    }

    /** @return list<array<string, mixed>> */
    public static function commands(): array
    {
        $text = fn (string $key): array => ['description' => __("bxzrzur::t.$key", [], 'en'), 'description_localizations' => array_combine(self::TONGUES, array_map(fn (string $ours): string => __("bxzrzur::t.$key", [], $ours), array_keys(self::TONGUES)))];

        return [
            ['name' => 'link', 'options' => [['type' => 'String', 'name' => 'code', 'required' => true, 'max_length' => 20] + $text('o_code')]] + $text('c_link'),
            ['name' => 'services'] + $text('c_services'),
            ['name' => 'bills'] + $text('c_bills'),
            ['name' => 'tickets'] + $text('c_tickets'),
        ];
    }

    /** @return array<string, mixed> */
    public static function say(string $text, array $rows = []): array
    {
        return ['type' => 'Message', 'data' => ['content' => mb_substr($text, 0, 2000), 'components' => $rows, 'ephemeral' => true]];
    }

    /** @return array<string, mixed> */
    public function answer(): array
    {
        $who = $this->asked['user'] ?? [];
        $zrzur = $who['_id'] ?? null;
        if (! Api::isId($zrzur) || isset($who['bot'])) {
            throw new Refused('failed');
        }
        $command = $this->asked['command']['name'] ?? null;
        if (($this->asked['type'] ?? null) === 'Command' && $command === 'link') {
            $code = collect($this->asked['command']['options'] ?? [])->firstWhere('name', 'code')['value'] ?? '';
            People::byCode(is_string($code) ? $code : '', $zrzur, Api::name($who), app()->getLocale());

            return self::say(__('bxzrzur::t.linked'));
        }
        $user = Person::with('user')->where('zrzur_id', $zrzur)->first()?->user;
        if (! $user) {
            return self::say(__('bxzrzur::t.not_linked'), [News::row([News::link(__('bxzrzur::t.connect'), route('bxzrzur.mine'))])]);
        }

        return match ($this->asked['type'] ?? null) {
            'Command' => match ($command) {
                'services' => $this->services($user),
                'bills' => $this->bills($user),
                'tickets' => $this->tickets($user),
                default => throw new Refused('failed'),
            },
            'Component' => $this->pressed($user, (string) ($this->asked['component']['custom_id'] ?? ''), $this->asked['component']['values'][0] ?? null),
            'ModalSubmit' => $this->write($user, (string) ($this->asked['modal']['custom_id'] ?? ''), (string) (collect($this->asked['modal']['fields'] ?? [])->firstWhere('custom_id', 'text')['value'] ?? '')),
            default => throw new Refused('failed'),
        };
    }

    private function services(User $user): array
    {
        $all = Service::where('user_id', $user->id)->whereIn('status', [Service::STATUS_ACTIVE, Service::STATUS_SUSPENDED, Service::STATUS_PENDING])->with('product')->latest('id')->limit(15)->get();
        if ($all->isEmpty()) {
            return self::say(__('bxzrzur::t.no_services'), [News::row([News::link(__('bxzrzur::t.to_shop'), route('home'))])]);
        }
        $lines = $all->map(fn (Service $one): string => '**'.News::quiet((string) $one->product?->name).'** ('.__("bxzrzur::t.s_$one->status").')'.($one->expires_at ? ' '.__('bxzrzur::t.until', ['day' => $one->expires_at->isoFormat('LL')]) : ''));

        return self::say($lines->implode("\n"), [News::row($all->take(5)->map(fn (Service $one): array => News::link((string) $one->product?->name ?: '#'.$one->id, route('services.show', $one)))->all())]);
    }

    private function bills(User $user): array
    {
        $all = Invoice::where(['user_id' => $user->id, 'status' => Invoice::STATUS_PENDING])->with(['items', 'transactions'])->oldest('due_at')->limit(15)->get();
        if ($all->isEmpty()) {
            return self::say(__('bxzrzur::t.no_bills'));
        }
        $name = fn (Invoice $one): string => '#'.($one->number ?: $one->id);
        $lines = $all->map(fn (Invoice $one): string => '**'.News::quiet($name($one)).'** '.$one->formattedRemaining.($one->due_at ? ' '.__('bxzrzur::t.until', ['day' => $one->due_at->isoFormat('LL')]) : ''));

        return self::say($lines->implode("\n"), [News::row($all->take(5)->map(fn (Invoice $one): array => News::link(__('bxzrzur::t.pay').' '.$name($one), route('invoices.show', $one)))->all())]);
    }

    private static function team(User $user): bool
    {
        return $user->hasPermission('admin.tickets.viewAny') && $user->hasPermission('admin.tickets.update');
    }

    private function tickets(User $user): array
    {
        $all = Ticket::where('status', '!=', 'closed')->when(self::team($user), fn ($query) => $query->where('status', 'open')->oldest('updated_at'), fn ($query) => $query->where('user_id', $user->id)->latest('updated_at'))->limit(25)->get();
        if ($all->isEmpty()) {
            return self::say(__('bxzrzur::t.no_tickets'), [News::row([News::link(__('bxzrzur::t.new_ticket'), route('tickets.create'))])]);
        }

        return self::say(__('bxzrzur::t.which_ticket'), [News::row([['type' => 'StringSelect', 'custom_id' => 't', 'options' => $all->map(fn (Ticket $one): array => ['label' => mb_substr("#$one->id $one->subject", 0, 80), 'value' => (string) $one->id])->all()]])]);
    }

    /** Only their own, or all for the team. One that is not theirs is as if it were not there. */
    private function ticket(User $user, mixed $id): Ticket
    {
        $one = is_string($id) && preg_match('/^\d{1,18}$/D', $id) ? Ticket::find((int) $id) : null;

        return $one && ($one->user_id === $user->id || self::team($user)) ? $one : throw new Refused('no_ticket');
    }

    private function pressed(User $user, string $what, mixed $value): array
    {
        [$do, $id] = explode(':', $what, 2) + [1 => $value];
        $ticket = $this->ticket($user, $id);
        if ($do === 'a') {
            return ['type' => 'Modal', 'modal' => ['custom_id' => "a:$ticket->id", 'title' => mb_substr("#$ticket->id $ticket->subject", 0, 45), 'components' => [
                ['type' => 'Field', 'label' => __('bxzrzur::t.answer'), 'component' => ['type' => 'TextInput', 'custom_id' => 'text', 'style' => 'Paragraph', 'max_length' => 4000]],
            ]]];
        }
        $lines = $ticket->messages()->with('user')->latest('id')->limit(3)->get()->reverse()->map(fn (TicketMessage $one): string => '**'.News::quiet((string) ($one->user?->first_name ?? '')).'** '.__('bxzrzur::t.at', ['time' => $one->created_at->locale(app()->getLocale())->diffForHumans()])."\n".News::quiet(mb_substr((string) $one->message, 0, 400)));

        return self::say('**#'.$ticket->id.' '.News::quiet(mb_substr((string) $ticket->subject, 0, 120))."**\n\n".$lines->implode("\n\n"), [News::row(array_filter([
            $ticket->status === 'closed' ? null : ['type' => 'Button', 'style' => 'Primary', 'label' => __('bxzrzur::t.answer'), 'custom_id' => "a:$ticket->id"],
            News::link(__('bxzrzur::t.open'), $ticket->user_id === $user->id ? route('tickets.show', $ticket) : url("/admin/tickets/$ticket->id/edit")),
        ]))]);
    }

    private function write(User $user, string $what, string $text): array
    {
        [$do, $id] = explode(':', $what, 2) + [1 => null];
        $ticket = $do === 'a' ? $this->ticket($user, $id) : throw new Refused('failed');
        $text = trim(preg_replace('/[^\P{C}\n]+/u', '', str_replace("\r", '', $text)) ?? '');
        if ($text === '' || mb_strlen($text) > 4000) {
            throw new Refused('no_text');
        }
        if ($ticket->status === 'closed') {
            throw new Refused('is_closed');
        }
        if (! Cache::add("bxzrzur:wrote:$user->id", 1, 5)) {
            throw new Refused('slow');
        }
        $ticket->messages()->create(['user_id' => $user->id, 'message' => $text]);

        return self::say(__('bxzrzur::t.written', ['ticket' => "#$ticket->id"]));
    }
}
