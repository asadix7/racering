<?php

namespace Database\Factories;

use App\Models\Game;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Team> */
class TeamFactory extends Factory
{
    protected $model = Team::class;

    public function definition(): array
    {
        return [
            'game_id' => Game::factory()->teamsEnabled(),
            'owner_id' => User::factory()->state(['code_melli' => '', 'cart_number' => '']),
            'creator_id' => fn (array $attributes) => $attributes['owner_id'],
            'name' => $this->faker->words(3, true),
        ];
    }
}
