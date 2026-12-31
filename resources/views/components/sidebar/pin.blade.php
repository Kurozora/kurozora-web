@php
    use App\Enums\UserLibraryKind;
    use App\Enums\UserLibraryStatus;

    $icons = [
        UserLibraryKind::Anime . '.' . UserLibraryStatus::InProgress => 'play_fill',
        UserLibraryKind::Manga . '.' . UserLibraryStatus::InProgress => 'book',
        UserLibraryKind::Novel . '.' . UserLibraryStatus::InProgress => 'book_closed',
        UserLibraryKind::Game . '.' . UserLibraryStatus::InProgress => 'gamecontroller',
        UserLibraryKind::LiveAction . '.' . UserLibraryStatus::InProgress => 'play_fill',
        UserLibraryStatus::Planning => 'clock',
        UserLibraryStatus::Completed => 'checkmark',
        UserLibraryStatus::OnHold => 'pause_fill',
        UserLibraryStatus::Dropped => 'xmark',
        UserLibraryStatus::Interested => 'star_fill',
        UserLibraryStatus::Ignored => 'nosign',
    ];
    $artworkShapes = [
        'poster' => ['style' => 'width: 1.4rem; height: 2rem;', 'corners' => 'rounded-xs'],
        'icon' => ['size' => 'w-7 h-7', 'corners' => 'rounded-md'],
        'circle' => ['size' => 'w-7 h-7', 'corners' => 'rounded-full'],
        'music' => ['size' => 'w-7 h-7', 'corners' => 'rounded-sm'],
        'episode' => ['size' => 'w-8 aspect-video', 'corners' => 'rounded-xs'],
        'category' => ['size' => 'w-7 h-7', 'corners' => 'rounded-sm'],
    ];
@endphp

<x-sidebar-nav-link href="#" style="-webkit-touch-callout: none;" draggable="true" data-sidebar-pin>
    <span class="flex items-center justify-center shrink-0 w-8 h-6">
        @foreach ($artworkShapes as $shape => $artwork)
            <span class="relative shrink-0 overflow-hidden {{ $artwork['size'] ?? '' }} {{ $artwork['corners'] }}" style="{{ $artwork['style'] ?? '' }}" hidden data-sidebar-pin-artwork="{{ $shape }}">
                <img class="w-full h-full object-cover" alt="" draggable="false" data-sidebar-pin-image />

                <div class="absolute top-0 left-0 h-full w-full border border-solid border-black/20 {{ $artwork['corners'] }}"></div>
            </span>
        @endforeach

        <x-book-cover style="width: 1.4rem; height: 2rem;" hidden data-sidebar-pin-artwork="book">
            <img class="w-full h-full object-cover" alt="" draggable="false" data-sidebar-pin-image />
        </x-book-cover>

        <x-film-cover style="width: 1.4rem; height: 2rem;" hidden data-sidebar-pin-artwork="film">
            <img class="w-full h-full object-cover" alt="" draggable="false" data-sidebar-pin-image />
        </x-film-cover>

        <span class="relative shrink-0 w-7 h-7 rounded-sm overflow-hidden" hidden data-sidebar-pin-artwork="recap">
            <x-recap-artwork />

            <div class="absolute top-0 left-0 h-full w-full border border-solid border-black/20 rounded-sm"></div>
        </span>

        @foreach ($icons as $key => $icon)
            <span hidden data-sidebar-pin-icon="{{ $key }}">
                @svg($icon, 'fill-current', ['width' => '18'])
            </span>
        @endforeach
    </span>

    <span class="truncate" data-sidebar-pin-title></span>

    <span class="ml-auto pl-2 text-xs tabular-nums transition-opacity duration-200 opacity-0" data-sidebar-count></span>
</x-sidebar-nav-link>
