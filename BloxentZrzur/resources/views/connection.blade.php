<x-filament-panels::page>
    <x-filament::section>
        <dl style="display: grid; gap: 1rem">
            @foreach ($this->lines() as [$what, $good, $said])
                <div style="display: grid; grid-template-columns: minmax(8rem, 14rem) minmax(0, 1fr); gap: 1rem; align-items: baseline"><dt style="display: flex; gap: .6rem; align-items: center; font-weight: 600"><span aria-hidden="true" style="width: .5rem; height: .5rem; border-radius: 2px; flex: none; background: {{ $good ? '#2E9E6B' : '#C98A2B' }}"></span>{{ $what }}</dt><dd style="overflow-wrap: anywhere">{{ $said }}</dd></div>
            @endforeach
        </dl>
    </x-filament::section>
</x-filament-panels::page>
