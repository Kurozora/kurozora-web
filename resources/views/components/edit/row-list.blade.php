@props(['key', 'help' => null, 'inputs', 'addDraft' => [], 'addLabels' => [], 'addMatches' => [], 'editingIdentity' => null, 'editDraft' => [], 'editLabels' => [], 'editMatches' => [], 'page', 'isChanged' => false, 'needsReview' => false])

<div class="bg-secondary rounded-xl">
    <div class="flex flex-col gap-3 pt-3 pb-3 pl-4 pr-4">
        <x-edit.row-inputs :key="$key" draft-slot="add" :inputs="$inputs" :draft="$addDraft" :labels="$addLabels" :matches="$addMatches">
            <x-slot:actions>
                <button type="button" class="self-end shrink-0 h-10 pl-4 pr-4 bg-tint btn-text-tinted text-sm font-semibold rounded-lg cursor-pointer hover:bg-tint-800" wire:click="addRow('{{ $key }}')">{{ __('Add') }}</button>
            </x-slot:actions>
        </x-edit.row-inputs>

        @if ($editingIdentity === null)
            <x-input-error for="values.{{ $key }}" />
        @endif

        @if ($help || $needsReview || $isChanged)
            <div class="flex flex-wrap items-center gap-3 text-xs">
                @if ($help)
                    <span class="text-secondary">{{ $help }}</span>
                @endif

                @if ($needsReview)
                    <span class="text-secondary">{{ __('Needs Review') }}</span>
                @endif

                @if ($isChanged)
                    <button type="button" class="text-tint cursor-pointer hover:underline" wire:click="undo('{{ $key }}')">{{ __('Undo All') }}</button>
                @endif
            </div>
        @endif
    </div>

    @if (!empty($page['rows']))
        <ul class="ml-4 mr-4 border-t border-primary">
            @foreach ($page['rows'] as $row)
                <li class="flex flex-col gap-3 pt-2 pb-2 [&+&]:border-t [&+&]:border-primary" wire:key="{{ $key }}-row-{{ md5($row['identity']) }}">
                    <div class="flex items-center gap-3 min-h-11">
                        @if (!empty($row['images']))
                            <span @class(['flex shrink-0 gap-1', 'opacity-50' => $row['state'] === 'removed'])>
                                @foreach ($row['images'] as $imageUrl)
                                    <x-edit.thumbnail :url="$imageUrl" :music-id="$row['musicID']" class="h-11 {{ $row['isSquare'] ? 'w-11' : 'w-8' }}" />
                                @endforeach
                            </span>
                        @endif

                        <div class="flex flex-col flex-1 min-w-0">
                            <p @class(['text-sm break-words', 'text-secondary line-through' => $row['state'] === 'removed'])>{{ $row['text'] }}</p>

                            @if (filled($row['detail']))
                                <p class="text-xs text-secondary break-words">{{ $row['detail'] }}</p>
                            @endif
                        </div>

                        @if ($editingIdentity === $row['identity'])
                            <span class="shrink-0 text-xs text-secondary">{{ __('Editing') }}</span>
                        @elseif ($row['state'] !== null)
                            <span class="shrink-0 text-xs text-secondary">{{ match ($row['state']) { 'added' => __('New'), 'changed' => __('Changed'), default => __('Removed') } }}</span>

                            @if ($row['state'] !== 'removed')
                                <button type="button" class="shrink-0 text-xs text-tint cursor-pointer hover:underline" wire:click="editRow('{{ $key }}', {{ \Illuminate\Support\Js::from($row['identity']) }})">{{ __('Edit') }}</button>
                            @endif

                            <button type="button" class="shrink-0 text-xs text-tint cursor-pointer hover:underline" wire:click="undoRow('{{ $key }}', {{ \Illuminate\Support\Js::from($row['identity']) }})">{{ __('Undo') }}</button>
                        @else
                            <button type="button" class="shrink-0 text-xs text-tint cursor-pointer hover:underline" wire:click="editRow('{{ $key }}', {{ \Illuminate\Support\Js::from($row['identity']) }})">{{ __('Edit') }}</button>

                            <button type="button" class="shrink-0 text-red-500 cursor-pointer" wire:click="removeRow('{{ $key }}', {{ \Illuminate\Support\Js::from($row['identity']) }})" title="{{ __('Remove') }}" aria-label="{{ __('Remove') }}">
                                @svg('xmark_circle', 'fill-current', ['width' => 18])
                            </button>
                        @endif
                    </div>

                    @if ($editingIdentity === $row['identity'])
                        <div class="flex flex-col gap-3 pt-3 pb-3 pl-3 pr-3 bg-tertiary rounded-lg">
                            <x-edit.row-inputs :key="$key" draft-slot="edit" :inputs="$inputs" :draft="$editDraft" :labels="$editLabels" :matches="$editMatches">
                                <x-slot:actions>
                                    <div class="flex self-end shrink-0 items-center gap-3 h-10">
                                        <button type="button" class="text-sm text-tint cursor-pointer hover:underline" wire:click="cancelRowEdit('{{ $key }}')">{{ __('Cancel') }}</button>
                                        <button type="button" class="h-10 pl-4 pr-4 bg-tint btn-text-tinted text-sm font-semibold rounded-lg cursor-pointer hover:bg-tint-800" wire:click="saveRowEdit('{{ $key }}')">{{ __('Save') }}</button>
                                    </div>
                                </x-slot:actions>
                            </x-edit.row-inputs>

                            <x-input-error for="values.{{ $key }}" />
                        </div>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif

    @if ($page['lastPage'] > 1)
        <div class="flex items-center justify-between gap-3 min-h-11 ml-4 mr-4 border-t border-primary text-sm">
            <button type="button" @class(['text-tint cursor-pointer hover:underline', 'invisible' => $page['page'] <= 1]) wire:click="showRowPage('{{ $key }}', {{ $page['page'] - 1 }})">{{ __('Previous') }}</button>
            <span class="text-secondary">{{ __(':from to :to of :total', ['from' => number_format(($page['page'] - 1) * \App\Livewire\Anime\EditForm::ROWS_PER_PAGE + 1), 'to' => number_format(min($page['page'] * \App\Livewire\Anime\EditForm::ROWS_PER_PAGE, $page['total'])), 'total' => number_format($page['total'])]) }}</span>
            <button type="button" @class(['text-tint cursor-pointer hover:underline', 'invisible' => $page['page'] >= $page['lastPage']]) wire:click="showRowPage('{{ $key }}', {{ $page['page'] + 1 }})">{{ __('Next') }}</button>
        </div>
    @endif
</div>
