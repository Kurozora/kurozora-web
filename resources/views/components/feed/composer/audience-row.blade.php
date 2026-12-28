<div {{ $attributes->merge(['class' => 'flex flex-col gap-4']) }}>
    <div class="flex items-center gap-2 h-9">
        <button
            type="button"
            class="flex items-center gap-1 shrink-0 h-8 pl-3 pr-3 bg-secondary rounded-full text-sm font-semibold text-tint"
            aria-haspopup="dialog"
            x-bind:aria-expanded="dialog === 'audience'"
            x-on:click="openDialog('audience', $event.currentTarget)"
        >
            @foreach (\App\Enums\PostAudience::getInstances() as $option)
                <span x-show="audience === {{ $option->value }}" @if ($option->isNot(\App\Enums\PostAudience::Everyone)) style="display: none;" @endif>{{ $option->title() }}</span>
            @endforeach

            @svg('chevron_down_stroke', 'stroke-current', ['width' => '16', 'fill' => 'none', 'aria-hidden' => 'true'])
        </button>

        <button
            type="button"
            class="flex items-center gap-1 min-w-0 h-8 pl-3 pr-3 bg-secondary rounded-full text-sm font-semibold text-secondary"
            style="display: none;"
            aria-haspopup="dialog"
            title="{{ __('Edit') }}"
            data-schedule-trigger
            x-show="scheduledAt !== null && !isPhone"
            x-on:click="showSchedule($event.currentTarget)"
        >
            @svg('calendar_badge_clock', 'fill-current shrink-0', ['width' => '16', 'aria-hidden' => 'true'])
            <span class="truncate" x-text="scheduleLabel"></span>
        </button>

        <button
            type="button"
            class="flex items-center gap-1 min-w-0 h-8 pl-3 pr-3 bg-secondary rounded-full text-sm font-semibold text-secondary"
            style="display: none;"
            aria-haspopup="dialog"
            title="{{ __('Edit') }}"
            x-show="isSpoiler"
            x-on:click="showSpoiler($event.currentTarget)"
        >
            @svg('eye_slash_fill', 'fill-current shrink-0', ['width' => '16', 'aria-hidden' => 'true'])
            <span class="truncate" x-text="spoilerLabel[0]"></span>
            <span class="shrink-0" x-text="spoilerLabel[1]"></span>
        </button>

        <button type="button" class="shrink-0 ml-auto text-sm font-semibold text-tint" data-composer-inline-only aria-haspopup="dialog" x-on:click="showDrafts($event.currentTarget)">{{ __('Drafts') }}</button>
    </div>

    <div class="p-3 border border-primary rounded-lg" style="display: none;" x-show="draftParent !== null">
        <p class="text-sm text-tint" x-text="draftParent?.label"></p>
        <p class="text-sm text-secondary line-clamp-2" x-text="draftParent?.excerpt"></p>
    </div>
</div>
