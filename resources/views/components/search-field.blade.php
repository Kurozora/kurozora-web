@props(['model' => null, 'placeholder', 'disabled' => false])

<div {{ $attributes->only('class')->merge(['class' => 'relative']) }}>
    <span class="absolute top-0 bottom-0 left-0 flex items-center pl-3 text-secondary pointer-events-none">
        @svg('magnifyingglass', 'fill-current', ['width' => 14])
    </span>

    <x-input
        class="w-full pl-9 pr-10 disabled:text-secondary disabled:cursor-default"
        type="search"
        autocomplete="off"
        placeholder="{{ $placeholder }}"
        aria-label="{{ $placeholder }}"
        :wire:model.live.debounce.300ms="$model"
        :disabled="$disabled"
        {{ $attributes->except('class') }}
    />

    @if ($model)
        <x-spinner class="absolute top-1/2 right-3 -translate-y-1/2" :width="18" wire:target="{{ $model }}" />
    @endif
</div>
