<x-base-layout>
    <x-slot:title>
        {{ __('About View Counts') }}
    </x-slot:title>

    <x-slot:description>
        {{ __('Find out what the view count of a post on :x means, what counts as a view and why some posts show no views.', ['x' => config('app.name')]) }}
    </x-slot:description>

    <x-slot:meta>
        <meta property="og:title" content="{{ __('About View Counts') }} — {{ config('app.name') }}" />
        <meta property="og:description" content="{{ __('Find out what the view count of a post on :x means, what counts as a view and why some posts show no views.', ['x' => config('app.name')]) }}" />
        <meta property="og:image" content="{{ asset('images/promotional/social_preview_icon_only.webp') }}" />
        <meta property="og:type" content="website" />
    </x-slot:meta>

    <main>
        <div class="pt-4 pb-6 max-w-full prose prose-theme lg:prose-lg">
            <section class="xl:safe-area-inset">
                <div class="pr-4 pl-4">
                    <h1 class="text-2xl font-bold">{{ __('About View Counts') }}</h1>

                    <p>{{ __('The view count shows how many times a post was seen on :x. Open a post in the app to see it below the text.', ['x' => config('app.name')]) }}</p>

                    <x-hr />

                    <h2>{{ __('What counts as a view') }}</h2>

                    <p>{{ __('A view is counted when a post appears on someone’s screen in the app or on the website. It doesn’t matter whether they follow the author, are signed in, or see it in the feed, on a profile or in search.') }}</p>

                    <p>{{ __('Seeing a post again later counts again, and so does looking at your own post. The view count is therefore higher than the number of people who saw the post.') }}</p>

                    <x-hr />

                    <h2>{{ __('Why a post shows few or no views') }}</h2>

                    <p>{{ __('Views have been counted since December 2026. Older posts start at zero and only count the views they got since then.') }}</p>

                    <x-hr />

                    <h2>{{ __('What is saved') }}</h2>

                    <p>{{ __('Only the number is saved. :x doesn’t keep a list of who saw a post, and nobody can look it up.', ['x' => config('app.name')]) }}</p>
                </div>
            </section>
        </div>
    </main>
</x-base-layout>
