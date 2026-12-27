<div {{ $attributes->merge(['class' => 'flex flex-col gap-4']) }}>
    <div class="flex items-center justify-between gap-2 h-9">
        <button
            type="button"
            class="flex items-center gap-1 h-8 pl-3 pr-3 border border-primary rounded-full text-sm font-semibold text-tint"
            aria-haspopup="dialog"
            x-on:click="dialog = 'audience'"
        >
            @foreach (\App\Enums\PostAudience::getInstances() as $option)
                <span x-show="audience === {{ $option->value }}" @if ($option->isNot(\App\Enums\PostAudience::Everyone)) style="display: none;" @endif>{{ $option->title() }}</span>
            @endforeach

            @svg('chevron_down_stroke', 'stroke-current', ['width' => '16', 'fill' => 'none', 'aria-hidden' => 'true'])
        </button>

        <button type="button" class="text-sm font-semibold text-tint" data-composer-inline-only x-on:click="showDrafts()">{{ __('Drafts') }}</button>
    </div>

    <div class="p-3 border border-primary rounded-lg" style="display: none;" x-show="draftParent !== null">
        <p class="text-sm text-tint" x-text="draftParent?.label"></p>
        <p class="text-sm text-secondary line-clamp-2" x-text="draftParent?.excerpt"></p>
    </div>
</div>
