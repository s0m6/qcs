<?php

namespace App\Http\Controllers;

use App\Enums\QuoteStatus;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Category::class);

        $user = $request->user();

        $categories = $user->accessibleCategoriesQuery()
            ->with('creator')
            ->withCount([
                'items',
                'quotes',
                'quotes as locked_quotes_count' => fn ($query) => $query->where('status', QuoteStatus::Locked->value),
                'priceApprovals',
            ])
            ->latest()
            ->get();

        $stats = [
            'categories_count' => $categories->count(),
            'items_count' => $categories->sum('items_count'),
            'quotes_count' => $categories->sum('quotes_count'),
            'locked_quotes_count' => $categories->sum('locked_quotes_count'),
            'price_approvals_count' => $categories->sum('price_approvals_count'),
        ];

        return view('categories.index', [
            'categories' => $categories,
            'stats' => $stats,
            'colorThemes' => Category::COLOR_THEMES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Category::class);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'color' => ['required', Rule::in(array_keys(Category::COLOR_THEMES))],
        ], [
            'name.required' => 'يرجى إدخال اسم التصنيف.',
        ]);

        $baseSlug = Str::slug($validated['name']);
        if ($baseSlug === '') {
            $baseSlug = 'category-'.Str::lower(Str::random(6));
        }

        $slug = $baseSlug;
        $counter = 1;
        while (Category::where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.$counter;
            $counter++;
        }

        $user = $request->user();

        $category = Category::create([
            'name' => $validated['name'],
            'slug' => $slug,
            'description' => $validated['description'] ?? null,
            'color' => $validated['color'],
            'created_by' => $user->id,
        ]);

        if (! $user->hasRole('super-admin') && ! $user->has_all_categories) {
            $category->users()->syncWithoutDetaching([
                $user->id => [
                    'can_view' => true,
                    'can_manage_items' => true,
                    'can_create_quotes' => true,
                    'can_lock_quotes' => $user->can('quotes.lock'),
                    'can_approve_prices' => $user->can('prices.approve'),
                ],
            ]);
        }

        return redirect()
            ->route('categories.show', $category)
            ->with('success', "تم إنشاء تصنيف «{$category->name}» بنجاح.");
    }

    public function show(Request $request, Category $category): View
    {
        $this->authorize('view', $category);

        $category->load([
            'items',
            'quotes' => fn ($query) => $query->with(['creator', 'locker', 'attachments', 'prices'])->orderBy('sort_order')->orderBy('id'),
            'priceApprovals' => fn ($query) => $query->with(['approver'])->orderBy('sort_order')->orderBy('id'),
        ]);

        $user = $request->user();
        $canViewQuotes = $user->canInCategory($category, 'view_quotes');
        $canViewApprovals = $user->canInCategory($category, 'view_approvals');

        $visibleQuotes = $canViewQuotes ? $category->quotes : collect();
        $visibleApprovals = $canViewApprovals ? $category->priceApprovals : collect();

        $priceMap = [];
        foreach ($visibleQuotes as $quote) {
            $priceMap[$quote->id] = [];
            foreach ($quote->prices as $priceRow) {
                $priceMap[$quote->id][$priceRow->category_item_id] = $priceRow->price !== null
                    ? (float) $priceRow->price
                    : null;
            }
        }

        $approvalPriceMap = [];
        foreach ($visibleApprovals as $approval) {
            $approvalPriceMap[$approval->id] = $approval->itemPriceMap();
        }

        $columns = collect();
        foreach ($visibleQuotes as $quote) {
            $columns->push([
                'type' => 'quote',
                'sort_order' => (int) $quote->sort_order,
                'created_ts' => $quote->created_at?->timestamp ?? 0,
                'id' => $quote->id,
                'model' => $quote,
            ]);
        }
        foreach ($visibleApprovals as $approval) {
            $columns->push([
                'type' => 'approval',
                'sort_order' => (int) $approval->sort_order,
                'created_ts' => $approval->created_at?->timestamp ?? 0,
                'id' => $approval->id,
                'model' => $approval,
            ]);
        }

        $columns = $columns
            ->sort(function (array $a, array $b): int {
                if ($a['sort_order'] !== $b['sort_order']) {
                    return $a['sort_order'] <=> $b['sort_order'];
                }
                if ($a['created_ts'] !== $b['created_ts']) {
                    return $a['created_ts'] <=> $b['created_ts'];
                }

                return $a['id'] <=> $b['id'];
            })
            ->values();

        return view('categories.show', [
            'category' => $category,
            'items' => $category->items,
            'quotes' => $visibleQuotes,
            'priceApprovals' => $visibleApprovals,
            'columns' => $columns,
            'priceMap' => $priceMap,
            'approvalPriceMap' => $approvalPriceMap,
            'colorThemes' => Category::COLOR_THEMES,
            'permissions' => [
                'view_quotes' => $canViewQuotes,
                'view_approvals' => $canViewApprovals,
                'manage_items' => $user->canInCategory($category, 'manage_items'),
                'create_quotes' => $user->canInCategory($category, 'create_quotes'),
                'lock_quotes' => $user->canInCategory($category, 'lock_quotes'),
                'approve_prices' => $user->canInCategory($category, 'approve_prices'),
                'compare' => $user->can('compare', $category),
                'edit_category' => $user->can('update', $category),
                'delete_category' => $user->can('delete', $category),
            ],
        ]);
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $this->authorize('update', $category);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'color' => ['required', Rule::in(array_keys(Category::COLOR_THEMES))],
        ]);

        $category->update($validated);

        return back()->with('success', 'تم تحديث بيانات التصنيف بنجاح.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        $this->authorize('delete', $category);

        $category->load('quotes.attachments');
        foreach ($category->quotes as $quote) {
            foreach ($quote->attachments as $attachment) {
                Storage::disk('local')->delete($attachment->file_path);
            }
        }

        $categoryName = $category->name;
        $category->delete();

        return redirect()
            ->route('categories.index')
            ->with('success', "تم حذف تصنيف «{$categoryName}» بنجاح.");
    }
}
