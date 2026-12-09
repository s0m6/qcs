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
            'status' => QuoteStatus::Draft,
            'approved_at' => null,
            'approval_notes' => null,
            'approved_by' => null,
            'created_by' => User::factory(),
        ];
    }

    public function approved(): static
    {
        return $this->state(fn (): array => [
            'status' => QuoteStatus::Approved,
            'approved_at' => now()->toDateString(),
            'approved_by' => User::factory(),
        ]);
    }
}
