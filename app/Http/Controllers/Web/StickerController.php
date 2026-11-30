<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;

class StickerController extends Controller
{
    /**
     * The public path of the WhatsApp sticker pack.
     *
     * @var string WHATSAPP_PACK_PATH
     */
    const string WHATSAPP_PACK_PATH = 'stickers/whatsapp/kurochan';

    /**
     * Show the sticker packs.
     *
     * @return Application|Factory|View
     */
    public function index(): Application|Factory|View
    {
        return view('stickers.index', $this->viewData());
    }

    /**
     * Show the sticker packs in settings.
     *
     * @return Application|Factory|View
     */
    public function settings(): Application|Factory|View
    {
        return view('profile.settings.stickers', $this->viewData());
    }

    /**
     * The stickers of the WhatsApp pack and the URL builder of their images.
     *
     * @return array
     */
    private function viewData(): array
    {
        $manifestPath = public_path(self::WHATSAPP_PACK_PATH . '/manifest.json');
        $stickers = is_file($manifestPath)
            ? (json_decode((string) file_get_contents($manifestPath), true)['stickers'] ?? [])
            : [];

        return [
            'stickers' => $stickers,
            'stickerUrl' => fn (string $fileName): string => asset(self::WHATSAPP_PACK_PATH . '/' . $fileName),
        ];
    }
}
