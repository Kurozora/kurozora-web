<x-feed.composer.menu name="audience" :title="__('Choose audience')">
    @foreach (\App\Enums\PostAudience::getInstances() as $option)
        <x-menu.choice :icon="$option->symbol()" expression="audience === {{ $option->value }}" x-on:click="audience = {{ $option->value }}">
            <span>
                {{ $option->title() }}
                <span class="block" style="font-size: 0.625rem; line-height: 0.875rem; opacity: 0.7;">{{ $option->summary() }}</span>
            </span>
        </x-menu.choice>
    @endforeach
</x-feed.composer.menu>

<x-feed.composer.menu
    name="replies"
    :title="__('Who can reply?')"
    :message="__('Choose who can reply to this post. Anyone you mention can always reply.')"
>
    @foreach (\App\Enums\PostReplyPermission::getInstances() as $option)
        <x-menu.choice :icon="$option->symbol()" expression="replyPermission === {{ $option->value }}" x-on:click="replyPermission = {{ $option->value }}">{{ $option->title() }}</x-menu.choice>
    @endforeach
</x-feed.composer.menu>
