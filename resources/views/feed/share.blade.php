{{-- The panel puts the title in script and in links as is, so it's encoded here. --}}
<x-lockups.share-lockup
    :link="route('feed.details', $feedMessage)"
    :title="rawurlencode(Str::limit($feedMessage->content, 100) . ' - ' . $feedMessage->user->username)"
    :image-url="null"
    type="feed-message"
/>
