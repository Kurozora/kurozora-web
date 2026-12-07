<?php

namespace App\Http\Resources;

use App\Enums\ThemeSlot;
use App\Models\LibraryEmbed;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LibraryEmbedResource extends JsonResource
{
    /**
     * The resource instance.
     *
     * @var LibraryEmbed $resource
     */
    public $resource;

    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     *
     * @return array
     */
    public function toArray(Request $request): array
    {
        $libraryEmbed = $this->resource;

        return [
            'id' => $libraryEmbed->public_id,
            'type' => 'library-embeds',
            'href' => route('api.me.library.embeds.details', $libraryEmbed, false),
            'attributes' => [
                'kind' => $libraryEmbed->kind,
                'status' => $libraryEmbed->status,
                'sortType' => $libraryEmbed->sort_type,
                'sortOption' => $libraryEmbed->sort_option,
                'titleCount' => $libraryEmbed->title_count,
                'layout' => $libraryEmbed->layout,
                'cellStyle' => $libraryEmbed->cell_style,
                'imageColumnCount' => $libraryEmbed->image_column_count,
                'appearance' => $libraryEmbed->appearance,
                'lightTheme' => $this->theme(ThemeSlot::LIGHT),
                'darkTheme' => $this->theme(ThemeSlot::DARK),
                'showsHeader' => $libraryEmbed->shows_header,
                'showsFullTitles' => $libraryEmbed->shows_full_titles,
                'showsProgress' => $libraryEmbed->shows_progress,
                'showsRating' => $libraryEmbed->shows_rating,
                'hasAutomaticHeight' => $libraryEmbed->has_automatic_height,
                'hasTransparentBackground' => $libraryEmbed->has_transparent_background,
                'websites' => $libraryEmbed->allowed_origins ?? [],
                'height' => $libraryEmbed->frameHeight(),
                'version' => $libraryEmbed->previewVersion(),
                'embedURL' => route('embed.library', $libraryEmbed),
                'embedCode' => $libraryEmbed->embedCode(),
                'jsonURL' => route('embed.library.json', $libraryEmbed),
                'imageURL' => route('embed.library.card', $libraryEmbed),
                'libraryURL' => $libraryEmbed->libraryUrl(),
                'libraryTitle' => $libraryEmbed->libraryTitle(),
            ],
        ];
    }

    /**
     * The identifier, name and preview colors of the theme in the given appearance slot.
     *
     * @param string $slot
     *
     * @return array
     */
    protected function theme(string $slot): array
    {
        return [
            'id' => $this->resource->themeIdentifier($slot),
            'name' => $this->resource->themeName($slot),
            'colors' => $this->resource->themePreviewColors($slot),
        ];
    }
}
