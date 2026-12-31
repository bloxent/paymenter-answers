<div style="margin-top: 1.5rem"><x-filament::section compact>
    <div style="display: grid; gap: .75rem">
        <div style="display: flex; flex-wrap: wrap; gap: 1rem; align-items: center"><x-filament::button color="gray" size="sm" wire:click="look">What do our pages say?</x-filament::button><span wire:loading wire:target="look" style="font-size: .875rem">Looking</span></div>
        @if ($problem) <p style="font-size: .875rem">{{ $problem }}</p> @endif
        @if ($text) <p style="white-space: pre-line; overflow-wrap: anywhere">{{ $text }}</p><div><x-filament::button size="sm" x-on:click="$wire.$parent.set('data.message', {{ Js::from($text) }})">Put it into the answer</x-filament::button></div> @endif
        @foreach ($places as $one)
            <div style="font-size: .875rem; overflow-wrap: anywhere"><strong>{{ $one['title'] }}</strong><p>{{ $one['text'] }}</p>
                <x-filament::link tag="button" size="sm" x-on:click="$wire.$parent.set('data.message', ($wire.$parent.get('data.message') ?? '') + {{ Js::from($one['url'] ? '['.str_replace(['[', ']'], '', $one['title']).']('.url($one['url']).')' : $one['text']) }})">{{ $one['url'] ? 'Add the link to the answer' : 'Add it to the answer' }}</x-filament::link></div>
        @endforeach
    </div>
</x-filament::section></div>
