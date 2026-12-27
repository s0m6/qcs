<?php

namespace Database\Factories;

use App\Enums\QuoteStatus;
use App\Models\Category;
use App\Models\Quote;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Quote>
 */
class QuoteFactory extends Factory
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
            'title' => 'عرض '.fake()->numberBetween(1, 20),
            'notes' => fake()->sentence(),
            'quote_date' => now()->toDateString(),
            'sort_order' => 0,
            'status' => QuoteStatus::Open,
            'locked_at' => null,
            'lock_notes' => null,
            'locked_by' => null,
            'created_by' => User::factory(),
        ];
    }

    public function locked(): static
    {
        return $this->state(fn (): array => [
            'status' => QuoteStatus::Locked,
            'locked_at' => now()->toDateString(),
            'locked_by' => User::factory(),
        ]);
    }
}
