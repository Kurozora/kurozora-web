<x-feed.composer.dialog name="drafts" :title="__('Drafts')">
    <x-segmented-control
        class="ml-4 mr-4 shrink-0"
        variant="secondary"
        :label="__('Drafts')"
        :options="['drafts' => __('Drafts'), 'scheduled' => __('Scheduled')]"
        selected="drafts"
        expression="showsScheduled ? 'scheduled' : 'drafts'"
        x-on:click="$event.target.dataset.segment && loadDrafts($event.target.dataset.segment === 'scheduled')"
    />

    <div class="relative h-96 mt-2 overflow-y-auto" data-composer-drafts>
        <div class="flex justify-center pt-8" x-show="drafts === null">
            <x-spinner :width="32" />
        </div>

        <p class="pt-8 pr-4 pl-4 text-center text-secondary" x-show="drafts?.length === 0" x-text="showsScheduled ? {{ Js::from(__('You don’t have any scheduled posts')) }} : {{ Js::from(__('You don’t have any drafts')) }}"></p>

        <template x-for="draft in drafts ?? []" :key="draft.id">
            <div class="flex items-center gap-2 pr-4 border-b border-primary hover:bg-tertiary">
                <button type="button" class="flex flex-col gap-1 grow min-w-0 pt-3 pb-3 pl-4 text-left" x-on:click="openDraft(draft.id)">
                    <span class="flex items-center gap-1 text-xs text-secondary">
                        <span x-show="draft.scheduledAt !== null">@svg('calendar', 'fill-current', ['width' => '12', 'aria-hidden' => 'true'])</span>
                        <span x-text="draft.scheduledAt === null ? formatDate(draft.updatedAt) : formatDate(draft.scheduledAt)"></span>
                        <span x-show="draft.thread.length > 0" x-text="{{ Js::from(__(':x posts')) }}.replace(':x', draft.thread.length + 1)"></span>
                    </span>

                    <span class="text-xs text-tint" x-show="draft.parent !== null" x-text="draft.parent?.label"></span>

                    <span class="w-full line-clamp-2 wrap-break-word" x-text="draftSummary(draft)"></span>
                </button>

                <x-circle-button type="button" title="{{ __('Delete Draft') }}" aria-label="{{ __('Delete Draft') }}" x-on:click="deleteDraft(draft.id)">
                    @svg('trash', 'fill-current', ['width' => '14'])
                </x-circle-button>
            </div>
        </template>
    </div>

    <div class="pt-2 pr-4 pb-4 pl-4 border-t border-primary">
        <x-button type="button" variant="secondary" class="w-full" x-bind:disabled="isEmpty || isSaving || isOverLimit" x-on:click="saveDraft()">{{ __('Save as Draft') }}</x-button>
    </div>
</x-feed.composer.dialog>

<x-feed.composer.dialog name="close" :title="__('Save Draft?')">
    <p class="pr-4 pb-4 pl-4 text-center text-secondary">{{ __('You can post it later from your drafts, here or in the app.') }}</p>

    <div class="flex flex-col gap-2 pr-4 pb-4 pl-4">
        <x-button type="button" class="w-full" x-bind:disabled="isSaving || isOverLimit" x-on:click="saveDraft(wasScheduled ? scheduledAt : null).then(isSaved => isSaved && finish())">{{ __('Save Draft') }}</x-button>
        <x-button type="button" variant="secondary" class="w-full" x-on:click="discard()">{{ __('Discard') }}</x-button>
    </div>
</x-feed.composer.dialog>
