@props(['change'])

@if ($change->field === 'synced_lyrics' && $change->operation->is(\App\Enums\ChangeOperation::Add))
    <p {{ $attributes->merge(['class' => 'mt-1 text-xs']) }}>
        <a class="text-tint hover:underline" href="{{ route('songs.edit.lyrics', $change->model_id) . '?' . http_build_query(['change' => $change->id]) }}" target="_blank" rel="noopener">{{ __('Play with Lyrics') }}</a>
    </p>
@endif
