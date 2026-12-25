@props(['review', 'isRow' => true, 'reviewBoxId' => null])

@php
    $class = $isRow ? 'lockup-review' : 'lockup-review-grid';

    $isOwnReview = auth()->id() === $review->user_id;
    $canDelete = $isOwnReview || (auth()->user()?->can('moderate') ?? false);

    $shareText = '"' . $review->description . '"-' . $review->user->username;

    $isMangaReview = $review->model_type === \App\Models\Manga::class;
    $progressTotal = match (true) {
        !$review->relationLoaded('model') => null,
        $review->model instanceof \App\Models\Anime => $review->model->episode_count,
        $review->model instanceof \App\Models\Manga => $review->model->chapter_count ?: null,
        default => null,
    };
    $progressLabel = fn (int $progress) => match (true) {
        $isMangaReview && $progressTotal !== null => __('Ch :x/:y', ['x' => $progress, 'y' => $progressTotal]),
        $isMangaReview => __('Ch :x', ['x' => $progress]),
        $progressTotal !== null => __('Ep :x/:y', ['x' => $progress, 'y' => $progressTotal]),
        default => __('Ep :x', ['x' => $progress]),
    };

    $revisions = $review->relationLoaded('revisions') ? $review->revisions : collect();

    $currentReaction = auth()->user()?->getHelpfulnessFor($review);
    $lockup = [
        'id' => $review->id,
        'spoiler' => (bool) $review->is_spoiler,
        'helpful' => $currentReaction === null ? null : $currentReaction->is(\App\Enums\ParentalGuideReaction::Helpful),
        'helpfulCount' => (int) $review->helpful_count,
        'unhelpfulCount' => (int) $review->unhelpful_count,
        'elevated' => (bool) $review->is_elevated,
        'authenticated' => auth()->check(),
        'signInUrl' => route('sign-in'),
        'reviewBoxId' => $reviewBoxId,
    ];
@endphp

