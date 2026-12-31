@php
    $twitterUsername = config('social.twitter.username');
    $services = [
        ['brand' => 'whatsapp', 'title' => 'WhatsApp', 'link' => 'https://api.whatsapp.com/send/?text={title}%20{url}&type=custom_url&app_absent=0'],
        ['brand' => 'twitter', 'title' => 'Twitter', 'link' => 'https://twitter.com/intent/tweet?url={url}&text={title}&via=' . $twitterUsername . '&related=' . $twitterUsername . '&hashtags=' . config('app.name') . ',' . $twitterUsername . ',anime'],
        ['brand' => 'bluesky', 'title' => 'Bluesky', 'link' => 'https://bsky.app/intent/compose?text={title}%20{url}'],
        ['brand' => 'mail', 'title' => __('E-mail'), 'link' => 'mailto:?subject={title}&body={url}'],
        ['brand' => 'telegram', 'title' => 'Telegram', 'link' => 'https://t.me/share/url?url={url}&text={title}'],
        ['brand' => 'reddit', 'title' => 'Reddit', 'link' => 'https://www.reddit.com/submit?url={url}&title={title}'],
        ['brand' => 'kakaotalk', 'title' => 'KakaoTalk', 'link' => 'https://story.kakao.com/share?url={url}&feature=share'],
        ['brand' => 'pinterest', 'title' => 'Pinterest', 'link' => 'https://www.pinterest.com/pin/create/button/?url={url}&description={title}&media={image}'],
        ['brand' => 'tumblr', 'title' => 'Tumblr', 'link' => 'https://www.tumblr.com/widgets/share/tool/preview?shareSource=legacy&canonicalUrl=&url={url}&posttype=link&content={url}&title={title}'],
        ['brand' => 'linkedin', 'title' => 'LinkedIn', 'link' => 'https://www.linkedin.com/shareArticle?url={url}&title={title}&source=' . config('app.name')],
        ['brand' => 'odnoklassniki', 'title' => 'OK', 'link' => 'https://connect.ok.ru/offer?url={url}&title={title}&imageUrl={image}'],
        ['brand' => 'mix', 'title' => 'Mix', 'link' => 'https://mix.com/add?url={url}'],
    ];
@endphp

