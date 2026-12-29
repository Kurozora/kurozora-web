@props(['user', 'kind', 'property', 'deleteAction', 'image' => null, 'label'])

@php
    $shapeClass = $kind === 'profile' ? 'rounded-full' : '';
@endphp

<div
    {{ $attributes->merge(['class' => 'relative']) }}
    x-data="imageField({{ Js::from(['kind' => $kind, 'property' => $property, 'deleteAction' => $deleteAction]) }})"
    x-on:image-picked.window="receive($event.detail)"
    x-on:refresh-{{ $kind }}-image.window="preview = null"
    data-image="{{ $image }}"
    data-profile-image="{{ $user->getFirstMediaFullUrl(\App\Enums\MediaCollection::Profile()) }}"
    data-name="{{ $user->username }}"
>
    <div class="relative w-full h-full overflow-hidden {{ $shapeClass }}">
        {{ $slot }}

        <template x-if="preview">
            <img class="absolute inset-0 w-full h-full object-cover" x-bind:src="preview" alt="{{ __('Preview') }}">
        </template>
    </div>

    <button class="absolute inset-0 w-full h-full cursor-pointer {{ $shapeClass }}" type="button" title="{{ $label }}" aria-label="{{ $label }}" x-on:click="choose()">
        <span class="absolute flex items-center justify-center w-6 h-6 bg-blur backdrop-blur-sm border border-primary rounded-full shadow-md text-primary" style="{{ $kind === 'profile' ? 'top: 0; right: 0;' : 'top: 0.5rem; right: 0.5rem;' }}">
            @svg('pencil', 'fill-current', ['width' => 12])
        </span>
    </button>
</div>
