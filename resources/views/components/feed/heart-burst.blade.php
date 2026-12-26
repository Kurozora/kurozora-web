@php
    // Each sparkle is [start x, start y, end x, end y, color], in em.
    $sparkles = [
        [0.32476, -2.4375, 0.32476, -3, '#ff8080'],
        [-0.32476, -2.0625, -0.32476, -2.625, '#ffed80'],
        [2.1082, -1.26585, 2.54798, -1.61656, '#ffed80'],
        [1.41004, -1.53985, 1.84982, -1.89057, '#a4ff80'],
        [2.30412, 0.85901, 2.85252, 0.98418, '#a4ff80'],
        [2.08305, 0.14233, 2.63145, 0.2675, '#80ffc8'],
        [0.76499, 2.33702, 1.00905, 2.84381, '#80ffc8'],
        [1.18748, 1.71734, 1.43154, 2.22414, '#80c8ff'],
        [-1.35019, 2.0552, -1.59425, 2.562, '#80c8ff'],
        [-0.60229, 1.99916, -0.84635, 2.50595, '#a480ff'],
        [-2.44865, 0.22578, -2.99705, 0.35095, '#a480ff'],
        [-1.93852, 0.77557, -2.48692, 0.90073, '#ff80ed'],
        [-1.70323, -1.77366, -2.14301, -2.12438, '#ff80ed'],
        [-1.81501, -1.03204, -2.25479, -1.38275, '#ff8080'],
    ];
    $startShadow = collect($sparkles)->map(fn ($sparkle) => "{$sparkle[0]}em {$sparkle[1]}em 0 0em {$sparkle[4]}")->implode(', ');
    $endShadow = collect($sparkles)->map(fn ($sparkle) => "{$sparkle[2]}em {$sparkle[3]}em 0 -0.1875em {$sparkle[4]}")->implode(', ');
@endphp

@once
    <style>
        [data-heart-burst] {
            font-size: 9.78px;
        }

        [data-heart-burst-ring],
        [data-heart-burst-sparkles],
        [data-heart-burst-icon] {
            position: absolute;
            top: 50%;
            left: 50%;
            pointer-events: none;
        }

        [data-heart-burst-ring] {
            box-sizing: border-box;
            margin: -2.25em;
            border: solid 2.25em var(--tint-color);
            border-radius: 50%;
            width: 4.5em;
            height: 4.5em;
            transform: scale(0);
            animation: heart-burst-ring 1s ease-out;
        }

        [data-heart-burst-sparkles] {
            margin: -0.1875em;
            border-radius: 50%;
            width: 0.375em;
            height: 0.375em;
            box-shadow: {{ $endShadow }};
            animation: heart-burst-sparkles 1s ease-out;
        }

        [data-heart-burst-icon] {
            margin: -6px;
            width: 12px;
            height: 12px;
            background: center / contain no-repeat;
            transform: translate(var(--end-x), var(--end-y)) scale(0);
            animation: heart-burst-icon 1s ease-out;
        }

        @keyframes heart-burst-heart {
            0%, 17.5% {
                transform: scale(0);
            }
        }

        @keyframes heart-burst-ring {
            15% {
                transform: scale(1);
                border-width: 2.25em;
            }

            30%, 100% {
                transform: scale(1);
                border-width: 0;
            }
        }

        @keyframes heart-burst-sparkles {
            0%, 20% {
                opacity: 0;
            }

            25% {
                opacity: 1;
                box-shadow: {{ $startShadow }};
            }
        }

        @keyframes heart-burst-icon {
            0%, 20% {
                opacity: 0;
            }

            25% {
                opacity: 1;
                transform: translate(var(--start-x), var(--start-y)) scale(1);
            }
        }

        @media (prefers-reduced-motion: reduce) {
            [data-heart-burst] {
                display: none;
            }

            [data-heart-burst-heart] {
                animation: none !important;
            }
        }
    </style>
@endonce

<span class="absolute inset-0" data-heart-burst x-show="bursting" x-cloak aria-hidden="true">
    <span data-heart-burst-ring></span>

    <template x-if="!burstIcon">
        <span data-heart-burst-sparkles></span>
    </template>

    <template x-if="burstIcon">
        <span>
            @foreach ($sparkles as [$startX, $startY, $endX, $endY])
                <span
                    data-heart-burst-icon
                    style="--start-x: {{ $startX }}em; --start-y: {{ $startY }}em; --end-x: {{ $endX }}em; --end-y: {{ $endY }}em;"
                    x-bind:style="{ backgroundImage: `url('${burstIcon}')` }"
                ></span>
            @endforeach
        </span>
    </template>
</span>
