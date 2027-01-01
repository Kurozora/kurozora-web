@props(['name', 'title', 'titleExpression' => null, 'backWhen' => null, 'backAction' => null, 'maxWidth' => null, 'height' => '27rem'])

<x-dialog-modal
    :id="'composer-' . $name . '-' . app('livewire')->current()?->getId()"
    :max-width="$maxWidth"
    :is-popover="true"
    anchor="dialogAnchor"
    aria-label="{{ $title }}"
    data-composer-dialog="{{ $name }}"
    x-effect="show = dialog === '{{ $name }}'"
    x-init="$watch('show', (isShown) => isShown || onDialogClosed('{{ $name }}'))"
    {{ $attributes }}
>
    <x-slot:title>
        <span class="block text-center line-clamp-2" @if ($titleExpression) x-text="{{ $titleExpression }}" @endif>{{ $title }}</span>
    </x-slot:title>

    <x-slot:leadingItems>
        <div class="w-9 h-9">
            @if ($backWhen)
                <x-circle-button type="button" size="lg" title="{{ __('Back') }}" aria-label="{{ __('Back') }}" style="display: none;" x-show="{{ $backWhen }}" x-on:click="{{ $backAction }}">
                    @svg('chevron_backward', 'fill-current', ['width' => '14'])
                </x-circle-button>
            @endif

            <span class="sm:hidden">
                <x-circle-button type="button" size="lg" title="{{ __('Close') }}" aria-label="{{ __('Close') }}" x-show="{{ $backWhen ? '!(' . $backWhen . ')' : 'true' }}" x-on:click="closeDialog()">
                    @svg('xmark', 'fill-current', ['width' => '12'])
                </x-circle-button>
            </span>
        </div>
    </x-slot:leadingItems>

    <x-slot:trailingItems>
        <div class="w-9 h-9">{{ $trailingItems ?? '' }}</div>
    </x-slot:trailingItems>

    @isset($accessory)
        <x-slot:accessory>{{ $accessory }}</x-slot:accessory>
    @endisset

    <x-slot:content>
        <div class="relative" @if ($height) style="min-height: {{ $height }};" @endif>{{ $slot }}</div>
    </x-slot:content>

    @isset($footer)
        <x-slot:footer>{{ $footer }}</x-slot:footer>
    @endisset
</x-dialog-modal>
