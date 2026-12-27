@props(['user', 'isRow' => true, 'trailingAction' => null, 'leadingAccessory' => null, 'subtitle' => null, 'showFollowButton' => true, 'url' => null])

@php
    $class = $isRow ? 'lockup-media' : 'lockup-media-grid';
    $isFollowed = (bool) $user->isFollowed;
    $followersCount = $user->followers_count;
@endphp

<div {{ $attributes->merge(['class' => $class]) }}>
    <div class="flex flex-nowrap justify-between">
        <div class="flex items-center">
            @isset($leadingAccessory)
                <div class="z-10 shrink-0 mr-2">
                    {{ $leadingAccessory }}
                </div>
            @endisset

            <x-user.avatar class="w-16" :user="$user" lazy />

            <div class="pl-2 pr-2">
                <p class="leading-tight line-clamp-2" title="{{ $user->username }}">{{ $user->username }}</p>
                <p class="text-xs leading-tight opacity-75">
                    @isset($subtitle)
                        {{ $subtitle }}
                    @else
                        @auth
                            @if ($followersCount === 0)
                                @if ($user->id === auth()->user()->id)
                                    {{ __('You, followed by you!') }}
                                @else
                                    {{ __('Be the first to follow!') }}
                                @endif
                            @elseif ($followersCount === 1)
                                @if ($user->id == auth()->user()->id)
                                    {{ __('Followed by you… and one fan!') }}
                                @else
                                    {{ $isFollowed ? __('Followed by you.') : __('Followed by one fan.') }}
                                @endif
                            @elseif ($followersCount >= 2 && $followersCount <= 999)
                                @if ($user->id == auth()->user()->id)
                                    {{ __('Followed by you and :x fans.', ['x' => $followersCount]) }}
                                @else
                                    {{
                                        $isFollowed ?
                                        trans_choice('{1}Followed by you and one fan.|[2,*] Followed by you and :x fans.', $followersCount - 1, ['x' => $followersCount - 1]) :
                                        __('Followed by :x fans.', ['x' => $followersCount])
                                    }}
                                @endif
                            @else
                                @if ($user->id == auth()->user()->id)
                                    {{ __('Followed by :x fans.', ['x' => number_shorten($followersCount)]) }}
                                @else
                                    {{
                                        $isFollowed ?
                                        trans_choice('{1}Followed by you and one fan.|[2,*] Followed by you and :x fans.',$followersCount - 1, ['x' => number_shorten($followersCount - 1)]) :
                                        __('Followed by :x fans.', ['x' => number_shorten($followersCount)])
                                    }}
                                @endif
                            @endif
                        @else
                            {{ __('Be the first to follow!') }}
                        @endauth
                    @endisset
                </p>
            </div>
        </div>

        @if ($url === null)
            <x-catalog-link class="absolute w-full h-full" :model="$user" />
        @else
            <a class="absolute w-full h-full" href="{{ $url }}" wire:navigate></a>
        @endif

        <div class="flex flex-row flex-nowrap items-center justify-between z-10 whitespace-nowrap">
            @if ($trailingAction)
                {{ $trailingAction }}
            @elseif ($showFollowButton && $user->id != auth()->user()?->id)
                <x-follow-button :user="$user" :is-followed="$isFollowed" />
            @endif
        </div>
    </div>
</div>
