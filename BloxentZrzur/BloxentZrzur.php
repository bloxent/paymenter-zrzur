<?php

namespace Paymenter\Extensions\Others\BloxentZrzur;

use App\Attributes\ExtensionMeta;
use App\Classes\Extension\Extension;
use App\Helpers\ExtensionHelper;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Paymenter\Extensions\Others\BloxentZrzur\Livewire\Mine;
use Paymenter\Extensions\Others\BloxentZrzur\Models\Letter;
use Paymenter\Extensions\Others\BloxentZrzur\Models\Person;
use Paymenter\Extensions\Others\BloxentZrzur\Models\Place;
use Paymenter\Extensions\Others\BloxentZrzur\Models\Role;

#[ExtensionMeta(
    name: 'Zrzur Bot',
    description: 'Your shop in your Zrzur server: roles for customers, news for the team, bills and tickets answered in the chat.',
    version: '1.0.0',
    author: 'Bloxent by Zrzur',
    url: 'https://github.com/bloxent/paymenter-zrzur',
    icon: 'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCAxMjggMTI4IiBmaWxsPSJub25lIj48cmVjdCB4PSIzOCIgeT0iMTAiIHdpZHRoPSI4MiIgaGVpZ2h0PSI1NiIgcng9IjE2IiBmaWxsPSIjNTc1MTk5Ii8+PHBhdGggZD0iTTEwMCA2MlY4MUw3OCA2MloiIGZpbGw9IiM1NzUxOTkiIHN0cm9rZT0iIzU3NTE5OSIgc3Ryb2tlLXdpZHRoPSI0IiBzdHJva2UtbGluZWpvaW49InJvdW5kIi8+PG1hc2sgaWQ9InoiPjxyZWN0IHdpZHRoPSIxMjgiIGhlaWdodD0iMTI4IiBmaWxsPSIjZmZmIi8+PHJlY3QgeD0iMiIgeT0iMzQiIHdpZHRoPSI5MiIgaGVpZ2h0PSI3MCIgcng9IjIyIiBmaWxsPSIjMDAwIi8+PC9tYXNrPjxnIG1hc2s9InVybCgjeikiPjwvZz48cmVjdCB4PSI4IiB5PSI0MiIgd2lkdGg9IjgyIiBoZWlnaHQ9IjU2IiByeD0iMTYiIGZpbGw9IiNGMkFCNjIiLz48cGF0aCBkPSJNMjggOTRWMTEzTDUwIDk0WiIgZmlsbD0iI0YyQUI2MiIgc3Ryb2tlPSIjRjJBQjYyIiBzdHJva2Utd2lkdGg9IjQiIHN0cm9rZS1saW5lam9pbj0icm91bmQiLz48Y2lyY2xlIGN4PSIzMSIgY3k9IjcwIiByPSI2IiBmaWxsPSIjN0E0QTFDIi8+PGNpcmNsZSBjeD0iNDkiIGN5PSI3MCIgcj0iNiIgZmlsbD0iIzdBNEExQyIvPjxjaXJjbGUgY3g9IjY3IiBjeT0iNzAiIHI9IjYiIGZpbGw9IiM3QTRBMUMiLz48L3N2Zz4=',
)]
class BloxentZrzur extends Extension
{
    private const string PATH = 'extensions/Others/BloxentZrzur/database/migrations';

    public function getConfig($values = []): array
    {
        return [
            ['name' => 'token', 'type' => 'password', 'label' => 'Token of the bot', 'required' => false, 'description' => 'Make a bot in Zrzur under Settings, My Bots, and invite it to your server.'],
            ['name' => 'server', 'type' => 'text', 'label' => 'ID of your server', 'required' => false],
            ['name' => 'secret', 'type' => 'password', 'label' => 'Secret for signing', 'required' => false, 'description' => 'For commands and buttons. In the settings of the bot put in the address '.url('/zrzur/interactions').', make a secret there and put it in here first.'],
            ['name' => 'client', 'type' => 'password', 'label' => 'Client secret', 'required' => false, 'description' => 'Then people connect with one press instead of a code. In the settings of the bot allow the address '.url('/account/zrzur/back').'.'],
            ['name' => 'language', 'type' => 'select', 'label' => 'Language of the messages in channels', 'default' => 'en', 'required' => false, 'options' => ['en' => 'English', 'ar' => 'العربية', 'de' => 'Deutsch', 'es' => 'Español', 'fr' => 'Français', 'ru' => 'Русский', 'zh' => '中文']],
            ['name' => 'invite', 'type' => 'text', 'label' => 'Invitation to your server', 'placeholder' => 'https://', 'required' => false, 'description' => 'Stands on the page where people connect.'],
            ['name' => 'api', 'type' => 'text', 'label' => 'API address, only for a Zrzur of your own', 'placeholder' => 'https://api.zrzur.com', 'required' => false],
            ['name' => 'app', 'type' => 'text', 'label' => 'App address, only for a Zrzur of your own', 'placeholder' => 'https://app.zrzur.com', 'required' => false],
            ['name' => 'inside', 'type' => 'checkbox', 'label' => 'My Zrzur runs in the same network', 'default' => false, 'required' => false],
        ];
    }

