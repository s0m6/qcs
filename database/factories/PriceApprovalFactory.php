<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\PriceApproval;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PriceApproval>
 */
class PriceApprovalFactory extends Factory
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
            'title' => 'اعتماد سعر #'.fake()->numberBetween(1, 10),
            'notes' => null,
            'total_amount' => 0,
            'is_modified' => false,
            'sort_order' => 1,
            'snapshot' => [
                'base_quote_id' => null,
                'quotes' => [],
                'items' => [],
                'total_approved' => 0,
            ],
            'approved_by' => User::factory(),
            'approved_at' => now(),
        ];
    }
}
