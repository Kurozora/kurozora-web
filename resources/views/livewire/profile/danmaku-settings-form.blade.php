<div class="flex flex-col gap-2">
    <x-settings.section :title="__('Danmaku')">
        @foreach ([
            ['property' => 'size', 'label' => __('Size'), 'min' => 50, 'max' => 200],
            ['property' => 'speed', 'label' => __('Speed'), 'min' => 50, 'max' => 200],
            ['property' => 'opacity', 'label' => __('Opacity'), 'min' => 20, 'max' => 100],
        ] as $slider)
            @if (!$loop->first)
                <x-settings.separator />
            @endif

            <label class="flex items-center gap-3 h-11 pl-4 pr-4" x-data="{ percent: {{ (int) $this->{$slider['property']} }} }">
                <span class="flex-1 min-w-0 truncate">{{ $slider['label'] }}</span>

                <input
                    class="w-32 cursor-pointer"
                    style="accent-color: var(--tint-color);"
                    type="range"
                    min="{{ $slider['min'] }}"
                    max="{{ $slider['max'] }}"
                    step="10"
                    wire:model.live.change="{{ $slider['property'] }}"
                    x-on:input="percent = $event.target.value"
                />

                <span class="w-10 text-right text-tint" x-text="percent + '%'">{{ $this->{$slider['property']} }}%</span>
            </label>
        @endforeach
    </x-settings.section>

    <p class="pl-4 pr-4 text-sm text-secondary">{{ __('The comments that cross an episode as you watch.') }}</p>
</div>