    public function boot(): void
    {
        foreach (['token', 'server', 'secret', 'client', 'language', 'invite', 'api', 'app', 'inside'] as $key) {
            Api::$is[$key] = $this->config($key);
        }
        View::addNamespace('bxzrzur', __DIR__.'/resources/views');
        Lang::addNamespace('bxzrzur', __DIR__.'/lang');
        Livewire::component('bxzrzur.mine', Mine::class);
        foreach ([Place::class, Role::class, Person::class, Letter::class] as $one) {
            Gate::policy($one, ZrzurPolicy::class);
        }
        Event::listen('permissions', fn (): array => ['admin.bxzrzur.view' => 'View what the Zrzur bot does', 'admin.bxzrzur.update' => 'Change channels and roles of the Zrzur bot']);
        News::listen();

        // From outside, without a session: the signature is the key.
        Route::post('/zrzur/interactions', Door::class)->middleware('throttle:600,1')->name('bxzrzur.door');
        Route::middleware(['web', 'auth'])->group(function (): void {
            Route::get('/account/zrzur', Mine::class)->name('bxzrzur.mine');
            Route::get('/account/zrzur/go', function (Request $request) {
                abort_unless(Api::text('client') !== '' && Api::ready(), 404);
                $request->session()->put('bxzrzur', $with = ['state' => Str::random(40), 'verifier' => Str::random(64), 'user' => $request->user()->id]);
                try {
                    return redirect()->away(Api::base('app').'/oauth2/authorize?'.http_build_query(['client_id' => Api::bot(), 'redirect_uri' => route('bxzrzur.back'), 'response_type' => 'code', 'scope' => 'identify', 'state' => $with['state'], 'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $with['verifier'], true)), '+/', '-_'), '='), 'code_challenge_method' => 'S256']));
                } catch (Problem|Refused) {
                    return redirect()->route('bxzrzur.mine')->with('notification', ['message' => __('bxzrzur::t.silent'), 'type' => 'error']);
                }
            })->middleware('throttle:20,1')->name('bxzrzur.go');
            Route::get('/account/zrzur/back', function (Request $request) {
                $kept = $request->session()->pull('bxzrzur');
                $say = fn (string $word, string $type = 'error') => redirect()->route('bxzrzur.mine')->with('notification', ['message' => __("bxzrzur::t.$word"), 'type' => $type]);
                // Begun here, by the same person, a moment ago.
                if (! is_array($kept) || ! hash_equals($kept['state'], (string) $request->query('state')) || $kept['user'] !== $request->user()->id) {
                    return $say('again');
                }
                if (! is_string($code = $request->query('code')) || $code === '') {
                    return $say('no_yes');
                }
                try {
                    $who = Api::who($code, route('bxzrzur.back'), $kept['verifier']);
                    People::link($request->user(), $who['id'], $who['name'], app()->getLocale());
                } catch (Problem) {
                    return $say('silent');
                } catch (Refused $why) {
                    return $say($why->getMessage() === 'taken' ? 'taken' : 'silent');
                }

                return $say('linked', 'success');
            })->middleware('throttle:20,1')->name('bxzrzur.back');
        });
        Event::listen('navigation.account', fn (): ?array => Api::ready() ? ['name' => __('bxzrzur::t.menu'), 'url' => route('bxzrzur.mine'), 'icon' => 'ri-chat-3', 'params' => [], 'priority' => 70] : null);

        Event::listen('bxguard.data', fn (User $user): array => ['zrzur' => Person::where('user_id', $user->id)->get(['zrzur_id', 'name', 'created_at'])->toArray()]);
        Event::listen('bxguard.forget', function (User $user): void {
            Letter::where('about_id', $user->id)->delete();
            ($one = Person::where('user_id', $user->id)->first()) && People::unlink($one);
        });
        if (app()->runningInConsole()) {
            Schedule::call(fn () => News::clock())->name('bxzrzur')->everyMinute()->withoutOverlapping(10)->onOneServer();
            Schedule::call(fn () => News::tidy())->name('bxzrzur-tidy')->dailyAt('04:20')->onOneServer();
        }
    }

    public function installed(): void
    {
        ExtensionHelper::runMigrations(self::PATH);
    }

    public function upgraded($old = null): void
    {
        ExtensionHelper::runMigrations(self::PATH);
    }

    public function uninstalled(): void
    {
        ExtensionHelper::rollbackMigrations(self::PATH);
    }
}
