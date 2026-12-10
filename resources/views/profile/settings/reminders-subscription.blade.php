<x-settings-layout
    active="reminders"
    :page-title="__('Subscribe to Reminders')"
    header-image="reminders"
    :header-description="__('Pick a calendar app to subscribe to your :x reminders, or copy the subscription link to use elsewhere.', ['x' => config('app.name')])"
    :back-url="route('profile.settings.reminders')"
    :back-label="__('Reminders')"
>
    <div class="xl:safe-area-inset">
        <div class="flex flex-col gap-6 pl-4 pr-4">
            <div class="flex flex-col gap-2">
                <x-settings.section>
                    @foreach ($calendarApps as $calendarApp)
                        <x-settings.row
                            :href="$calendarApp['url']"
                            :brand="$calendarApp['brand']"
                            :title="$calendarApp['title']"
                            :external="$calendarApp['opensInNewTab']"
                            :navigates="false"
                            :separated="!$loop->first"
                        />
                    @endforeach
                </x-settings.section>

                <p class="pl-4 pr-4 text-sm text-secondary">{{ __('Choose where to subscribe to your :x reminders. When your calendar app asks you to sign in, use your :x email address and password.', ['x' => config('app.name')]) }}</p>
            </div>

            <x-settings.section :title="__('Subscription Link')">
                <div class="flex gap-2 pt-3 pb-3 pl-4 pr-4" data-settings-copy-field>
                    <x-input class="w-full" value="{{ $subscriptionURL }}" readonly aria-label="{{ __('Subscription Link') }}" />

                    <x-button type="button" :data-settings-copy="$subscriptionURL">{{ __('Copy') }}</x-button>
                </div>
            </x-settings.section>
        </div>
    </div>
</x-settings-layout>
