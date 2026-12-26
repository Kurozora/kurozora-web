<?php

namespace App\Console\Commands\Fixers;

use App\Enums\MediaCollection;
use App\Enums\StickerPackType;
use App\Models\Sticker;
use App\Models\StickerPack;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class KurochanStickerPack extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'fix:kurochan_sticker_pack {--dry-run : Reports what would change without writing anything}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Imports the Kuro-chan sticker pack from its WhatsApp manifest into the sticker system.';

    /**
     * The public path of the Kuro-chan WhatsApp pack.
     *
     * @var string
     */
    const string PACK_PATH = 'stickers/whatsapp/kurochan';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $manifestPath = public_path(self::PACK_PATH . '/manifest.json');

        if (!is_file($manifestPath)) {
            $this->error('Manifest not found at ' . $manifestPath);
            return self::FAILURE;
        }

        $manifest = json_decode((string) file_get_contents($manifestPath), true);
        $stickers = $manifest['stickers'] ?? [];

        if (empty($stickers)) {
            $this->error('Manifest has no stickers.');
            return self::FAILURE;
        }

        $this->info(($dryRun ? 'Would import ' : 'Importing ') . count($stickers) . ' sticker(s).');

        if ($dryRun) {
            return self::SUCCESS;
        }

        $pack = StickerPack::updateOrCreate(
            ['slug' => 'kurochan'],
            [
                'name' => 'Kuro-chan',
                'type' => StickerPackType::Free,
                'sort_order' => 0,
            ]
        );

        $pack->updateImageMedia(
            MediaCollection::Symbol(),
            public_path(self::PACK_PATH . '/' . ($manifest['tray_image_file'] ?? 'tray.png'))
        );

        foreach ($stickers as $index => $sticker) {
            $stickerModel = Sticker::updateOrCreate(
                [
                    'sticker_pack_id' => $pack->id,
                    'slug' => Str::before($sticker['image_file'] ?? '', '.'),
                ],
                [
                    'accessibility_text' => $sticker['accessibility_text'] ?? null,
                    'emoji_tags' => $sticker['emojis'] ?? [],
                    'sort_order' => $index,
                ]
            );

            $stickerModel->updateImageMedia(
                MediaCollection::Symbol(),
                public_path(self::PACK_PATH . '/' . $sticker['image_file'])
            );
        }

        $this->info('Done.');

        return self::SUCCESS;
    }
}
