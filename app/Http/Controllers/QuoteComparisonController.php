<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Quote;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class QuoteComparisonController extends Controller
{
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
            ->with(['prices', 'approver', 'creator'])
            ->whereIn('id', $validated['quote_ids'])
            ->get();

        if ($items->isEmpty() || $quotes->count() < 2) {
            return back()->withErrors([
                'compare' => 'يجب اختيار بند واحد على الأقل وعرضين على الأقل من نفس التصنيف.',
            ]);
        }

        $baseQuoteId = isset($validated['base_quote_id']) ? (int) $validated['base_quote_id'] : null;
        /** @var Quote $baseQuote */
        $baseQuote = $quotes->firstWhere('id', $baseQuoteId) ?? $quotes->first();

        $priceLookup = [];
        foreach ($quotes as $quote) {
            $priceLookup[$quote->id] = $quote->prices
                ->pluck('price', 'category_item_id')
                ->map(fn ($value) => $value !== null ? (float) $value : null)
                ->all();
        }

        $rows = [];
        $quoteTotals = array_fill_keys($quotes->pluck('id')->all(), 0.0);
        $quotePricedCounts = array_fill_keys($quotes->pluck('id')->all(), 0);
        $quoteBestWins = array_fill_keys($quotes->pluck('id')->all(), 0);

        foreach ($items as $index => $item) {
            $itemPrices = [];
            $numericPrices = [];

            foreach ($quotes as $quote) {
                $price = $priceLookup[$quote->id][$item->id] ?? null;
                $itemPrices[$quote->id] = $price;

                if ($price !== null) {
                    $numericPrices[$quote->id] = $price;
                    $quoteTotals[$quote->id] += $price;
                    $quotePricedCounts[$quote->id]++;
                }
            }

            $minPrice = count($numericPrices) > 0 ? min($numericPrices) : null;
            $maxPrice = count($numericPrices) > 0 ? max($numericPrices) : null;
            $bestQuoteIds = $minPrice !== null
                ? array_keys(array_filter($numericPrices, fn (float $p): bool => abs($p - $minPrice) < 0.001))
                : [];

            foreach ($bestQuoteIds as $bestId) {
                $quoteBestWins[$bestId]++;
            }

            $basePrice = $itemPrices[$baseQuote->id] ?? null;
            $comparisons = [];

            foreach ($quotes as $quote) {
                $currentPrice = $itemPrices[$quote->id];
                $diff = ($currentPrice !== null && $basePrice !== null)
                    ? round($currentPrice - $basePrice, 2)
                    : null;

                $percent = ($diff !== null && $basePrice !== null && $basePrice > 0)
                    ? round(($diff / $basePrice) * 100, 2)
                    : null;

                $comparisons[$quote->id] = [
                    'price' => $currentPrice,
                    'diff' => $diff,
                    'percent' => $percent,
                    'is_best' => in_array($quote->id, $bestQuoteIds, true),
                ];
            }

            $rows[] = [
                'seq' => $index + 1,
                'item' => $item,
                'base_price' => $basePrice,
                'min_price' => $minPrice,
                'max_price' => $maxPrice,
                'spread' => ($minPrice !== null && $maxPrice !== null) ? round($maxPrice - $minPrice, 2) : null,
                'spread_percent' => ($minPrice !== null && $maxPrice !== null && $minPrice > 0)
                    ? round((($maxPrice - $minPrice) / $minPrice) * 100, 2)
                    : null,
                'best_quote_ids' => $bestQuoteIds,
                'comparisons' => $comparisons,
            ];
        }

        $baseTotal = $quoteTotals[$baseQuote->id];
        $summaryTotals = [];
        $lowestTotalQuoteId = null;
        $lowestTotal = null;

        foreach ($quotes as $quote) {
            $total = round($quoteTotals[$quote->id], 2);
            if ($quotePricedCounts[$quote->id] > 0 && ($lowestTotal === null || $total < $lowestTotal)) {
                $lowestTotal = $total;
                $lowestTotalQuoteId = $quote->id;
            }

            $totalDiff = round($total - $baseTotal, 2);
            $totalPercent = $baseTotal > 0 ? round(($totalDiff / $baseTotal) * 100, 2) : null;

            $summaryTotals[$quote->id] = [
                'total' => $total,
                'diff' => $totalDiff,
                'percent' => $totalPercent,
                'priced_count' => $quotePricedCounts[$quote->id],
                'best_wins' => $quoteBestWins[$quote->id],
            ];
        }

        return view('categories.compare', [
            'category' => $category,
            'items' => $items,
            'quotes' => $quotes,
            'baseQuote' => $baseQuote,
            'rows' => $rows,
            'summaryTotals' => $summaryTotals,
            'lowestTotalQuoteId' => $lowestTotalQuoteId,
            'lowestTotal' => $lowestTotal,
        ]);
    }
}
