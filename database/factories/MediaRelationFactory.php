<?php

namespace Database\Factories;

use App\Enums\MediaRelationType;
use App\Models\Anime;
use App\Models\MediaRelation;
use Illuminate\Database\Eloquent\Factories\Factory;

class MediaRelationFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = MediaRelation::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition(): array
    {
        $anime = Anime::inRandomOrder(mt_rand(1, 999))->first();
        if ($anime == null) {
            $anime = Anime::factory()->create();
        }

        $relatedAnime = Anime::whereNotIn('id', [$anime->id])->inRandomOrder()->first();
        if ($relatedAnime == null) {
            $relatedAnime = Anime::factory()->create();
        }

        return [
            'model_id'      => $anime,
            'model_type'    => $this->faker->randomElement([Anime::class, 'Models\Manga']),
            'relation_id'   => MediaRelationType::getRandomValue(),
            'related_id'    => $relatedAnime,
            'related_type'  => $this->faker->randomElement([Anime::class, 'Models\Manga']),
            'created_at'    => now(),
            'updated_at'    => now(),
        ];
    }
}
