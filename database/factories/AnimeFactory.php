<?php

namespace Database\Factories;

use App\Enums\DayOfWeek;
use App\Enums\SeasonOfYear;
use App\Enums\Source;
use App\Enums\Status;
use App\Enums\TitleType;
use App\Enums\TvRating;
use App\Models\Anime;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;

class AnimeFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Anime::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition(): array
    {
        $jaFaker = \Faker\Factory::create('ja_JP');
        $title = $this->faker->sentence;
        $totalEpisodesArray = [10, 12, 24];
        $totalEpisodes = $totalEpisodesArray[array_rand($totalEpisodesArray)];
        $startedAt = Carbon::parse($this->faker->dateTime)->toDate();
        $endedAt = Carbon::parse($startedAt)->addWeeks($totalEpisodes)->toDate();

        return [
            'slug'              => str($title)->slug(),
            'original_title'    => $title,
            'title'             => $title,
            'synopsis'          => $this->faker->realText(),
            'tagline'           => $this->faker->sentence,
            'ja'                => [
                'title'         => $jaFaker->sentence,
                'synopsis'      => $jaFaker->realText(),
                'tagline'       => $jaFaker->sentence,
            ],
            'synonym_titles'    => $this->faker->sentences(),
            'tv_rating_id'      => TvRating::getRandomValue(),
            'media_type_id'     => array_rand(TitleType::names('anime')),
            'source_id'         => Source::getRandomValue(),
            'status_id'         => array_rand(Status::names('anime')),
            'started_at'        => $startedAt,
            'ended_at'          => $endedAt,
            'duration'          => $this->faker->numberBetween(10, 25),
            'air_time'          => $this->faker->time(),
            'air_day'           => DayOfWeek::getRandomValue(),
            'air_season'        => SeasonOfYear::getRandomValue(),
            'is_nsfw'           => $this->faker->boolean,
            'copyright'         => $this->faker->randomElement(['© ', '℗ ', '® ']) . $this->faker->year . ' ' . $this->faker->company,
            'created_at'        => now(),
            'updated_at'        => now(),
        ];
    }
}
