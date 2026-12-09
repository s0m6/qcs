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
        'indigo' => [
            'label' => 'نيلي متدرج',
            'gradient' => 'from-indigo-600 via-blue-600 to-violet-600',
            'soft' => 'from-indigo-50 to-violet-50',
            'badge' => 'bg-indigo-100 text-indigo-700',
            'ring' => 'ring-indigo-500/20',
        ],
        'emerald' => [
            'label' => 'زمردي متدرج',
            'gradient' => 'from-emerald-600 via-teal-600 to-cyan-600',
            'soft' => 'from-emerald-50 to-teal-50',
            'badge' => 'bg-emerald-100 text-emerald-700',
            'ring' => 'ring-emerald-500/20',
        ],
        'violet' => [
            'label' => 'بنفسجي متدرج',
            'gradient' => 'from-violet-600 via-purple-600 to-fuchsia-600',
            'soft' => 'from-violet-50 to-fuchsia-50',
            'badge' => 'bg-violet-100 text-violet-700',
            'ring' => 'ring-violet-500/20',
        ],
        'amber' => [
            'label' => 'ذهبي متدرج',
            'gradient' => 'from-amber-500 via-orange-500 to-rose-500',
            'soft' => 'from-amber-50 to-orange-50',
            'badge' => 'bg-amber-100 text-amber-800',
            'ring' => 'ring-amber-500/20',
        ],
        'sky' => [
            'label' => 'سماوي متدرج',
            'gradient' => 'from-sky-500 via-cyan-600 to-blue-600',
            'soft' => 'from-sky-50 to-cyan-50',
            'badge' => 'bg-sky-100 text-sky-700',
            'ring' => 'ring-sky-500/20',
        ],
        'rose' => [
            'label' => 'وردي متدرج',
            'gradient' => 'from-rose-500 via-pink-600 to-purple-600',
            'soft' => 'from-rose-50 to-pink-50',
            'badge' => 'bg-rose-100 text-rose-700',
            'ring' => 'ring-rose-500/20',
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
        return $this->hasMany(Quote::class)->orderBy('id');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->withPivot(['can_view', 'can_manage_items', 'can_create_quotes', 'can_approve_quotes'])
            ->withTimestamps();
    }

    /**
     * @return array<string, string>
     */
    public function theme(): array
    {
        return self::COLOR_THEMES[$this->color] ?? self::COLOR_THEMES['indigo'];
    }
}
