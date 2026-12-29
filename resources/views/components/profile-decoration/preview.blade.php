@props(['size', 'hasStatus' => false, 'animated' => false, 'expression' => 'picked'])

<div class="relative shrink-0" style="width: {{ $size }}px; height: {{ $size }}px;" aria-hidden="true">
    <div class="relative w-full h-full bg-secondary rounded-full overflow-hidden" @if ($hasStatus) style="mask: url(#svg-mask-avatar-status-round-80);" @endif>
        <img class="w-full h-full object-cover" x-bind:src="profileImage" alt="">
        <div class="absolute inset-0 border border-solid border-black/20 rounded-full"></div>
    </div>

    <template x-if="{{ $expression }}">
        <div class="absolute inset-0 pointer-events-none">
            <x-user.decoration :expression="$expression" :animated="$animated" :has-status="$hasStatus" />
        </div>
    </template>

    @if ($hasStatus)
        <span class="absolute bg-green-500 rounded-full" style="left: 75.6%; top: 75.6%; width: 18.75%; height: 18.75%;"></span>
    @endif
</div>
