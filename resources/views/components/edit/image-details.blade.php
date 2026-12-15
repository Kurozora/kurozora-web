@props(['image' => null, 'collection' => null, 'draft' => []])

@php
    [$widthExample, $heightExample] = match ($collection) {
        \App\Enums\MediaCollection::Banner => [1920, 1080],
        \App\Enums\MediaCollection::Logo => [800, 310],
        default => [1000, 1426],
    };
@endphp

<x-dialog-modal model="isImageDetailsOpen" maxWidth="md">
    <x-slot:title>
        {{ __('Image Details') }}
    </x-slot:title>

    <x-slot:content>
        @if ($image !== null)
            <div class="flex flex-col gap-4 pt-4 pb-4 pl-4 pr-4 sm:flex-row">
                <div class="flex flex-col gap-2 shrink-0 sm:w-56">
                    <div class="relative overflow-hidden bg-tertiary rounded-lg">
                        <img class="w-full h-auto max-h-80 object-contain" src="{{ $image['url'] }}" alt="">
                        <div class="absolute inset-0 border border-solid border-black/20 rounded-lg"></div>
                    </div>

                    <dl class="grid grid-cols-[auto_1fr] gap-x-3 gap-y-1 text-xs">
                        <dt class="text-secondary">{{ __('File Name') }}</dt>
                        <dd class="truncate" title="{{ $image['fileName'] }}">{{ $image['fileName'] }}</dd>

                        @if (filled($image['properties']['width'] ?? null) && filled($image['properties']['height'] ?? null))
                            <dt class="text-secondary">{{ __('Dimensions') }}</dt>
                            <dd>{{ $image['properties']['width'] }}×{{ $image['properties']['height'] }}</dd>
                        @endif

                        <dt class="text-secondary">{{ __('Size') }}</dt>
                        <dd>{{ $image['size'] }}</dd>

                        <dt class="text-secondary">{{ __('Type') }}</dt>
                        <dd>{{ $image['type'] }}</dd>
                    </dl>
                </div>

                <div class="flex flex-col gap-3 flex-1 min-w-0">
                    <p class="font-semibold">{{ __('Colors') }}</p>

                    @foreach (['background_color' => __('Background Color'), 'text_color_1' => __('Text Color 1'), 'text_color_2' => __('Text Color 2'), 'text_color_3' => __('Text Color 3'), 'text_color_4' => __('Text Color 4')] as $colorKey => $colorLabel)
                        <label class="flex flex-col gap-1" wire:key="image-detail-{{ $colorKey }}" x-data="{ color: $wire.entangle('imageDraft.{{ $colorKey }}') }">
                            <span class="text-xs text-secondary">{{ $colorLabel }}</span>

                            <span class="flex items-center gap-2">
                                <input type="color" class="shrink-0 w-9 h-9 bg-transparent border border-primary rounded-lg cursor-pointer" :value="color || '#000000'" x-on:input="color = $event.target.value.toUpperCase()" aria-label="{{ $colorLabel }}">
                                <x-input class="flex-1 min-w-0" type="text" x-model="color" placeholder="#1E2A3B" maxlength="7" />
                            </span>
                        </label>
                    @endforeach

                    <p class="mt-2 font-semibold">{{ __('Dimensions') }}</p>

                    <div class="flex gap-3">
                        <label class="flex flex-col flex-1 gap-1 min-w-0">
                            <span class="text-xs text-secondary">{{ __('Width') }}</span>
                            <x-input class="w-full min-w-0" type="number" min="1" placeholder="{{ $widthExample }}" wire:model="imageDraft.width" />
                        </label>

                        <label class="flex flex-col flex-1 gap-1 min-w-0">
                            <span class="text-xs text-secondary">{{ __('Height') }}</span>
                            <x-input class="w-full min-w-0" type="number" min="1" placeholder="{{ $heightExample }}" wire:model="imageDraft.height" />
                        </label>
                    </div>

                    <x-input-error for="values.media.{{ $collection }}" />
                </div>
            </div>
        @endif
    </x-slot:content>

    <x-slot:footer>
        <div class="flex flex-wrap items-center justify-end gap-3">
            <button type="button" class="pt-2 pb-2 pl-4 pr-4 bg-tertiary text-sm text-primary font-semibold rounded-lg cursor-pointer" wire:click="cancelImageEdit">{{ __('Cancel') }}</button>
            <button type="button" class="pt-2 pb-2 pl-4 pr-4 bg-tint btn-text-tinted text-sm font-semibold rounded-lg cursor-pointer hover:bg-tint-800" wire:click="saveImageEdit">{{ __('Save') }}</button>
        </div>
    </x-slot:footer>
</x-dialog-modal>
