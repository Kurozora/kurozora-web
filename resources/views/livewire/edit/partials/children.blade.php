@php
    $children = $this->children;
@endphp

<div>
    <div class="flex items-baseline justify-between gap-3 mb-3 pl-1 pr-1">
        <h2 class="text-lg font-bold">{{ $children['title'] }}</h2>

        <div class="flex items-baseline gap-4">
            @foreach ($children['actions'] ?? [] as $event => $actionName)
                <button type="button" class="text-sm text-tint cursor-pointer hover:underline" x-data x-on:click="$dispatch('{{ $event }}')">{{ $actionName }}</button>
            @endforeach

            @foreach ($children['links'] ?? [] as $url => $linkName)
                <x-simple-link class="text-sm" href="{{ $url }}" wire:navigate>{{ $linkName }}</x-simple-link>
            @endforeach

            @if ($children['newURL'] !== null)
                <x-simple-link class="text-sm" href="{{ $children['newURL'] }}" wire:navigate>{{ $children['newLabel'] }}</x-simple-link>
            @endif
        </div>
    </div>

    <div class="bg-secondary rounded-xl overflow-hidden">
        @forelse ($children['items'] as $child)
            <a class="flex items-center gap-3 pt-2 pb-2 pl-4 pr-4 border-b border-primary last:border-b-0 hover:bg-tertiary" href="{{ $child['editURL'] }}" wire:key="child-{{ $child['key'] }}" wire:navigate>
                <x-edit.thumbnail :url="$child['image']" :class="$child['isWide'] ? 'w-20 h-11' : 'w-8 h-11'" />

                <span class="flex flex-col flex-1 min-w-0">
                    <span class="text-sm break-words">{{ $child['label'] }}</span>
                    <span class="text-xs text-secondary break-words">{{ $child['detail'] }}</span>
                </span>

                <span class="shrink-0 text-sm text-tint">{{ __('Edit') }}</span>
            </a>
        @empty
            <p class="pt-4 pb-4 pl-4 pr-4 text-sm text-secondary">{{ $children['emptyText'] }}</p>
        @endforelse
    </div>

    @if ($children['hasMore'])
        <button type="button" class="mt-3 pl-1 text-sm text-tint cursor-pointer hover:underline" wire:click="showMoreChildren">{{ __('Show More') }}</button>
    @endif
</div>
