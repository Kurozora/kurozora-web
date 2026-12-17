<x-base-layout>
    <x-slot:title>
        {{ $appStoreEvent->reference_name }}
    </x-slot:title>

    <x-slot:description>
        {{ $appStoreEvent->reference_name }}
    </x-slot:description>

    <x-slot:meta>
        <meta name="robots" content="noindex" />
    </x-slot:meta>

    <main>
        <div class="pb-6">
            <x-back-link :url="route('staff.content.index', 'app-store-events')" :label="__('App Store Events')" :title="$appStoreEvent->reference_name" />

            <div class="flex flex-col gap-8 pl-4 pr-4 xl:safe-area-inset">
                @php
                    $sections = [
                        __('Event') => [
                            __('State') => $appStoreEvent->state,
                            __('Badge') => $appStoreEvent->badge,
                            __('Anime') => $appStoreEvent->model?->title,
                            __('Deep Link') => $appStoreEvent->deep_link,
                            __('Locales') => implode(', ', (array) ($appStoreEvent->locales?->getArrayCopy() ?? [])),
                        ],
                        __('Schedule') => [
                            __('Publishes') => $appStoreEvent->publishes_at?->toDayDateTimeString(),
                            __('Starts') => $appStoreEvent->starts_at?->toDayDateTimeString(),
                            __('Ends') => $appStoreEvent->ends_at?->toDayDateTimeString(),
                            __('Submitted') => $appStoreEvent->submitted_at?->toDayDateTimeString(),
                        ],
                        __('Record') => [
                            __('Created By') => $appStoreEvent->creator?->username,
                            __('Created') => $appStoreEvent->created_at?->toDayDateTimeString(),
                        ],
                    ];
                @endphp

                @foreach ($sections as $sectionName => $rows)
                    <section>
                        <h2 class="mb-3 pl-1 text-lg font-bold">{{ $sectionName }}</h2>

                        <div class="bg-secondary rounded-xl">
                            @foreach ($rows as $label => $value)
                                <x-edit.row :label="$label">
                                    <span class="max-w-[60%] text-right text-secondary break-words">{{ filled($value) ? $value : __('None') }}</span>
                                </x-edit.row>
                            @endforeach
                        </div>
                    </section>
                @endforeach

                @if ($appStoreEvent->ascEventURL() !== null)
                    <section>
                        <div class="flex items-center gap-3 min-h-11 pt-1.5 pb-1.5 pl-4 pr-4 bg-secondary rounded-xl">
                            <p class="flex-1 min-w-0 text-sm text-secondary">{{ __('Change the event in App Store Connect.') }}</p>

                            <a class="shrink-0 text-sm text-tint hover:underline" href="{{ $appStoreEvent->ascEventURL() }}" target="_blank" rel="noopener noreferrer">{{ __('Open App Store Connect') }}</a>
                        </div>
                    </section>
                @endif
            </div>
        </div>
    </main>
</x-base-layout>