<div {{ $attributes->merge(['class' => $class]) }} key="review-{{ $review->id }}">
    <div
        class="relative flex flex-row gap-2 pr-2 pl-2 pt-2 pb-2 h-full bg-secondary rounded-xl"
        x-data="reviewLockup({{ Js::from($lockup) }})"
        x-on:review-voted.window="syncVote($event.detail)"
        x-on:review-elevated.window="syncElevate($event.detail)"
        x-on:review-deleted.window="syncDelete($event.detail)"
        x-on:user-actions-failed.window="busy = false"
        x-show="!deleted"
    >
        <x-profile-image-view class="w-12 h-12" :user="$review->user" />

        <div class="flex flex-col items-baseline w-full">
            <div class="flex flex-wrap justify-between w-full">
                <div class="flex flex-wrap gap-1">
                    <a class="inline-flex items-center text-sm font-semibold break-all overflow-hidden" href="{{ route('profile.details', $review->user) }}" wire:navigate>{{ $review->user->username }}</a>

                    <x-user.badge-shelf :user="$review->user" />
                </div>

                <p class="text-sm text-secondary whitespace-nowrap" title="{{ $review->created_at->toFormattedDateString() }}">{{ $review->created_at->toFormattedDateString() }}</p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <x-star-rating-display :rating="$review->rating" star-size="sm" />

                <span class="pl-2 pr-2 pt-1 pb-1 text-xs whitespace-nowrap rounded-md bg-tertiary text-tint font-semibold" x-show="elevated" x-cloak>{{ __('Community Pick') }}</span>

                @if ($review->recommendation !== null)
                    <span class="pl-2 pr-2 pt-1 pb-1 text-xs whitespace-nowrap rounded-md bg-tertiary">{{ $review->recommendation->description }}</span>
                @endif

                @if ($review->progress !== null)
                    <span class="pl-2 pr-2 pt-1 pb-1 text-xs whitespace-nowrap rounded-md bg-tertiary">{{ $progressLabel($review->progress) }}</span>
                @endif
            </div>

            <div class="relative mt-2 w-full h-full">
                <div x-bind:class="{'invisible' : isDisabled}">
                    <x-truncated-text>
                        <x-slot:text>
                            {!! nl2br(e($review->description)) !!}
                        </x-slot:text>
                    </x-truncated-text>
                </div>

                <button
                    type="button"
                    class="absolute inset-0 backdrop-blur-sm bg-tertiary text-sm rounded-md text-center"
                    x-show="isDisabled"
                    x-on:click="dismissSpoiler()"
                    x-cloak
                >
                    <p>{{ __('This review contains spoilers. Click to view') }}</p>
                </button>
            </div>

            @if ($revisions->isNotEmpty())
                <div class="w-full mt-2" x-data="{ isExpanded: false }">
                    <button
                        type="button"
                        class="flex items-center gap-1 pl-2 pr-2 pt-1 pb-1 text-xs text-secondary rounded-md bg-tertiary"
                        x-on:click="isExpanded = !isExpanded"
                    >
                        <span x-show="!isExpanded">{{ __('Show earlier versions (:count)', ['count' => $revisions->count()]) }}</span>
                        <span x-show="isExpanded" x-cloak>{{ __('Hide earlier versions') }}</span>
                    </button>

                    <div class="flex flex-col gap-3 mt-2" x-show="isExpanded" x-cloak>
                        @foreach ($revisions as $revision)
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="inline-flex items-center gap-1 pl-2 pr-2 pt-1 pb-1 text-xs rounded-md bg-tertiary">
                                        @svg('star_fill', 'fill-current', ['width' => 10])
                                        {{ number_format($revision->rating, 1) }}
                                    </span>

                                    @if ($revision->recommendation !== null)
                                        <span class="pl-2 pr-2 pt-1 pb-1 text-xs rounded-md bg-tertiary">{{ $revision->recommendation->description }}</span>
                                    @endif

                                    @if ($revision->progress !== null)
                                        <span class="pl-2 pr-2 pt-1 pb-1 text-xs rounded-md bg-tertiary">{{ $progressLabel($revision->progress) }}</span>
                                    @endif

                                    <p class="text-xs text-secondary whitespace-nowrap">{{ $revision->written_at->toFormattedDateString() }}</p>
                                </div>

                                <div class="relative mt-1" x-data="{ isDisabled: @js($revision->is_spoiler) }">
                                    <p class="text-sm" x-bind:class="{'invisible' : isDisabled}">{!! nl2br(e($revision->description)) !!}</p>

                                    <button
                                        type="button"
                                        class="absolute inset-0 backdrop-blur-sm bg-tertiary text-sm rounded-md text-center"
                                        x-show="isDisabled"
                                        x-on:click="isDisabled = false"
                                        x-cloak
                                    >
                                        <p>{{ __('This review contains spoilers. Click to view') }}</p>
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="flex justify-between items-center w-full mt-2">
                <div class="flex gap-2 items-center">
                    <button
                        type="button"
                        class="inline-flex items-center gap-1 pl-2 pr-2 pt-1 pb-1 text-xs rounded-md bg-tertiary"
                        title="{{ __('Helpful') }}"
                        x-bind:class="{ 'text-tint font-semibold': helpful === true }"
                        x-on:click="vote('helpful')"
                        {{ $isOwnReview ? 'disabled' : '' }}
                    >
                        <span aria-hidden="true">👍</span>
                        <span x-text="helpfulCount">{{ $lockup['helpfulCount'] }}</span>
                    </button>

                    <button
                        type="button"
                        class="inline-flex items-center gap-1 pl-2 pr-2 pt-1 pb-1 text-xs rounded-md bg-tertiary"
                        title="{{ __('Unhelpful') }}"
                        x-bind:class="{ 'text-tint font-semibold': helpful === false }"
                        x-on:click="vote('unhelpful')"
                        {{ $isOwnReview ? 'disabled' : '' }}
                    >
                        <span aria-hidden="true">👎</span>
                        <span x-text="unhelpfulCount">{{ $lockup['unhelpfulCount'] }}</span>
                    </button>
                </div>

                @auth
                    <div class="relative">
                        <x-dropdown id="review-menu-{{ $review->id }}" align="right" width="64" :overflow="false" contentClasses="bg-secondary p-1" :auto-placement="true">
                            <x-slot:trigger>
                                <x-square-button title="{{ __('More') }}">
                                    @svg('ellipsis', 'fill-current', ['width' => '18'])
                                </x-square-button>
                            </x-slot:trigger>

                            <x-slot:content>
                                <x-menu.item icon="person_fill" :href="route('profile.details', $review->user)" :new-tab="false" wire:navigate>{{ __('Show :x\'s Profile', ['x' => $review->user->username]) }}</x-menu.item>

                                @can('moderate')
                                    <x-menu.item icon="star_fill" x-on:click="elevate()">
                                        <span x-show="elevated" x-cloak>{{ __('Remove Community Pick') }}</span>
                                        <span x-show="!elevated">{{ __('Mark as Community Pick') }}</span>
                                    </x-menu.item>
                                @endcan

                                @if ($isOwnReview && $reviewBoxId !== null)
                                    <x-menu.item icon="pencil" x-on:click="update()">{{ __('Update Review') }}</x-menu.item>
                                @endif

                                @if ($canDelete)
                                    <x-menu.submenu icon="trash" :label="__('Delete')">
                                        <x-menu.item icon="trash" x-on:click="remove()">{{ __('Delete Review') }}</x-menu.item>
                                    </x-menu.submenu>
                                @endif

                                @unless ($isOwnReview)
                                    <x-hr class="my-1" />

                                    <x-menu.item x-on:click="vote('helpful')">
                                    <span class="inline-flex items-center gap-2">
                                        <span class="shrink-0 w-3 text-center" aria-hidden="true">👍</span>
                                        {{ __('Helpful') }}
                                    </span>
                                    </x-menu.item>

                                    <x-menu.item x-on:click="vote('unhelpful')">
                                    <span class="inline-flex items-center gap-2">
                                        <span class="shrink-0 w-3 text-center" aria-hidden="true">👎</span>
                                        {{ __('Unhelpful') }}
                                    </span>
                                    </x-menu.item>
                                @endunless

                                <x-hr class="my-1" />

                                <div x-data="{ review: @js($review->description), shareText: @js($shareText) }">
                                    <x-menu.item
                                        icon="document_on_document_fill"
                                        x-on:click="navigator.clipboard?.writeText(review)"
                                    >{{ __('Copy Review') }}</x-menu.item>

                                    <x-menu.item
                                        icon="square_and_arrow_up_fill"
                                        x-on:click="navigator.share ? navigator.share({ text: shareText }) : navigator.clipboard?.writeText(shareText)"
                                    >{{ __('Share') }}</x-menu.item>
                                </div>

                                <x-hr class="my-1" />

                                <x-menu.submenu icon="exclamationmark_circle" :label="__('Report')">
                                    <x-menu.item icon="exclamationmark_circle" x-on:click="report()">{{ __('Report Review') }}</x-menu.item>
                                </x-menu.submenu>
                            </x-slot:content>
                        </x-dropdown>
                    </div>
                @endauth
            </div>

