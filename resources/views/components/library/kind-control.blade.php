@props(['urls', 'kind'])

@php
    use App\Enums\UserLibraryKind;

    $titles = [
        UserLibraryKind::Anime => __('Anime'),
        UserLibraryKind::Manga => __('Manga'),
        UserLibraryKind::Novel => __('Novels'),
        UserLibraryKind::Game => __('Games'),
        UserLibraryKind::LiveAction => __('Live Action'),
    ];
@endphp

<div {{ $attributes->class(['flex justify-center pt-2']) }}>
    <x-segmented-control
        class="w-full max-w-lg"
        variant="secondary"
        :label="__('Library')"
        :options="collect($titles)->intersectByKeys($urls)->mapWithKeys(fn (string $title, int $linkKind) => [$urls[$linkKind] => $title])"
        :selected="$urls[$kind] ?? null"
        data-segment-links
    />

    <script>
        (() => {
            const track = document.currentScript.previousElementSibling;
            const selected = track.querySelector('[aria-checked="true"]');
            const reveal = () => track.scrollLeft = selected.offsetLeft - track.offsetLeft - (track.clientWidth - selected.offsetWidth) / 2;

            if (selected) {
                reveal();
                document.fonts.ready.then(reveal);
            }
        })();
    </script>
</div>
