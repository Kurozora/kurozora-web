@props(['decorations'])

@php
    $profileKind = \App\Enums\ProfileDecorationKind::ProfileImage;
    $grids = [
        ['name' => 'profile', 'title' => __('Change Decoration'), 'cellStyle' => 'width: calc((100% - 1.5rem) / 3); aspect-ratio: 1;', 'decorations' => collect($decorations)->where('kind', $profileKind)],
        ['name' => 'banner', 'title' => __('Change Banner Decoration'), 'cellStyle' => 'width: calc((100% - 0.75rem) / 2); aspect-ratio: 16 / 9;', 'decorations' => collect($decorations)->where('kind', '!=', $profileKind)],
    ];
@endphp

<div
    x-data="{
        kind: 'profile',
        bannerImage: null,
        profileImage: null,
        profileDecoration: null,
        original: null,
        picked: null,
        hasPremium: @js((bool) (auth()->user()?->is_subscribed || auth()->user()?->is_pro)),
        open(detail) {
            this.kind = detail.kind
            this.bannerImage = detail.bannerImage
            this.profileImage = detail.profileImage
            this.profileDecoration = detail.profileDecoration
            this.original = detail.decoration?.slug ?? null
            this.picked = detail.decoration
            this.$dispatch('open-modal', { id: 'profile-decoration-picker' })
        },
        close() {
            this.$dispatch('close-modal', { id: 'profile-decoration-picker' })
        },
        apply() {
            if (this.picked?.isPremium && !this.hasPremium) {
                this.$dispatch('present-subscription-sheet', {{ Js::from([
                    'title' => __('Profile Decorations'),
                    'message' => __('Dress up your profile image and banner with premium decorations.'),
                    'tipJarEnabled' => true,
                ]) }})
                return
            }

            this.$dispatch('profile-decoration-picked', { kind: this.kind, slug: this.picked?.slug ?? null })
            this.close()
        },
    }"
    x-on:open-profile-decoration-picker.window="open($event.detail)"
