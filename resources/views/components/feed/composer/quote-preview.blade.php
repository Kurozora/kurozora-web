<div {{ $attributes->merge(['class' => 'relative max-w-prose', 'style' => 'display: none;']) }}>
    <div class="w-full p-3 border border-primary rounded-lg bg-secondary pointer-events-none" x-html="quote?.html ?? ''"></div>

    <x-feed.composer.remove-button x-on:click.stop="setQuote(null)" />
</div>
