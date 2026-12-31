@props(['statuses'])

<div class="absolute inset-0 rounded-full border border-primary bg-blur backdrop-blur-sm shadow-lg pointer-events-auto" data-library-editing data-library-action-bar>
    <div class="flex items-center gap-4 h-full pr-2 pl-2" data-library-actions>
        <x-dropdown id="library-move-menu" width="48" :overflow="false" :auto-placement="true">
            <x-slot:trigger>
                <x-square-button title="{{ __('Move to') }}" aria-label="{{ __('Move to') }}" aria-haspopup="menu" class="disabled:opacity-50" data-library-needs-selection disabled>
                    @svg('folder', 'fill-current', ['width' => '28'])
                </x-square-button>
            </x-slot:trigger>

            <x-slot:content>
                <div class="p-1" role="menu" aria-label="{{ __('Move to') }}">
                    <p class="pl-2 pr-2 pt-1.5 pb-1 text-xs text-secondary">{{ __('Move to') }}</p>

                    @foreach ($statuses as $status => $title)
                        <x-menu.item role="menuitem" data-library-move="{{ $status }}">{{ __($title) }}</x-menu.item>
                    @endforeach
                </div>
            </x-slot:content>
        </x-dropdown>

        <p
            class="font-bold text-center"
            style="min-width: 8rem;"
            aria-live="polite"
            data-library-count
            data-empty-label="{{ __('Select Items') }}"
            data-count-label="{{ __(':x Selected', ['x' => '__count__']) }}"
        >{{ __('Select Items') }}</p>

        <x-dropdown id="library-delete-menu" width="64" :overflow="false" :auto-placement="true">
            <x-slot:trigger>
                <x-square-button title="{{ __('Delete') }}" aria-label="{{ __('Delete') }}" aria-haspopup="menu" class="disabled:opacity-50" data-library-needs-selection disabled>
                    <span class="text-red-500">@svg('trash', 'fill-current', ['width' => '28'])</span>
                </x-square-button>
            </x-slot:trigger>

            <x-slot:content>
                <div class="p-1" role="menu" aria-label="{{ __('Delete') }}">
                    <p
                        class="pl-2 pr-2 pt-1.5 pb-1 text-xs text-secondary"
                        data-library-delete-label
                        data-one-label="{{ __('This item will be deleted from your library.') }}"
                        data-many-label="{{ __('These items will be deleted from your library.') }}"
                    ></p>

                    <x-menu.item class="text-red-500" role="menuitem" icon="trash" data-library-delete>
                        <span
                            data-library-delete-label
                            data-one-label="{{ __('Delete Item') }}"
                            data-many-label="{{ __('Delete :x Items', ['x' => '__count__']) }}"
                        ></span>
                    </x-menu.item>
                </div>
            </x-slot:content>
        </x-dropdown>
    </div>
</div>
