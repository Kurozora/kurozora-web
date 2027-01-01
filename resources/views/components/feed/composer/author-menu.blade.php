@props(['authors'])

<x-feed.composer.menu name="author" :title="__('Post As')" x-on:contextmenu.prevent>
    @foreach ($authors as $author)
        <x-menu.item role="menuitemradio" x-bind:aria-checked="author === {{ Js::from($author->slug) }}" x-on:click="switchAuthor({{ Js::from($author->slug) }})">
            <span class="flex items-center gap-2">
                <x-user.avatar class="w-6 pointer-events-none" :user="$author" />

                <span class="flex flex-col grow min-w-0">
                    <span class="font-semibold">{{ $author->username }}</span>
                    <span style="font-size: 0.625rem; line-height: 0.875rem; opacity: 0.7;">{{ '@' . $author->slug }}</span>
                </span>

                <span class="shrink-0" x-bind:class="{ 'invisible': author !== {{ Js::from($author->slug) }} }">
                    @svg('checkmark', 'fill-current', ['width' => 12])
                </span>
            </span>
        </x-menu.item>
    @endforeach
</x-feed.composer.menu>
