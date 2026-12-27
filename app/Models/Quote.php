<?php

namespace App\Models;

use App\Enums\QuoteStatus;
use Database\Factories\QuoteFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Quote extends Model
{
    /** @use HasFactory<QuoteFactory> */
    use HasFactory;

    protected $fillable = [
        'category_id',
        'title',
        'notes',
        'quote_date',
        'sort_order',
        'status',
        'locked_at',
        'lock_notes',
        'locked_by',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => QuoteStatus::class,
            'quote_date' => 'date',
            'locked_at' => 'date',
            'sort_order' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function locker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'locked_by');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(QuoteAttachment::class)->orderBy('id');
    }

    public function prices(): HasMany
    {
        return $this->hasMany(QuoteItemPrice::class);
    }

    public function isLocked(): bool
    {
        return $this->status === QuoteStatus::Locked;
    }

    public function isOpen(): bool
    {
        return $this->status === QuoteStatus::Open;
    }

    public function totalAmount(): float
    {
        return (float) $this->prices->sum('price');
    }
}
