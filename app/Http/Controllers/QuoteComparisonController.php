<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Services\QuoteComparisonService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class QuoteComparisonController extends Controller
{
    public function __construct(private readonly QuoteComparisonService $comparisonService) {}

    public function compare(Request $request, Category $category): View|RedirectResponse
    {
        $this->authorize('compare', $category);

        $validated = $request->validate([
            'item_ids' => ['required', 'array', 'min:1'],
            'item_ids.*' => ['integer'],
            'quote_ids' => ['required', 'array', 'min:2'],
            'quote_ids.*' => ['integer'],
            'base_quote_id' => ['nullable', 'integer'],
        ], [
            'item_ids.required' => 'يرجى تحديد بند واحد على الأقل للمقارنة.',
            'item_ids.min' => 'يرجى تحديد بند واحد على الأقل للمقارنة.',
            'quote_ids.required' => 'يرجى تحديد عرضي سعر على الأقل للمقارنة.',
            'quote_ids.min' => 'يرجى تحديد عرضي سعر على الأقل للمقارنة.',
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
                'compare' => 'يجب اختيار بند واحد على الأقل وعرضين على الأقل من نفس التصنيف.',
            ]);
        }

        $baseQuoteId = isset($validated['base_quote_id']) ? (int) $validated['base_quote_id'] : null;
        $result = $this->comparisonService->build($items, $quotes, $baseQuoteId);

        return view('categories.compare', [
            'category' => $category,
            'items' => $items,
            'quotes' => $quotes,
            'baseQuote' => $result['baseQuote'],
            'rows' => $result['rows'],
            'summaryTotals' => $result['summaryTotals'],
            'lowestTotalQuoteId' => $result['lowestTotalQuoteId'],
            'lowestTotal' => $result['lowestTotal'],
            'hasAnyMinPrice' => $result['hasAnyMinPrice'],
            'totalApproved' => $result['totalApproved'],
            'canApprovePrices' => $request->user()->can('approvePrices', $category),
            'nextApprovalNumber' => $category->priceApprovals()->count() + 1,
        ]);
    }
}
