<?php

namespace Paymenter\Extensions\Others\BloxentZrzur\Admin\Pages;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Paymenter\Extensions\Others\BloxentZrzur\Api;
use Paymenter\Extensions\Others\BloxentZrzur\Models\Letter;
use Paymenter\Extensions\Others\BloxentZrzur\Models\Person;
use Paymenter\Extensions\Others\BloxentZrzur\Problem;
use Paymenter\Extensions\Others\BloxentZrzur\Refused;
use Paymenter\Extensions\Others\BloxentZrzur\Talk;

class Connection extends Page
{
    protected string $view = 'bxzrzur::connection';

    protected static string|\BackedEnum|null $navigationIcon = 'ri-plug-line';

    protected static string|\UnitEnum|null $navigationGroup = 'Zrzur';

    protected static ?string $title = 'Connection';

    protected static ?string $slug = 'bloxent-zrzur';

    protected static ?int $navigationSort = 1;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasPermission('admin.bxzrzur.view');
    }

    protected function getHeaderActions(): array
    {
        return [Action::make('commands')->label('Put the commands into the server')->visible(fn (): bool => Api::ready() && auth()->user()?->hasPermission('admin.bxzrzur.update'))->action(function (): void {
            try {
                Api::commands(Talk::commands());
                Cache::forever('bxzrzur:commands', now()->timestamp);
                Notification::make()->title('The commands are in the server')->success()->send();
            } catch (Problem $why) {
                Notification::make()->title($why->said())->danger()->send();
            } catch (Refused $why) {
                Notification::make()->title($why->getMessage())->danger()->send();
            }
        })];
    }

    /** @return list<array{string, bool, string}> */
    public function lines(): array
    {
        if (! Api::ready()) {
            return [['The bot', false, 'Put its token and the ID of your server into the settings of this extension.']];
        }
        $ago = fn (string $key): ?string => ($at = Cache::get("bxzrzur:$key")) ? Carbon::createFromTimestamp($at)->diffForHumans() : null;
        try {
            $me = Api::me();
            $lines = [['The bot', true, Api::name($me)]];
            $server = Api::server();
            $lines[] = ['The server', true, mb_substr((string) ($server['name'] ?? ''), 0, 80).', '.count($server['channels'] ?? []).' channels and '.count($server['roles'] ?? []).' roles'];
        } catch (Problem $why) {
            $lines = [...($lines ?? []), [isset($lines) ? 'The server' : 'The bot', false, $why->said()]];
        } catch (Refused $why) {
            $lines = [['The bot', false, $why->getMessage()]];
        }

        return [...$lines,
            ['Commands', (bool) $ago('commands'), $ago('commands') ? 'Put into the server '.$ago('commands') : 'Press the button above.'],
            ['Answers to commands', (bool) $ago('door'), $ago('door') ? 'Zrzur last knocked '.$ago('door') : (Api::text('secret') === '' ? 'The secret for signing is missing in the settings.' : 'Zrzur has not knocked yet. In the settings of the bot put in: '.route('bxzrzur.door'))],
            ['Connecting', true, (Api::text('client') !== '' ? 'With one press. ' : 'With a code and the command /link. ').Person::count().' connected'],
            ['Messages', ! Letter::where('state', 'failed')->where('updated_at', '>', now()->subDay())->exists(), Letter::where('state', 'waiting')->count().' wait, '.Letter::where('state', 'failed')->where('updated_at', '>', now()->subDay())->count().' given up since yesterday'],
        ];
    }
}
