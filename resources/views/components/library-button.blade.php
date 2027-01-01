@props(['model', 'variant' => 'pill'])

@php
    $libraryStatuses = match ($model->getMorphClass()) {
        \App\Models\Anime::class, \App\Models\LiveAction::class => \App\Enums\UserLibraryStatus::asAnimeSelectArray(),
        \App\Models\Game::class => \App\Enums\UserLibraryStatus::asGameSelectArray(),
        \App\Models\Manga::class => \App\Enums\UserLibraryStatus::asMangaSelectArray(),
    };
    $kind = \App\Enums\SidebarPinKind::fromModel($model)->value;
    $libraryButton = [
        'type' => $model->getMorphClass(),
        'id' => $model->id,
        'slug' => $model->slug,
        'kind' => \App\Enums\UserLibraryKind::fromTitle($model),
        'status' => auth()->check() ? ($model->library->first()?->status ?? -1) : -1,
        'authenticated' => auth()->check(),
    ];
@endphp

<div
    x-data="libraryButton({{ Js::from($libraryButton) }})"
    x-on:library-updated.window="sync($event.detail)"
    x-on:local-library-changed.window="readLocal()"
    x-on:kurozora:library-changed.window="readSynced($event.detail)"
    x-on:user-actions-failed.window="busy = false"
    data-library-button="{{ $kind }}.{{ $model->slug }}"
    @if ($variant === 'card') data-card-action="page" @endif
>
    @if ($variant === 'card')
        <span x-show="status < 0" @if ($libraryButton['status'] >= 0) style="display: none;" @endif>@svg('plus', 'fill-current', ['width' => 12, 'height' => 12])</span>
        <span x-show="status >= 0" @if ($libraryButton['status'] < 0) style="display: none;" @endif>@svg('checkmark', 'fill-current', ['width' => 12, 'height' => 12])</span>
        {{ __('Library') }}

        <select class="absolute inset-0 w-full h-full opacity-0 cursor-pointer" aria-label="{{ __('Library') }}" x-model="status" x-on:change="update()" x-bind:disabled="busy">
            <x-library-button.options :statuses="$libraryStatuses" />
        </select>
    @else
        <x-select-button rounded="full" :border-enabled="false" chevronClass="w-4 h-4 btn-text-tinted sm:w-6 sm:h-6" class="pl-3 pr-5 pt-2 pb-2 bg-tint text-xs btn-text-tinted font-semibold hover:bg-tint-800 active:bg-tint focus:ring-0 sm:w-32 sm:pl-3 sm:pr-7" x-model="status" x-on:change="update()" x-bind:disabled="busy">
            <x-library-button.options :statuses="$libraryStatuses" />
        </x-select-button>
    @endif
</div>
