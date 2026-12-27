@props(['name', 'title', 'titleExpression' => null, 'backWhen' => null, 'backAction' => null])

<div
    {{ $attributes->merge(['class' => 'fixed inset-0 flex flex-col items-center z-999']) }}
    style="display: none;"
    x-show="dialog === '{{ $name }}'"
    x-trap="dialog === '{{ $name }}'"
    data-composer-dialog
    role="dialog"
    aria-modal="true"
    aria-label="{{ $title }}"
>
    <div class="absolute inset-0 bg-black opacity-75" x-on:click="closeDialog()"></div>

    <div class="relative flex flex-col w-full bg-primary shadow-xl overflow-hidden" data-composer-dialog-panel>
        <header class="relative flex items-center justify-center shrink-0 h-14">
            @if ($backWhen)
                <x-circle-button type="button" class="absolute left-0 ml-4" title="{{ __('Back') }}" aria-label="{{ __('Back') }}" x-show="{{ $backWhen }}" x-on:click="{{ $backAction }}">
                    @svg('chevron_backward', 'fill-current', ['width' => '14'])
                </x-circle-button>
            @endif

            <h2 class="font-semibold" @if ($titleExpression) x-text="{{ $titleExpression }}" @endif>{{ $title }}</h2>

            <x-circle-button type="button" class="absolute right-0 mr-4" title="{{ __('Close') }}" aria-label="{{ __('Close') }}" x-on:click="closeDialog()">
                @svg('xmark', 'fill-current', ['width' => '14'])
            </x-circle-button>
        </header>

        {{ $slot }}
    </div>
</div>
