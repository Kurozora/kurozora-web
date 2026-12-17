<section>
    <div class="flex items-center gap-3 min-h-11 pt-1.5 pb-1.5 pl-4 pr-4 bg-secondary rounded-xl">
        <p class="flex-1 min-w-0 text-sm text-secondary">{{ __('Let the daily schedule pick a word it hasn’t used lately.') }}</p>

        <button type="button" class="shrink-0 text-sm text-tint cursor-pointer hover:underline" wire:click="pickScheduledWord">{{ __('Pick a Word') }}</button>
    </div>
</section>
