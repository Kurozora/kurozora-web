@props(['collection', 'images' => [], 'uploads' => [], 'removals' => [], 'isSingle' => false, 'editingUuid' => null, 'isChanged' => false, 'needsReview' => false])

<div class="flex flex-col gap-3 pt-3 pb-3 pl-4 pr-4 bg-secondary rounded-xl">
    <div class="flex flex-wrap items-start gap-3" wire:sort="sortImages">
        @foreach ($images as $uuid => $image)
            <figure class="flex flex-col gap-1.5 w-36" wire:key="image-{{ $collection }}-{{ $uuid }}" wire:sort:item="{{ $collection }}:{{ $uuid }}">
                <div @class(['group/image relative overflow-hidden bg-tertiary rounded-lg cursor-grab', 'ring-2 ring-tint' => $editingUuid === $uuid])>
                    <img @class(['w-full h-auto max-h-52 object-contain', 'opacity-50' => isset($removals[$uuid]) || ($isSingle && !empty($uploads))]) src="{{ $image['url'] }}" alt="" loading="lazy">
                    <div class="absolute inset-0 border border-solid border-black/20 rounded-lg"></div>

                    @if (isset($removals[$uuid]))
                        <span class="absolute top-1.5 left-1.5 pt-0.5 pb-0.5 pl-1.5 pr-1.5 bg-black/60 text-xs text-white rounded-md">{{ __('Removed') }}</span>
                    @elseif ($loop->first)
                        <span class="absolute top-1.5 left-1.5 pt-0.5 pb-0.5 pl-1.5 pr-1.5 bg-black/60 text-xs text-white rounded-md">{{ __('Main') }}</span>
                    @endif

                    <div class="absolute bottom-1.5 right-1.5 flex gap-1.5" wire:sort:ignore>
                        @if (isset($removals[$uuid]))
                            <x-circle-button type="button" color="glass" class="cursor-pointer" wire:click="undoImage('{{ $collection }}', '{{ $uuid }}')" title="{{ __('Undo') }}" aria-label="{{ __('Undo') }}">
                                @svg('arrow_clockwise', 'fill-current -scale-x-100', ['width' => 14])
                            </x-circle-button>
                        @else
                            <x-circle-button type="button" color="glass" class="cursor-pointer" wire:click="editImage('{{ $collection }}', '{{ $uuid }}')" title="{{ __('Details') }}" aria-label="{{ __('Details') }}">
                                @svg('pencil', 'fill-current', ['width' => 14])
                            </x-circle-button>

                            <x-circle-button type="button" color="glass" class="cursor-pointer" wire:click="removeImage('{{ $collection }}', '{{ $uuid }}')" title="{{ __('Remove') }}" aria-label="{{ __('Remove') }}">
                                @svg('trash', 'fill-current', ['width' => 14])
                            </x-circle-button>
                        @endif
                    </div>
                </div>

                <figcaption class="flex flex-col gap-1 text-xs">
                    <span class="text-secondary">
                        {{ implode(' · ', array_filter([
                            isset($image['properties']['width'], $image['properties']['height']) ? $image['properties']['width'] . '×' . $image['properties']['height'] : null,
                            $image['size'],
                            $image['type'],
                        ])) }}
                    </span>

                    <span class="flex items-center gap-1">
                        @foreach (['background_color', 'text_color_1', 'text_color_2', 'text_color_3', 'text_color_4'] as $colorKey)
                            @if (filled($image['properties'][$colorKey] ?? null))
                                <span class="w-3.5 h-3.5 border border-primary rounded-full" style="background-color: {{ $image['properties'][$colorKey] }};" title="{{ $image['properties'][$colorKey] }}"></span>
                            @endif
                        @endforeach

                        @if ($image['isEdited'])
                            <span class="ml-1 text-secondary">{{ __('Changed') }}</span>
                        @endif
                    </span>
                </figcaption>
            </figure>
        @endforeach

        @foreach ($uploads as $index => $uploadUrl)
            <figure class="flex flex-col gap-1.5 w-36" wire:key="upload-{{ $collection }}-{{ $index }}-{{ md5($uploadUrl) }}" wire:sort:ignore>
                <div class="relative overflow-hidden bg-tertiary rounded-lg">
                    <img class="w-full h-auto max-h-52 object-contain" src="{{ $uploadUrl }}" alt="">
                    <div class="absolute inset-0 border border-solid border-black/20 rounded-lg"></div>

                    <span class="absolute top-1.5 left-1.5 pt-0.5 pb-0.5 pl-1.5 pr-1.5 bg-black/60 text-xs text-white rounded-md">{{ __('New') }}</span>

                    <div class="absolute bottom-1.5 right-1.5 flex gap-1.5">
                        <x-circle-button type="button" color="glass" class="cursor-pointer" wire:click="removeUpload('{{ $collection }}', {{ $index }})" title="{{ __('Remove') }}" aria-label="{{ __('Remove') }}">
                            @svg('trash', 'fill-current', ['width' => 14])
                        </x-circle-button>
                    </div>
                </div>
            </figure>
        @endforeach

        <label class="flex flex-col items-center justify-center gap-1 w-36 h-36 border border-dashed border-primary text-sm text-tint text-center rounded-lg cursor-pointer hover:bg-tertiary" for="edit-media-{{ $collection }}" wire:sort:ignore>
            <span wire:loading.remove wire:target="newImages.{{ $collection }}">{{ __('Upload') }}</span>
            <span class="text-secondary" wire:loading wire:target="newImages.{{ $collection }}">{{ __('Uploading') }}</span>
            <input id="edit-media-{{ $collection }}" type="file" class="hidden" accept="image/jpeg,image/png,image/webp,image/avif,image/gif" wire:model="newImages.{{ $collection }}">
        </label>
    </div>

    <x-input-error for="values.media.{{ $collection }}" />

    <div class="flex flex-wrap items-center gap-3 text-xs">
        <span class="text-secondary">{{ __('Drag images to change their order. JPEG, PNG, WebP, AVIF or GIF, up to 5 MB.') }}</span>

        @if ($needsReview)
            <span class="text-secondary">{{ __('Needs Review') }}</span>
        @endif

        @if ($isChanged)
            <button type="button" class="text-tint cursor-pointer hover:underline" wire:click="undo('media.{{ $collection }}')">{{ __('Undo All') }}</button>
        @endif
    </div>
</div>
