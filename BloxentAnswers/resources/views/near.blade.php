{{-- Below the subject of a new ticket: places that may already answer it. Only looked up in the shop, never sent anywhere. --}}
<div class="bx bx-box" style="margin-top: .625rem" wire:ignore wire:key="bx-near" x-data="{ all: [], last: '', wait: null,
    look() { const q = [...this.$root.closest('[wire\\:id]').querySelectorAll('[name=subject], [wire\\:model=subject]')][0]?.value?.trim() ?? ''; if (q === this.last || q.length < 4) return; this.last = q; fetch(@js(route('bxanswers.near')) + '?q=' + encodeURIComponent(q.slice(0, 200)), { headers: { Accept: 'application/json' } }).then(r => r.ok ? r.json() : []).then(all => this.all = all).catch(() => {}) },
    init() { const old = @js($old); if (old) { $wire.set('subject', old.slice(0, 120), false); $wire.set('message', old, false) } this.$root.closest('[wire\\:id]').addEventListener('input', () => { clearTimeout(this.wait); this.wait = setTimeout(() => this.look(), 500) }) } }" x-show="all.length" x-cloak>
    @include('bxanswers::kit')
    <h2 class="bx-head">{{ __('bxanswers::t.near') }}</h2>
    <template x-for="one in all" :key="one.title + one.url"><div class="bx-stack is-close"><p style="font-weight: 600"><template x-if="one.url"><a class="bx-link" :href="one.url" target="_blank" rel="noopener" x-text="one.title"></a></template><template x-if="! one.url"><span x-text="one.title"></span></template></p><p class="bx-quiet" style="overflow-wrap: anywhere" x-text="one.text"></p></div></template>
</div>
