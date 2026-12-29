<?php

namespace App\Support;

use App\Models\ProfileDecoration;
use Illuminate\Database\Eloquent\Collection;

/**
 * Holds every profile decoration for the length of a request.
 */
class ProfileDecorations
{
    /**
     * The loaded decorations keyed by their ID.
     *
     * @var Collection|null
     */
    private ?Collection $decorations = null;

    /**
     * Every decoration in the order people pick from.
     *
     * @return Collection
     */
    public function all(): Collection
    {
        return $this->decorations ??= ProfileDecoration::with(['media'])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->keyBy('id');
    }

    /**
     * The website's representation of every decoration keyed by its slug.
     *
     * @return array
     */
    public function choices(): array
    {
        return $this->all()
            ->map(fn (ProfileDecoration $decoration) => [
                'kind' => $decoration->kind->value,
                'slug' => $decoration->slug,
                'name' => $decoration->name,
                'isPremium' => (bool) $decoration->is_premium,
                'url' => $decoration->imageUrl(),
                'staticUrl' => $decoration->staticImageUrl(),
            ])
            ->keyBy('slug')
            ->all();
    }

    /**
     * The decoration with the given ID.
     *
     * @param int|null $decorationID
     *
     * @return ProfileDecoration|null
     */
    public function find(?int $decorationID): ?ProfileDecoration
    {
        return $decorationID === null ? null : $this->all()->get($decorationID);
    }
}
