<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>مقارنة عروض الأسعار - {{ $category->name }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-800">
    @php
        $lowestQuote = $lowestTotalQuoteId ? $quotes->firstWhere('id', $lowestTotalQuoteId) : null;
        $maxTotal = collect($summaryTotals)->max('total');
        $totalSavings = $lowestTotal !== null ? round($maxTotal - $lowestTotal, 2) : 0;
    @endphp

    <div class="mx-auto max-w-[1440px] space-y-6 p-4 sm:p-8">
        <!-- Gradient Report Header -->
        <div class="rounded-3xl bg-gradient-to-l from-slate-900 via-indigo-950 to-violet-900 p-6 text-white shadow-xl">
            <div class="flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
                <div class="space-y-1.5">
                    <div class="flex items-center gap-2 text-xs font-semibold text-indigo-200">
                        <span>تقرير مقارنة عروض الأسعار</span>
                        <span>•</span>
                        <span>{{ $category->name }}</span>
                        <span>•</span>
                        <span>{{ now()->format('Y-m-d H:i') }}</span>
                    </div>
                    <h1 class="text-2xl font-extrabold">مقارنة تفصيلية لأسعار بنود «{{ $category->name }}»</h1>
                    <p class="text-sm text-indigo-100/80">
                        مقارنة {{ $items->count() }} بند عبر {{ $quotes->count() }} عروض أسعار، باعتماد «{{ $baseQuote->title }}» كعرض مرجعي لحساب الفروقات والنسب المئوية.
                    </p>
                </div>

                <!-- Controls (No Print) -->
                <div class="no-print flex flex-wrap items-center gap-3">
                    <form method="GET" action="{{ route('categories.compare', $category) }}" class="flex items-center gap-2 rounded-2xl bg-white/10 px-3 py-2 backdrop-blur-xs">
                        @foreach ($items as $item)
                            <input type="hidden" name="item_ids[]" value="{{ $item->id }}">
                        @endforeach
                        @foreach ($quotes as $q)
                            <input type="hidden" name="quote_ids[]" value="{{ $q->id }}">
                        @endforeach
                        <label for="base_quote_id" class="text-xs font-bold text-indigo-100">العرض المرجعي:</label>
                        <select id="base_quote_id" name="base_quote_id" onchange="this.form.submit()"
                                class="rounded-xl border border-white/20 bg-slate-900/80 px-3 py-1.5 text-xs font-bold text-white outline-none">
                            @foreach ($quotes as $quote)
                                <option value="{{ $quote->id }}" {{ $quote->id === $baseQuote->id ? 'selected' : '' }}>
                                    {{ $quote->title }}
                                </option>
                            @endforeach
                        </select>
                    </form>

                    <button type="button" onclick="window.print()"
                            class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-l from-emerald-500 to-teal-500 px-4 py-2.5 text-xs font-extrabold text-white shadow-lg transition hover:brightness-110">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                        </svg>
                        <span>طباعة التقرير</span>
                    </button>

                    <button type="button" onclick="window.close()"
                            class="rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-xs font-bold text-white hover:bg-white/20">
                        إغلاق التبويب
                    </button>
                </div>
            </div>
        </div>

        <!-- Summary Cards -->
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
                <div class="text-xs font-semibold text-slate-400">العرض الأقل إجمالاً</div>
                <div class="mt-1.5 text-base font-extrabold text-emerald-700 truncate">
                    {{ $lowestQuote?->title ?? '—' }}
                </div>
                <div class="mt-1 text-xl font-black text-slate-900 tabular-nums">
                    {{ $lowestTotal !== null ? number_format($lowestTotal, 2) : '—' }}
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
                <div class="text-xs font-semibold text-slate-400">الفرق بين الأعلى والأقل إجمالاً</div>
                <div class="mt-2 text-2xl font-black text-indigo-600 tabular-nums">
                    {{ number_format($totalSavings, 2) }}
                </div>
                <div class="mt-1 text-xs text-slate-500">إمكانية التوفير عند اختيار الأقل</div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
                <div class="text-xs font-semibold text-slate-400">إجمالي العرض المرجعي</div>
                <div class="mt-1.5 text-sm font-bold text-slate-700 truncate">{{ $baseQuote->title }}</div>
                <div class="mt-1 text-2xl font-black text-slate-900 tabular-nums">
                    {{ number_format($summaryTotals[$baseQuote->id]['total'], 2) }}
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
                <div class="text-xs font-semibold text-slate-400">نطاق المقارنة</div>
                <div class="mt-2 text-2xl font-black text-slate-900 tabular-nums">
                    {{ $items->count() }} <span class="text-sm font-semibold text-slate-500">بند</span> / {{ $quotes->count() }} <span class="text-sm font-semibold text-slate-500">عروض</span>
                </div>
                <div class="mt-1 text-xs text-slate-500">الأخضر يمثل السعر الأقل لكل بند</div>
            </div>
        </div>

        <!-- Comparison Table -->
        <div class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[820px] border-collapse text-right text-sm">
                    <thead>
                        <!-- Group Header Row -->
                        <tr class="border-b border-slate-200 bg-slate-100 text-slate-800">
                            <th rowspan="2" class="w-14 border-l border-slate-200 px-3 py-3 text-center text-xs font-extrabold">م</th>
                            <th rowspan="2" class="min-w-[210px] border-l border-slate-200 px-4 py-3 text-xs font-extrabold">البند</th>

                            @foreach ($quotes as $quote)
                                @php $isBase = $quote->id === $baseQuote->id; @endphp
                                <th colspan="{{ $isBase ? 1 : 3 }}"
                                    class="border-l border-slate-200 px-4 py-3 text-center {{ $isBase ? 'bg-indigo-50 text-indigo-900' : 'bg-white' }}">
                                    <div class="flex flex-col items-center gap-1">
                                        <span class="text-sm font-extrabold">{{ $quote->title }}</span>
                                        <div class="flex flex-wrap items-center justify-center gap-1.5">
                                            @if ($isBase)
                                                <span class="rounded-full bg-indigo-600 px-2.5 py-0.5 text-[10px] font-bold text-white">العرض المرجعي</span>
                                            @endif
                                            <span class="rounded-full border px-2 py-0.5 text-[10px] font-bold {{ $quote->status->badgeClasses() }}">
                                                {{ $quote->status->label() }}
                                                @if ($quote->isApproved() && $quote->approved_at)
                                                    ({{ $quote->approved_at->format('Y-m-d') }})
                                                @endif
                                            </span>
                                        </div>
                                    </div>
                                </th>
                            @endforeach

                            <th colspan="2" class="bg-emerald-50/70 px-4 py-3 text-center text-xs font-extrabold text-emerald-900">
                                ملخص البند
                            </th>
                        </tr>

                        <!-- Sub Header Row -->
                        <tr class="border-b border-slate-200 bg-slate-50 text-xs font-bold text-slate-600">
                            @foreach ($quotes as $quote)
                                @php $isBase = $quote->id === $baseQuote->id; @endphp
                                <th class="border-l border-slate-200 px-3 py-2.5 text-center {{ $isBase ? 'bg-indigo-50/50 text-indigo-900' : '' }}">
                                    السعر
                                </th>
                                @if (! $isBase)
                                    <th class="border-l border-slate-200 px-3 py-2.5 text-center">فرق السعر</th>
                                    <th class="border-l border-slate-200 px-3 py-2.5 text-center">نسبة الفرق %</th>
                                @endif
                            @endforeach
                            <th class="border-l border-slate-200 bg-emerald-50/40 px-3 py-2.5 text-center">أقل سعر</th>
                            <th class="bg-emerald-50/40 px-3 py-2.5 text-center">أعلى تفاوت</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100">
                        @foreach ($rows as $row)
                            <tr class="hover:bg-slate-50/80">
                                <td class="border-l border-slate-100 px-3 py-3 text-center text-xs font-extrabold text-slate-500 tabular-nums">
                                    {{ $row['seq'] }}
                                </td>
                                <td class="border-l border-slate-100 px-4 py-3">
                                    <div class="font-bold text-slate-900">{{ $row['item']->name }}</div>
                                    @if ($row['item']->unit)
                                        <div class="text-[11px] text-slate-400">{{ $row['item']->unit }}</div>
                                    @endif
                                </td>

                                @foreach ($quotes as $quote)
                                    @php
                                        $isBase = $quote->id === $baseQuote->id;
                                        $comp = $row['comparisons'][$quote->id];
                                        $price = $comp['price'];
                                        $diff = $comp['diff'];
                                        $percent = $comp['percent'];
                                    @endphp

                                    <td class="border-l border-slate-100 px-3 py-3 text-center font-extrabold tabular-nums {{ $comp['is_best'] ? 'bg-emerald-50/70 text-emerald-800' : ($isBase ? 'bg-indigo-50/30 text-slate-900' : 'text-slate-800') }}">
                                        @if ($price !== null)
                                            <div class="flex flex-col items-center">
                                                <span>{{ number_format($price, 2) }}</span>
                                                @if ($comp['is_best'])
                                                    <span class="mt-0.5 rounded bg-emerald-600 px-1.5 py-0.2 text-[9px] font-bold text-white">الأقل</span>
                                                @endif
                                            </div>
                                        @else
                                            <span class="text-slate-300">—</span>
                                        @endif
                                    </td>

                                    @if (! $isBase)
                                        <td class="border-l border-slate-100 px-3 py-3 text-center text-xs font-bold tabular-nums">
                                            @if ($diff !== null)
                                                @if ($diff < 0)
                                                    <span class="rounded-lg bg-emerald-100 px-2 py-1 text-emerald-800">{{ number_format($diff, 2) }}</span>
                                                @elseif ($diff > 0)
                                                    <span class="rounded-lg bg-rose-100 px-2 py-1 text-rose-800">+{{ number_format($diff, 2) }}</span>
                                                @else
                                                    <span class="text-slate-400">0.00</span>
                                                @endif
                                            @else
                                                <span class="text-slate-300">—</span>
                                            @endif
                                        </td>
                                        <td class="border-l border-slate-100 px-3 py-3 text-center text-xs font-bold tabular-nums">
                                            @if ($percent !== null)
                                                @if ($percent < 0)
                                                    <span class="text-emerald-700">{{ number_format($percent, 2) }}%</span>
                                                @elseif ($percent > 0)
                                                    <span class="text-rose-700">+{{ number_format($percent, 2) }}%</span>
                                                @else
                                                    <span class="text-slate-400">0%</span>
                                                @endif
                                            @else
                                                <span class="text-slate-300">—</span>
                                            @endif
                                        </td>
                                    @endif
                                @endforeach

                                <!-- Best Price & Spread -->
                                <td class="border-l border-slate-100 bg-emerald-50/30 px-3 py-3 text-center text-xs font-extrabold text-emerald-800 tabular-nums">
                                    {{ $row['min_price'] !== null ? number_format($row['min_price'], 2) : '—' }}
                                </td>
                                <td class="bg-emerald-50/30 px-3 py-3 text-center text-xs font-bold text-slate-700 tabular-nums">
                                    @if ($row['spread'] !== null)
                                        <div>{{ number_format($row['spread'], 2) }}</div>
                                        @if ($row['spread_percent'] !== null)
                                            <div class="text-[10px] text-slate-500">({{ number_format($row['spread_percent'], 1) }}%)</div>
                                        @endif
                                    @else
                                        —
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>

                    <tfoot>
                        <tr class="border-t-2 border-slate-300 bg-slate-900 text-white">
                            <td class="border-l border-slate-700 px-3 py-4 text-center text-xs font-bold">Σ</td>
                            <td class="border-l border-slate-700 px-4 py-4 text-xs font-extrabold">الإجمالي الكلي للبنود المختارة</td>

                            @foreach ($quotes as $quote)
                                @php
                                    $isBase = $quote->id === $baseQuote->id;
                                    $sumInfo = $summaryTotals[$quote->id];
                                @endphp
                                <td class="border-l border-slate-700 px-3 py-4 text-center text-base font-black tabular-nums {{ $quote->id === $lowestTotalQuoteId ? 'text-emerald-300' : 'text-white' }}">
                                    {{ number_format($sumInfo['total'], 2) }}
                                    <div class="mt-0.5 text-[10px] font-semibold text-slate-300">
                                        الأقل في {{ $sumInfo['best_wins'] }} بند
                                    </div>
                                </td>
                                @if (! $isBase)
                                    <td class="border-l border-slate-700 px-3 py-4 text-center text-xs font-extrabold tabular-nums {{ $sumInfo['diff'] < 0 ? 'text-emerald-300' : ($sumInfo['diff'] > 0 ? 'text-rose-300' : 'text-slate-300') }}">
                                        {{ $sumInfo['diff'] > 0 ? '+' : '' }}{{ number_format($sumInfo['diff'], 2) }}
                                    </td>
                                    <td class="border-l border-slate-700 px-3 py-4 text-center text-xs font-extrabold tabular-nums {{ ($sumInfo['percent'] ?? 0) < 0 ? 'text-emerald-300' : (($sumInfo['percent'] ?? 0) > 0 ? 'text-rose-300' : 'text-slate-300') }}">
                                        @if ($sumInfo['percent'] !== null)
                                            {{ $sumInfo['percent'] > 0 ? '+' : '' }}{{ number_format($sumInfo['percent'], 2) }}%
                                        @else
                                            —
                                        @endif
                                    </td>
                                @endif
                            @endforeach

                            <td class="border-l border-slate-700 px-3 py-4 text-center text-sm font-black text-emerald-300 tabular-nums">
                                {{ $lowestTotal !== null ? number_format($lowestTotal, 2) : '—' }}
                            </td>
                            <td class="px-3 py-4 text-center text-xs font-bold text-indigo-200 tabular-nums">
                                توفير {{ number_format($totalSavings, 2) }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</body>
</html>
