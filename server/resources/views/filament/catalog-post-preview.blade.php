<div>
    @if ($message !== null)
        <p class="text-sm text-gray-700" role="status">{{ $message }}</p>
    @endif

    @if ($prompt !== null)
        <div
            class="space-y-3"
            wire:key="catalog-post-preview-{{ hash('sha256', $prompt) }}"
            x-data="{
                status: '',
                async copy() {
                    const prompt = this.$refs.prompt
                    try {
                        await navigator.clipboard.writeText(prompt.value)
                        this.status = 'Prompt je kopiran.'
                    } catch {
                        prompt.focus()
                        prompt.select()
                        this.status = 'Kopiranje nije uspjelo. Kopirajte označeni tekst ručno.'
                    }
                },
            }"
        >
            <label for="catalog-post-prompt" class="block text-sm font-medium">Pripremljeni prompt</label>
            <x-filament::input.wrapper>
                <textarea
                    id="catalog-post-prompt"
                    class="fi-input block w-full resize-y p-3 text-sm"
                    rows="5"
                    readonly
                    x-ref="prompt"
                >{{ $prompt }}</textarea>
            </x-filament::input.wrapper>
            <div class="flex flex-wrap items-center gap-x-3 gap-y-2">
                <x-filament::button
                    type="button"
                    wire:loading.attr="disabled"
                    x-on:click="copy()"
                >
                    Kopiraj prompt
                </x-filament::button>
                <p
                    x-text="status || 'Zalijepite prompt u svoj ChatGPT projekt.'"
                    role="status"
                    class="text-sm text-gray-700"
                >Zalijepite prompt u svoj ChatGPT projekt.</p>
            </div>
        </div>
    @endif
</div>
