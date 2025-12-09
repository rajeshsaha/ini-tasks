<?php

namespace Database\Factories;

use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class TaskFactory extends Factory
{
    protected $model = Task::class;

    public function definition()
    {
        return [
            'title' => $this->faker->sentence(5),
            'description' => $this->faker->optional()->paragraph(),
            'status' => $this->faker->randomElement(['pending','in_progress','completed']),
            'priority' => $this->faker->randomElement(['low','medium','high']),
            'due_date' => $this->faker->optional()->dateTimeBetween('now', '+2 months'),
            'user_id' => User::factory(),
        ];
    }
}
