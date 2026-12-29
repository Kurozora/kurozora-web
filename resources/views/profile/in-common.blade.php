<x-base-layout>
    <x-slot:title>
        {{ __('In Common with :x', ['x' => $user->username]) }}
    </x-slot:title>

    <x-slot:meta>
        <meta name="robots" content="noindex">
        <link rel="canonical" href="{{ route('profile.in-common', $user) }}">
    </x-slot:meta>

    <x-slot:appArgument>
        users/{{ $user->id }}/in-common
    </x-slot:appArgument>

    <main>
        <div class="pb-6">
            <x-back-link
                :url="route('profile.details', $user)"
                :label="$user->username"
                :title="__('In Common with :x', ['x' => $user->username])"
            >
                @if ($sections->isNotEmpty())
                    <p class="text-secondary">{{ $summary }}</p>
                @endif
            </x-back-link>

            @if ($sections->isEmpty())
                <x-empty-state image="empty_anime_library.webp" :heading="__('Not Enough in Common Yet')">
                    <p class="text-sm text-secondary">{{ __('Once you both track at least :x of the same titles, they’ll show up here.', ['x' => \App\Services\TasteMatchService::MINIMUM_TITLES]) }}</p>
                </x-empty-state>
            @else
                <div class="flex flex-col gap-8 xl:safe-area-inset">
                    @foreach ($sections as ['section' => $section, 'entries' => $entries])
                        <section class="min-w-0">
                            <x-section-nav>
                                <x-slot:title>{{ $section->title($user) }}</x-slot:title>

                                <x-slot:action>
                                    <x-section-nav-link class="whitespace-nowrap" href="{{ route('profile.in-common.section', [$user, $section->slug()]) }}">{{ __('See All') }}</x-section-nav-link>
                                </x-slot:action>
                            </x-section-nav>

                            @if ($section->is(\App\Enums\InCommonSection::Disagreements))
                                <x-user.rating-comparison :user="$user" :entries="$entries" />
                            @else
                                <x-user.title-shelf :titles="$entries->pluck('title')" />
                            @endif
                        </section>
                    @endforeach
                </div>
            @endif
        </div>
    </main>
</x-base-layout>
