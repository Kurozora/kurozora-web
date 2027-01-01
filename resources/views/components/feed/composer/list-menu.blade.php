<x-feed.composer.menu name="list" :title="__('List')" :shows-title="false">
    <div x-show="listStyles.some(style => style !== null)">
        <x-menu.item role="menuitem" x-on:click="applyList(null)">{{ __('None') }}</x-menu.item>
        <x-hr class="my-1" />
    </div>

    <x-menu.choice icon="list_bullet" expression="listStyle === 'bulleted'" x-on:click="applyList('bulleted')">{{ __('Bulleted') }}</x-menu.choice>
    <x-menu.choice icon="list_dash" expression="listStyle === 'dashed'" x-on:click="applyList('dashed')">{{ __('Dashed') }}</x-menu.choice>
    <x-menu.choice icon="list_number" expression="listStyle === 'numbered'" x-on:click="applyList('numbered')">{{ __('Numbered') }}</x-menu.choice>
</x-feed.composer.menu>
