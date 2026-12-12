@props(['scale', 'now'])

@foreach ($scale->months as $month)
    <span class="absolute top-0 h-full" style="left: {{ $scale->x($month) }}; border-left: 1px solid var(--primary-separator-color);" aria-hidden="true"></span>
@endforeach

<span class="absolute top-0 h-full" style="left: {{ $scale->x($now) }}; border-left: 1px dashed var(--primary-text-color);" aria-hidden="true"></span>
