@props(['model', 'color' => 'glass', 'size' => 'md', 'isInline' => false])

@php
    $pinService = app(\App\Services\SidebarPinService::class);
@endphp

<div @class(['shrink-0' => $isInline, 'absolute top-0 right-0 mt-4 mr-4' => !$isInline])>
    <x-circle-button
        type="button"
        :color="$color"
        :size="$size"
        :title="__('More')"
        :aria-label="__('More')"
        aria-haspopup="menu"
        aria-expanded="false"
        :attributes="$attributes->merge($pinService->menuAttributes($model))"
        data-catalog-more
        :data-catalog-image="$pinService->imageURL($model) ?? ''"
        :data-catalog-url="$pinService->url($model)"
    >
        @svg('ellipsis', 'fill-current', ['width' => '28'])
    </x-circle-button>
</div>
