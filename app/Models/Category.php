<?php

namespace App\Models;

use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'color',
        'created_by',
    ];

    public const COLOR_THEMES = [
        'gold' => [
            'label' => 'ذهبي رئيسي',
            'solid' => 'bg-[#c9a76e]',
            'banner' => 'bg-[#0f0e0c] border-b-4 border-[#c9a76e]',
            'soft' => 'bg-[#f7f2e8]',
            'badge' => 'bg-[#f7f2e8] text-[#7c5f2e]',
            'ring' => 'ring-[#c9a76e]/30',
        ],
        'obsidian' => [
            'label' => 'أسود فاحم',
            'solid' => 'bg-[#0f0e0c]',
            'banner' => 'bg-[#0f0e0c] border-b-4 border-[#c9a76e]',
            'soft' => 'bg-[#f3f1ed]',
            'badge' => 'bg-[#0f0e0c] text-[#c9a76e]',
            'ring' => 'ring-[#0f0e0c]/20',
        ],
        'bronze' => [
            'label' => 'برونزي دافئ',
            'solid' => 'bg-[#9a7840]',
            'banner' => 'bg-[#1c1a16] border-b-4 border-[#c9a76e]',
            'soft' => 'bg-[#f5efe4]',
            'badge' => 'bg-[#f5efe4] text-[#6e5225]',
            'ring' => 'ring-[#9a7840]/25',
        ],
        'emerald' => [
            'label' => 'زمردي',
            'solid' => 'bg-emerald-700',
            'banner' => 'bg-[#0f0e0c] border-b-4 border-emerald-500',
            'soft' => 'bg-emerald-50',
            'badge' => 'bg-emerald-100 text-emerald-800',
            'ring' => 'ring-emerald-600/20',
        ],
        'slate' => [
            'label' => 'رمادي داكن',
            'solid' => 'bg-slate-700',
            'banner' => 'bg-[#0f0e0c] border-b-4 border-slate-400',
            'soft' => 'bg-slate-100',
            'badge' => 'bg-slate-200 text-slate-800',
            'ring' => 'ring-slate-500/20',
        ],
        'amber' => [
            'label' => 'كهرماني',
            'solid' => 'bg-amber-700',
            'banner' => 'bg-[#0f0e0c] border-b-4 border-[#c9a76e]',
            'soft' => 'bg-amber-50',
            'badge' => 'bg-amber-100 text-amber-800',
            'ring' => 'ring-amber-600/20',
        ],
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(CategoryItem::class)->orderBy('sort_order')->orderBy('id');
    }

    public function quotes(): HasMany
    {
        return $this->hasMany(Quote::class)->orderBy('sort_order')->orderBy('id');
    }

    public function priceApprovals(): HasMany
    {
        return $this->hasMany(PriceApproval::class)->orderBy('sort_order')->orderBy('id');
    }

    public function nextColumnSortOrder(): int
    {
        $maxQuoteOrder = (int) ($this->quotes()->max('sort_order') ?? 0);
        $maxApprovalOrder = (int) ($this->priceApprovals()->max('sort_order') ?? 0);

        return max($maxQuoteOrder, $maxApprovalOrder) + 1;
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->withPivot(['can_view', 'can_manage_items', 'can_create_quotes', 'can_lock_quotes', 'can_approve_prices', 'can_view_approvals_only'])
            ->withTimestamps();
    }

    /**
     * @return array<string, string>
     */
    public function theme(): array
    {
        if (isset(self::COLOR_THEMES[$this->color])) {
            return self::COLOR_THEMES[$this->color];
        }

        return self::COLOR_THEMES['gold'];
    }
}
