@props(['textDiff' => null, 'oldValue' => null, 'newValue' => null])

<dd {{ $attributes->merge(['class' => 'flex flex-col gap-1 mt-1 text-sm']) }} style="word-break: break-word;">
    @if ($textDiff !== null)
        <p class="whitespace-pre-line [&_del]:text-secondary [&_ins]:text-tint">{{ $textDiff }}</p>
    @else
        @if ($oldValue !== null)
            <p class="text-secondary line-through whitespace-pre-line">{{ $oldValue }}</p>
        @endif

        @if ($newValue !== null)
            <p class="whitespace-pre-line">{{ $newValue }}</p>
        @else
            <p class="text-secondary">{{ __('None') }}</p>
        @endif
    @endif
</dd>
