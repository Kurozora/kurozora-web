<x-feed.composer.dialog name="audience" :title="__('Choose audience')">
    <div class="pb-4" role="radiogroup" aria-label="{{ __('Choose audience') }}">
        @foreach (\App\Enums\FeedMessageAudience::getInstances() as $option)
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

    <div role="radiogroup" aria-label="{{ __('Who can reply?') }}">
        @foreach (\App\Enums\FeedMessageReplyPermission::getInstances() as $option)
            <x-feed.composer.option
                :option="$option"
                selected="pendingReplyPermission === {{ $option->value }}"
                x-on:click="pendingReplyPermission = {{ $option->value }}"
            />
        @endforeach
    </div>

    <div class="pt-2 pr-4 pb-4 pl-4">
        <x-button type="button" class="w-full" x-on:click="replyPermission = pendingReplyPermission; closeDialog()">{{ __('Apply') }}</x-button>
    </div>
</x-feed.composer.dialog>
