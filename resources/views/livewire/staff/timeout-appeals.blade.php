<div class="flex flex-col gap-3 pl-4 pr-4 xl:safe-area-inset">
    @forelse ($this->appeals as $appeal)
        @php
            $timeout = $appeal->timeout;
        @endphp

        <article class="flex flex-col gap-2 pt-3 pb-3 pl-4 pr-4 bg-secondary rounded-xl" wire:key="appeal-{{ $appeal->id }}">
            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm">
                @if ($timeout?->user !== null)
                    <a class="font-semibold text-tint hover:underline" href="{{ route('staff.users.show', $timeout->user) }}" wire:navigate>{{ $timeout->user->username }}</a>
                @endif

                <span class="text-secondary">{{ $timeout?->reason_key?->description }}</span>
                <span class="text-secondary">{{ $timeout?->is_permanent ? __('Permanent') : __('Until :x', ['x' => $timeout?->expires_at?->isoFormat('lll')]) }}</span>
                <span class="text-secondary">{{ __('By :x', ['x' => $timeout?->issuedBy?->username ?? __('a removed account')]) }}</span>
                <time class="ml-auto text-secondary" datetime="{{ $appeal->created_at?->toIso8601String() }}">{{ $appeal->created_at?->diffForHumans() }}</time>
            </div>

            @if (filled($timeout?->note))
                <p class="text-sm text-secondary break-words">{{ __('Staff note: :x', ['x' => $timeout->note]) }}</p>
            @endif

            <p class="text-sm whitespace-pre-line break-words">{{ $appeal->message }}</p>

            @if ($appeal->responded_at === null)
                <x-textarea rows="2" maxlength="2000" placeholder="{{ __('What would you like to tell them?') }}" aria-label="{{ __('Reply') }}" wire:model="responses.{{ $appeal->id }}" />

                <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-sm">
                    <div class="flex-1 min-w-0 min-h-5">
                        <x-input-error :for="'responses.' . $appeal->id" />
                    </div>

                    <button type="button" class="text-tint cursor-pointer hover:underline" wire:click="keep({{ $appeal->id }})">{{ __('Keep Timeout') }}</button>
                    <button type="button" class="text-tint cursor-pointer hover:underline" wire:click="revoke({{ $appeal->id }})">{{ __('End Timeout') }}</button>
                </div>
            @else
                <p class="text-sm break-words"><span class="font-semibold">{{ __('Reply from :x:', ['x' => $appeal->respondedBy?->username ?? __('a removed account')]) }}</span> {{ $appeal->response }}</p>
            @endif
        </article>
    @empty
        <p class="pt-3 pb-3 pl-4 pr-4 bg-secondary text-sm text-secondary rounded-xl">{{ __('No appeals yet.') }}</p>
    @endforelse

    {{ $this->appeals->links() }}
</div>
