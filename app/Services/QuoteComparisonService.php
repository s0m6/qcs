<?php

namespace App\Services;

use App\Models\CategoryItem;
use App\Models\Quote;
use Illuminate\Support\Collection;

class QuoteComparisonService
{
    /**
     * Build detailed comparison rows, totals, and frozen snapshot payload.
     *
     * @param  Collection<int, CategoryItem>  $items
     * @param  Collection<int, Quote>  $quotes
     * @return array{
     *     baseQuote: Quote,
     *     rows: array<int, array<string, mixed>>,
     *     summaryTotals: array<int, array<string, mixed>>,
     *     lowestTotalQuoteId: ?int,
     *     lowestTotal: ?float,
     *     hasAnyMinPrice: bool,
     *     totalApproved: float,
     *     snapshot: array<string, mixed>
     * }
     */
    public function build(Collection $items, Collection $quotes, ?int $baseQuoteId = null): array
    {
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
        $snapshotItems = [];
        $quoteTotals = array_fill_keys($quotes->pluck('id')->all(), 0.0);
        $quotePricedCounts = array_fill_keys($quotes->pluck('id')->all(), 0);
        $quoteBestWins = array_fill_keys($quotes->pluck('id')->all(), 0);
        $totalApproved = 0.0;
        $hasAnyMinPrice = false;

        $quoteTitleMap = $quotes->pluck('title', 'id')->all();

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

            if ($minPrice !== null) {
                $hasAnyMinPrice = true;
                $totalApproved += $minPrice;
            }

            foreach ($bestQuoteIds as $bestId) {
                $quoteBestWins[$bestId]++;
            }

            $basePrice = $itemPrices[$baseQuote->id] ?? null;
            $comparisons = [];
            $snapshotQuotePrices = [];

            foreach ($quotes as $quote) {
                $currentPrice = $itemPrices[$quote->id];
                $snapshotQuotePrices[(string) $quote->id] = $currentPrice !== null ? round($currentPrice, 2) : null;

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

            $snapshotItems[] = [
                'category_item_id' => $item->id,
                'name' => $item->name,
                'unit' => $item->unit,
                'min_price' => $minPrice !== null ? round($minPrice, 2) : null,
                'winning_quote_ids' => array_values($bestQuoteIds),
                'winning_quote_titles' => array_values(array_map(fn (int $id): string => $quoteTitleMap[$id] ?? '', $bestQuoteIds)),
                'quote_prices' => $snapshotQuotePrices,
            ];
        }

        $baseTotal = $quoteTotals[$baseQuote->id];
        $summaryTotals = [];
        $lowestTotalQuoteId = null;
        $lowestTotal = null;
        $snapshotQuotes = [];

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

            $snapshotQuotes[] = [
                'id' => $quote->id,
                'title' => $quote->title,
                'is_locked' => $quote->isLocked(),
                'locked_at' => $quote->locked_at?->format('Y-m-d'),
                'total' => $total,
                'priced_count' => $quotePricedCounts[$quote->id],
                'best_wins' => $quoteBestWins[$quote->id],
            ];
        }

        $totalApproved = round($totalApproved, 2);

        return [
            'baseQuote' => $baseQuote,
            'rows' => $rows,
            'summaryTotals' => $summaryTotals,
            'lowestTotalQuoteId' => $lowestTotalQuoteId,
            'lowestTotal' => $lowestTotal,
            'hasAnyMinPrice' => $hasAnyMinPrice,
            'totalApproved' => $totalApproved,
            'snapshot' => [
                'base_quote_id' => $baseQuote->id,
                'quotes' => $snapshotQuotes,
                'items' => $snapshotItems,
                'total_approved' => $totalApproved,
            ],
        ];
    }
}
