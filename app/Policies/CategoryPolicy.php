<?php

namespace App\Policies;

use App\Models\Category;
use App\Models\User;

class CategoryPolicy
{
    public function viewAny(User $user): bool
    {
        if ($user->hasRole('super-admin')) {
            return true;
        }

        if ($user->has_all_categories) {
            return $user->can('categories.view');
        }

        return $user->accessibleCategoriesQuery()->exists() || $user->can('categories.view');
    }

    public function view(User $user, Category $category): bool
    {
        return $user->canInCategory($category, 'view');
    }

    public function create(User $user): bool
    {
        return $user->hasRole('super-admin') || $user->can('categories.create');
    }

    public function update(User $user, Category $category): bool
    {
        return $user->hasRole('super-admin') || ($user->can('categories.edit') && $user->canInCategory($category, 'view'));
    }

    public function delete(User $user, Category $category): bool
    {
        return $user->hasRole('super-admin') || ($user->can('categories.delete') && $user->canInCategory($category, 'view'));
    }

    public function manageItems(User $user, Category $category): bool
    {
        return $user->canInCategory($category, 'manage_items');
    }

    public function createQuotes(User $user, Category $category): bool
    {
        return $user->canInCategory($category, 'create_quotes');
    }

    public function lockQuotes(User $user, Category $category): bool
    {
        return $user->canInCategory($category, 'lock_quotes');
    }

    public function approvePrices(User $user, Category $category): bool
    {
        return $user->canInCategory($category, 'approve_prices');
    }

    public function compare(User $user, Category $category): bool
    {
        return $user->canInCategory($category, 'view_quotes') && ($user->hasRole('super-admin') || $user->can('quotes.compare'));
    }
}
