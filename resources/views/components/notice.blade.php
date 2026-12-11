@props(['icon', 'title'])

<div {{ $attributes->merge(['class' => 'flex items-center gap-3 pl-5 pr-5 border border-primary bg-blur backdrop-blur-sm shadow-lg']) }} style="height: 60px; min-width: 160px; max-width: 300px; border-radius: 20px;">
    @svg($icon, 'shrink-0 fill-current', ['width' => '22', 'aria-hidden' => 'true'])

    <p class="min-w-0 font-semibold truncate" style="font-size: 17px;">{{ $title }}</p>
</div>
