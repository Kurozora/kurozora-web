<x-dialog-modal id="turn-off-schedule" maxWidth="md">
    <x-slot:title>
        <span
            data-turn-off-schedule-title
            data-dynamic="{{ __('Turn Off Dynamic?') }}"
            data-automatic="{{ __('Turn Off Automatic?') }}"
        ></span>
    </x-slot:title>

    <x-slot:content>
        <div class="pt-4 pb-4 pl-4 pr-4">
            <p
                data-turn-off-schedule-message
                data-dynamic="{{ __(':x will be your theme all day and night, instead of changing with the sun.') }}"
                data-automatic="{{ __(':x will be your theme all day and night, instead of switching between your Light and Dark themes.') }}"
            ></p>
        </div>
    </x-slot:content>

    <x-slot:footer>
        <x-outlined-button data-turn-off-schedule-cancel>
            {{ __('Cancel') }}
        </x-outlined-button>

        <x-button class="ml-2" type="button" data-turn-off-schedule-confirm>
            {{ __('Turn Off') }}
        </x-button>
    </x-slot:footer>
</x-dialog-modal>
