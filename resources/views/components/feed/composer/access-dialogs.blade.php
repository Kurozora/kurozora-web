<x-feed.composer.dialog name="audience" :title="__('Choose audience')">
    <div class="pb-2" role="radiogroup" aria-label="{{ __('Choose audience') }}">
        @foreach (\App\Enums\PostAudience::getInstances() as $option)
            <x-feed.composer.option
                :option="$option"
                :summary="$option->summary()"
                selected="audience === {{ $option->value }}"
                x-on:click="audience = {{ $option->value }}; closeDialog()"
            />
        @endforeach
    </div>
</x-feed.composer.dialog>

<x-feed.composer.dialog name="replies" :title="__('Who can reply?')">
    <p class="pr-4 pb-2 pl-4 text-sm text-secondary">{{ __('Choose who can reply to this post. Anyone you mention can always reply.') }}</p>

    <div class="pb-2" role="radiogroup" aria-label="{{ __('Who can reply?') }}">
        @foreach (\App\Enums\PostReplyPermission::getInstances() as $option)
            <x-feed.composer.option
                :option="$option"
                selected="replyPermission === {{ $option->value }}"
                x-on:click="replyPermission = {{ $option->value }}; closeDialog()"
            />
        @endforeach
    </div>
</x-feed.composer.dialog>
