<div>
    @if ($this->entries->isNotEmpty() || $this->getPage() > 1)
        <section class="xl:safe-area-inset">
            <div class="relative flex flex-wrap pl-4 pr-4" style="gap: 1.25rem 1rem;">
                @island(name: 'entries')
                    @if ($this->startsList)
                        <x-load-previous :paginator="$this->entries" island="entries" />
                    @endif

                    @foreach ($this->entries as $entry)
                        <x-lockups.in-common-lockup :user="$user" :entry="$entry" :is-new="$section === 'discoveries'" />
                    @endforeach

                    @if ($this->endsList)
                        <x-load-more :paginator="$this->entries" island="entries" />
                    @endif
                @endisland
            </div>

            <div class="flex justify-center">
                <x-spinner class="pt-4 pb-4" wire:target="loadMore" />
            </div>
        </section>
    @else
        <x-empty-state image="empty_anime_library.webp" :heading="__('No Titles')" :description="__('No titles found with the selected criteria.')" />
    @endif
</div>
