<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Report;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Report>
 */
class ReportFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'category_id' => Category::factory(),
            'title' => fake()->sentence(5),
            'description' => fake()->paragraph(),
            'address' => fake()->streetAddress(),
            'status' => 'pending',
            'ai_analysis_status' => 'not_configured',
        ];
    }
}