<x-dialog-modal id="share" maxWidth="2xl">
    <x-slot:title>
        <span data-share-step="share">{{ __('Share') }}</span>
        <span data-share-step="customize" hidden>{{ __('Customize') }}</span>
        <span data-share-step="choose" hidden>{{ __('Choose Titles') }}</span>
    </x-slot:title>

    <x-slot:leadingItems>
        <button class="inline-flex items-center gap-1.5 h-9 pl-4 pr-4 rounded-full bg-secondary text-sm font-semibold hover:bg-tertiary" type="button" data-share-step="customize" data-share-back hidden>
            @svg('chevron_backward', 'fill-current', ['width' => 12])
            {{ __('Share') }}
        </button>

        <button class="inline-flex items-center gap-1.5 h-9 pl-4 pr-4 rounded-full bg-secondary text-sm font-semibold hover:bg-tertiary" type="button" data-share-step="choose" data-share-back hidden>
            @svg('chevron_backward', 'fill-current', ['width' => 12])
            {{ __('Customize') }}
        </button>
    </x-slot:leadingItems>

    <x-slot:trailingItems>
        <button class="inline-flex items-center h-9 pl-4 pr-4 rounded-full bg-secondary text-sm font-semibold hover:bg-tertiary" type="button" data-share-step="share" x-on:click="$dispatch('close')">{{ __('Close') }}</button>
        <button class="inline-flex items-center h-9 pl-4 pr-4 rounded-full bg-tint btn-text-tinted text-sm font-semibold hover:bg-tint-800" type="button" data-share-step="customize" data-share-done hidden>{{ __('Done') }}</button>
        <button class="inline-flex items-center h-9 pl-4 pr-4 rounded-full bg-tint btn-text-tinted text-sm font-semibold hover:bg-tint-800" type="button" data-share-step="choose" data-share-done hidden>{{ __('Done') }}</button>
    </x-slot:trailingItems>

    <x-slot:content>
        <div
            class="flex flex-col pl-4 pr-4 pb-6"
            data-share-dialog
            data-card-url="{{ route('cards', absolute: false) }}"
            @auth
                data-library-titles-url="{{ route('me.library.card.titles', absolute: false) }}"
                data-library-card-url="{{ route('me.library.card', absolute: false) }}"
                data-remove-label="{{ __('Remove :x') }}"
            @endauth
            data-post-url="{{ auth()->check() ? route('feed.index') : route('sign-in') }}"
            @auth data-can-post @endauth
        >
            <div data-share-panes>
                <div style="width: 300px; max-width: 100%;" data-share-stage data-share-picture-only></div>

                <div class="flex flex-col gap-4" style="flex: 1 1 288px; min-width: 0;" data-share-controls>
                    <x-segmented-control
                        variant="secondary"
                        :label="__('Style')"
                        :options="[\App\Enums\ShareCardStyle::Matte => __('Matte'), \App\Enums\ShareCardStyle::FullArt => __('Full Art'), \App\Enums\ShareCardStyle::Foil => __('Foil')]"
                        :selected="\App\Enums\ShareCardStyle::Matte"
                        data-share-card-only
                    />

                    @auth
                        <div class="flex flex-col gap-4" data-share-step="customize" data-share-library hidden></div>

                        <button class="flex items-center justify-between gap-4 w-full h-11 pl-4 pr-4 rounded-xl bg-secondary text-left hover:bg-tertiary" type="button" data-share-customize hidden>
                            {{ __('Customize Card') }}

                            <span class="text-secondary">@svg('chevron_forward', 'fill-current', ['width' => 12])</span>
                        </button>
                    @endauth

                    <div class="rounded-xl bg-secondary overflow-hidden" data-share-options>
                        <label class="flex items-center justify-between gap-4 pt-2 pb-2 pl-4 pr-4" data-share-option="status">
                            {{ __('Show My Status') }}
                            <input type="checkbox" role="switch" data-share-switch="status" checked>
                        </label>

                        <label class="flex items-center justify-between gap-4 pt-2 pb-2 pl-4 pr-4 border-t border-primary" data-share-option="rating">
                            {{ __('Show My Rating') }}
                            <input type="checkbox" role="switch" data-share-switch="rating" checked>
                        </label>
                    </div>

                    <div class="flex gap-2 pl-4 pr-4 overflow-x-scroll no-scrollbar" style="margin-inline: -16px;" data-share-step="share">
                        @foreach ($services as $service)
                            <x-share-destination class="shrink-0" :brand="$service['brand']" :title="$service['title']" :link="$service['link']" />
                        @endforeach
                    </div>

                    <div class="flex flex-wrap gap-2 pt-4 border-t border-primary" data-share-step="share">
                        <x-share-destination icon="pencil" :title="__('Post')" data-share-action="post" data-share-card-only />
                        <x-share-destination icon="link" :title="__('Copy Link')" data-share-action="copy-link" />
                        <x-share-destination icon="photo_on_rectangle_angled" :title="__('Save Image')" data-share-action="save" data-share-picture-only />
                        <x-share-destination icon="code" :title="__('Embed')" data-share-action="embed" data-share-card-only />
                        <x-share-destination icon="ellipsis" :title="__('More')" data-share-action="more" />
                    </div>

                    <div data-share-step="share">
                        <textarea
                            class="w-full pt-2 pb-2 pl-4 pr-4 rounded-xl bg-secondary border-0 text-xs font-mono resize-none invisible"
                            rows="4"
                            readonly
                            aria-label="{{ __('Embed') }}"
                            data-share-embed-code
                            data-share-card-only
                        ></textarea>
                    </div>
                </div>
            </div>

            @auth
                <div data-share-step="choose" data-library-chooser hidden>
                    <x-search-field :placeholder="__('Search your library')" style="border-radius: 99px;" data-library-search />

                    <div class="pt-3 pb-3 pl-4 pr-4 border-b border-primary" role="list" aria-label="{{ __('Titles') }}" data-library-tray></div>

                    <div class="overflow-y-auto pl-4 pr-4" data-library-choices></div>

                    <template data-library-tray-item>
                        <div role="listitem">
                            <button class="bg-tertiary text-primary" type="button" data-library-remove>
                                @svg('xmark', 'fill-current', ['width' => 8])
                            </button>
                        </div>
                    </template>
                </div>
            @endauth
        </div>
    </x-slot:content>
</x-dialog-modal>
