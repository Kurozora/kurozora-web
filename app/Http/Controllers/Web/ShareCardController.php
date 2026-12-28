<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\ShareCardRequest;
use App\Support\ShareCardContent;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;

class ShareCardController extends Controller
{
    /**
     * Show every look of the card for a page.
     *
     * @param ShareCardRequest $request
     *
     * @return Application|Factory|View
     */
    public function show(ShareCardRequest $request): Application|Factory|View
    {
        $content = new ShareCardContent($request->sharedModel(), $request->lineKeys());

        if ($request->user() !== null) {
            $content->showEntry($request->user());
        }

        return view('cards.show', [
            'item' => $request->string('item')->value(),
            'lineKeys' => $request->lineKeys(),
            'content' => $content,
        ]);
    }
}
