@props(['field' => null, 'label', 'help' => null, 'for' => null, 'isChanged' => false, 'isStacked' => false, 'hasWideControl' => false, 'needsReview' => false])

<div {{ $attributes->merge(['class' => 'ml-4 mr-4 [&+&]:border-t [&+&]:border-primary']) }}>
    <div @class([
        'flex flex-col gap-1.5 pt-3 pb-3' => $isStacked,
        'flex flex-col justify-center gap-1 min-h-11 pt-1.5 pb-1.5' => !$isStacked,
    ])>
        <div @class(['flex gap-3', 'items-center' => !$hasWideControl, 'flex-col items-start sm:flex-row sm:items-center' => $hasWideControl])>
            <div class="flex flex-1 flex-wrap items-center gap-x-2 min-w-0">
                <label
                    @class(['min-w-0 break-words', 'text-xs text-secondary' => $isStacked])
                    @if ($for) for="{{ $for }}" @endif
                >{{ $label }}</label>

                @if ($needsReview)
                    <span class="shrink-0 text-xs text-secondary">{{ __('Needs Review') }}</span>
                @endif

                @if ($field !== null)
                    <button type="button" @class(['shrink-0 text-xs text-tint cursor-pointer hover:underline', 'invisible' => !$isChanged]) wire:click="undo('{{ $field }}')">{{ __('Undo') }}</button>
                @endif
            </div>

            @unless ($isStacked)
                {{ $slot }}
            @endunless
        </div>

        @if ($isStacked)
            {{ $slot }}
        @endif

        @if ($help)
            <p class="text-xs text-secondary whitespace-pre-line">{{ $help }}</p>
        @endif

        @if ($field !== null)
            <x-input-error for="values.{{ $field }}" />
        @endif
    </div>
</div>
