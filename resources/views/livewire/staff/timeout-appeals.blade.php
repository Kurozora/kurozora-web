<div class="xl:safe-area-inset" data-unsaved-changes="{{ $this->hasUnsavedChanges ? 'true' : 'false' }}">
    <div class="flex flex-col gap-4 pl-4 pr-4">
        <x-segmented-control
            :label="__('Timeout Appeals')"
            :options="['waiting' => __('Waiting (:x)', ['x' => $this->waitingCount]), 'answered' => __('Answered')]"
            :selected="$status"
            variant="secondary"
            wire-model="status"
        />

        <div class="flex flex-col gap-4 lg:flex-row lg:items-start">
            <div class="flex flex-col h-80 bg-secondary rounded-xl overflow-y-auto lg:w-96 lg:h-[36rem] lg:shrink-0">
                @forelse ($this->appeals->take($limit) as $listedAppeal)
                    @php
                        $listedUser = $listedAppeal->timeout?->user;
                    @endphp

                    <button
                        type="button"
                        @class([
                            'flex items-center gap-3 w-full min-h-16 pt-2 pb-2 pl-4 pr-4 text-left cursor-pointer [&+&]:border-t [&+&]:border-primary',
                            'bg-tertiary' => $listedAppeal->id === $appealID,
                            'hover:bg-tertiary' => $listedAppeal->id !== $appealID,
                        ])
                        wire:key="appeal-row-{{ $listedAppeal->id }}"
                        wire:click="select({{ $listedAppeal->id }})"
                    >
                        <x-user.avatar class="w-10 h-10" :user="$listedUser" />

                        <span class="flex flex-col flex-1 min-w-0">
                            <span class="break-words">{{ $listedUser?->username ?? __('Deleted account') }}</span>
                            <span class="text-xs text-secondary line-clamp-1">{{ $listedAppeal->message }}</span>
                        </span>

                        <time class="shrink-0 text-xs text-secondary" datetime="{{ $listedAppeal->created_at?->toIso8601String() }}">{{ $listedAppeal->created_at?->shortRelativeDiffForHumans() }}</time>
                    </button>
                @empty
                    <p class="flex items-center justify-center h-full pl-6 pr-6 text-sm text-secondary text-center">{{ $status === 'waiting' ? __('No appeals are waiting.') : __('No answered appeals.') }}</p>
                @endforelse

                @if ($this->appeals->count() > $limit)
                    <button type="button" class="shrink-0 min-h-11 border-t border-primary text-sm text-tint cursor-pointer hover:underline" wire:click="loadMore">{{ __('Show More') }}</button>
                @endif
            </div>

            <section class="flex-1 min-w-0">
                @if ($this->appeal === null)
                    <p class="flex items-center justify-center h-40 pl-6 pr-6 bg-secondary text-sm text-secondary text-center rounded-xl">{{ __('Pick an appeal to read it.') }}</p>
                @else
                    @php
                        $appeal = $this->appeal;
                        $timeout = $appeal->timeout;
                    @endphp

                    <div class="flex flex-col bg-secondary rounded-xl" wire:key="appeal-{{ $appeal->id }}">
                        <div class="flex items-center gap-3 ml-4 mr-4 min-h-16 pt-3 pb-3 border-b border-primary">
                            <x-user.avatar class="w-10 h-10" :user="$timeout?->user" />

                            <div class="flex flex-col flex-1 min-w-0">
                                @if ($timeout?->user === null)
                                    <p class="font-semibold">{{ __('Deleted account') }}</p>
                                @else
                                    <a class="font-semibold break-words hover:underline" href="{{ route('staff.users.show', $timeout->user) }}" wire:navigate>{{ $timeout->user->username }}</a>
                                    <p class="text-xs text-secondary">{{ '@' . $timeout->user->slug }}</p>
                                @endif
                            </div>

                            <time class="shrink-0 text-xs text-secondary" datetime="{{ $appeal->created_at?->toIso8601String() }}">{{ __('Appealed :x', ['x' => $appeal->created_at?->diffForHumans()]) }}</time>
                        </div>

                        <x-edit.row :label="__('Reason')">
                            <span class="text-right">{{ $timeout?->reason_key?->description }}</span>
                        </x-edit.row>

                        <x-edit.row :label="__('Length')">
                            @php
                                $endedAt = $timeout?->revoked_at ?? (!$timeout?->is_permanent && $timeout?->expires_at?->isPast() ? $timeout->expires_at : null);
                            @endphp

                            <span class="text-right">
                                @if ($endedAt !== null)
                                    {{ __('Ended :x', ['x' => $endedAt->isoFormat('lll')]) }}
                                @elseif ($timeout?->is_permanent)
                                    {{ __('Permanent') }}
                                @else
                                    {{ __('Until :x', ['x' => $timeout?->expires_at?->isoFormat('lll')]) }}
                                @endif
                            </span>
                        </x-edit.row>

                        <x-edit.row :label="__('Issued By')">
                            <span class="text-right">{{ $timeout?->issuedBy?->username ?? __('Deleted account') }}</span>
                        </x-edit.row>

                        @if (filled($timeout?->note))
                            <x-edit.row :label="__('Staff Note')" :is-stacked="true">
                                <p class="whitespace-pre-line break-words">{{ $timeout->note }}</p>
                            </x-edit.row>
                        @endif

                        <x-edit.row :label="__('Appeal')" :is-stacked="true">
                            <p class="whitespace-pre-line break-words">{{ $appeal->message }}</p>
                        </x-edit.row>

                        @if ($appeal->responded_at === null)
                            <x-edit.row :label="__('Reply')" for="appeal-response" :is-stacked="true">
                                <textarea id="appeal-response" class="w-full min-h-24 p-0 bg-transparent border-0 text-primary leading-relaxed shadow-none resize-y focus:ring-0 focus:outline-none placeholder:text-secondary" rows="4" maxlength="2000" placeholder="{{ __('What would you like to tell them?') }}" wire:model="response"></textarea>
                            </x-edit.row>

                            <div class="flex flex-wrap items-center gap-x-4 gap-y-2 pt-3 pb-3 pl-4 pr-4 border-t border-primary text-sm">
                                <div class="flex-1 min-w-48 min-h-5">
                                    <x-input-error for="response" />
                                </div>

                                <button type="button" class="text-tint cursor-pointer hover:underline" wire:click="keep" wire:loading.attr="disabled">{{ __('Keep Timeout') }}</button>
                                <button type="button" class="pt-2 pb-2 pl-4 pr-4 bg-tint btn-text-tinted font-semibold rounded-lg cursor-pointer hover:bg-tint-800" wire:click="revoke" wire:loading.attr="disabled">{{ __('End Timeout') }}</button>
                            </div>
                        @else
                            <x-edit.row :label="__('Reply from :x', ['x' => $appeal->respondedBy?->username ?? __('a removed account')])" :is-stacked="true">
                                <p class="whitespace-pre-line break-words">{{ $appeal->response }}</p>
                            </x-edit.row>

                            <div class="flex items-center gap-3 pt-3 pb-3 pl-4 pr-4 border-t border-primary text-sm" x-data="{ isConfirming: false }">
                                <p class="flex-1 min-w-0 text-secondary" x-text="isConfirming ? @js(__('Press again to delete the appeal and its reply.')) : @js(__('Delete the appeal once you no longer need it.'))">{{ __('Delete the appeal once you no longer need it.') }}</p>

                                <span class="inline-flex justify-end w-16">
                                    <button type="button" class="text-red-500 cursor-pointer hover:underline" x-show="!isConfirming" x-on:click="isConfirming = true">{{ __('Delete') }}</button>
                                    <button type="button" class="text-red-500 cursor-pointer hover:underline" x-show="isConfirming" x-cloak wire:click="delete">{{ __('Delete') }}</button>
                                </span>
                            </div>
                        @endif
                    </div>
                @endif
            </section>
        </div>
    </div>
</div>
