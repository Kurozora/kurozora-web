@props(['textDiff' => null, 'oldValue' => null, 'newValue' => null, 'isRemoval' => false, 'oldImages' => [], 'newImages' => []])

<dd {{ $attributes->merge(['class' => 'flex flex-col gap-1 mt-1 text-sm']) }} style="word-break: break-word;">
    @foreach ([[$oldImages, true], [$newImages, false]] as [$images, $isOld])
        @if (!empty($images))
            <div class="flex flex-wrap gap-2">
                @foreach ($images as $imageUrl)
                    <span @class(['relative overflow-hidden bg-tertiary rounded-md', 'opacity-50' => $isOld])>
                        <img class="h-24 w-auto" src="{{ $imageUrl }}" alt="" loading="lazy">
                        <span class="absolute inset-0 border border-solid border-black/20 rounded-md"></span>
                    </span>
                @endforeach
            </div>
        @endif
    @endforeach

    @if ($textDiff !== null)
        <p class="whitespace-pre-line [&_del]:text-secondary [&_ins]:text-tint">{{ $textDiff }}</p>
    @else
        @if ($oldValue !== null)
            <p class="text-secondary line-through whitespace-pre-line">{{ $oldValue }}</p>
        @endif

        @if ($newValue !== null)
            <p class="whitespace-pre-line">{{ $newValue }}</p>
        @elseif (!$isRemoval && empty($newImages))
            <p class="text-secondary">{{ __('None') }}</p>
        @endif
    @endif
</dd>
