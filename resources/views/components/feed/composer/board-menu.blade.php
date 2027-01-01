@php($icons = [
    \App\Enums\PostBoardKind::TierList => 'align_horizontal_left_fill',
    \App\Enums\PostBoardKind::Grid => 'square_grid_3x3_fill',
    \App\Enums\PostBoardKind::TopTen => 'list_number',
    \App\Enums\PostBoardKind::Challenge => 'rectangle_grid_3x2_fill',
])

<x-feed.composer.menu name="board" :title="__('Tier Lists and Grids')">
    @foreach ($icons as $value => $icon)
        @php($kind = \App\Enums\PostBoardKind::fromValue($value))

        <x-menu.item role="menuitem" :icon="$icon" :subtitle="$kind->summary()" x-on:click="startBoard({{ $value }})">{{ $kind->title() }}</x-menu.item>
    @endforeach
</x-feed.composer.menu>
