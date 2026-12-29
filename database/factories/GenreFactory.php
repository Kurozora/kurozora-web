<?php

namespace Database\Factories;

use App\Models\Genre;
use App\Enums\TvRating;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

class GenreFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Genre::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition(): array
    {
        $name = $this->faker->name();

        return [
            'mal_id' => $this->faker->randomNumber(),
            'tv_rating_id' => TvRating::getRandomValue(),
            'slug' => $this->faker->slug(),
            'original_name' => $name,
            'name' => $name,
            'color' => $this->faker->hexColor(),
            'background_color_1' => $this->faker->hexColor(),
            'background_color_2' => $this->faker->hexColor(),
            'text_color_1' => $this->faker->hexColor(),
            'text_color_2' => $this->faker->hexColor(),
            'description' => $this->faker->text(),
            'is_nsfw' => $this->faker->boolean(),
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ];
    }
}
