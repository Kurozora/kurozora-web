@props(['kind'])

<div class="sticky top-0 z-40" style="height: 0;" data-library-editing>
    <div class="pt-4 xl:safe-area-inset">
        <div class="flex items-center justify-between pl-4 pr-4" style="height: 56px;">
            <x-outlined-button
                type="button"
                :uppercase-enabled="false"
                data-library-select-all
                data-select-label="{{ __('Select All') }}"
                data-deselect-label="{{ __('Deselect All') }}"
                disabled
            >{{ __('Select All') }}</x-outlined-button>

            <div class="flex items-center space-x-1">
                <x-dropdown id="library-selection-menu" width="48" :overflow="false" :auto-placement="true">
                    <x-slot:trigger>
                        <x-square-button title="{{ __('More') }}" aria-label="{{ __('More') }}" aria-haspopup="menu" class="disabled:opacity-50" data-library-needs-selection disabled>
                            @svg('ellipsis_circle', 'fill-current', ['width' => '28'])
                        </x-square-button>
                    </x-slot:trigger>

                    <x-slot:content>
                        <div class="p-1" role="menu" aria-label="{{ __('More') }}">
                            <x-menu.item role="menuitem" icon="heart" data-library-batch="favorite" data-library-when="true">{{ __('Favorite') }}</x-menu.item>
                            <x-menu.item role="menuitem" icon="heart_slash" data-library-batch="favorite" data-library-when="false" hidden>{{ __('Unfavorite') }}</x-menu.item>

                            @if (\App\Enums\LibraryColumn::Reminder()->isApplicable($kind))
                                <x-menu.item role="menuitem" icon="bell" data-library-batch="reminder" data-library-when="true">{{ __('Remind Me') }}</x-menu.item>
                                <x-menu.item role="menuitem" icon="bell_slash" data-library-batch="reminder" data-library-when="false" hidden>{{ __('Stop Reminding') }}</x-menu.item>
                            @endif

                            <x-menu.item role="menuitem" icon="eye_slash" data-library-batch="hidden" data-library-when="true">{{ __('Hide') }}</x-menu.item>
                            <x-menu.item role="menuitem" icon="eye" data-library-batch="hidden" data-library-when="false" hidden>{{ __('Reveal') }}</x-menu.item>
                        </div>
                    </x-slot:content>
                </x-dropdown>

                <x-square-button title="{{ __('Cancel') }}" aria-label="{{ __('Cancel') }}" data-library-cancel>
                    @svg('xmark', 'fill-current', ['width' => '20'])
                </x-square-button>
            </div>
        </div>
    </div>
</div>
