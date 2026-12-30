<section id="polls" class="pb-8">
    <x-section-nav class="pt-4 xl:safe-area-inset-scroll">
        <x-slot:title>
            {{ __('Polls') }}
        </x-slot:title>
    </x-section-nav>

    <div class="flex gap-4 pl-4 pr-4 snap-mandatory snap-x scroll-pl-4 overflow-x-scroll no-scrollbar xl:safe-area-inset-scroll">
        @foreach ($polls as $poll)
            <x-lockups.poll-card :poll="$poll" :position="$loop->index" />
        @endforeach
    </div>
</section>