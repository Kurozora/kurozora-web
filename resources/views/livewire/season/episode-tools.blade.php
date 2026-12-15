<div>
    <x-dialog-modal model="isUsingTools" maxWidth="md">
        <x-slot:title>
            {{ __('Episode Tools') }}
        </x-slot:title>

        <x-slot:content>
            <div class="flex flex-col gap-4 pt-4 pb-4 pl-4 pr-4">
                <div>
                    <label class="block text-sm font-semibold mb-2" for="episode-tool">{{ __('Tool') }}</label>

                    <x-select id="episode-tool" wire:model.live="tool">
                        @foreach ($this->toolNames as $toolKey => $toolName)
                            <option value="{{ $toolKey }}">{{ $toolName }}</option>
                        @endforeach
                    </x-select>

                    <p class="h-15 mt-2 text-sm text-secondary sm:h-10">{{ $this->description }}</p>
                </div>

                <div class="flex gap-3 h-18" wire:key="episode-tool-options-{{ $tool }}">
                    @switch ($tool)
                        @case (\App\Services\EpisodeToolsService::ADD)
                            <div class="flex-1 min-w-0">
                                <label class="block text-sm font-semibold mb-2" for="episode-tool-count">{{ __('Episodes') }}</label>
                                <x-input id="episode-tool-count" class="w-full" type="number" min="1" max="{{ \App\Services\EpisodeToolsService::ADD_LIMIT }}" placeholder="12" wire:model.live.debounce.400ms="options.count" />
                            </div>

                            <div class="flex-1 min-w-0">
                                <label class="block text-sm font-semibold mb-2" for="episode-tool-first-aired-at">{{ __('First Airs in Japan') }}</label>
                                <x-input id="episode-tool-first-aired-at" class="w-full" type="datetime-local" wire:model.live.debounce.400ms="options.first_aired_at" />
                            </div>

                            <div class="flex-1 min-w-0">
                                <label class="block text-sm font-semibold mb-2" for="episode-tool-interval">{{ __('Days Apart') }}</label>
                                <x-input id="episode-tool-interval" class="w-full" type="number" min="0" max="365" placeholder="7" wire:model.live.debounce.400ms="options.interval_days" />
                            </div>
                            @break
                        @case (\App\Services\EpisodeToolsService::SHIFT)
                            <div class="flex-1 min-w-0">
                                <label class="block text-sm font-semibold mb-2" for="episode-tool-from">{{ __('From Episode') }}</label>
                                <x-input id="episode-tool-from" class="w-full" type="number" min="0" placeholder="1" wire:model.live.debounce.400ms="options.from_number" />
                            </div>

                            <div class="flex-1 min-w-0">
                                <label class="block text-sm font-semibold mb-2" for="episode-tool-days">{{ __('Days') }}</label>
                                <x-input id="episode-tool-days" class="w-full" type="number" min="-365" max="365" placeholder="7" wire:model.live.debounce.400ms="options.days" />
                            </div>
                            @break
                        @case (\App\Services\EpisodeToolsService::FILLER)
                            <div class="flex-1 min-w-0">
                                <label class="block text-sm font-semibold mb-2" for="episode-tool-from">{{ __('From Episode') }}</label>
                                <x-input id="episode-tool-from" class="w-full" type="number" min="0" placeholder="30" wire:model.live.debounce.400ms="options.from_number" />
                            </div>

                            <div class="flex-1 min-w-0">
                                <label class="block text-sm font-semibold mb-2" for="episode-tool-to">{{ __('To Episode') }}</label>
                                <x-input id="episode-tool-to" class="w-full" type="number" min="0" placeholder="45" wire:model.live.debounce.400ms="options.to_number" />
                            </div>

                            <div class="flex-1 min-w-0">
                                <label class="block text-sm font-semibold mb-2" for="episode-tool-filler-kind">{{ __('Kind') }}</label>
                                <x-select id="episode-tool-filler-kind" wire:model.live="options.filler_kind">
                                    @foreach ($this->fillerKinds as $fillerKind => $fillerKindName)
                                        <option value="{{ $fillerKind }}">{{ $fillerKindName }}</option>
                                    @endforeach
                                </x-select>
                            </div>
                            @break
                        @case (\App\Services\EpisodeToolsService::COPY)
                            <div class="flex-1 min-w-0">
                                <label class="block text-sm font-semibold mb-2" for="episode-tool-field">{{ __('Field') }}</label>
                                <x-select id="episode-tool-field" wire:model.live="options.field">
                                    <option value="duration">{{ __('Duration') }}</option>
                                    <option value="tv_rating_id">{{ __('TV Rating') }}</option>
                                    <option value="is_nsfw">{{ __('NSFW') }}</option>
                                </x-select>
                            </div>

                            <div class="flex-1 min-w-0" wire:key="episode-tool-value-{{ $options['field'] ?? '' }}">
                                <label class="block text-sm font-semibold mb-2" for="episode-tool-value">{{ __('Value') }}</label>

                                @switch ($options['field'] ?? '')
                                    @case ('tv_rating_id')
                                        <x-select id="episode-tool-value" wire:model.live="options.value">
                                            @foreach ($this->tvRatings as $tvRatingID => $tvRatingName)
                                                <option value="{{ $tvRatingID }}">{{ $tvRatingName }}</option>
                                            @endforeach
                                        </x-select>
                                        @break
                                    @case ('is_nsfw')
                                        <x-select id="episode-tool-value" wire:model.live="options.value">
                                            <option value="0">{{ __('No') }}</option>
                                            <option value="1">{{ __('Yes') }}</option>
                                        </x-select>
                                        @break
                                    @default
                                        <x-input id="episode-tool-value" class="w-full" type="number" min="0" placeholder="1440" wire:model.live.debounce.400ms="options.value" />
                                @endswitch
                            </div>
                            @break
                        @case (\App\Services\EpisodeToolsService::MOVE)
                            <div class="flex-1 min-w-0">
                                <label class="block text-sm font-semibold mb-2" for="episode-tool-from">{{ __('From Episode') }}</label>
                                <x-input id="episode-tool-from" class="w-full" type="number" min="0" placeholder="13" wire:model.live.debounce.400ms="options.from_number" />
                            </div>

                            <div class="flex-1 min-w-0">
                                <label class="block text-sm font-semibold mb-2" for="episode-tool-to">{{ __('To Episode') }}</label>
                                <x-input id="episode-tool-to" class="w-full" type="number" min="0" placeholder="24" wire:model.live.debounce.400ms="options.to_number" />
                            </div>

                            <div class="flex-1 min-w-0">
                                <label class="block text-sm font-semibold mb-2" for="episode-tool-target">{{ __('Season') }}</label>
                                <x-select id="episode-tool-target" wire:model.live="options.target">
                                    @foreach ($this->targetSeasons as $targetKey => $targetName)
                                        <option value="{{ $targetKey }}">{{ $targetName }}</option>
                                    @endforeach
                                </x-select>
                            </div>
                            @break
                        @default
                            <p class="flex items-center justify-center w-full text-sm text-secondary bg-secondary rounded-lg">{{ __('This tool has no options.') }}</p>
                    @endswitch
                </div>

                <p class="-mb-2 text-sm font-semibold">{{ $this->summary }}</p>

                <div class="h-41 pt-2 pb-2 pl-3 pr-3 bg-secondary rounded-lg overflow-y-auto">
                    @if (!empty($this->plan['blockers']))
                        <p class="flex items-center justify-center h-full text-sm text-center text-secondary">{{ $this->plan['blockers'][0] }}</p>
                    @else
                        @forelse ($this->previewRows as $row)
                            <div class="flex items-center justify-between h-8 gap-3 text-sm" wire:key="episode-tool-{{ $row['key'] }}">
                                <span class="min-w-0 truncate">{{ $row['title'] }}</span>
                                <span class="shrink-0 text-secondary">{{ $row['detail'] }}</span>
                            </div>
                        @empty
                            <p class="flex items-center justify-center h-full text-sm text-secondary">{{ __('There’s nothing for this tool to change.') }}</p>
                        @endforelse
                    @endif
                </div>

                <div>
                    <label class="block text-sm font-semibold mb-2" for="episode-tool-note">{{ $this->takesNote ? __('Note') : __('No Note Needed') }}</label>

                    <x-textarea
                        id="episode-tool-note"
                        rows="2"
                        maxlength="1000"
                        placeholder="{{ $this->takesNote ? __('The broadcast took a week off.') : '' }}"
                        :disabled="!$this->takesNote"
                        wire:model="note"
                    />

                    <x-input-error for="note" class="mt-1" />
                </div>
            </div>
        </x-slot:content>

        <x-slot:footer>
            <x-outlined-button wire:click="$set('isUsingTools', false)" wire:loading.attr="disabled">
                {{ __('Cancel') }}
            </x-outlined-button>

            <x-button class="ml-2" wire:click="apply" wire:loading.attr="disabled" :disabled="!$this->canApply">
                {{ __('Apply') }}
            </x-button>
        </x-slot:footer>
    </x-dialog-modal>
</div>