{{--            <div class="flex gap-2 justify-between w-full">--}}
{{--                <div class="flex justify-between">--}}
{{--                    <x-square-button :class="true ? 'text-red-500' : ''">--}}
{{--                        @svg('heart_fill', 'fill-current', ['width' => '18'])--}}
{{--                        <p class="ml-2 mr-2">{{ '1.9K' }}</p>--}}
{{--                    </x-square-button>--}}
{{--                </div>--}}

{{--                <div>--}}
{{--                    <x-dropdown align="right" width="48">--}}
{{--                        <x-slot:trigger>--}}
{{--                            <x-square-button--}}
{{--                                title="{{ __('More') }}"--}}
{{--                            >--}}
{{--                                @svg('ellipsis', 'fill-current', ['width' => '18'])--}}
{{--                            </x-square-button>--}}
{{--                        </x-slot:trigger>--}}

{{--                        <x-slot:content>--}}
{{--                            <button--}}
{{--                                x-data="{--}}
{{--                                    copyTextToClipboard() {--}}
{{--                                        let url = window.location.href + '?id={{ $review->id }}'--}}

{{--                                        navigator.clipboard.writeText(url).then(function() {--}}
{{--                                        }, function(err) {--}}
{{--                                            console.error('Async: Could not copy text: ', err)--}}
{{--                                        })--}}

{{--                                        open = !open--}}
{{--                                    }--}}
{{--                                }"--}}
{{--                                class="block w-full pl-4 pr-4 pt-2 pb-2 text-xs text-center font-semibold hover:bg-tertiary focus:bg-secondary"--}}
{{--                                x-on:click="copyTextToClipboard()"--}}
{{--                            >--}}
{{--                                {{ __('Copy Link') }}--}}
{{--                            </button>--}}
{{--                        </x-slot:content>--}}
{{--                    </x-dropdown>--}}
{{--                </div>--}}
{{--            </div>--}}
        </div>
    </div>
</div>
