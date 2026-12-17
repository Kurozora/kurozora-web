<?php

namespace Database\Factories;

use App\Enums\Language;
use App\Models\Casting;
use App\Models\Character;
use App\Models\Person;
use Illuminate\Database\Eloquent\Factories\Factory;

class CastingFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Casting::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition(): array
    {
        $character = Character::inRandomOrder(mt_rand(1, 999))->first();
        $person = Person::inRandomOrder(mt_rand(1, 999))->first();

        if ($character == null) {
            $character = Character::factory()->create();
        }
        if ($person == null) {
            $person = Person::factory()->create();
        }

        return [
            'character_id'  => $character->id,
            'person_id'     => $person->id,
            'language_id'   => Language::Japanese,
        ];
    }
}
