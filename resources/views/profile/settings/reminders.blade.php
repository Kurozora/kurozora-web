<x-settings-layout active="reminders" :page-title="__('Reminders')" header-image="reminders" :header-description="__('Choose how you\'re reminded about the titles you follow.')">
    <div class="xl:safe-area-inset">
        <div class="flex flex-col gap-6 pl-4 pr-4">
            <div class="flex flex-col gap-2">
                <x-settings.section>
                    @if (auth()->user()->is_subscribed)
                        <x-settings.row :href="route('profile.settings.reminders.subscription')" :title="__('Subscribe to Reminders')" />
                    @else
                        <x-settings.row
                            :title="__('Subscribe to Reminders')"
                            :data-subscription-sheet="json_encode(['title' => __(':x+ Required', ['x' => config('app.name')]), 'message' => __('This feature is only accessible to :x+ users. Funds from this go to supporting :x\'s development.', ['x' => config('app.name')]), 'tipJarEnabled' => false])"
                        />
                    @endif
                </x-settings.section>

                <p class="pl-4 pr-4 text-sm text-secondary">{{ __('Add your reminders to a calendar app to see every upcoming release.') }}</p>
            </div>
        </div>
    </div>
</x-settings-layout>
