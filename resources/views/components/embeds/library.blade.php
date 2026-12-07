@props(['url', 'title', 'height', 'automaticHeight' => false])

@php
    $origin = rtrim(config('app.url'), '/');
@endphp

<iframe frameborder="no" style="width:100%;border:0;border-radius:12px;background:transparent;" height="{{ $height }}" loading="lazy" src="{{ $url }}" title="{{ $title }}"></iframe>@if ($automaticHeight)<script>addEventListener("message",function(e){var h=e.data&&e.data.kurozoraEmbedHeight;if(e.origin!=="{{ $origin }}"||!h)return;document.querySelectorAll("iframe").forEach(function(f){if(f.contentWindow===e.source)f.style.height=h+"px"})})</script>@endif
