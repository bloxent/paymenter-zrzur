<div class="bx bx-page">
    @include('bxzrzur::kit')
    <h1 class="bx-title">{{ __('bxzrzur::t.menu') }}</h1>
    @if ($person)
        <section class="bx-box bx-stack">
            <div class="bx-row is-apart"><div style="min-width: 0"><p class="bx-quiet">{{ __('bxzrzur::t.joined') }}</p><p style="font-weight: 600; overflow-wrap: anywhere"><bdi>{{ $person->name ?: 'Zrzur' }}</bdi></p></div>
                <button type="button" class="bx-link" wire:click="leave" wire:confirm="{{ __('bxzrzur::t.end_sure') }}">{{ __('bxzrzur::t.end') }}</button></div>
            <label class="bx-row"><input type="checkbox" wire:click="direct" @checked($person->direct)><span>{{ __('bxzrzur::t.direct') }}</span></label>
        </section>
    @else
        <section class="bx-box bx-stack">
            <p>{{ __('bxzrzur::t.why') }}</p>
            @if ($door) <div class="bx-fit"><a href="{{ route('bxzrzur.go') }}"><x-button.primary type="button">{{ __('bxzrzur::t.connect') }}</x-button.primary></a></div>
            @elseif ($code)
                <p>{{ __('bxzrzur::t.type_it') }}</p>
                <div class="bx-row is-apart" x-data="{ done: false }"><code dir="ltr" style="font-weight: 600; overflow-wrap: anywhere">/link {{ $code }}</code><button type="button" class="bx-link" @click="navigator.clipboard?.writeText(@js($code)).then(() => { done = true; setTimeout(() => done = false, 2000) })" x-text="done ? @js(__('bxzrzur::t.copied')) : @js(__('bxzrzur::t.copy'))">{{ __('bxzrzur::t.copy') }}</button></div>
                <p class="bx-quiet">{{ __('bxzrzur::t.ten') }}</p>
            @else <div class="bx-fit"><x-button.primary type="button" wire:click="make">{{ __('bxzrzur::t.connect') }}</x-button.primary></div> @endif
        </section>
    @endif
    @if ($invite) <p><a class="bx-link" href="{{ $invite }}" target="_blank" rel="noopener">{{ __('bxzrzur::t.come') }}</a></p> @endif
</div>
