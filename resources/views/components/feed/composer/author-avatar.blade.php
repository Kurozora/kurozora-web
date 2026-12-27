@props(['authors'])

@forelse ($authors as $author)
    <span class="block" x-show="author === {{ Js::from($author->slug) }}" @unless ($loop->first) style="display: none;" @endunless>
        <x-user.avatar class="w-12 h-12" :user="$author" />
    </span>
@empty
    <x-user.avatar class="w-12 h-12" />
@endforelse
