<?php

namespace Database\Factories;

use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class PostFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Post::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition(): array
    {
        $user = User::inRandomOrder()->first();

        if ($user == null) {
            $user = User::factory()->create();
        }

        return [
            'user_id'                   => $user,
            'parent_post_id'    => null,
            'content'                   => $this->faker->sentence,
            'created_at'                => now(),
            'updated_at'                => now(),
        ];
    }
}
