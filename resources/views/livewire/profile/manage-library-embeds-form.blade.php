<div class="flex flex-col gap-2">
    <x-settings.section :title="__('Embeds')">
        @foreach ($this->libraryEmbeds as $libraryEmbed)
            @php($firstOrigin = $libraryEmbed->allowed_origins[0] ?? null)

            <x-settings.row
                :href="route('profile.settings.library.embed', $libraryEmbed)"
                :title="$libraryEmbed->name()"
                :detail="$firstOrigin ? parse_url($firstOrigin, PHP_URL_HOST) : __('No Websites')"
                :separated="!$loop->first"
                wire:key="library-embed-{{ $libraryEmbed->public_id }}"
            />
        @endforeach

        @if ($this->libraryEmbeds->isNotEmpty())
            <x-settings.separator />
        @endif

        <button
            class="flex items-center w-full h-11 pl-4 pr-4 font-semibold text-tint transition duration-150 ease-in-out hover:bg-tertiary"
            type="button"
            wire:click="addEmbed"
            wire:loading.attr="disabled"
        >{{ __('Add Embed') }}</button>
    </x-settings.section>

    @error('embeds')
        <p class="pl-4 pr-4 text-sm text-red-600">{{ $message }}</p>
    @else
        <p class="pl-4 pr-4 text-sm text-secondary">{{ __('Show lists from your library on your own websites. Each embed has its own list and options.') }}</p>
    @enderror
</div>
