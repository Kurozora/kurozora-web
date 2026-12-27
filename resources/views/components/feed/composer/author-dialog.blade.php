@props(['authors'])

<x-feed.composer.dialog name="author" :title="__('Post As')">
    <div class="pb-2" role="radiogroup" aria-label="{{ __('Post As') }}">
        @foreach ($authors as $author)
            <button
                type="button"
                class="flex items-center gap-3 w-full pt-2 pr-4 pb-2 pl-4 text-left hover:bg-tertiary"
                role="radio"
                x-bind:aria-checked="author === {{ Js::from($author->slug) }}"
                x-on:click="switchAuthor({{ Js::from($author->slug) }})"
            >
                <x-user.avatar class="w-10" :user="$author" />

                <span class="flex flex-col grow min-w-0">
                    <span class="font-semibold truncate">{{ $author->username }}</span>
                    <span class="text-sm text-secondary truncate">{{ '@' . $author->slug }}</span>
                </span>

                <span class="w-4 shrink-0 text-tint">
                    <span x-bind:class="{ 'invisible': author !== {{ Js::from($author->slug) }} }">
                        @svg('checkmark', 'fill-current', ['width' => '16', 'aria-hidden' => 'true'])
                    </span>
                </span>
            </button>
        @endforeach
    </div>
</x-feed.composer.dialog>
