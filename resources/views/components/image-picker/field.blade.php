@props(['user', 'kind', 'property', 'removal', 'decorationProperty', 'decorations' => [], 'image' => null, 'label', 'removeLabel', 'decorationLabel', 'removeDecorationLabel'])

@php
    $isProfile = $kind === 'profile';
    $shapeClass = $isProfile ? 'rounded-full' : '';
@endphp

<div
    {{ $attributes->merge(['class' => 'relative']) }}
    x-data="imageField({{ Js::from(['kind' => $kind, 'property' => $property, 'removal' => $removal, 'decorationProperty' => $decorationProperty, 'decorations' => (object) $decorations]) }})"
    x-on:image-picked.window="receive($event.detail)"
    x-on:choose-profile-decoration.window="if ($event.detail.kind === '{{ $kind }}') chooseDecoration()"
    x-on:profile-decoration-picked.window="if ($event.detail.kind === '{{ $kind }}') decorate($event.detail.slug)"
    x-on:refresh-{{ $kind }}-image.window="refresh()"
    data-image-kind="{{ $kind }}"
    data-image="{{ $image }}"
    data-placeholder="{{ $isProfile ? $user->getFallbackMediaUrl(\App\Enums\MediaCollection::Profile) : '' }}"
    data-profile-image="{{ $user->getFirstMediaFullUrl(\App\Enums\MediaCollection::Profile()) }}"
    data-name="{{ $user->username }}"
>
    <div class="relative w-full h-full overflow-hidden {{ $shapeClass }}">
        {{ $slot }}

        <template x-if="isRemoved && ! preview">
            @if ($isProfile)
                <img class="absolute inset-0 w-full h-full object-cover" x-bind:src="shownImage" alt="">
            @else
                <div class="absolute inset-0 bg-tint"></div>
            @endif
        </template>

        <template x-if="preview">
            <img class="absolute inset-0 w-full h-full object-cover" x-bind:src="preview" alt="{{ __('Preview') }}">
        </template>
    </div>

    <template x-if="decoration">
        <div class="absolute inset-0 pointer-events-none {{ $isProfile ? '' : 'overflow-hidden' }}">
            @if ($isProfile)
                <x-user.decoration expression="decoration" :animated="true" />
            @else
                <x-user.banner-decoration expression="decoration" />
            @endif
        </div>
    </template>

    <button
        class="absolute inset-0 w-full h-full cursor-pointer {{ $shapeClass }}"
        type="button"
        title="{{ $label }}"
        aria-label="{{ $label }}"
        aria-haspopup="menu"
        aria-expanded="false"
        x-on:click="toggleMenu()"
    >
        <span class="absolute flex items-center justify-center w-6 h-6 bg-blur backdrop-blur-sm border border-primary rounded-full shadow-md text-primary" style="{{ $isProfile ? 'top: 0; right: 0;' : 'top: 0.5rem; right: 0.5rem;' }}">
            @svg('pencil', 'fill-current', ['width' => 12])
        </span>
    </button>

    <x-menu.panel class="absolute" :label="$label" data-image-menu>
        <x-menu.item role="menuitem" icon="photo_on_rectangle_angled" x-on:click="choose(); $dispatch('close')">{{ $label }}</x-menu.item>

        <x-menu.item role="menuitem" icon="star" x-on:click="chooseDecoration(); $dispatch('close')">{{ $decorationLabel }}</x-menu.item>

        <x-menu.section x-show="currentImage || decoration">
            <x-menu.item class="text-red-500" role="menuitem" icon="trash" x-show="currentImage" x-on:click="remove(); $dispatch('close')">{{ $removeLabel }}</x-menu.item>

            <x-menu.item class="text-red-500" role="menuitem" icon="trash" x-show="decoration" x-on:click="decorate(null); $dispatch('close')">{{ $removeDecorationLabel }}</x-menu.item>
        </x-menu.section>
    </x-menu.panel>
</div>
