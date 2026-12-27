<x-settings-layout active="privacy" :page-title="__('Muted Words')" :back-url="route('profile.settings.privacy')" :back-label="__('Privacy')">
    <div
        class="xl:safe-area-inset"
        x-data="mutedWords({{ Js::from($words) }})"
        x-on:word-muted.window="sync($event.detail)"
        x-on:user-actions-failed.window="busy = false"
    >
        <div class="flex flex-col gap-6 pl-4 pr-4">
            <div class="flex flex-col gap-2">
                <form class="flex gap-2" x-on:submit.prevent="add()">
                    <x-input
                        class="w-full"
                        type="text"
                        maxlength="{{ \App\Models\UserMutedWord::MAX_LENGTH }}"
                        aria-label="{{ __('Word, phrase or hashtag') }}"
                        placeholder="{{ __('Word, phrase or hashtag') }}"
                        x-model="word"
                    />

                    <x-button x-bind:disabled="busy || word.trim() === ''">{{ __('Mute') }}</x-button>
                </form>

                <p class="text-sm text-secondary">{{ __('You won’t see messages with these words in your feed, or get notifications for them.') }}</p>
            </div>

            <div x-show="words.length > 0" @if ($words->isEmpty()) style="display: none;" @endif>
                <x-settings.section>
                    <template x-for="entry in words" :key="entry.word">
                        <div class="flex items-center justify-between gap-4 pt-2 pb-2 pl-4 pr-4 border-b border-primary">
                            <p class="truncate" x-text="entry.word"></p>

                            <x-outlined-button class="shrink-0" x-on:click="toggle(entry)" x-bind:disabled="busy">
                                <span x-text="entry.muted ? {{ Js::from(__('Unmute')) }} : {{ Js::from(__('Mute')) }}"></span>
                            </x-outlined-button>
                        </div>
                    </template>
                </x-settings.section>
            </div>

            <div x-show="words.length === 0" @if ($words->isNotEmpty()) style="display: none;" @endif>
                <x-empty-state :inset="false" :heading="__('No Muted Words')" :description="__('You haven’t muted any words yet.')" />
            </div>
        </div>
    </div>
</x-settings-layout>
