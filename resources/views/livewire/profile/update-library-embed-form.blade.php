@php
    $allowedOrigins = $libraryEmbed->allowed_origins ?? [];
    $embedOptions = [
        'title' => $libraryEmbed->libraryTitle(),
        'height' => $libraryEmbed->frameHeight(),
    ];
    $embedURL = route('embed.library', $libraryEmbed);
    $embedCode = $libraryEmbed->embedCode();
    $jsonURL = route('embed.library.json', $libraryEmbed);
    $usesThemes = $libraryEmbed->appearance !== \App\Enums\LibraryEmbedAppearance::Default;
    $previewCode = trim(view('components.embeds.library', ['url' => route('embed.library', [$libraryEmbed, 'v' => $libraryEmbed->previewVersion()])] + $embedOptions)->render());
@endphp

<div class="flex flex-col gap-6">
    <div class="flex flex-col gap-2">
        <x-settings.section>
            <div class="pt-2 pb-2 pl-4 pr-4">
                <x-segmented-control :label="__('Format')" :options="['embed' => __('Embed'), 'image' => __('Image')]" :selected="$format" wire-model="format" />
            </div>

            @if ($format === 'image')
                @php
                    $cardURL = route('embed.library.card', $libraryEmbed);
                    $cardTitle = $libraryEmbed->libraryTitle();
                    $libraryURL = $libraryEmbed->libraryUrl();
                    $cardCodes = [
                        'Markdown' => '[![' . $cardTitle . '](' . $cardURL . ')](' . $libraryURL . ')',
                        'HTML' => '<a href="' . $libraryURL . '"><img src="' . $cardURL . '" alt="' . e($cardTitle) . '"></a>',
                        'BBCode' => '[url=' . $libraryURL . '][img]' . $cardURL . '[/img][/url]',
                    ];
                @endphp

                <div class="flex flex-col gap-3 pt-3 pb-3 pl-4 pr-4">
                    <div>
                        <img style="max-width: 100%; height: auto;" src="{{ route('embed.library.card', [$libraryEmbed, 'v' => $libraryEmbed->previewVersion()]) }}" alt="{{ $cardTitle }}">
                    </div>

                    @foreach ($cardCodes as $cardFormat => $cardCode)
                        <div class="flex flex-col gap-1" data-library-embed>
                            <x-label :value="$cardFormat" />

                            <div class="flex gap-2">
                                <x-input class="w-full" value="{{ $cardCode }}" readonly aria-label="{{ $cardFormat }}" data-library-embed-code />

                                <x-button type="button" data-library-embed-copy>{{ __('Copy') }}</x-button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="flex flex-col gap-3 pt-3 pb-3 pl-4 pr-4">
                    <div wire:key="library-embed-preview" data-library-embed-preview @if ($libraryEmbed->has_automatic_height) data-automatic-height @endif>
                        {!! $previewCode !!}
                    </div>

                    <div class="flex flex-col gap-1" data-library-embed>
                        <x-label :value="__('Embed Code')" />

                        <div class="flex gap-2">
                            <x-input class="w-full" value="{{ $embedCode }}" readonly aria-label="{{ __('Embed Code') }}" data-library-embed-code />

                            <x-button type="button" data-library-embed-copy>{{ __('Copy') }}</x-button>
                        </div>
                    </div>

                    <div class="flex flex-col gap-1" data-library-embed>
                        <x-label :value="__('Link')" />

                        <div class="flex gap-2">
                            <x-input class="w-full" value="{{ $embedURL }}" readonly aria-label="{{ __('Link') }}" data-library-embed-code />

                            <x-button type="button" data-library-embed-copy>{{ __('Copy') }}</x-button>
                        </div>
                    </div>

                    <div class="flex flex-col gap-1" data-library-embed>
                        <x-label value="JSON" />

                        <div class="flex gap-2">
                            <x-input class="w-full" value="{{ $jsonURL }}" readonly aria-label="JSON" data-library-embed-code />

                            <x-button type="button" data-library-embed-copy>{{ __('Copy') }}</x-button>
                        </div>
                    </div>
                </div>
            @endif
        </x-settings.section>

        @if ($format === 'image')
            <p class="pl-4 pr-4 text-sm text-secondary">{{ __('An image of this list for places that can’t show embeds, like GitHub profiles and forums. Unlike the embed, the image can be shown on any website, and it can take up to 30 minutes to update.') }}</p>
        @else
            <p class="pl-4 pr-4 text-sm text-secondary">{{ __('Paste the link into websites that turn links into embeds, like WordPress, or add the embed code to your own pages.') }} {{ __('Load the JSON on your allowed websites to build your own design.') }}</p>
        @endif
    </div>

    <div class="flex flex-col gap-2">
        <x-settings.section :title="__('List')">
            <x-settings.select-row :title="__('Library Type')" :value="$this->libraryKinds[$libraryEmbed->kind] ?? ''" wire:model.live="options.kind">
                @foreach ($this->libraryKinds as $value => $libraryKind)
                    <option value="{{ $value }}">{{ $libraryKind }}</option>
                @endforeach
            </x-settings.select-row>

            <x-settings.separator />

            <x-settings.select-row :title="__('Status')" :value="__($libraryEmbed->statusDescription())" wire:model.live="options.status">
                @foreach ($this->libraryStatuses as $value => $libraryStatus)
                    <option value="{{ $value }}">{{ __($libraryStatus) }}</option>
                @endforeach
            </x-settings.select-row>

            <x-settings.separator />

            <x-settings.select-row :title="__('Sort')" :value="$libraryEmbed->sortDescription()" wire:model.live="options.sort">
                <option value="{{ \App\Enums\LibrarySortType::None }}:{{ \App\Enums\LibrarySortOption::None }}">{{ __('Default') }}</option>

                @foreach ($this->librarySorts as $sortTitle => $sortOptions)
                    <optgroup label="{{ $sortTitle }}">
                        @foreach ($sortOptions as $value => $sortOption)
                            <option value="{{ $value }}">{{ $sortOption }}</option>
                        @endforeach
                    </optgroup>
                @endforeach
            </x-settings.select-row>

            <x-settings.separator />

            <x-settings.select-row :title="__('Titles')" :value="$libraryEmbed->title_count" wire:model.live="options.title_count">
                @for ($titleCount = 1; $titleCount <= \App\Models\LibraryEmbed::MAXIMUM_TITLES; $titleCount++)
                    <option value="{{ $titleCount }}">{{ $titleCount }}</option>
                @endfor
            </x-settings.select-row>
        </x-settings.section>

        @if ($errorMessage = $errors->first('options.kind') ?: $errors->first('options.status') ?: $errors->first('options.sort') ?: $errors->first('options.title_count'))
            <p class="pl-4 pr-4 text-sm text-red-600">{{ $errorMessage }}</p>
        @endif
    </div>

    <div class="flex flex-col gap-2">
        <x-settings.section :title="__('Display')">
            <x-settings.select-row :title="__('Layout')" :value="__(\App\Enums\LibraryEmbedLayout::getDescription($libraryEmbed->layout))" wire:model.live="options.layout">
                @foreach (\App\Enums\LibraryEmbedLayout::asSelectArray() as $value => $layout)
                    <option value="{{ $value }}">{{ __($layout) }}</option>
                @endforeach
            </x-settings.select-row>

            <x-settings.separator />

            <x-settings.select-row :title="__('Style')" :value="__(\App\Enums\LibraryCellStyle::getDescription($libraryEmbed->cell_style))" wire:model.live="options.cell_style">
                @foreach (\App\Enums\LibraryCellStyle::asSelectArray() as $value => $cellStyle)
                    <option value="{{ $value }}">{{ __($cellStyle) }}</option>
                @endforeach
            </x-settings.select-row>

            @if ($format === 'image' && $libraryEmbed->layout === \App\Enums\LibraryEmbedLayout::Grid)
                <x-settings.separator />

                @php($automaticColumns = __('Automatic (:x)', ['x' => \App\Models\LibraryEmbed::automaticImageColumnCount($libraryEmbed->cell_style)]))
                <x-settings.select-row :title="__('Columns')" :value="$libraryEmbed->image_column_count ?: $automaticColumns" wire:model.live="options.image_column_count">
                    <option value="0">{{ $automaticColumns }}</option>
                    @for ($columnCount = 1; $columnCount <= \App\Models\LibraryEmbed::imageColumnLimit($libraryEmbed->cell_style); $columnCount++)
                        <option value="{{ $columnCount }}">{{ $columnCount }}</option>
                    @endfor
                </x-settings.select-row>
            @endif

            <x-settings.separator />

            <div class="flex items-center h-11 pl-4 pr-4">
                <x-checkbox :trailing="true" wire:model.live="options.shows_header">{{ __('Header') }}</x-checkbox>
            </div>

            <x-settings.separator />

            <div class="flex items-center h-11 pl-4 pr-4">
                <x-checkbox :trailing="true" wire:model.live="options.shows_full_titles">{{ __('Full Titles') }}</x-checkbox>
            </div>

            @if (in_array($libraryEmbed->kind, [\App\Enums\UserLibraryKind::Anime, \App\Enums\UserLibraryKind::Manga], true))
                <x-settings.separator />

                <div class="flex items-center h-11 pl-4 pr-4">
                    <x-checkbox :trailing="true" wire:model.live="options.shows_progress">{{ __('Progress') }}</x-checkbox>
                </div>
            @endif

            <x-settings.separator />

            <div class="flex items-center h-11 pl-4 pr-4">
                <x-checkbox :trailing="true" wire:model.live="options.shows_rating">{{ __('My Rating') }}</x-checkbox>
            </div>

            <x-settings.separator />

            <div class="flex items-center h-11 pl-4 pr-4">
                <x-checkbox :trailing="true" wire:model.live="options.has_automatic_height">{{ __('Automatic Height') }}</x-checkbox>
            </div>
        </x-settings.section>

        @if ($errorMessage = $errors->first('options.layout') ?: $errors->first('options.cell_style') ?: $errors->first('options.image_column_count') ?: $errors->first('options.shows_header') ?: $errors->first('options.shows_full_titles') ?: $errors->first('options.shows_progress') ?: $errors->first('options.shows_rating') ?: $errors->first('options.has_automatic_height'))
            <p class="pl-4 pr-4 text-sm text-red-600">{{ $errorMessage }}</p>
        @else
            <p class="pl-4 pr-4 text-sm text-secondary">{{ __('The embed scrolls within the height you give it. With Automatic Height, its code grows the embed to fit every title instead.') }}</p>
        @endif
    </div>

    <div class="flex flex-col gap-2">
        <x-settings.section :title="__('Appearance')">
            <div class="flex justify-center gap-4 pt-4 pb-4 pl-4 pr-4" @unless ($usesThemes) aria-disabled="true" @endunless>
                @foreach ([\App\Enums\ThemeSlot::LIGHT => __('Light'), \App\Enums\ThemeSlot::DARK => __('Dark')] as $themeSlot => $themeSlotTitle)
                    <div class="flex flex-col items-center" style="width: 100px">
                        <div @unless ($usesThemes) style="opacity: 0.5" @endunless>
                            <x-settings.theme-preview :colors="$libraryEmbed->themePreviewColors($themeSlot)" />
                        </div>

                        @if ($usesThemes)
                            <a
                                class="max-w-full mt-1.5 text-sm font-semibold leading-5 text-tint truncate hover:underline"
                                href="{{ route('profile.settings.theme', ['slot' => $themeSlot, 'embed' => $libraryEmbed->public_id]) }}"
                                wire:navigate
                            >{{ $libraryEmbed->themeName($themeSlot) }}</a>
                        @else
                            <span class="max-w-full mt-1.5 text-sm font-semibold leading-5 text-secondary truncate">{{ $libraryEmbed->themeName($themeSlot) }}</span>
                        @endif

                        <p class="w-full text-xs leading-tight text-center text-secondary truncate">{{ $themeSlotTitle }}</p>
                    </div>
                @endforeach
            </div>

            <x-settings.select-row :title="__('Appearance')" :value="__(\App\Enums\LibraryEmbedAppearance::getDescription($libraryEmbed->appearance))" wire:model.live="options.appearance">
                @foreach (\App\Enums\LibraryEmbedAppearance::asSelectArray() as $value => $appearance)
                    <option value="{{ $value }}">{{ __($appearance) }}</option>
                @endforeach
            </x-settings.select-row>

            <x-settings.separator />

            <div class="flex items-center h-11 pl-4 pr-4">
                <x-checkbox :trailing="true" wire:model.live="options.has_transparent_background">{{ __('Transparent Background') }}</x-checkbox>
            </div>
        </x-settings.section>

        @if ($errorMessage = $errors->first('options.appearance') ?: $errors->first('options.has_transparent_background'))
            <p class="pl-4 pr-4 text-sm text-red-600">{{ $errorMessage }}</p>
        @else
            <p class="pl-4 pr-4 text-sm text-secondary">{{ __('Choose any default theme for light and dark. Premium themes need Kurozora+.') }}</p>
        @endif

        <p class="pl-4 pr-4 text-sm text-secondary">
            {{ __('If your website switches between light and dark itself, switch the embed with it:') }}
            <code class="font-mono break-all">iframe.contentWindow.postMessage({ appearance: 'dark' }, '{{ url('/') }}')</code>
        </p>
    </div>

    <div class="flex flex-col gap-2">
        <x-settings.section :title="__('Websites')">
            @foreach ($allowedOrigins as $index => $allowedOrigin)
                <div class="flex items-center justify-between gap-3 h-11 pl-4 pr-4" wire:key="library-embed-website-{{ $allowedOrigin }}">
                    <span class="truncate">{{ $allowedOrigin }}</span>

                    <button
                        class="shrink-0 text-secondary hover:text-primary"
                        type="button"
                        title="{{ __('Remove') }}"
                        aria-label="{{ __('Remove') }}"
                        wire:click="removeWebsite({{ $index }})"
                    >
                        @svg('xmark', 'fill-current', ['width' => 12])
                    </button>
                </div>

                @if (!$loop->last || count($allowedOrigins) < \App\Models\LibraryEmbed::MAXIMUM_ALLOWED_ORIGINS)
                    <x-settings.separator />
                @endif
            @endforeach

            @if (count($allowedOrigins) < \App\Models\LibraryEmbed::MAXIMUM_ALLOWED_ORIGINS)
                <div class="flex items-center gap-3 h-11 pl-4 pr-4">
                    <input
                        class="flex-1 min-w-0 h-full bg-transparent border-0 focus:ring-0"
                        style="padding: 0;"
                        type="text"
                        inputmode="url"
                        autocapitalize="off"
                        autocomplete="off"
                        spellcheck="false"
                        placeholder="{{ __('Add Website') }}"
                        aria-label="{{ __('Add Website') }}"
                        wire:model="newWebsite"
                        wire:keydown.enter.prevent="addWebsite"
                    >

                    <button class="shrink-0 text-tint" type="button" wire:click="addWebsite" wire:loading.attr="disabled">{{ __('Add') }}</button>
                </div>
            @endif
        </x-settings.section>

        @error('newWebsite')
            <p class="pl-4 pr-4 text-sm text-red-600">{{ $message }}</p>
        @else
            @if (empty($allowedOrigins))
                <p class="pl-4 pr-4 text-sm text-secondary">{{ __('Add a website to show this embed on it.') }}</p>
            @else
                <p class="pl-4 pr-4 text-sm text-secondary">{{ __('This embed only appears on these websites.') }}</p>
            @endif
        @enderror
    </div>

    <x-settings.section>
        <button
            class="flex items-center w-full h-11 pl-4 pr-4 text-red-600 transition duration-150 ease-in-out hover:bg-tertiary"
            type="button"
            wire:click="deleteEmbed"
            wire:loading.attr="disabled"
        >{{ __('Remove Embed') }}</button>
    </x-settings.section>
</div>