>
    <x-dialog-modal id="profile-decoration-picker" maxWidth="2xl" :is-centered="true">
        <x-slot:title>
            @foreach ($grids as $grid)
                <span x-show="kind === '{{ $grid['name'] }}'">{{ $grid['title'] }}</span>
            @endforeach
        </x-slot:title>

        <x-slot:leadingItems>
            <x-circle-button type="button" size="lg" title="{{ __('Cancel') }}" aria-label="{{ __('Cancel') }}" x-on:click="close()">
                @svg('xmark', 'fill-current', ['width' => 12])
            </x-circle-button>
        </x-slot:leadingItems>

        <x-slot:trailingItems>
            <x-circle-button type="button" size="lg" title="{{ __('Done') }}" aria-label="{{ __('Done') }}" x-bind:disabled="(picked?.slug ?? null) === original" x-on:click="apply()">
                @svg('checkmark', 'fill-current', ['width' => 16])
            </x-circle-button>
        </x-slot:trailingItems>

        <x-slot:content>
            <div class="flex" x-bind:class="isSheet ? 'flex-col' : 'flex-row-reverse'" x-bind:style="isSheet ? 'height: calc(100dvh - 5.25rem - env(safe-area-inset-top, 0px));' : 'height: min(26rem, calc(100dvh - 7rem));'">
                <div class="flex flex-col gap-3 shrink-0 pt-2 pb-4 pl-4 pr-4" x-bind:style="isSheet ? '' : 'width: 23rem;'">
                    <div class="flex gap-3" style="height: 15rem;" x-show="kind === 'profile'">
                        <div class="grow flex items-center justify-center bg-secondary rounded-xl">
                            <x-profile-decoration.preview :size="160" :animated="true" />
                        </div>

                        <div class="flex flex-col items-center justify-between shrink-0 pt-4 pb-4 bg-secondary rounded-xl" style="width: 5rem;">
                            @foreach ([[40, false], [28, false], [40, true], [28, true]] as [$size, $hasStatus])
                                <x-profile-decoration.preview :size="$size" :has-status="$hasStatus" />
                            @endforeach
                        </div>
                    </div>

                    <div class="relative bg-secondary rounded-xl overflow-hidden" style="height: 15rem;" x-show="kind === 'banner'">
                        <div class="relative bg-tint overflow-hidden" style="height: 10.5rem;">
                            <template x-if="bannerImage">
                                <img class="w-full h-full object-cover" x-bind:src="bannerImage" alt="">
                            </template>

                            <template x-if="picked">
                                <div class="absolute inset-0 pointer-events-none">
                                    <x-user.banner-decoration expression="picked" />
                                </div>
                            </template>

                            <div class="absolute inset-0"></div>
                        </div>

                        <div class="absolute" style="left: 1rem; bottom: 1rem;">
                            <x-profile-decoration.preview :size="80" expression="profileDecoration" :animated="true" />
                        </div>
                    </div>

                    <div class="flex items-center pt-3 pb-3 pl-4 pr-4 bg-secondary rounded-xl">
                        <p class="w-full font-semibold truncate" aria-live="polite" x-text="picked?.name ?? {{ Js::from(__('None')) }}"></p>
                    </div>
                </div>

                <div class="grow pt-2 pb-4 pl-4 pr-4 overflow-y-auto" style="min-height: 0; overscroll-behavior: contain;" x-on:open-profile-decoration-picker.window="$el.scrollTop = 0">
                    @foreach ($grids as $grid)
                        <div class="flex flex-wrap gap-3" role="radiogroup" aria-label="{{ $grid['title'] }}" x-show="kind === '{{ $grid['name'] }}'">
                            <h3 class="w-full text-lg font-bold">{{ __('Default') }}</h3>

                            <button
                                class="flex flex-col gap-2 items-center justify-center bg-secondary border-2 rounded-xl hover:bg-tertiary"
                                style="{{ $grid['cellStyle'] }}"
                                type="button"
                                role="radio"
                                x-bind:aria-checked="picked === null"
                                x-bind:class="picked === null ? 'border-tint' : 'border-transparent'"
                                x-on:click="picked = null"
                            >
                                @svg('nosign', 'fill-current', ['width' => 24, 'aria-hidden' => 'true'])
                                <span class="text-sm">{{ __('None') }}</span>
                            </button>

                            @foreach ($grid['decorations']->sortBy('isPremium') as $decoration)
                                @if ($decoration['slug'] === $grid['decorations']->where('isPremium', '=', true)->value('slug'))
                                    <h3 class="w-full pt-2 text-lg font-bold">{{ __('Premium') }}</h3>
                                @endif

                                <button
                                    class="relative flex items-center justify-center bg-secondary border-2 rounded-xl overflow-hidden hover:bg-tertiary"
                                    style="{{ $grid['cellStyle'] }}"
                                    type="button"
                                    role="radio"
                                    title="{{ $decoration['name'] }}"
                                    aria-label="{{ $decoration['name'] }}"
                                    x-bind:aria-checked="picked?.slug === {{ Js::from($decoration['slug']) }}"
                                    x-bind:class="picked?.slug === {{ Js::from($decoration['slug']) }} ? 'border-tint' : 'border-transparent'"
                                    x-on:click="picked = {{ Js::from($decoration) }}"
                                >
                                    @if ($grid['name'] === 'profile')
                                        <span class="absolute bg-tertiary rounded-full" style="width: 66%; height: 66%;"></span>
                                        <img class="relative" style="width: 80%; height: 80%;" src="{{ $decoration['staticUrl'] }}" alt="" loading="lazy">
                                    @else
                                        <img class="w-full h-full object-cover" style="object-position: top;" src="{{ $decoration['staticUrl'] }}" alt="" loading="lazy">
                                    @endif
                                    <span class="absolute inset-0"></span>
                                </button>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </div>
        </x-slot:content>
    </x-dialog-modal>
</div>
