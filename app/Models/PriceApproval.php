<?php

namespace App\Models;

use Database\Factories\PriceApprovalFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PriceApproval extends Model
{
    /** @use HasFactory<PriceApprovalFactory> */
    use HasFactory;

    protected $fillable = [
        'category_id',
        'title',
        'notes',
        'total_amount',
        'is_modified',
        'sort_order',
        'snapshot',
        'approved_by',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'total_amount' => 'decimal:2',
            'is_modified' => 'boolean',
            'sort_order' => 'integer',
            'snapshot' => 'array',
            'approved_at' => 'datetime',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * Build a map of category_item_id => min_price from the frozen snapshot.
     *
     * @return array<int, float|null>
     */
    public function itemPriceMap(): array
    {
        $map = [];
        $items = $this->snapshot['items'] ?? [];

        foreach ($items as $entry) {
            if (! isset($entry['category_item_id'])) {
                continue;
            }
            $itemId = (int) $entry['category_item_id'];
            $value = $entry['approved_price'] ?? $entry['min_price'] ?? null;
            $map[$itemId] = $value !== null ? (float) $value : null;
        }

        return $map;
    }
}
