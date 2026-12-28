<x-settings-layout active="notifications" :page-title="__('Notifications')" header-image="notifications" :header-description="__('Manage notification preferences including badges, and how notifications are grouped together.')">
    <div class="xl:safe-area-inset" data-notification-settings>
        <div class="flex flex-col gap-6 pl-4 pr-4">
            <div class="flex flex-col gap-2">
                <x-settings.section>
                    <div class="flex items-center h-11 pl-4 pr-4">
                        <x-checkbox :trailing="true" checked data-notifications-allowed>{{ __('Allow Notifications') }}</x-checkbox>
                    </div>
                </x-settings.section>

                <p class="pl-4 pr-4 text-sm text-secondary">{{ __('Receive notifications inside :x while using the website. This is separate from Release Reminders.', ['x' => config('app.name')]) }}</p>
            </div>

            <div class="flex flex-col gap-6" data-notification-preferences>
                <x-settings.section>
                    <div class="flex items-center h-11 pl-4 pr-4">
                        <x-checkbox :trailing="true" checked data-notification-badges>{{ __('Badges') }}</x-checkbox>
                    </div>
                </x-settings.section>

                <x-settings.section :title="__('Notification Grouping')" role="radiogroup" :aria-label="__('Notification Grouping')">
                    @foreach (\App\Enums\NotificationGrouping::asSelectArray() as $grouping => $groupingTitle)
                        <x-settings.radio-row
                            :title="$groupingTitle"
                            :value="$grouping"
                            :checked="$loop->first"
                            :separated="!$loop->first"
                            data-notification-grouping-option
                        />
                    @endforeach
                </x-settings.section>
            </div>

            @auth
                <div class="flex flex-col gap-2">
                    <x-settings.section>
                        <div class="flex items-center h-11 pl-4 pr-4" x-data>
                            <x-checkbox
                                :trailing="true"
                                :checked="auth()->user()->seesEpisodePostsPrompt()"
                                x-on:change="$dispatch('episode-posts-prompt', { enabled: $el.checked })"
                            >{{ __('Suggest Episode Posts') }}</x-checkbox>
                        </div>
                    </x-settings.section>

                    <p class="pl-4 pr-4 text-sm text-secondary">{{ __('See what people said about an episode right after you mark it as watched.') }}</p>
                </div>
            @endauth
        </div>
    </div>
</x-settings-layout>
