<?php

namespace Paymenter\Extensions\Others\BloxentZrzur\Livewire;

use App\Livewire\Component;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Paymenter\Extensions\Others\BloxentZrzur\Api;
use Paymenter\Extensions\Others\BloxentZrzur\Models\Person;
use Paymenter\Extensions\Others\BloxentZrzur\People;

/** Joining an account of the shop with one of Zrzur. */
class Mine extends Component
{
    #[Locked]
    public ?string $code = null;

    private function person(): ?Person
    {
        return Person::where('user_id', Auth::id())->first();
    }

    public function make(): void
    {
        $this->code = People::code(Auth::user());
    }

    public function leave(): void
    {
        ($one = $this->person()) && People::unlink($one);
        $this->code = null;
        $this->notify(__('bxzrzur::t.ended'));
    }

    public function direct(): void
    {
        $one = $this->person();
        $one?->update(['direct' => ! $one->direct]);
    }

    public function render()
    {
        return view('bxzrzur::mine', ['person' => $this->person(), 'door' => Api::text('client') !== '', 'invite' => preg_match('~^https://~', Api::text('invite')) ? Api::text('invite') : null])->layoutData(['title' => __('bxzrzur::t.menu')]);
    }
}
