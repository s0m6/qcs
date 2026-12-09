<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\CategoryItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CategoryItem>
 */
class CategoryItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'category_id' => Category::factory(),
            'name' => fake()->words(3, true),
            'unit' => fake()->randomElement(['حبة', 'متر', 'كرتون', null]),
            'sort_order' => 1,
            'created_by' => User::factory(),
        ];
    }
}
