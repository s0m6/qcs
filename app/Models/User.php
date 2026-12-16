<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'has_all_categories'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'has_all_categories' => 'boolean',
        ];
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class)
            ->withPivot(['can_view', 'can_manage_items', 'can_create_quotes', 'can_lock_quotes', 'can_approve_prices', 'can_view_approvals_only'])
            ->withTimestamps();
    }

    /**
     * Check whether the user can perform an ability within a given category.
     */
    public function canInCategory(Category $category, string $ability): bool
    {
        if ($this->hasRole('super-admin')) {
            return true;
        }

        $map = [
            'view' => ['permission' => 'categories.view', 'pivot' => 'can_view'],
            'view_quotes' => ['permission' => 'quotes.view', 'pivot' => 'can_view'],
            'view_approvals' => ['permission' => 'approvals.view', 'pivot' => 'can_view_approvals_only'],
            'manage_items' => ['permission' => 'items.manage', 'pivot' => 'can_manage_items'],
            'create_quotes' => ['permission' => 'quotes.create', 'pivot' => 'can_create_quotes'],
            'lock_quotes' => ['permission' => 'quotes.lock', 'pivot' => 'can_lock_quotes'],
            'approve_prices' => ['permission' => 'prices.approve', 'pivot' => 'can_approve_prices'],
        ];

        if (! isset($map[$ability])) {
            return false;
        }

        if ($this->has_all_categories) {
            return $this->can($map[$ability]['permission']);
        }

        $pivot = $this->categories()
            ->where('categories.id', $category->id)
            ->first()?->pivot;

        if (! $pivot) {
            return false;
        }

        if ($ability === 'view') {
            return (bool) ($pivot->can_view || $pivot->can_manage_items || $pivot->can_create_quotes || $pivot->can_lock_quotes || $pivot->can_approve_prices || $pivot->can_view_approvals_only);
        }

        if ($ability === 'view_quotes') {
            if ($pivot->can_view_approvals_only) {
                return false;
            }

            return (bool) ($pivot->can_view || $pivot->can_manage_items || $pivot->can_create_quotes || $pivot->can_lock_quotes || $pivot->can_approve_prices);
        }

        if ($ability === 'view_approvals') {
            return (bool) ($pivot->can_view_approvals_only || $pivot->can_view || $pivot->can_manage_items || $pivot->can_create_quotes || $pivot->can_lock_quotes || $pivot->can_approve_prices);
        }

        if ($pivot->can_view_approvals_only) {
            return false;
        }

        return (bool) $pivot->{$map[$ability]['pivot']};
    }

    public function accessibleCategoriesQuery(): Builder
    {
        if ($this->hasRole('super-admin') || ($this->has_all_categories && $this->can('categories.view'))) {
            return Category::query();
        }

        if ($this->has_all_categories) {
            return Category::query()->whereRaw('1 = 0');
        }

        return Category::query()->whereHas('users', function (Builder $query): void {
            $query->where('users.id', $this->id)
                ->where(function (Builder $sub): void {
                    $sub->where('category_user.can_view', true)
                        ->orWhere('category_user.can_manage_items', true)
                        ->orWhere('category_user.can_create_quotes', true)
                        ->orWhere('category_user.can_lock_quotes', true)
                        ->orWhere('category_user.can_approve_prices', true)
                        ->orWhere('category_user.can_view_approvals_only', true);
                });
        });
    }
}
