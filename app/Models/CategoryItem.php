<?php

namespace App\Models;

use Database\Factories\CategoryItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CategoryItem extends Model
{
    /** @use HasFactory<CategoryItemFactory> */
    use HasFactory;

    protected $fillable = [
        'category_id',
        'name',
        'unit',
        'sort_order',
        'created_by',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function prices(): HasMany
    {
        return $this->hasMany(QuoteItemPrice::class);
    }
}
