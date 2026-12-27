<div class="{{ ($showsHeader ?? true) ? 'pt-4 pb-6' : 'pb-6' }}">
    @if ($showsHeader ?? true)
        <section class="mb-4 xl:safe-area-inset">
            <div class="flex gap-1 pl-4 pr-4">
                <div class="flex flex-wrap items-center w-full">
                    <h1 class="text-2xl font-bold">{{ __('Stickers') }}</h1>
                </div>
            </div>
        </section>
    @endif

    <section class="mb-4 xl:safe-area-inset">
        <div class="pl-4 pr-4">
            <h2 class="text-lg font-bold">{{ __('Add to Messaging App') }}</h2>
        </div>

        <div class="flex flex-wrap gap-4 pl-4 pr-4">
            <a
                class="relative flex flex-col items-center gap-2 pt-2 pb-2 pl-2 pr-2 rounded-xl no-external-icon hover:bg-tertiary"
                style="width: 128px"
                href="{{ config('app.ios.messages_store_url') }}"
                target="_blank"
                rel="noopener"
                title="{{ __('Add to Messages') }}"
            >
                <x-settings.icon brand="messages.webp" size="64px" />
                <p class="text-center leading-tight line-clamp-2">{{ __('Messages') }}</p>
            </a>

            <a
                class="relative flex flex-col items-center gap-2 pt-2 pb-2 pl-2 pr-2 rounded-xl no-external-icon hover:bg-tertiary"
                style="width: 128px"
                href="https://signal.art/addstickers/#pack_id=a132f9a6b200d8978a5f5396decefdde&pack_key=db8680ea74e6f0fcb294bbad8dee75b9f27735a3cf81eb98f9c362a322df3177"
                target="_blank"
                rel="noopener"
                title="{{ __('Add to Signal') }}"
            >
                <x-settings.icon :image-url="asset('stickers/signal/icon.png')" size="64px" />
                <p class="text-center leading-tight line-clamp-2">{{ __('Signal') }}</p>
            </a>

            <a
                class="relative flex flex-col items-center gap-2 pt-2 pb-2 pl-2 pr-2 rounded-xl no-external-icon hover:bg-tertiary"
                style="width: 128px"
                href="https://t.me/addstickers/KuroChanVT"
                target="_blank"
                rel="noopener"
                title="{{ __('Add to Telegram') }}"
            >
                <x-settings.icon :image-url="asset('stickers/telegram/icon.png')" size="64px" />
                <p class="text-center leading-tight line-clamp-2">{{ __('Telegram') }}</p>
            </a>

            <a
                class="relative flex flex-col items-center gap-2 pt-2 pb-2 pl-2 pr-2 rounded-xl no-external-icon hover:bg-tertiary"
                style="width: 128px"
                href="kurozora://stickers/whatsapp"
                title="{{ __('Add to WhatsApp') }}"
            >
                <x-settings.icon :image-url="asset('stickers/whatsapp/kurochan/tray.png')" size="64px" />
                <p class="text-center leading-tight line-clamp-2">{{ __('WhatsApp') }}</p>
            </a>
        </div>

        <div class="mt-2 pl-4 pr-4">
            <p class="text-sm text-secondary">
                {{ __('Adding to WhatsApp requires the :x iOS app.', ['x' => config('app.name')]) }}
                <x-link target="_blank" href="{{ config('app.ios.store_url') }}">{{ __('Get it on the App Store') }}</x-link>
            </p>
        </div>
    </section>

    @if (count($stickers))
        <section class="pt-4 xl:safe-area-inset">
            <div class="pt-4 pl-4 pr-4">
                <h2 class="text-lg font-bold">{{ __('Preview') }}</h2>
            </div>

            <div class="flex flex-wrap gap-4 pl-4 pr-4">
                @foreach ($stickers as $sticker)
                    <div
                        class="relative flex flex-col items-center gap-2 pt-2 pb-2 pl-2 pr-2 rounded-xl hover:bg-tertiary"
                        style="width: 128px"
                        title="{{ $sticker['accessibility_text'] ?? '' }}"
                    >
                        <img
                            src="{{ $stickerUrl($sticker['image_file']) }}"
                            class="w-24 h-24"
                            alt="{{ $sticker['accessibility_text'] ?? '' }}"
                            loading="lazy"
                        >

                        <p class="text-center leading-tight line-clamp-1 text-sm">{{ collect($sticker['emojis'] ?? [])->implode(' ') }}</p>
                    </div>
                @endforeach
            </div>
        </section>
    @endif
</div>
