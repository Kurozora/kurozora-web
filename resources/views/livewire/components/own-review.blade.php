@php
    $review = $this->review;
@endphp

<div @class(['flex lockup-review-grid' => $review, 'hidden' => !$review])>
    @if ($review)
        <x-lockups.review-lockup :review="$review" :is-row="false" :review-box-id="$reviewBoxID" wire:key="review-{{ $review->id }}-{{ $review->updated_at?->timestamp }}" />
    @endif
</div>
