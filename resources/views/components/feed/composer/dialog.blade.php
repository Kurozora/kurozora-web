@props(['name', 'title', 'titleExpression' => null, 'backWhen' => null, 'backAction' => null])

<div
    {{ $attributes->merge(['class' => 'absolute flex flex-col bg-primary border border-primary rounded-2xl shadow-xl overflow-y-auto z-9']) }}
    style="display: none;"
    x-init="followDialog($el)"
    x-show="dialog === '{{ $name }}'"
    x-trap="dialog === '{{ $name }}'"
    data-composer-dialog="{{ $name }}"
    role="dialog"
    aria-label="{{ $title }}"
>
    <header class="flex items-center gap-2 shrink-0 pt-4 pr-4 pb-2 pl-4" @if ($backWhen) style="min-height: 3.5rem" @endif>
        @if ($backWhen)
            <x-circle-button type="button" title="{{ __('Back') }}" aria-label="{{ __('Back') }}" x-show="{{ $backWhen }}" x-on:click="{{ $backAction }}">
                @svg('chevron_backward', 'fill-current', ['width' => '14'])
            </x-circle-button>
        @endif

        <h2 class="text-sm font-semibold text-secondary" @if ($titleExpression) x-text="{{ $titleExpression }}" @endif>{{ $title }}</h2>
    </header>

    {{ $slot }}
</div>
