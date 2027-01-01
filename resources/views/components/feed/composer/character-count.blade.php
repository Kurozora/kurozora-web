@php($radius = 12.5)
@php($circumference = 2 * M_PI * $radius)

<div class="relative flex items-center justify-center shrink-0 w-7 h-7" x-ref="charCount" translate="no" role="status" x-bind:aria-label="{{ Js::from(__(':x characters left')) }}.replace(':x', charLimit - charCount)">
    <svg
        class="absolute inset-0"
        width="28"
        height="28"
        viewBox="0 0 28 28"
        fill="none"
        stroke-width="2.5"
        style="transform: rotate(-90deg);"
        aria-hidden="true"
        x-bind:style="{ visibility: charLimit - charCount > -10 ? 'inherit' : 'hidden' }"
    >
        <circle class="text-secondary" cx="14" cy="14" r="{{ $radius }}" stroke="currentColor" style="opacity: 0.3;" />
        <circle
            cx="14"
            cy="14"
            r="{{ $radius }}"
            stroke-linecap="round"
            stroke-dasharray="{{ $circumference }}"
            style="stroke: var(--tint-color); stroke-dashoffset: {{ $circumference }}; opacity: 0;"
            x-bind:style="{
                stroke: charCount >= charLimit ? '#ff3b30' : charLimit - charCount <= 20 ? '#ff9500' : 'var(--tint-color)',
                strokeDashoffset: {{ $circumference }} * (1 - Math.min(1, charCount / charLimit)),
                opacity: charCount > 0 ? 1 : 0,
            }"
        />
    </svg>

    <span
        class="relative font-semibold tabular-nums"
        style="font-size: 0.6875rem; display: none;"
        aria-hidden="true"
        x-show="charLimit - charCount <= 20"
        x-bind:class="charCount >= charLimit ? 'text-red-500' : 'text-secondary'"
        x-text="charLimit - charCount"
    ></span>
</div>
