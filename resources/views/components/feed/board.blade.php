@props(['board', 'credit' => '', 'isPreview' => false])

@php
    $attributes ??= new \Illuminate\View\ComponentAttributeBag();
    $credit ??= '';
    $isTierList = $board->kind->is(\App\Enums\PostBoardKind::TierList);
    $isTopTen = $board->kind->is(\App\Enums\PostBoardKind::TopTen);
    $items = $board->shownItems();
    $tiers = collect(\App\Models\PostBoard::TIERS)
        ->keys()
        ->map(fn (string $letter, int $tier) => ['letter' => $letter, 'items' => $items->where('tier', $tier)])
        ->filter(fn (array $tier) => $isTierList && $tier['items']->isNotEmpty());
@endphp

<div
    {{ $attributes->merge(['class' => 'bg-secondary rounded-xl overflow-hidden', 'style' => 'max-width: 26rem; container-type: inline-size;']) }}
    role="group"
    aria-label="{{ $board->title }}"
    data-board
>
    @foreach ($tiers as $tier)
        <div class="flex {{ $loop->first ? '' : 'border-t border-primary' }}" style="min-height: 4.5rem;" role="group" aria-label="{{ $tier['letter'] }}">
            <div class="flex items-center justify-center w-10 shrink-0 text-lg font-bold" style="background-color: {{ \App\Models\PostBoard::TIERS[$tier['letter']] }}; color: #1d2030;">{{ $tier['letter'] }}</div>

            <div class="flex flex-wrap items-center gap-1 grow min-w-0 pt-1 pr-1 pb-1 pl-1">
                @foreach ($tier['items'] as $item)
                    <x-feed.board-item :item="$item" height="4rem" :is-preview="$isPreview" />
                @endforeach
            </div>
        </div>
    @endforeach

    @if ($isTopTen)
        <div class="flex items-end justify-center gap-2 pt-3 pr-2 pl-2">
            @foreach ([1 => '26cqw', 0 => '32cqw', 2 => '26cqw'] as $index => $width)
                @if ($items->has($index))
                    <div class="flex flex-col items-center gap-1">
                        <x-feed.board-cell :item="$items[$index]" :width="$width" :is-preview="$isPreview" />
                        <span class="text-lg font-bold">{{ $index + 1 }}</span>
                    </div>
                @endif
            @endforeach
        </div>

        <div class="flex justify-center gap-1 pt-2 pr-2 pl-2">
            @foreach ($items->slice(3) as $index => $item)
                <div class="flex flex-col items-center">
                    <x-feed.board-cell :item="$item" width="calc((100cqw - 2.5rem) / 7)" :is-preview="$isPreview" />
                    <span class="text-sm font-semibold">{{ $index + 1 }}</span>
                </div>
            @endforeach
        </div>
    @elseif (!$isTierList)
        <div class="flex flex-wrap justify-center gap-2 pt-2 pr-2 pl-2">
            @foreach ($items as $item)
                <div class="flex flex-col items-center gap-1" style="width: calc((100cqw - 2rem) / 3);">
                    <x-feed.board-cell :item="$item" width="calc((100cqw - 2rem) / 3)" :is-preview="$isPreview" />

                    @if ($item->prompt !== null)
                        <span class="text-xs font-semibold text-center">{{ $item->prompt }}</span>
                    @endif
                </div>
            @endforeach
        </div>
    @endif

    <div class="flex items-center justify-between gap-3 pt-2 pr-3 pb-2 pl-3 {{ $isTierList ? 'border-t border-primary' : '' }}">
        <div class="flex flex-col min-w-0">
            <span class="font-semibold">{{ $board->title }}</span>
            <span class="text-sm text-secondary" data-board-credit="{{ $credit }}">{{ $board->countLabel() }}</span>
        </div>

        <span class="hidden shrink-0 text-sm text-secondary" data-board-site>kurozora.app</span>
    </div>
</div>
