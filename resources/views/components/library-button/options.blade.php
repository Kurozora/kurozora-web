@props(['statuses'])

<option value="-1" selected hidden disabled>{{ str(__('Add'))->upper() }}</option>

@foreach ($statuses as $key => $status)
    <option value="{{ $key }}">{{ __($status) }}</option>
@endforeach

<template x-if="status >= 0">
    <option class="text-red-500" value="-2">{{ __('Remove from Library') }}</option>
</template>
