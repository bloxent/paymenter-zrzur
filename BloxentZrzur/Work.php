<?php

namespace Paymenter\Extensions\Others\BloxentZrzur;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Paymenter\Extensions\Others\BloxentZrzur\Models\Letter;
use Paymenter\Extensions\Others\BloxentZrzur\Models\Person;

/** What talks to Zrzur does not hold up an order or a payment. */
class Work implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    // What does not work now, the clock finds again.
    public int $tries = 1;

    public int $timeout = 60;

    public function __construct(public string $what, public int $id) {}

    public function handle(): void
    {
        if ($this->what === 'letter') {
            ($one = Letter::find($this->id)) && News::send($one);

            return;
        }
        try {
            ($one = Person::find($this->id)) && People::roles($one);
        } catch (Problem|Refused) {
            Person::whereKey($this->id)->update(['looked_at' => null]);
        }
    }
}
