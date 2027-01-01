@props(['title', 'isNamed' => false, 'isCovered' => 'isCovered', 'reveal' => 'isCovered = false'])

@if ($title === null)
    {{ $slot }}
@elseif ($isNamed)
    <span data-named-cover>
        <span>
            <x-text-cover :title="$title" :is-covered="$isCovered" :reveal="$reveal">{{ $slot }}</x-text-cover>
        </span>

        <x-text-cover-label
            :title="$title"
            x-bind:style="{ visibility: {{ $isCovered }} ? 'visible' : 'hidden' }"
            x-on:mousedown.stop=""
            x-on:click.stop.prevent="{{ $reveal }}"
        />
    </span>
@else
    <span
        class="spoiler pointer-events-auto"
        role="button"
        tabindex="0"
        title="{{ $title }}"
        data-text-cover
        x-bind:class="{ 'spoiler pointer-events-auto': {{ $isCovered }}, 'spoiled': !({{ $isCovered }}) }"
        x-bind:role="{{ $isCovered }} ? 'button' : null"
        x-bind:tabindex="{{ $isCovered }} ? 0 : null"
        x-bind:title="{{ $isCovered }} ? @js($title) : null"
        x-on:mousedown="if ({{ $isCovered }}) $event.stopPropagation()"
        x-on:click="if ({{ $isCovered }}) { $event.preventDefault(); $event.stopPropagation(); {{ $reveal }} }"
        x-on:keydown.enter.self="$el.click()"
    ><span>{{ $slot }}</span></span>
@endif
