@props(['user' => null])

@php
    use App\Enums\UserLibraryKind;
    use App\Services\LibraryCopyService;
    use Illuminate\Support\Facades\Vite;

    $kinds = UserLibraryKind::getValues();
    $offlinePages = [
        'version' => Vite::manifestHash(),
        'libraries' => (object) array_combine($kinds, array_map(fn (int $kind) => LibraryCopyService::pageURL($user, $kind), $kinds)),
        'settings' => [
            route('profile.settings', absolute: false),
            route('profile.settings.library', absolute: false),
            route('profile.settings.display', absolute: false),
            route('profile.settings.icon', absolute: false),
            route('profile.settings.motion', absolute: false),
            route('profile.settings.music', absolute: false),
            route('profile.settings.theme', absolute: false),
            route('profile.settings.notifications', absolute: false),
        ],
    ];
    $labels = [
        'syncing' => __('Syncing…'),
        'never' => __('Never synced'),
        'now' => __('Synced just now'),
        'minutes' => __('Last synced :x minutes ago', ['x' => '__count__']),
        'hour' => __('Last synced :x hour ago', ['x' => '__count__']),
        'hours' => __('Last synced :x hours ago', ['x' => '__count__']),
        'date' => __('Last synced on :x', ['x' => '__date__']),
        'failure' => [
            'title' => __('Library'),
            'message' => __('Something went wrong. Try again.'),
        ],
    ];
@endphp

<div
    hidden
    data-library-sync="{{ $user?->uuid }}"
    data-library-offline-pages="{{ json_encode($offlinePages, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES) }}"
    @if ($user)
        data-library-sync-version="{{ (int) $user->state_version }}"
        data-library-sync-time="{{ now()->timestamp }}"
        data-library-sync-addresses="{{ json_encode((object) array_combine($kinds, array_map(fn (int $kind) => LibraryCopyService::titlesURL($user, $kind), $kinds)), JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES) }}"
        data-library-sync-labels="{{ json_encode($labels, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE) }}"
    @endif
></div>
