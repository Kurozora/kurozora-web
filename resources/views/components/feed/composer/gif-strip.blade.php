@props(['gifs'])

<div {{ $attributes->merge(['class' => 'w-full max-w-prose', 'style' => 'container-type: inline-size;']) }} x-on:contextmenu.prevent>
    <div class="flex no-scrollbar" data-composer-gifs x-bind:data-image-row="{{ $gifs }}.length > 2 ? '' : null" x-bind:style="window.markdown.galleryStyle({{ $gifs }}.map(gif => window.markdown.sizedImageUrl(gif)))">
        <template x-for="(gif, gifIndex) in {{ $gifs }}" :key="gifIndex">
            <div class="relative shrink-0 h-full bg-secondary rounded-2xl overflow-hidden" x-bind:style="window.markdown.galleryTileStyle(window.markdown.sizedImageUrl(gif))">
                <img :src="gif.previewUrl" class="w-full h-full object-cover pointer-events-none" alt="" draggable="false">

                {{ $slot }}
            </div>
        </template>
    </div>
</div>
