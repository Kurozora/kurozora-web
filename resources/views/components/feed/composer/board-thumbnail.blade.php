@props(['kind'])

<span class="flex flex-col items-center justify-center gap-1 w-28 h-28 shrink-0 bg-primary rounded-lg" aria-hidden="true">
    @switch ($kind->value)
        @case (\App\Enums\PostBoardKind::TierList)
            @foreach (['S' => 2, 'A' => 3, 'B' => 2, 'C' => 1] as $letter => $count)
                <span class="flex items-center gap-1 w-20">
                    <span class="flex items-center justify-center w-5 h-5 text-xs font-bold rounded-sm" style="background-color: {{ \App\Models\PostBoard::TIERS[$letter] }}; color: #1d2030;">{{ $letter }}</span>

                    @for ($index = 0; $index < $count; $index++)
                        <span class="h-5 bg-tertiary rounded-sm" style="width: 0.875rem;"></span>
                    @endfor
                </span>
            @endforeach
            @break
        @case (\App\Enums\PostBoardKind::TopTen)
            @for ($rank = 1; $rank <= 3; $rank++)
                <span class="flex items-center gap-2 w-20">
                    <span class="w-3 text-sm font-bold">{{ $rank }}</span>
                    <span class="bg-tertiary rounded-sm" style="width: 1.25rem; height: 1.7857rem;"></span>
                    <span class="grow h-1 bg-tertiary rounded-full"></span>
                </span>
            @endfor
            @break
        @default
            @php($hasPrompts = $kind->is(\App\Enums\PostBoardKind::Challenge))

            @for ($row = 0; $row < ($hasPrompts ? 2 : 3); $row++)
                <span class="flex gap-1">
                    @for ($column = 0; $column < 3; $column++)
                        <span class="flex flex-col items-center gap-1">
                            <span class="bg-tertiary rounded-sm" style="width: 1.25rem; height: 1.7857rem;"></span>

                            @if ($hasPrompts)
                                <span class="w-4 h-1 bg-tertiary rounded-full"></span>
                            @endif
                        </span>
                    @endfor
                </span>
            @endfor
    @endswitch
</span>
