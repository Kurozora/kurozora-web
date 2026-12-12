<div data-journal-day-list="{{ $day->key }}">
    @foreach ($day->entries as $entry)
        <x-journal.entry-row :entry="$entry" :presenter="$presenter" view-mode="calendar" />
    @endforeach
</div>
