<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Http;

class GifProxyController extends Controller
{
    /**
     * The hosts this proxy will fetch from.
     *
     * @var array
     */
    protected array $allowedHosts = [
        'nekos.best',
        'cdn.gifukai.com',
    ];

    /**
     * Streams a GIF from an allowed provider through Kurozora's own origin.
     *
     * @param Request $request
     *
     * @return Response|RedirectResponse
     */
    public function show(Request $request): Response|RedirectResponse
    {
        $request->validate([
            'url' => ['bail', 'required', 'url'],
        ]);

        $url = $request->input('url');
        $host = parse_url($url, PHP_URL_HOST);

        abort_unless(in_array($host, $this->allowedHosts, true), 404);

        $response = Http::timeout(10)->get($url);

        abort_unless($response->successful(), 404);

        return response($response->body(), 200, [
            'Content-Type' => $response->header('Content-Type') ?: 'image/gif',
            'Cache-Control' => 'public, max-age=604800, immutable',
            'Cross-Origin-Resource-Policy' => 'cross-origin',
        ]);
    }
}
