@php
    $stateLooks = [
        'unknown' => ['questionmark', 'text-secondary'],
        'stale' => ['exclamationmark_circle', 'text-yellow-500'],
        'failed' => ['xmark_circle', 'text-red-500'],
        'ok' => ['checkmark_circle', 'text-green-500'],
    ];
    [$headerIcon, $headerColor] = $stateLooks[$rootCertificates['state']];
@endphp

<div class="flex flex-col gap-2">
    <div class="bg-secondary rounded-xl">
        <div class="flex items-center gap-3 ml-4 mr-4 min-h-11 pt-2 pb-2">
            <span class="shrink-0 {{ $headerColor }}">@svg($headerIcon, 'fill-current', ['width' => 18])</span>

            <div class="flex flex-col flex-1 min-w-0">
                <p>{{ $rootCertificates['title'] }}</p>
                <p class="text-xs text-secondary">{{ $rootCertificates['checkedAt'] === null ? __('No check time is known.') : __('Checked :x', ['x' => $rootCertificates['checkedAt']->diffForHumans()]) }}</p>
            </div>

            <form method="POST" action="{{ route('admin.apple-root-certs.refresh') }}">
                @csrf
                <button type="submit" class="shrink-0 text-sm text-tint cursor-pointer hover:underline">{{ __('Check Now') }}</button>
            </form>
        </div>

        @foreach ($rootCertificates['files'] as $file)
            @php
                [$fileIcon, $fileColor] = $stateLooks[$file['state']];
            @endphp
            <div class="flex items-center gap-3 ml-4 mr-4 min-h-11 pt-2 pb-2 border-t border-primary">
                <span class="shrink-0 {{ $fileColor }}">@svg($fileIcon, 'fill-current', ['width' => 18])</span>

                <div class="flex flex-col flex-1 min-w-0">
                    <p class="font-mono text-sm">{{ $file['name'] }}</p>
                    <p class="text-xs text-secondary">{{ $file['message'] }}</p>
                </div>
            </div>
        @endforeach
    </div>
</div>
