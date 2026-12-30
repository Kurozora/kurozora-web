@props(['isShown'])

<span class="absolute bottom-4 right-4 w-6 h-6 rounded-full" style="background: rgb(0 0 0 / 30%); box-shadow: inset 0 0 0 2px rgb(255 255 255 / 80%);">
    <span class="absolute inset-0 rounded-full bg-tint text-white" data-recap-card-checkmark @if (!$isShown) hidden @endif>
        <span class="flex items-center justify-center w-full h-full">@svg('checkmark', 'fill-current', ['width' => 12])</span>
    </span>
</span>
