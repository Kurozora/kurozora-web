<x-base-layout>
    <x-slot:title>
        {{ __(':x Locks', ['x' => $anime->title]) }}
    </x-slot:title>

    <x-slot:description>
        {{ __(':x Locks', ['x' => $anime->title]) }}
    </x-slot:description>

    <x-slot:meta>
        <meta name="robots" content="noindex" />
    </x-slot:meta>

    <x-slot:scripts>
        @include('profile.settings.partials.account-scripts')
    </x-slot:scripts>

    <main>
        <div class="pb-6">
            <x-back-link
                :url="route('anime.details', $anime)"
                :label="$anime->title"
                :title="__('Locks')"
            />

            <div class="flex flex-col gap-10 xl:safe-area-inset">
                <section class="pl-4 pr-4" data-paginated="locks" data-paginated-refresh-on="locks-updated">
                    <p class="text-sm text-secondary">{{ __('A field people change locks against importers on its own. Lock a field or the whole title by hand to also make changes from contributors wait for review.') }}</p>

                    @forelse ($locks as $lock)
                        <article class="pt-4 pb-4 border-b border-primary">
                            <div class="flex flex-wrap items-baseline justify-between gap-2">
                                <p class="font-semibold">{{ $formatter->fieldLabel($lock->field) }}</p>

                                @if ($lock->released_at === null)
                                    <button
                                        type="button"
                                        class="text-sm text-tint hover:opacity-75 cursor-pointer"
                                        x-data
                                        x-on:click="window.Livewire.dispatch('lock-release', {{ Js::from(['id' => $lock->id]) }})"
                                    >
                                        {{ __('Release') }}
                                    </button>
                                @endif
                            </div>

                            <div class="flex flex-col gap-1 mt-1 text-sm text-secondary">
                                <p>
                                    @if ($lock->blocks->hasFlag(App\Enums\LockScope::Importers) && $lock->blocks->hasFlag(App\Enums\LockScope::Contributors))
                                        {{ __('Against importers and contributors') }}
                                    @elseif ($lock->blocks->hasFlag(App\Enums\LockScope::Contributors))
                                        {{ __('Against contributors') }}
                                    @else
                                        {{ __('Against importers') }}
                                    @endif
                                </p>

                                @if ($lock->lockedBy !== null)
                                    <p>{{ __(':x locked it :y: :z', ['x' => $lock->lockedBy->username, 'y' => $lock->created_at->diffForHumans(), 'z' => $lock->reason]) }}</p>
                                @elseif ($lock->contributionChange?->contribution?->user !== null)
                                    <p>{{ __('Locked when :x changed it :y.', ['x' => $lock->contributionChange->contribution->user->username, 'y' => $lock->created_at->diffForHumans()]) }}</p>
                                @else
                                    <p>{{ __('Locked :x.', ['x' => $lock->created_at->diffForHumans()]) }}</p>
                                @endif

                                @foreach ($lock->upstream_values ?? [] as $importerKey => $values)
                                    @foreach ($values as $key => $value)
                                        <p style="word-break: break-word;">{{ __(':x last reported :y: :z', ['x' => App\Enums\Importer::getDescription(App\Enums\Importer::getValue($importerKey)), 'y' => $formatter->fieldLabel($key), 'z' => \Illuminate\Support\Str::limit($formatter->fieldValue($key, $value) ?? __('None'), 200)]) }}</p>
                                    @endforeach
                                @endforeach

                                @if ($lock->released_at !== null)
                                    <p>{{ __('Released by :x :y.', ['x' => $lock->releasedBy?->username ?? __('Unknown'), 'y' => $lock->released_at->diffForHumans()]) }}</p>
                                @endif
                            </div>
                        </article>
                    @empty
                        <x-empty-state :heading="__('No Locks')" :description="__('Fields people change, and fields locked by hand, show up here.')" />
                    @endforelse
                </section>

                <section class="pl-4 pr-4">
                    <h2 class="text-lg font-semibold">{{ __('Add Lock') }}</h2>

                    <livewire:anime.lock-form :anime="$anime" />
                </section>
            </div>
        </div>
    </main>
</x-base-layout>
