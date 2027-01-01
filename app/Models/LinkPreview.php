<?php

namespace App\Models;

use App\Enums\LinkPreviewType;
use App\Services\LinkPreviewService;
use Throwable;

class LinkPreview extends KModel
{
    // Table name
    const string TABLE_NAME = 'link_previews';
    protected $table = self::TABLE_NAME;

    /**
     * The sites whose pages show a single GIF.
     *
     * @var string[]
     */
    const array GIF_HOSTS = ['klipy.com', 'www.klipy.com'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array
     */
    protected function casts(): array
    {
        return [
            'type' => LinkPreviewType::class,
            'fetched_at' => 'datetime',
        ];
    }

    /**
     * Returns the URL of the GIF on the linked page.
     *
     * @return string|null
     */
    public function gifURL(): ?string
    {
        $isGIFPage = in_array(strtolower((string) parse_url($this->url, PHP_URL_HOST)), static::GIF_HOSTS, true);

        return $isGIFPage && $this->hasImage() ? $this->media_url : null;
    }

    /**
     * Whether the media of the linked page is an image.
     *
     * @return bool
     */
    protected function hasImage(): bool
    {
        return preg_match('/^https:\/\/[^?#]+\.(?:gif|png|jpe?g|webp)(?:[?#]|$)/i', (string) $this->media_url) === 1;
    }

    /**
     * Render the link preview.
     *
     * @return string The rendered view for the link preview.
     *
     * @throws Throwable
     */
    public function render(): string
    {
        $gifURL = $this->gifURL();

        if ($gifURL !== null) {
            return view('link-previews.gif', ['url' => $gifURL])->render();
        }

        if ($this->handler) {
            $handler = app(LinkPreviewService::class)->getHandlerByKey($this->handler);

            if ($handler && method_exists($handler, 'render')) {
                return $handler->render($this)
                    ->render();
            }
        }

        return $this->renderDefault();
    }

    /**
     * Render the default link preview.
     *
     * @return string The rendered view for the default link preview.
     *
     * @throws Throwable
     */
    protected function renderDefault(): string
    {
        return view('link-previews.default', [
            'type' => $this->hasImage() ? LinkPreviewType::LINK() : $this->type,
            'url' => $this->url,
            'author' => $this->author,
            'title' => $this->title,
            'description' => $this->description,
            'media_url' => $this->media_url,
            'embed_html' => $this->embed_html,
        ])->render();
    }
}
