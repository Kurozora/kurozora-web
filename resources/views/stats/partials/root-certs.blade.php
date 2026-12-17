@php
    $checkedAt = is_array($rootCertsStatus) && isset($rootCertsStatus['checked_at']) ? \Illuminate\Support\Carbon::parse($rootCertsStatus['checked_at']) : null;
    [$headerIcon, $headerColor, $headerTitle] = match (true) {
        !is_array($rootCertsStatus) => ['questionmark', 'text-secondary', __('Not checked yet')],
        $checkedAt === null || $checkedAt->diffInHours() > 36 => ['exclamationmark_circle', 'text-yellow-500', __('The last check is old')],
        !($rootCertsStatus['ok'] ?? false) => ['xmark_circle', 'text-red-500', __('A certificate changed')],
        default => ['checkmark_circle', 'text-green-500', __('Every certificate matches Apple’s')],
    };
    $fileStates = collect(['AppleRootCA-G2.cer', 'AppleRootCA-G3.cer'])->mapWithKeys(function (string $fileName) use ($rootCertsStatus) {
        $file = $rootCertsStatus['files'][$fileName] ?? null;

        return [$fileName => match (true) {
            !is_array($file) => ['questionmark', 'text-secondary', __('No data yet')],
            !($file['disk_ok'] ?? false) => ['xmark_circle', 'text-red-500', __('The committed certificate doesn’t match its pin')],
            !($file['remote_reachable'] ?? false) => ['exclamationmark_circle', 'text-yellow-500', __('apple.com couldn’t be reached, and the pin on disk is intact')],
            !($file['remote_ok'] ?? false) => ['xmark_circle', 'text-red-500', __('apple.com serves a different certificate')],
            default => ['checkmark_circle', 'text-green-500', __('Matches the pin on disk and apple.com')],
        }];
    });
@endphp

<div class="flex flex-col gap-2">
    <div class="bg-secondary rounded-xl">
        <div class="flex items-center gap-3 ml-4 mr-4 min-h-11 pt-2 pb-2">
            <span class="shrink-0 {{ $headerColor }}">@svg($headerIcon, 'fill-current', ['width' => 18])</span>

            <div class="flex flex-col flex-1 min-w-0">
                <p>{{ $headerTitle }}</p>
                <p class="text-xs text-secondary">{{ $checkedAt === null ? __('No check time is known.') : __('Checked :x', ['x' => $checkedAt->diffForHumans()]) }}</p>
            </div>

            <form method="POST" action="{{ route('admin.apple-root-certs.refresh') }}">
                @csrf
                <button type="submit" class="shrink-0 text-sm text-tint cursor-pointer hover:underline">{{ __('Check Now') }}</button>
            </form>
        </div>

        @foreach ($fileStates as $fileName => [$fileIcon, $fileColor, $fileState])
            <div class="flex items-center gap-3 ml-4 mr-4 min-h-11 pt-2 pb-2 border-t border-primary">
                <span class="shrink-0 {{ $fileColor }}">@svg($fileIcon, 'fill-current', ['width' => 18])</span>

                <div class="flex flex-col flex-1 min-w-0">
                    <p class="font-mono text-sm">{{ $fileName }}</p>
                    <p class="text-xs text-secondary">{{ $fileState }}</p>
                </div>
            </div>
        @endforeach
    </div>
</div>
