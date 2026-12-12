@switch($viewMode)
    @case('graph')
        @php
            $belowSegments = array_values(array_filter(array_map(fn (array $segment) => $segment['bottom'] ? ['top' => $segment['bottom'], 'bottom' => $segment['bottom']] + $segment : null, $arrangement->laneSegments($graphIndex))));
        @endphp

        <div data-journal-part>
            @foreach ($entry->viewings as $viewing)
                <x-journal.episode-row :viewing="$viewing" :presenter="$presenter">
                    <x-slot:lanes>
                        <x-journal.lanes :segments="$belowSegments" :lane-count="$arrangement->laneCount" />
                    </x-slot:lanes>
                </x-journal.episode-row>
            @endforeach
        </div>
        @break
    @case('timeline')
        <div data-journal-part>
            <x-journal.timeline-episode-labels :entry="$entry" :presenter="$presenter" />
        </div>

        <div data-journal-part>
            <x-journal.timeline-episode-marks :entry="$entry" :series="$series" :scale="$scale" :presenter="$presenter" />
        </div>
        @break
    @default
        <div data-journal-part>
            @foreach ($entry->viewings as $viewing)
                <x-journal.episode-row :viewing="$viewing" :presenter="$presenter" :shows-unknown-date="$viewMode !== 'undated'" />
            @endforeach
        </div>
@endswitch
