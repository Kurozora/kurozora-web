<div wire:init="loadSection">
    <x-settings.select-row
        image="tv-rating"
        :title="__('TV Rating')"
        :value="$this->selectedTvRatingName"
        :disabled="auth()->user()->cannot('update_tv_rating', $user)"
        wire:model="state.tv_rating"
        wire:change="updatePreferredTvRating"
    >
        <option value="-1" @selected($state['tv_rating'] == -1)>{{ __('Allow All Titles') }}</option>
        @foreach ($this->tvRatings as $tvRating)
            <option value="{{ $tvRating->weight }}" @selected($tvRating->weight == $state['tv_rating'])>{{ $tvRating->full_name }}</option>
        @endforeach
    </x-settings.select-row>

    <x-input-error class="pb-2 pl-4 pr-4" for="tv_rating" />
</div>
