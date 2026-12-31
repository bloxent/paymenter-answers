<div class="bx bx-page">
    @include('bxanswers::kit')
    <h1 class="bx-title">{{ __('bxanswers::t.title') }}</h1>
    <form wire:submit="ask" class="bx-box bx-stack" x-data @submit="$refs.now?.scrollIntoView({ block: 'nearest' })">
        <x-form.textarea name="q" :label="__('bxanswers::t.question')" wire:model="q" rows="2" maxlength="600" required x-on:keydown.enter="if (! $event.shiftKey && ! $event.isComposing) { $event.preventDefault(); $el.form.requestSubmit() }" />
        <div class="bx-row"><div class="bx-fit"><x-button.primary type="submit" wire:loading.attr="disabled">{{ __('bxanswers::t.ask') }}</x-button.primary></div><p class="bx-quiet" wire:loading wire:target="ask" role="status">{{ __('bxanswers::t.looking') }}</p></div>
        @if ($outside) <p class="bx-quiet">{{ __('bxanswers::t.outside') }}</p> @endif
    </form>
    @if ($examples->isNotEmpty())
        <section class="bx-stack is-close"><h2 class="bx-head">{{ __('bxanswers::t.often') }}</h2>
            @foreach ($examples as $one) <p><button type="button" class="bx-link" wire:click="$set('q', @js($one)); $wire.ask()">{{ $one }}</button></p> @endforeach</section>
    @endif
    <div class="bx-stack" aria-live="polite" x-ref="now">
        @foreach ($all as $one)
            <article class="bx-box bx-stack bxanswers-one" wire:key="a{{ $one->id }}">
                <h2 class="bx-head" style="overflow-wrap: anywhere">{{ $one->question }}</h2>
                @if ($one->state === 'written')
                    <div class="bxanswers-text">{{ Paymenter\Extensions\Others\BloxentAnswers\Answers::html($one->answer, $one->sources ?? []) }}</div>
                    <ol class="bx-stack is-close">@foreach ($one->sources as $n => $from) <li class="bx-quiet">[{{ $n + 1 }}] @if ($from['url']) <a class="bx-link" href="{{ $from['url'] }}">{{ $from['title'] }}</a> @else {{ $from['title'] }} @endif</li> @endforeach</ol>
                @elseif ($one->state === 'found')
                    @foreach ($one->sources as $from)
                        <div class="bx-stack is-close"><p style="font-weight: 600">@if ($from['url']) <a class="bx-link" href="{{ $from['url'] }}">{{ $from['title'] }}</a> @else {{ $from['title'] }} @endif</p><p style="white-space: pre-line; overflow-wrap: anywhere">{{ $from['text'] }}</p></div>
                    @endforeach
                @else <p>{{ __('bxanswers::t.nothing') }}</p> @endif
                <div class="bx-row">
                    @if ($one->state !== 'nothing')
                        @if ($one->helped === null) <span class="bx-quiet">{{ __('bxanswers::t.helped') }}</span><button type="button" class="bx-link" wire:click="helped({{ $one->id }}, true)">{{ __('bxanswers::t.yes') }}</button><button type="button" class="bx-link" wire:click="helped({{ $one->id }}, false)">{{ __('bxanswers::t.no') }}</button>
                        @else <span class="bx-quiet" role="status">{{ __('bxanswers::t.thanks') }}</span> @endif
                    @endif
                    @unless (config('settings.tickets_disabled')) <a class="bx-link" href="{{ route('tickets.create', ['asked' => $one->id]) }}">{{ __('bxanswers::t.person') }}</a> @endunless
                </div>
            </article>
        @endforeach
    </div>
    @if ($help) <p><a class="bx-link" href="{{ $help }}">{{ __('bxanswers::t.all_help') }}</a></p> @endif
    <style>.bxanswers-text { display: grid; gap: .6rem; overflow-wrap: anywhere } .bxanswers-text ul { display: grid; gap: .3rem; list-style: disc; padding-inline-start: 1.2rem }</style>
</div>
