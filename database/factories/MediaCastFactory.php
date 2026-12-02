<?php

namespace Database\Factories;

use App\Models\Anime;
use App\Models\CastRole;
use App\Models\Casting;
use App\Models\MediaCast;
use Illuminate\Database\Eloquent\Factories\Factory;

class MediaCastFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = MediaCast::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition(): array
    {
        $anime = Anime::inRandomOrder(mt_rand(1, 999))->first();
        $castRole = CastRole::inRandomOrder()->first();

        if ($anime == null) {
            $anime = Anime::factory()->create();
        }
        if ($castRole == null) {
            $castRole = CastRole::factory()->create();
        }

        return [
            'model_type'    => $anime->getMorphClass(),
            'model_id'      => $anime->id,
            'casting_id'    => Casting::factory(),
            'cast_role_id'  => $castRole->id,
        ];
    }
}
