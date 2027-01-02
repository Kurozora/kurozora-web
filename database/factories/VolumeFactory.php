<?php

namespace Database\Factories;

use App\Enums\VolumeKind;
use App\Models\Manga;
use App\Models\Volume;
use Illuminate\Database\Eloquent\Factories\Factory;

class VolumeFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Volume::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition(): array
    {
        static $number = 1;

        return [
            'manga_id' => Manga::factory(),
            'number' => $number++,
            'kind' => VolumeKind::Regular,
            'title' => $this->faker->sentence(3),
            'synopsis' => $this->faker->paragraph(),
            'published_year' => $this->faker->numberBetween(1980, 2025),
            'published_month' => $this->faker->numberBetween(1, 12),
            'published_day' => $this->faker->numberBetween(1, 28),
            'page_count' => $this->faker->numberBetween(160, 240),
        ];
    }
}
