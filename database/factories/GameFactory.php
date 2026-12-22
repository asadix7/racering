<?php

namespace Database\Factories;

use App\Models\Game;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Game> */
class GameFactory extends Factory
{
    protected $model = Game::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->words(3, true),
            'slug' => $this->faker->unique()->slug(),
            'publish' => 1,
            'rankingData' => ['win' => 1, 'lose' => 1, 'draw' => 1],
            'gamePictures' => [],
        ];
    }

    public function teamsEnabled(): static
    {
        return $this->state(['teams_enabled' => true]);
    }
}
