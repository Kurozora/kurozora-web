{{-- The panel puts the title in script and in links as is, so it's encoded here. --}}
<x-lockups.share-lockup
    :link="route('feed.details', $post)"
    :title="rawurlencode(Str::limit($post->content, 100) . ' - ' . $post->user->username)"
    :image-url="null"
    type="post"
/>
