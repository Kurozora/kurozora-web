<div
    id="videoPlayerContainer"
    player-src="{{ $url }}"
    x-data="{
        player: null,
        initPlayer() {
            this.player = new PlyrManager('#videoPlayerContainer', {
                mediaMetadata: {
                    title: @js($title),
                    artist: @js($artist),
                    album: @js($album),
                    artwork: @js($artworks)
                },
                poster: @js($poster),
                urls: {
                    download: @js($url)
                },
                youtube: {
                    origin: '{{ config('app.url') }}'
                },
                currentTime: {{ $currentTime ?? 0 }}
            })
        }
    }"
    x-init="window.PlyrManager ? initPlayer() : window.addEventListener('plyrmanagerloaded', () => initPlayer(), { once: true })"
    wire:ignore
>
    <iframe
        id="youtubePlayer"
        width="1920"
        height="1080"
    >
    </iframe>
</div>
