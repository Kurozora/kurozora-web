@props(['libraryEmbed', 'titles', 'userRatings', 'watchedEpisodeCounts'])

@foreach ($titles as $trackable)
    <x-lockups.library-embed-lockup
        :model="$trackable"
        :kind="$libraryEmbed->kind"
        :href="$libraryEmbed->titleUrl($trackable)"
        :cell-style="$libraryEmbed->cell_style ?? \App\Enums\LibraryCellStyle::List"
        :layout="$libraryEmbed->layout"
        :information="$libraryEmbed->information($trackable, $watchedEpisodeCounts)"
        :user-rating="$userRatings->get($trackable->id)"
        :full-title="$libraryEmbed->shows_full_titles"
    />
@endforeach
