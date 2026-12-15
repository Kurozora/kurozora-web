@foreach ($this->sectionNames as $sectionKey => $sectionName)
    <button
        type="button"
        class="group flex items-center justify-between gap-2 pt-2 pb-2 pl-3 pr-3 rounded-lg text-sm text-left cursor-pointer hover:bg-tertiary data-[selected]:bg-tint data-[selected]:btn-text-tinted"
        data-edit-section="{{ $sectionKey }}"
        @if ($section === $sectionKey) data-selected @endif
    >
        <span>{{ $sectionName }}</span>

        @if ($this->sectionStates[$sectionKey]['hasError'])
            <span class="shrink-0 w-2 h-2 bg-red-500 rounded-full"></span>
        @elseif ($this->sectionStates[$sectionKey]['changes'] > 0)
            <span class="flex items-center justify-center shrink-0 min-w-5 h-5 pl-1.5 pr-1.5 bg-tint btn-text-tinted text-xs font-semibold rounded-full group-data-[selected]:bg-white group-data-[selected]:text-tint">{{ $this->sectionStates[$sectionKey]['changes'] }}</span>
        @endif
    </button>
@endforeach
