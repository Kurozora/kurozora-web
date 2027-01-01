<x-settings-layout active="library" :page-title="__('Library')" header-image="rectangle.stack.fill" :header-description="__('Customize how your library is organized by setting the default sort order for each tracking status and media type.')">
    <div class="xl:safe-area-inset" data-library-settings>
        <div class="flex flex-col gap-6 pl-4 pr-4">
            @auth
                <x-settings.section>
                    <x-settings.row :href="route('profile.settings.library.tracking')" :title="__('Tracking')" image="session" />

                    <x-settings.row :href="route('profile.settings.library.import')" :title="__('Import Library')" image="library.arrow.down.document" :separated="true" />

                    <x-settings.row :href="route('profile.settings.library.delete')" :title="__('Delete Library')" image="library.trash" :separated="true" />
                </x-settings.section>
            @endauth

            <div class="flex flex-col gap-2">
                <x-settings.section :title="__('Sync')">
                    <p class="flex items-center h-11 pl-4 pr-4" data-library-sync-date>@guest{{ __('Never synced') }}@endguest</p>

                    @auth
                        <x-settings.row class="text-tint disabled:opacity-50" :title="__('Sync now')" :navigates="false" :separated="true" data-library-sync-now>
                            <x-slot:accessory>
                                <span class="shrink-0 text-secondary" data-library-sync-detail></span>
                            </x-slot:accessory>
                        </x-settings.row>
                    @else
                        <x-settings.row class="text-tint" :href="route('sign-in')" :title="__('Sync now')" :navigates="false" :separated="true" wire:navigate />
                    @endauth
                </x-settings.section>

                <p class="pl-4 pr-4 text-sm text-secondary">{{ __(':x syncs your library automatically in the background. Use Sync now to fetch changes immediately.', ['x' => config('app.name')]) }}</p>
            </div>

            <x-settings.section :title="__('Default Sorting')">
                <div class="pt-2 pb-2 pl-4 pr-4">
                    <x-segmented-control
                        :label="__('Library Type')"
                        :options="collect($libraryKinds)->map(fn (array $libraryKind) => $libraryKind['title'])"
                        :selected="array_key_first($libraryKinds)"
                        data-library-kind
                    />
                </div>

                @foreach ($libraryKinds as $libraryKind => $libraryKindDetails)
                    <div data-library-kind-statuses="{{ $libraryKind }}" @unless ($loop->first) hidden @endunless>
                        @foreach ($libraryKindDetails['statuses'] as $status => $statusTitle)
                            @unless ($loop->first)
                                <x-settings.separator />
                            @endunless

                            <div class="flex items-center justify-between gap-3 h-11 pl-4 pr-4">
                                <span class="truncate">{{ __($statusTitle) }}</span>

                                <span class="relative shrink-0">
                                    <span class="text-tint" data-library-sort-value>{{ __('Default') }}</span>

                                    <select class="absolute inset-0 w-full h-full opacity-0 cursor-pointer" aria-label="{{ __($statusTitle) }}" data-library-sort-kind="{{ $libraryKind }}" data-library-sort-status="{{ $status }}">
                                        <option value="">{{ __('Default') }}</option>

                                        @foreach ($libraryKindDetails['orders'] as $field => $order)
                                            <optgroup label="{{ $order['title'] }}">
                                                @foreach ($order['options'] as $optionTitle => $direction)
                                                    @if ($direction !== null)
                                                        <option value="{{ $field }}:{{ $direction }}">{{ __($optionTitle) }}</option>
                                                    @endif
                                                @endforeach
                                            </optgroup>
                                        @endforeach
                                    </select>
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endforeach
            </x-settings.section>

            @auth
                <livewire:profile.manage-library-embeds-form />
            @endauth
        </div>
    </div>
</x-settings-layout>
