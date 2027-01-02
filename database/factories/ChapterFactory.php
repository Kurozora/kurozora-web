<?php

namespace Database\Factories;

use App\Enums\ChapterKind;
use App\Models\Chapter;
use App\Models\Manga;
use Illuminate\Database\Eloquent\Factories\Factory;

class ChapterFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Chapter::class;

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
            'kind' => ChapterKind::Regular,
            'title' => $this->faker->sentence(3),
            'published_year' => $this->faker->numberBetween(1980, 2025),
            'published_month' => $this->faker->numberBetween(1, 12),
            'published_day' => $this->faker->numberBetween(1, 28),
            'page_start' => 1,
            'page_end' => $this->faker->numberBetween(16, 24),
        ];
    }
}
