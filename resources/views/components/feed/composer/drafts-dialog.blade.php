<x-feed.composer.dialog name="drafts" :title="__('Drafts')">
    <x-slot:accessory>
        <x-segmented-control
            variant="secondary"
            :label="__('Drafts')"
            :options="['drafts' => __('Drafts'), 'scheduled' => __('Scheduled')]"
            selected="drafts"
            expression="showsScheduled ? 'scheduled' : 'drafts'"
            x-on:click="$event.target.dataset.segment && loadDrafts($event.target.dataset.segment === 'scheduled')"
        />
    </x-slot:accessory>

    <div data-composer-drafts>
        <div class="flex justify-center pt-8" x-show="drafts === null">
            <x-spinner :width="32" />
        </div>

        <p class="pt-8 pr-4 pl-4 text-center text-secondary" x-show="drafts?.length === 0" x-text="showsScheduled ? {{ Js::from(__('You don’t have any scheduled posts')) }} : {{ Js::from(__('You don’t have any drafts')) }}"></p>

        <template x-for="(draft, index) in drafts ?? []" :key="draft.id">
            <div class="flex items-center gap-2 pr-4 border-primary hover:bg-tertiary" x-bind:class="{ 'border-t': index > 0 }">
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

    <x-slot:footer>
        <x-button type="button" class="w-full h-10" x-bind:disabled="isEmpty || isSaving || isOverLimit" x-on:click="saveDraft()">{{ __('Save as Draft') }}</x-button>
    </x-slot:footer>
</x-feed.composer.dialog>
