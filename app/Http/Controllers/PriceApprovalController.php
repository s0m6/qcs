<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\PriceApproval;
use App\Services\QuoteComparisonService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PriceApprovalController extends Controller
{
    public function __construct(private readonly QuoteComparisonService $comparisonService) {}

    public function store(Request $request, Category $category): RedirectResponse
    {
        $this->authorize('approvePrices', $category);

        $validated = $request->validate([
            'item_ids' => ['required', 'array', 'min:1'],
            'item_ids.*' => ['integer'],
            'quote_ids' => ['required', 'array', 'min:2'],
            'quote_ids.*' => ['integer'],
            'base_quote_id' => ['nullable', 'integer'],
            'title' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'item_ids.required' => 'يرجى تحديد بند واحد على الأقل لاعتماد السعر.',
            'quote_ids.required' => 'يرجى تحديد عرضي سعر على الأقل لاعتماد السعر.',
        ]);

        $items = $category->items()
            ->whereIn('id', $validated['item_ids'])
            ->get();

        $quotes = $category->quotes()
            ->with(['prices', 'locker', 'creator'])
            ->whereIn('id', $validated['quote_ids'])
            ->get();

        if ($items->isEmpty() || $quotes->count() < 2) {
            return back()->withErrors([
                'approve' => 'يجب اختيار بند واحد على الأقل وعرضين على الأقل من نفس التصنيف.',
            ]);
        }

        $baseQuoteId = isset($validated['base_quote_id']) ? (int) $validated['base_quote_id'] : null;
        $result = $this->comparisonService->build($items, $quotes, $baseQuoteId);

        if (! $result['hasAnyMinPrice']) {
            return back()->withErrors([
                'approve' => 'لا توجد أسعار مدخلة لاعتمادها في البنود المحددة.',
            ]);
        }

        $nextNumber = $category->priceApprovals()->count() + 1;
        $title = trim((string) ($validated['title'] ?? ''));
        if ($title === '') {
            $title = "اعتماد سعر #{$nextNumber}";
        }

        $approval = PriceApproval::create([
            'category_id' => $category->id,
            'title' => $title,
            'notes' => $validated['notes'] ?? null,
            'total_amount' => $result['totalApproved'],
            'sort_order' => $category->nextColumnSortOrder(),
            'snapshot' => $result['snapshot'],
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ]);

        return redirect()
            ->route('categories.show', $category)
            ->with('success', "تم اعتماد السعر «{$approval->title}» وإضافته كعمود في التصنيف بنجاح.")
            ->with('focus_approval_id', $approval->id);
    }

    public function show(Category $category, PriceApproval $priceApproval): View
    {
        abort_unless($priceApproval->category_id === $category->id, 404);
        $this->authorize('view', $category);

        $priceApproval->load('approver');
        $snapshot = $priceApproval->snapshot ?? [];

        return view('categories.price-approval-show', [
            'category' => $category,
            'approval' => $priceApproval,
            'snapshotQuotes' => $snapshot['quotes'] ?? [],
            'snapshotItems' => $snapshot['items'] ?? [],
            'canApprovePrices' => auth()->user()->canInCategory($category, 'approve_prices'),
        ]);
    }

    public function destroy(Category $category, PriceApproval $priceApproval): RedirectResponse
    {
        abort_unless($priceApproval->category_id === $category->id, 404);
        $this->authorize('approvePrices', $category);

        $title = $priceApproval->title;
        $priceApproval->delete();

        return redirect()
            ->route('categories.show', $category)
            ->with('success', "تم حذف عمود اعتماد السعر «{$title}».");
    }
}
