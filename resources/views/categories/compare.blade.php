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
<body class="min-h-screen bg-[#f8f6f2] text-[#0f0e0c]">
    @php
        $lowestQuote = $lowestTotalQuoteId ? $quotes->firstWhere('id', $lowestTotalQuoteId) : null;
    @endphp

    <div class="mx-auto max-w-[1440px] space-y-6 p-4 sm:p-8">
        <!-- Flash Errors -->
        @if ($errors->any())
            <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 shadow-xs">
                <ul class="list-inside list-disc space-y-0.5 text-xs">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Solid Dark + Gold Report Header -->
        <div class="rounded-3xl border-b-4 border-[#c9a76e] bg-[#0f0e0c] p-6 text-white shadow-lg">
            <div class="flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
                <div class="space-y-1.5">
                    <div class="flex items-center gap-2 text-xs font-semibold text-[#c9a76e]">
                        <span>تقرير مقارنة عروض الأسعار</span>
                        <span>•</span>
                        <span>{{ $category->name }}</span>
                        <span>•</span>
                        <span>{{ now()->format('Y-m-d H:i') }}</span>
                    </div>
                    <h1 class="text-2xl font-extrabold">مقارنة تفصيلية لأسعار بنود «{{ $category->name }}»</h1>
                    <p class="text-sm text-stone-300">
                        مقارنة {{ $items->count() }} بند عبر {{ $quotes->count() }} عروض أسعار، باعتماد «{{ $baseQuote->title }}» كعرض مرجعي لحساب الفروقات والنسب المئوية.
                    </p>
                </div>

                <div class="no-print flex flex-wrap items-center gap-3">
                    <form method="GET" action="{{ route('categories.compare', $category) }}" class="flex items-center gap-2 rounded-2xl border border-[#c9a76e]/30 bg-[#1a1814] px-3 py-2">
                        @foreach ($items as $item)
                            <input type="hidden" name="item_ids[]" value="{{ $item->id }}">
                        @endforeach
                        @foreach ($quotes as $q)
                            <input type="hidden" name="quote_ids[]" value="{{ $q->id }}">
                        @endforeach
                        <label for="base_quote_id" class="text-xs font-bold text-[#c9a76e]">العرض المرجعي:</label>
                        <select id="base_quote_id" name="base_quote_id" onchange="this.form.submit()"
                                class="rounded-xl border border-[#c9a76e]/30 bg-[#0f0e0c] px-3 py-1.5 text-xs font-bold text-white outline-none">
                            @foreach ($quotes as $quote)
                                <option value="{{ $quote->id }}" {{ $quote->id === $baseQuote->id ? 'selected' : '' }}>
                                    {{ $quote->title }}
                                </option>
                            @endforeach
                        </select>
                    </form>

                    <button type="button" onclick="window.print()"
                            class="inline-flex items-center gap-2 rounded-xl bg-[#c9a76e] px-4 py-2.5 text-xs font-extrabold text-[#0f0e0c] shadow-sm transition hover:bg-[#b8955b]">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                        </svg>
                        <span>طباعة التقرير</span>
                    </button>

                    <button type="button" onclick="window.close()"
                            class="rounded-xl border border-white/20 bg-[#1a1814] px-4 py-2.5 text-xs font-bold text-white hover:bg-white/15">
                        إغلاق التبويب
                    </button>
                </div>
            </div>
        </div>

        <!-- Summary Cards -->
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div class="rounded-2xl border border-stone-200 bg-white p-5 shadow-xs">
                <div class="text-xs font-semibold text-stone-400">العرض الأقل إجمالاً</div>
                <div class="mt-1.5 truncate text-base font-extrabold text-emerald-700">
                    {{ $lowestQuote?->title ?? '—' }}
                </div>
                <div class="mt-1 text-xl font-black text-[#0f0e0c] tabular-nums">
                    {{ $lowestTotal !== null ? number_format($lowestTotal, 2) : '—' }}
                </div>
            </div>

            <div class="rounded-2xl border border-stone-200 bg-white p-5 shadow-xs">
                <div class="text-xs font-semibold text-stone-400">إجمالي أقل الأسعار للبنود</div>
                <div class="mt-2 text-2xl font-black text-emerald-700 tabular-nums">
                    {{ $hasAnyMinPrice ? number_format($totalApproved, 2) : '—' }}
                </div>
                <div class="mt-1 text-xs text-stone-500">مجموع أقل سعر لكل بند من العروض المختارة</div>
            </div>

            <div class="rounded-2xl border border-stone-200 bg-white p-5 shadow-xs">
                <div class="text-xs font-semibold text-stone-400">نطاق المقارنة</div>
                <div class="mt-2 text-2xl font-black text-[#0f0e0c] tabular-nums">
                    {{ $items->count() }} <span class="text-sm font-semibold text-stone-500">بند</span> / {{ $quotes->count() }} <span class="text-sm font-semibold text-stone-500">عروض</span>
                </div>
                <div class="mt-1 text-xs text-stone-500">الأخضر يمثل السعر الأقل لكل بند</div>
            </div>
        </div>

        <!-- Comparison Table -->
        <div class="overflow-hidden rounded-3xl border border-stone-200 bg-white shadow-xs">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[820px] border-collapse text-right text-sm">
                    <thead>
                        <tr class="border-b border-stone-200 bg-[#f3efe7] text-[#0f0e0c]">
                            <th rowspan="2" class="w-14 border-l border-stone-200 px-3 py-3 text-center text-xs font-extrabold">م</th>
                            <th rowspan="2" class="min-w-[210px] border-l border-stone-200 px-4 py-3 text-xs font-extrabold">البند</th>

                            @foreach ($quotes as $quote)
                                @php $isBase = $quote->id === $baseQuote->id; @endphp
                                <th colspan="{{ $isBase ? 1 : 3 }}"
                                    class="border-l border-stone-200 px-4 py-3 text-center {{ $isBase ? 'bg-[#f7f2e8] text-[#0f0e0c]' : 'bg-white' }}">
                                    <div class="flex flex-col items-center gap-1">
                                        <span class="text-sm font-extrabold">{{ $quote->title }}</span>
                                        @if ($quote->quote_date)
                                            <span class="num-en text-[11px] font-bold text-stone-500">{{ $quote->quote_date->format('Y-m-d') }}</span>
                                        @endif
                                        <div class="flex flex-wrap items-center justify-center gap-1.5">
                                            @if ($isBase)
                                                <span class="rounded-full bg-[#0f0e0c] px-2.5 py-0.5 text-[10px] font-bold text-[#c9a76e]">العرض المرجعي</span>
                                            @endif
                                            <span class="rounded-full border px-2 py-0.5 text-[10px] font-bold {{ $quote->status->badgeClasses() }}">
                                                {{ $quote->status->label() }}
                                                @if ($quote->isLocked() && $quote->locked_at)
                                                    ({{ $quote->locked_at->format('Y-m-d') }})
                                                @endif
                                            </span>
                                        </div>
                                    </div>
                                </th>
                            @endforeach

                            <th class="bg-emerald-50 px-3 py-2.5 text-center">
                                @if ($canApprovePrices && $hasAnyMinPrice)
                                    <button type="button" onclick="openApprovePricesModal()"
                                            class="no-print inline-flex w-full items-center justify-center gap-1.5 rounded-xl bg-emerald-600 px-3 py-2 text-xs font-extrabold text-white shadow-sm transition hover:bg-emerald-700">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                        </svg>
                                        <span>اعتماد السعر</span>
                                    </button>
                                    <span class="hidden print:inline text-xs font-extrabold text-emerald-900">ملخص البند</span>
                                @else
                                    <span class="text-xs font-extrabold text-emerald-900">ملخص البند</span>
                                @endif
                            </th>
                        </tr>

                        <tr class="border-b border-stone-200 bg-[#faf8f4] text-xs font-bold text-stone-600">
                            @foreach ($quotes as $quote)
                                @php $isBase = $quote->id === $baseQuote->id; @endphp
                                <th class="border-l border-stone-200 px-3 py-2.5 text-center {{ $isBase ? 'bg-[#f7f2e8] text-[#0f0e0c]' : '' }}">
                                    السعر
                                </th>
                                @if (! $isBase)
                                    <th class="border-l border-stone-200 px-3 py-2.5 text-center">فرق السعر</th>
                                    <th class="border-l border-stone-200 px-3 py-2.5 text-center">نسبة الفرق %</th>
                                @endif
                            @endforeach
                            <th class="bg-emerald-50/50 px-3 py-2.5 text-center font-extrabold text-emerald-900">أقل سعر</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-stone-100">
                        @foreach ($rows as $row)
                            <tr class="hover:bg-[#f7f2e8]/50">
                                <td class="border-l border-stone-100 px-3 py-3 text-center text-xs font-extrabold text-stone-500 tabular-nums">
                                    {{ $row['seq'] }}
                                </td>
                                <td class="border-l border-stone-100 px-4 py-3">
                                    <div class="font-bold text-[#0f0e0c]">{{ $row['item']->name }}</div>
                                    @if ($row['item']->unit)
                                        <div class="text-[11px] text-stone-400">{{ $row['item']->unit }}</div>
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

                                    <td class="border-l border-stone-100 px-3 py-3 text-center font-extrabold tabular-nums {{ $comp['is_best'] ? 'bg-emerald-50 text-emerald-800' : ($isBase ? 'bg-[#f7f2e8]/50 text-[#0f0e0c]' : 'text-[#0f0e0c]') }}">
                                        @if ($price !== null)
                                            <div class="flex flex-col items-center">
                                                <span>{{ number_format($price, 2) }}</span>
                                                @if ($comp['is_best'])
                                                    <span class="mt-0.5 rounded bg-emerald-600 px-1.5 py-0.2 text-[9px] font-bold text-white">الأقل</span>
                                                @endif
                                            </div>
                                        @else
                                            <span class="text-stone-300">—</span>
                                        @endif
                                    </td>

                                    @if (! $isBase)
                                        <td class="border-l border-stone-100 px-3 py-3 text-center text-xs font-bold tabular-nums">
                                            @if ($diff !== null)
                                                @if ($diff < 0)
                                                    <span class="rounded-lg bg-emerald-100 px-2 py-1 text-emerald-800">{{ number_format($diff, 2) }}</span>
                                                @elseif ($diff > 0)
                                                    <span class="rounded-lg bg-rose-100 px-2 py-1 text-rose-800">+{{ number_format($diff, 2) }}</span>
                                                @else
                                                    <span class="text-stone-400">0.00</span>
                                                @endif
                                            @else
                                                <span class="text-stone-300">—</span>
                                            @endif
                                        </td>
                                        <td class="border-l border-stone-100 px-3 py-3 text-center text-xs font-bold tabular-nums">
                                            @if ($percent !== null)
                                                @if ($percent < 0)
                                                    <span class="text-emerald-700">{{ number_format($percent, 2) }}%</span>
                                                @elseif ($percent > 0)
                                                    <span class="text-rose-700">+{{ number_format($percent, 2) }}%</span>
                                                @else
                                                    <span class="text-stone-400">0%</span>
                                                @endif
                                            @else
                                                <span class="text-stone-300">—</span>
                                            @endif
                                        </td>
                                    @endif
                                @endforeach

                                <td class="bg-emerald-50/40 px-3 py-3 text-center text-xs font-extrabold text-emerald-800 tabular-nums">
                                    {{ $row['min_price'] !== null ? number_format($row['min_price'], 2) : '—' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>

                    <tfoot>
                        <tr class="border-t-2 border-[#c9a76e] bg-[#0f0e0c] text-white">
                            <td class="border-l border-white/10 px-3 py-4 text-center text-xs font-bold text-[#c9a76e]">Σ</td>
                            <td class="border-l border-white/10 px-4 py-4 text-xs font-extrabold text-[#c9a76e]">الإجمالي الكلي للبنود المختارة</td>

                            @foreach ($quotes as $quote)
                                @php
                                    $isBase = $quote->id === $baseQuote->id;
                                    $sumInfo = $summaryTotals[$quote->id];
                                @endphp
                                <td class="border-l border-white/10 px-3 py-4 text-center text-base font-black tabular-nums {{ $quote->id === $lowestTotalQuoteId ? 'text-emerald-300' : 'text-white' }}">
                                    {{ number_format($sumInfo['total'], 2) }}
                                    <div class="mt-0.5 text-[10px] font-semibold text-stone-300">
                                        الأقل في {{ $sumInfo['best_wins'] }} بند
                                    </div>
                                </td>
                                @if (! $isBase)
                                    <td class="border-l border-white/10 px-3 py-4 text-center text-xs font-extrabold tabular-nums {{ $sumInfo['diff'] < 0 ? 'text-emerald-300' : ($sumInfo['diff'] > 0 ? 'text-rose-300' : 'text-stone-300') }}">
                                        {{ $sumInfo['diff'] > 0 ? '+' : '' }}{{ number_format($sumInfo['diff'], 2) }}
                                    </td>
                                    <td class="border-l border-white/10 px-3 py-4 text-center text-xs font-extrabold tabular-nums {{ ($sumInfo['percent'] ?? 0) < 0 ? 'text-emerald-300' : (($sumInfo['percent'] ?? 0) > 0 ? 'text-rose-300' : 'text-stone-300') }}">
                                        @if ($sumInfo['percent'] !== null)
                                            {{ $sumInfo['percent'] > 0 ? '+' : '' }}{{ number_format($sumInfo['percent'], 2) }}%
                                        @else
                                            —
                                        @endif
                                    </td>
                                @endif
                            @endforeach

                            <td class="px-3 py-4 text-center text-sm font-black text-emerald-300 tabular-nums">
                                {{ $hasAnyMinPrice ? number_format($totalApproved, 2) : '—' }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal: Confirm / Edit Price Approval -->
    @if ($canApprovePrices && $hasAnyMinPrice)
        <div id="approve-prices-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-[#0f0e0c]/70 p-4 backdrop-blur-xs">
            <form method="POST" action="{{ route('categories.price-approvals.store', $category) }}"
                  class="flex max-h-[92vh] w-full max-w-3xl flex-col overflow-hidden rounded-3xl bg-white shadow-2xl">
                @csrf
                @foreach ($items as $item)
                    <input type="hidden" name="item_ids[]" value="{{ $item->id }}">
                @endforeach
                @foreach ($quotes as $q)
                    <input type="hidden" name="quote_ids[]" value="{{ $q->id }}">
                @endforeach
                <input type="hidden" name="base_quote_id" value="{{ $baseQuote->id }}">

                <div class="flex items-center justify-between border-b-2 border-[#c9a76e] bg-[#0f0e0c] px-6 py-4 text-white">
                    <div>
                        <h3 class="text-base font-bold text-[#c9a76e]">مراجعة واعتماد أسعار البنود</h3>
                        <p class="mt-0.5 text-xs text-stone-300">يمكنك اعتماد أقل أسعار النظام كما هي، أو تعديل سعر أي بند قبل الحفظ.</p>
                    </div>
                    <button type="button" onclick="closeApprovePricesModal()" class="rounded-lg p-1 text-stone-300 hover:bg-white/10">✕</button>
                </div>

                <div class="flex-1 space-y-4 overflow-y-auto p-6">
                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-2xl border border-[#c9a76e]/40 bg-[#f7f2e8] px-4 py-3 text-xs">
                        <div class="flex items-center gap-2">
                            <span class="font-bold text-[#0f0e0c]">حالة الاعتماد:</span>
                            <span id="approve-source-badge" class="rounded-full bg-emerald-100 px-3 py-1 font-extrabold text-emerald-800">
                                تسعير معتمد (وفق أقل أسعار النظام)
                            </span>
                        </div>
                        <button type="button" onclick="resetApprovalPrices()"
                                class="rounded-lg border border-stone-300 bg-white px-3 py-1 font-bold text-[#0f0e0c] hover:bg-stone-100">
                            استعادة أقل أسعار النظام
                        </button>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-bold text-[#0f0e0c]">عنوان عمود الاعتماد <span class="text-rose-500">*</span></label>
                            <input type="text" name="title" value="اعتماد سعر #{{ $nextApprovalNumber }}" required
                                   class="w-full rounded-xl border border-stone-200 px-3.5 py-2 text-sm outline-none focus:border-[#c9a76e] focus:ring-4 focus:ring-[#c9a76e]/20">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-bold text-[#0f0e0c]">ملاحظات الاعتماد (اختياري)</label>
                            <input type="text" name="notes" placeholder="أي ملاحظات حول هذا الاعتماد..."
                                   class="w-full rounded-xl border border-stone-200 px-3.5 py-2 text-sm outline-none focus:border-[#c9a76e] focus:ring-4 focus:ring-[#c9a76e]/20">
                        </div>
                    </div>

                    <div class="max-h-72 overflow-y-auto rounded-2xl border border-stone-200">
                        <table class="w-full border-collapse text-right text-sm">
                            <thead class="sticky top-0 z-10 bg-[#f3efe7]">
                                <tr class="border-b border-stone-200 text-xs font-extrabold text-[#0f0e0c]">
                                    <th class="w-12 border-l border-stone-200 px-3 py-2.5 text-center">م</th>
                                    <th class="border-l border-stone-200 px-4 py-2.5">اسم البند</th>
                                    <th class="w-32 border-l border-stone-200 px-3 py-2.5 text-center">أقل سعر بالنظام</th>
                                    <th class="w-40 px-3 py-2.5 text-center">السعر المعتمد</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-stone-100">
                                @foreach ($rows as $row)
                                    @php
                                        $minPrice = $row['min_price'];
                                        $rawVal = $minPrice !== null ? number_format((float) $minPrice, 2, '.', '') : '';
                                    @endphp
                                    <tr class="hover:bg-[#f7f2e8]/40">
                                        <td lang="en" class="num-en border-l border-stone-100 px-3 py-2 text-center text-xs font-bold text-stone-500 tabular-nums">
                                            {{ $row['seq'] }}
                                        </td>
                                        <td class="border-l border-stone-100 px-4 py-2">
                                            <div class="font-bold text-[#0f0e0c]">{{ $row['item']->name }}</div>
                                            @if ($row['item']->unit)
                                                <div class="text-[11px] text-stone-400">{{ $row['item']->unit }}</div>
                                            @endif
                                        </td>
                                        <td lang="en" class="num-en border-l border-stone-100 bg-emerald-50/40 px-3 py-2 text-center text-xs font-extrabold text-emerald-800 tabular-nums">
                                            {{ $minPrice !== null ? number_format((float) $minPrice, 2) : '—' }}
                                        </td>
                                        <td class="px-3 py-2">
                                            <input type="text"
                                                   name="prices[{{ $row['item']->id }}]"
                                                   value="{{ $rawVal }}"
                                                   data-original="{{ $rawVal }}"
                                                   oninput="sanitizeApprovalDigits(this); updateApprovalModalState()"
                                                   lang="en"
                                                   inputmode="decimal"
                                                   dir="ltr"
                                                   placeholder="0.00"
                                                   class="approve-price-input num-en w-full rounded-xl border border-stone-200 bg-[#faf8f4] px-3 py-1.5 text-center text-sm font-bold text-[#0f0e0c] tabular-nums outline-none transition focus:border-[#c9a76e] focus:bg-white focus:ring-2 focus:ring-[#c9a76e]/25">
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr class="border-t border-stone-200 bg-[#f7f2e8] text-xs font-extrabold text-[#0f0e0c]">
                                    <td colspan="2" class="border-l border-stone-200 px-4 py-2.5">الإجمالي</td>
                                    <td lang="en" class="num-en border-l border-stone-200 px-3 py-2.5 text-center text-xs font-bold text-stone-600 tabular-nums">
                                        {{ number_format($totalApproved, 2) }}
                                    </td>
                                    <td id="approve-modal-total" lang="en" class="num-en px-3 py-2.5 text-center text-sm font-black text-emerald-800 tabular-nums">
                                        {{ number_format($totalApproved, 2) }}
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 border-t border-stone-200 bg-stone-50 px-6 py-4">
                    <button type="button" onclick="closeApprovePricesModal()" class="rounded-xl px-4 py-2.5 text-sm font-semibold text-stone-600 hover:bg-stone-200/70">إلغاء</button>
                    <button type="submit" class="rounded-xl bg-emerald-600 px-6 py-2.5 text-sm font-extrabold text-white shadow-xs hover:bg-emerald-700">
                        تأكيد اعتماد السعر
                    </button>
                </div>
            </form>
        </div>

        <script>
            function openApprovePricesModal() {
                updateApprovalModalState();
                const modal = document.getElementById('approve-prices-modal');
                if (modal) {
                    modal.classList.remove('hidden');
                    modal.classList.add('flex');
                }
            }

            function closeApprovePricesModal() {
                const modal = document.getElementById('approve-prices-modal');
                if (modal) {
                    modal.classList.add('hidden');
                    modal.classList.remove('flex');
                }
            }

            function sanitizeApprovalDigits(input) {
                const arabic = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩', '٫', '،'];
                const english = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '.', '.'];
                let val = input.value;
                arabic.forEach((ch, idx) => {
                    val = val.split(ch).join(english[idx]);
                });
                val = val.replace(/[^0-9.]/g, '');
                const firstDot = val.indexOf('.');
                if (firstDot !== -1) {
                    val = val.slice(0, firstDot + 1) + val.slice(firstDot + 1).replace(/\./g, '');
                }
                if (input.value !== val) {
                    input.value = val;
                }
            }

            function resetApprovalPrices() {
                document.querySelectorAll('.approve-price-input').forEach((input) => {
                    input.value = input.dataset.original || '';
                });
                updateApprovalModalState();
            }

            function updateApprovalModalState() {
                const inputs = Array.from(document.querySelectorAll('.approve-price-input'));
                let modified = false;
                let total = 0;

                inputs.forEach((input) => {
                    const orig = input.dataset.original || '';
                    const cur = input.value.trim();
                    const origNum = orig === '' ? null : parseFloat(orig);
                    const curNum = cur === '' ? null : parseFloat(cur);

                    const cellModified = (origNum === null && curNum !== null)
                        || (origNum !== null && curNum === null)
                        || (origNum !== null && curNum !== null && Math.abs(origNum - curNum) > 0.001);

                    if (cellModified) {
                        modified = true;
                        input.classList.add('border-amber-400', 'bg-amber-50');
                        input.classList.remove('border-stone-200', 'bg-[#faf8f4]');
                    } else {
                        input.classList.remove('border-amber-400', 'bg-amber-50');
                        input.classList.add('border-stone-200', 'bg-[#faf8f4]');
                    }

                    if (curNum !== null && !isNaN(curNum) && curNum >= 0) {
                        total += curNum;
                    }
                });

                const badge = document.getElementById('approve-source-badge');
                if (badge) {
                    if (modified) {
                        badge.textContent = 'تسعير معدل (تم تعديل بعض الأسعار يدوياً)';
                        badge.className = 'rounded-full bg-amber-100 px-3 py-1 font-extrabold text-amber-800';
                    } else {
                        badge.textContent = 'تسعير معتمد (وفق أقل أسعار النظام)';
                        badge.className = 'rounded-full bg-emerald-100 px-3 py-1 font-extrabold text-emerald-800';
                    }
                }

                const totalEl = document.getElementById('approve-modal-total');
                if (totalEl) {
                    totalEl.textContent = total.toLocaleString('en-US', {
                        minimumFractionDigits: 2,
                        maximumFractionDigits: 2
                    });
                }
            }
        </script>
    @endif
</body>
</html>
