@extends('layouts.app')

@section('title', $category->name . ' - نظام مقارنة العروض')
@section('page_title', 'جدول التصنيف: ' . $category->name)

@section('header_actions')
    <a href="{{ route('categories.index') }}"
       class="inline-flex items-center gap-1.5 rounded-xl border border-stone-200 bg-white px-3.5 py-2 text-xs font-bold text-[#0f0e0c] transition hover:bg-[#f7f2e8]">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
        </svg>
        <span>كل التصنيفات</span>
    </a>
@endsection

@section('content')
    @php
        $theme = $category->theme();
        $focusQuoteId = session('focus_quote_id');
        $focusApprovalId = session('focus_approval_id');
        $quotesMeta = $quotes->mapWithKeys(function ($quote) use ($category) {
            return [
                $quote->id => [
                    'id' => $quote->id,
                    'title' => $quote->title,
                    'quote_date' => $quote->quote_date?->format('Y-m-d'),
                    'notes' => $quote->notes,
                    'status' => $quote->status->value,
                    'status_label' => $quote->status->label(),
                    'is_locked' => $quote->isLocked(),
                    'locked_at' => $quote->locked_at?->format('Y-m-d'),
                    'lock_notes' => $quote->lock_notes,
                    'locker_name' => $quote->locker?->name,
                    'creator_name' => $quote->creator?->name,
                    'created_at' => $quote->created_at?->format('Y-m-d H:i'),
                    'update_url' => route('categories.quotes.update', [$category, $quote]),
                    'lock_url' => route('categories.quotes.lock', [$category, $quote]),
                    'unlock_url' => route('categories.quotes.unlock', [$category, $quote]),
                    'attachments' => $quote->attachments->map(fn ($att) => [
                        'id' => $att->id,
                        'name' => $att->original_name,
                        'size' => $att->formattedSize(),
                        'download_url' => route('categories.quotes.attachments.download', [$category, $quote, $att]),
                    ])->values(),
                ],
            ];
        });
    @endphp

    <div class="space-y-5">
        <!-- Category Solid Dark + Gold Banner -->
        <div class="rounded-3xl {{ $theme['banner'] }} p-6 text-white shadow-lg">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div class="space-y-1">
                    <div class="flex items-center gap-2 text-xs font-semibold text-[#c9a76e]">
                        <a href="{{ route('categories.index') }}" class="hover:underline">التصنيفات</a>
                        <span>/</span>
                        <span>{{ $category->name }}</span>
                    </div>
                    <h2 class="text-2xl font-extrabold">{{ $category->name }}</h2>
                    @if ($category->description)
                        <p class="text-sm text-stone-300">{{ $category->description }}</p>
                    @endif
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <div class="rounded-2xl border border-white/10 bg-[#1a1814] px-4 py-2 text-center">
                        <div class="text-[11px] text-stone-400">عدد البنود</div>
                        <div class="text-lg font-extrabold text-white tabular-nums">{{ $items->count() }}</div>
                    </div>
                    @if ($permissions['view_quotes'])
                        <div class="rounded-2xl border border-white/10 bg-[#1a1814] px-4 py-2 text-center">
                            <div class="text-[11px] text-stone-400">عروض الأسعار</div>
                            <div class="text-lg font-extrabold text-[#c9a76e] tabular-nums">{{ $quotes->count() }}</div>
                        </div>
                        <div class="rounded-2xl border border-white/10 bg-[#1a1814] px-4 py-2 text-center">
                            <div class="text-[11px] text-stone-400">العروض المقفلة</div>
                            <div class="text-lg font-extrabold text-emerald-400 tabular-nums">{{ $quotes->where('status', \App\Enums\QuoteStatus::Locked)->count() }}</div>
                        </div>
                    @endif
                    @if ($permissions['view_approvals'])
                        <div class="rounded-2xl border border-[#c9a76e]/30 bg-[#1a1814] px-4 py-2 text-center">
                            <div class="text-[11px] text-[#c9a76e]">اعتمادات الأسعار</div>
                            <div class="text-lg font-extrabold text-[#c9a76e] tabular-nums">{{ $priceApprovals->count() }}</div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Clean Action Toolbar -->
        <div class="flex flex-col gap-3 rounded-2xl border border-stone-200 bg-white p-4 shadow-xs lg:flex-row lg:items-center lg:justify-between">
            <div class="relative max-w-sm flex-1">
                <svg class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-stone-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
                <input id="item-search-input" type="text" oninput="filterItemsTable(this.value)"
                       placeholder="ابحث باسم البند..."
                       class="w-full rounded-xl border border-stone-200 bg-[#faf8f4] py-2 pr-10 pl-4 text-sm outline-none transition focus:border-[#c9a76e] focus:bg-white focus:ring-4 focus:ring-[#c9a76e]/20">
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                @if ($permissions['manage_items'])
                    <button type="button" onclick="openModal('bulk-items-modal')"
                            class="inline-flex items-center gap-2 rounded-xl border border-stone-200 bg-white px-4 py-2.5 text-xs font-bold text-[#0f0e0c] transition hover:border-[#c9a76e] hover:bg-[#f7f2e8] sm:text-sm">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                        </svg>
                        <span>إضافة بنود</span>
                    </button>

                    <input id="import-items-file-input" type="file" accept=".xlsx,.csv" class="hidden" onchange="handleImportItemsFile(this)">
                    <button id="import-items-btn" type="button" onclick="triggerImportItemsFile()"
                            class="inline-flex items-center gap-2 rounded-xl border border-[#c9a76e] bg-[#f7f2e8] px-4 py-2.5 text-xs font-extrabold text-[#0f0e0c] transition hover:bg-[#efe6d5] sm:text-sm">
                        <svg class="h-4 w-4 text-[#9a7840]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                        </svg>
                        <span id="import-items-btn-label">استيراد بنود</span>
                    </button>
                @endif

                @if ($permissions['create_quotes'])
                    <button type="button" onclick="openModal('create-quote-modal')"
                            class="inline-flex items-center gap-2 rounded-xl bg-[#c9a76e] px-4 py-2.5 text-xs font-extrabold text-[#0f0e0c] shadow-xs transition hover:bg-[#b8955b] sm:text-sm">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 13h6m-3-3v6m5 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        <span>إنشاء عرض سعر</span>
                    </button>
                @endif

                @if ($permissions['compare'] && $quotes->count() >= 2 && $items->count() >= 1)
                    <button id="toggle-compare-btn" type="button" onclick="toggleCompareMode()"
                            class="inline-flex items-center gap-2 rounded-xl bg-[#0f0e0c] px-4 py-2.5 text-xs font-extrabold text-[#c9a76e] shadow-xs transition hover:bg-[#24211c] sm:text-sm">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                        </svg>
                        <span id="toggle-compare-label">مقارنة الأسعار</span>
                    </button>
                @endif
            </div>
        </div>

        <!-- Compare Selection Action Bar -->
        @if ($permissions['compare'] && $quotes->count() >= 2 && $items->count() >= 1)
            <form id="compare-form" method="GET" action="{{ route('categories.compare', $category) }}" target="_blank"
                  onsubmit="return validateCompareForm()"
                  class="hidden rounded-2xl border-2 border-[#c9a76e] bg-[#f7f2e8] p-4 shadow-sm">
                <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                    <div class="space-y-1">
                        <div class="flex items-center gap-2 text-sm font-extrabold text-[#0f0e0c]">
                            <span class="flex h-6 w-6 items-center justify-center rounded-lg bg-[#0f0e0c] text-xs text-[#c9a76e]">⚖</span>
                            <span>وضع المقارنة: حدد البنود وعروض الأسعار المطلوب مقارنتها</span>
                        </div>
                        <p id="compare-selection-summary" class="text-xs font-semibold text-[#6e5529]">
                            لم يتم التحديد بعد — اختر بنداً واحداً على الأقل وعرضين على الأقل.
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" onclick="selectAllCompare('items')"
                                class="rounded-lg border border-[#c9a76e]/50 bg-white px-3 py-1.5 text-xs font-bold text-[#0f0e0c] hover:bg-[#efe6d5]">
                            تحديد/إلغاء كل البنود
                        </button>
                        <button type="button" onclick="selectAllCompare('quotes')"
                                class="rounded-lg border border-[#c9a76e]/50 bg-white px-3 py-1.5 text-xs font-bold text-[#0f0e0c] hover:bg-[#efe6d5]">
                            تحديد/إلغاء كل العروض
                        </button>
                        <button type="button" onclick="toggleCompareMode(false)"
                                class="rounded-lg px-3 py-1.5 text-xs font-bold text-stone-600 hover:bg-stone-200/70">
                            إلغاء
                        </button>
                        <button type="submit"
                                class="inline-flex items-center gap-2 rounded-xl bg-[#0f0e0c] px-5 py-2 text-xs font-extrabold text-[#c9a76e] shadow-sm hover:bg-[#24211c] sm:text-sm">
                            <span>فتح المقارنة في تبويب جديد</span>
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                            </svg>
                        </button>
                    </div>
                </div>
                <div id="compare-hidden-inputs"></div>
            </form>
        @endif

        <!-- Matrix Table Card -->
        <div class="overflow-hidden rounded-3xl border border-stone-200 bg-white shadow-xs">
            <div class="overflow-x-auto">
                <table class="w-max min-w-full border-collapse text-right text-sm">
                    <thead>
                        <tr class="border-b border-stone-200 bg-[#f3efe7] text-[#0f0e0c]">
                            <th class="compare-col hidden w-12 min-w-[48px] px-3 py-4 text-center">
                                <input type="checkbox" onclick="toggleCheckboxGroup('.compare-item-cb', this.checked)"
                                       title="تحديد كل البنود"
                                       class="h-4 w-4 rounded border-stone-300 text-[#0f0e0c] focus:ring-[#c9a76e]">
                            </th>

                            <th class="sticky right-0 z-20 w-[56px] min-w-[56px] max-w-[56px] border-l border-stone-200 bg-[#f3efe7] px-3 py-4 text-center text-xs font-extrabold text-[#0f0e0c]">
                                م
                            </th>

                            <th class="sticky right-[56px] z-20 w-[230px] min-w-[230px] max-w-[230px] border-l border-stone-200 bg-[#f3efe7] px-4 py-4 text-xs font-extrabold text-[#0f0e0c] shadow-[-4px_0_10px_-4px_rgba(15,14,12,0.12)]">
                                البند
                            </th>

                            @forelse ($columns as $column)
                                @if ($column['type'] === 'quote')
                                    @php
                                        /** @var \App\Models\Quote $quote */
                                        $quote = $column['model'];
                                        $isLocked = $quote->isLocked();
                                    @endphp
                                    <th class="w-[225px] min-w-[225px] border-l border-stone-200 px-4 py-3 align-top {{ $isLocked ? 'bg-emerald-50' : 'bg-white' }}">
                                        <div class="space-y-2">
                                            <div class="flex items-start justify-between gap-2">
                                                <div class="flex min-w-0 items-start gap-2">
                                                    <input type="checkbox"
                                                           value="{{ $quote->id }}"
                                                           onchange="updateCompareCounter()"
                                                           class="compare-col compare-quote-cb mt-1 hidden h-4 w-4 shrink-0 rounded border-stone-300 text-[#0f0e0c] focus:ring-[#c9a76e]">
                                                    <div class="min-w-0">
                                                        <div class="text-[10px] font-bold text-stone-400">عرض سعر</div>
                                                        <div class="truncate text-sm font-extrabold text-[#0f0e0c]" title="{{ $quote->title }}">
                                                            {{ $quote->title }}
                                                        </div>
                                                        @if ($quote->quote_date)
                                                            <div class="mt-0.5 text-[11px] font-bold text-stone-500">
                                                                التاريخ: <span class="num-en tabular-nums text-[#0f0e0c]">{{ $quote->quote_date->format('Y-m-d') }}</span>
                                                            </div>
                                                        @endif
                                                        <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                                            <span class="inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-[11px] font-bold {{ $quote->status->badgeClasses() }}">
                                                                @if ($isLocked)
                                                                    <span>🔒 مقفل</span>
                                                                @else
                                                                    <span>مفتوح</span>
                                                                @endif
                                                            </span>
                                                            @if ($quote->attachments->isNotEmpty())
                                                                <button type="button" onclick="openQuoteDetailsModal({{ $quote->id }})"
                                                                        class="inline-flex items-center gap-1 rounded-full bg-[#f7f2e8] px-2 py-0.5 text-[11px] font-semibold text-[#0f0e0c] hover:bg-[#c9a76e]/30">
                                                                    <span>📎 {{ $quote->attachments->count() }}</span>
                                                                </button>
                                                            @endif
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="relative shrink-0">
                                                    <button type="button" onclick="toggleQuoteMenu('quote-{{ $quote->id }}')"
                                                            class="rounded-lg p-1.5 text-stone-400 transition hover:bg-stone-200/70 hover:text-[#0f0e0c]">
                                                        <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20">
                                                            <path d="M10 6a2 2 0 110-4 2 2 0 010 4zM10 12a2 2 0 110-4 2 2 0 010 4zM10 18a2 2 0 110-4 2 2 0 010 4z" />
                                                        </svg>
                                                    </button>
                                                    <div id="quote-menu-quote-{{ $quote->id }}" class="quote-dropdown hidden absolute left-0 z-30 mt-1 w-48 overflow-hidden rounded-2xl border border-stone-200 bg-white py-1.5 text-xs shadow-xl">
                                                        <button type="button" onclick="openQuoteDetailsModal({{ $quote->id }})"
                                                                class="flex w-full items-center gap-2 px-3.5 py-2 text-right font-semibold text-[#0f0e0c] hover:bg-[#f7f2e8]">
                                                            <span>تفاصيل العرض والمرفقات</span>
                                                        </button>
                                                        @if (! $isLocked && $permissions['lock_quotes'])
                                                            <button type="button" onclick="openLockQuoteModal({{ $quote->id }})"
                                                                    class="flex w-full items-center gap-2 px-3.5 py-2 text-right font-semibold text-emerald-700 hover:bg-emerald-50">
                                                                <span>إقفال العرض</span>
                                                            </button>
                                                        @endif
                                                        @if ($isLocked && $permissions['lock_quotes'])
                                                            <form method="POST" action="{{ route('categories.quotes.unlock', [$category, $quote]) }}"
                                                                  onsubmit="return confirm('هل تريد فك إقفال العرض {{ $quote->title }} لإتاحة التعديل؟')">
                                                                @csrf
                                                                <button type="submit"
                                                                        class="flex w-full items-center gap-2 px-3.5 py-2 text-right font-semibold text-amber-700 hover:bg-amber-50">
                                                                    <span>فك إقفال العرض</span>
                                                                </button>
                                                            </form>
                                                        @endif
                                                        @if (! $isLocked && $permissions['create_quotes'])
                                                            <form method="POST" action="{{ route('categories.quotes.destroy', [$category, $quote]) }}"
                                                                  onsubmit="return confirm('هل تريد حذف عرض السعر {{ $quote->title }}؟')">
                                                                @csrf
                                                                @method('DELETE')
                                                                <button type="submit"
                                                                        class="flex w-full items-center gap-2 px-3.5 py-2 text-right font-semibold text-rose-600 hover:bg-rose-50">
                                                                    <span>حذف العرض</span>
                                                                </button>
                                                            </form>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>

                                            @if ($isLocked)
                                                <div class="flex items-center justify-between gap-2 rounded-lg bg-emerald-100 px-2.5 py-1 text-[11px] font-bold text-emerald-800">
                                                    <span>تاريخ الإقفال: {{ $quote->locked_at?->format('Y-m-d') }}</span>
                                                    @if ($permissions['lock_quotes'])
                                                        <form method="POST" action="{{ route('categories.quotes.unlock', [$category, $quote]) }}"
                                                              onsubmit="return confirm('هل تريد فك إقفال العرض {{ $quote->title }}؟')">
                                                            @csrf
                                                            <button type="submit" class="rounded bg-white px-2 py-0.5 text-[10px] font-extrabold text-amber-800 shadow-2xs hover:bg-amber-50">
                                                                فك الإقفال
                                                            </button>
                                                        </form>
                                                    @endif
                                                </div>
                                            @else
                                                <div class="flex items-center justify-between gap-2">
                                                    <span id="save-status-{{ $quote->id }}" class="text-[11px] font-semibold text-stone-400">
                                                        {{ $permissions['create_quotes'] ? 'حفظ تلقائي للأسعار' : 'عرض مفتوح' }}
                                                    </span>
                                                    @if ($permissions['lock_quotes'])
                                                        <button type="button" onclick="openLockQuoteModal({{ $quote->id }})"
                                                                class="rounded-lg bg-[#0f0e0c] px-2.5 py-1 text-[11px] font-bold text-[#c9a76e] transition hover:bg-[#c9a76e] hover:text-[#0f0e0c]">
                                                            إقفال
                                                        </button>
                                                    @endif
                                                </div>
                                            @endif
                                        </div>
                                    </th>
                                @else
                                    @php
                                        /** @var \App\Models\PriceApproval $approval */
                                        $approval = $column['model'];
                                    @endphp
                                    <th id="approval-col-{{ $approval->id }}"
                                        class="w-[240px] min-w-[240px] border-l-2 border-[#c9a76e] bg-[#f7f2e8] px-4 py-3 align-top">
                                        <div class="space-y-2">
                                            <div class="flex items-start justify-between gap-2">
                                                <div class="min-w-0">
                                                    <div class="flex flex-wrap items-center gap-1">
                                                        <span class="inline-flex items-center gap-1 rounded-full bg-[#0f0e0c] px-2.5 py-0.5 text-[10px] font-extrabold text-[#c9a76e]">
                                                            ✓ اعتماد سعر
                                                        </span>
                                                        @if ($approval->is_modified)
                                                            <span class="inline-flex items-center rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-extrabold text-amber-800">
                                                                معدل يدوياً
                                                            </span>
                                                        @endif
                                                    </div>
                                                    <div class="mt-1 truncate text-sm font-extrabold text-[#0f0e0c]" title="{{ $approval->title }}">
                                                        {{ $approval->title }}
                                                    </div>
                                                </div>

                                                @if ($permissions['approve_prices'])
                                                    <div class="relative shrink-0">
                                                        <button type="button" onclick="toggleQuoteMenu('approval-{{ $approval->id }}')"
                                                                class="rounded-lg p-1.5 text-stone-500 transition hover:bg-[#c9a76e]/25 hover:text-[#0f0e0c]">
                                                            <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20">
                                                                <path d="M10 6a2 2 0 110-4 2 2 0 010 4zM10 12a2 2 0 110-4 2 2 0 010 4zM10 18a2 2 0 110-4 2 2 0 010 4z" />
                                                            </svg>
                                                        </button>
                                                        <div id="quote-menu-approval-{{ $approval->id }}" class="quote-dropdown hidden absolute left-0 z-30 mt-1 w-48 overflow-hidden rounded-2xl border border-stone-200 bg-white py-1.5 text-xs shadow-xl">
                                                            <a href="{{ route('categories.price-approvals.show', [$category, $approval]) }}"
                                                               class="flex w-full items-center gap-2 px-3.5 py-2 text-right font-semibold text-[#0f0e0c] hover:bg-[#f7f2e8]">
                                                                <span>عرض العروض المرتبطة</span>
                                                            </a>
                                                            <form method="POST" action="{{ route('categories.price-approvals.destroy', [$category, $approval]) }}"
                                                                  onsubmit="return confirm('هل تريد حذف عمود اعتماد السعر «{{ $approval->title }}»؟')">
                                                                @csrf
                                                                @method('DELETE')
                                                                <button type="submit"
                                                                        class="flex w-full items-center gap-2 px-3.5 py-2 text-right font-semibold text-rose-600 hover:bg-rose-50">
                                                                    <span>حذف عمود الاعتماد</span>
                                                                </button>
                                                            </form>
                                                        </div>
                                                    </div>
                                                @endif
                                            </div>

                                            <div class="space-y-0.5 rounded-xl border border-[#c9a76e]/40 bg-white/80 px-2.5 py-1.5 text-[11px] font-semibold text-stone-700">
                                                <div class="flex items-center justify-between gap-2">
                                                    <span class="text-stone-400">التاريخ:</span>
                                                    <span class="font-bold text-[#0f0e0c] tabular-nums">{{ $approval->approved_at?->format('Y-m-d H:i') }}</span>
                                                </div>
                                                <div class="flex items-center justify-between gap-2">
                                                    <span class="text-stone-400">المعتمد:</span>
                                                    <span class="truncate font-bold text-[#0f0e0c]">{{ $approval->approver?->name ?? '—' }}</span>
                                                </div>
                                            </div>

                                            <a href="{{ route('categories.price-approvals.show', [$category, $approval]) }}"
                                               class="inline-flex w-full items-center justify-center gap-1.5 rounded-xl bg-[#0f0e0c] px-3 py-1.5 text-[11px] font-extrabold text-[#c9a76e] transition hover:bg-[#c9a76e] hover:text-[#0f0e0c]">
                                                <span>العروض المرتبطة والتفاصيل</span>
                                                <svg class="h-3.5 w-3.5 rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                                                </svg>
                                            </a>
                                        </div>
                                    </th>
                                @endif
                            @empty
                                <th class="px-6 py-4 text-center text-xs font-semibold text-stone-400">
                                    لم يتم إنشاء عروض أسعار بعد — اضغط على «إنشاء عرض سعر» لإضافة أول عمود
                                </th>
                            @endforelse
                        </tr>
                    </thead>

                    <tbody id="item-rows" class="divide-y divide-stone-100">
                        @forelse ($items as $index => $item)
                            <tr class="item-row group transition hover:bg-[#f7f2e8]/60" data-item-name="{{ mb_strtolower($item->name) }}">
                                <td class="compare-col hidden px-3 py-3 text-center">
                                    <input type="checkbox"
                                           value="{{ $item->id }}"
                                           onchange="updateCompareCounter()"
                                           class="compare-item-cb h-4 w-4 rounded border-stone-300 text-[#0f0e0c] focus:ring-[#c9a76e]">
                                </td>

                                <td class="sticky right-0 z-20 w-[56px] min-w-[56px] max-w-[56px] border-l border-stone-200 bg-white px-3 py-3 text-center text-xs font-extrabold text-stone-500 tabular-nums group-hover:bg-[#f7f2e8]">
                                    @if ($permissions['manage_items'] && $items->count() > 1)
                                        <span class="item-grip" title="اسحب لتغيير ترتيب البند"
                                              style="cursor:grab;touch-action:none;user-select:none;display:inline-block;padding:6px 3px;margin-inline-start:-8px;font-size:16px">⠿</span>
                                    @endif
                                    <span class="item-number">{{ $index + 1 }}</span>
                                </td>

                                <td class="sticky right-[56px] z-20 w-[230px] min-w-[230px] max-w-[230px] border-l border-stone-200 bg-white px-4 py-3 shadow-[-4px_0_10px_-4px_rgba(15,14,12,0.12)] group-hover:bg-[#f7f2e8]">
                                    <div class="flex items-center justify-between gap-2">
                                        <div class="min-w-0">
                                            <div class="font-bold text-[#0f0e0c]">{{ $item->name }}</div>
                                            @if ($item->unit)
                                                <span class="mt-0.5 inline-block rounded-md bg-stone-100 px-2 py-0.5 text-[11px] font-semibold text-stone-500">
                                                    {{ $item->unit }}
                                                </span>
                                            @endif
                                        </div>

                                        @if ($permissions['manage_items'])
                                            <div class="flex shrink-0 items-center gap-1 opacity-0 transition group-hover:opacity-100 focus-within:opacity-100">
                                                <button type="button"
                                                        data-update-url="{{ route('categories.items.update', [$category, $item]) }}"
                                                        onclick='openEditItemModal(this.dataset.updateUrl, @json($item->name), @json($item->unit), this.closest("tr").sectionRowIndex + 1)'
                                                        class="rounded-lg p-1 text-stone-400 hover:bg-[#c9a76e]/30 hover:text-[#0f0e0c]">
                                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                                    </svg>
                                                </button>
                                                <form method="POST" action="{{ route('categories.items.destroy', [$category, $item]) }}"
                                                      onsubmit="return confirm('هل تريد حذف البند «{{ $item->name }}»؟')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" title="حذف البند"
                                                            class="rounded-lg p-1 text-stone-400 hover:bg-rose-100 hover:text-rose-700">
                                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                        </svg>
                                                    </button>
                                                </form>
                                            </div>
                                        @endif
                                    </div>
                                </td>

                                @if ($columns->isEmpty())
                                    <td class="px-6 py-3 text-center text-xs text-stone-400">—</td>
                                @else
                                    @foreach ($columns as $column)
                                        @if ($column['type'] === 'quote')
                                            @php
                                                /** @var \App\Models\Quote $quote */
                                                $quote = $column['model'];
                                                $price = $priceMap[$quote->id][$item->id] ?? null;
                                                $canEditCell = ! $quote->isLocked() && $permissions['create_quotes'];
                                            @endphp
                                            <td class="border-l border-stone-100 px-3 py-2.5 {{ $quote->isLocked() ? 'bg-emerald-50/40' : '' }}">
                                                @if ($canEditCell)
                                                    <input type="text"
                                                           value="{{ $price !== null ? number_format($price, 2, '.', '') : '' }}"
                                                           placeholder="أدخل السعر..."
                                                           data-quote-id="{{ $quote->id }}"
                                                           data-item-id="{{ $item->id }}"
                                                           data-row-index="{{ $index }}"
                                                           data-save-url="{{ route('categories.quotes.prices', [$category, $quote]) }}"
                                                           oninput="window.sanitizeEnglishDigits && window.sanitizeEnglishDigits(this)"
                                                           onchange="saveSingleCellPrice(this)"
                                                           onkeydown="handlePriceCellKeydown(event, this)"
                                                           lang="en"
                                                           inputmode="decimal"
                                                           dir="rtl"
                                                           class="price-input num-en w-full rounded-xl border border-stone-200 bg-[#faf8f4] px-3 py-2 text-center text-sm font-bold text-[#0f0e0c] tabular-nums outline-none transition placeholder:text-right focus:border-[#c9a76e] focus:bg-white focus:ring-4 focus:ring-[#c9a76e]/20">
                                                @else
                                                    <div class="rounded-xl px-3 py-2 text-center text-sm font-bold tabular-nums {{ $quote->isLocked() ? 'bg-emerald-100/50 text-emerald-900' : 'bg-stone-50 text-stone-700' }}">
                                                        {{ $price !== null ? number_format($price, 2) : '—' }}
                                                    </div>
                                                @endif
                                            </td>
                                        @else
                                            @php
                                                /** @var \App\Models\PriceApproval $approval */
                                                $approval = $column['model'];
                                                $approvedPrice = $approvalPriceMap[$approval->id][$item->id] ?? null;
                                            @endphp
                                            <td class="border-l-2 border-[#c9a76e]/60 bg-[#fcfaf5] px-3 py-2.5">
                                                <div class="rounded-xl border border-[#c9a76e]/35 bg-white px-3 py-2 text-center text-sm font-extrabold tabular-nums {{ $approvedPrice !== null ? 'text-[#0f0e0c]' : 'text-stone-400' }}">
                                                    {{ $approvedPrice !== null ? number_format($approvedPrice, 2) : '—' }}
                                                </div>
                                            </td>
                                        @endif
                                    @endforeach
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ 3 + max(1, $columns->count()) }}" class="px-6 py-10 text-center text-sm text-stone-500">
                                    لا توجد بنود في هذا التصنيف بعد. أضف البند الأول من الأسفل أو من زر «إضافة بنود».
                                </td>
                            </tr>
                        @endforelse
                    </tbody>

                    <tfoot>
                        @if ($permissions['manage_items'])
                            <tr class="border-t border-stone-200 bg-[#f7f2e8]">
                                <td class="compare-col hidden"></td>
                                <td class="sticky right-0 z-20 w-[56px] min-w-[56px] max-w-[56px] border-l border-stone-200 bg-[#f7f2e8] px-3 py-3 text-center text-xs font-extrabold text-[#0f0e0c]">
                                    +
                                </td>
                                <td class="sticky right-[56px] z-20 w-[230px] min-w-[230px] max-w-[230px] border-l border-stone-200 bg-[#f7f2e8] px-3 py-2.5 shadow-[-4px_0_10px_-4px_rgba(15,14,12,0.12)]">
                                    <form method="POST" action="{{ route('categories.items.store', $category) }}" class="flex items-center gap-2">
                                        @csrf
                                        <input type="text" name="name" required placeholder="أضف بنداً جديداً واضغط Enter..."
                                               class="w-full rounded-xl border border-[#c9a76e]/50 bg-white px-3 py-2 text-xs font-semibold text-[#0f0e0c] outline-none focus:border-[#c9a76e] focus:ring-2 focus:ring-[#c9a76e]/25">
                                        <input type="text" name="unit" placeholder="الوحدة"
                                               class="w-20 shrink-0 rounded-xl border border-[#c9a76e]/50 bg-white px-2.5 py-2 text-xs text-[#0f0e0c] outline-none focus:border-[#c9a76e]">
                                        <button type="submit"
                                                class="shrink-0 rounded-xl bg-[#0f0e0c] px-3 py-2 text-xs font-bold text-[#c9a76e] transition hover:bg-[#24211c]">
                                            إضافة
                                        </button>
                                    </form>
                                </td>
                                <td colspan="{{ max(1, $columns->count()) }}" class="px-4 py-2.5 text-xs text-stone-600">
                                    يمكنك إضافة البنود واحداً تلو الآخر من هنا أو إضافة عدة بنود دفعة واحدة من زر «إضافة بنود».
                                </td>
                            </tr>
                        @endif
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal: Create Quote -->
    @if ($permissions['create_quotes'])
        <div id="create-quote-modal" data-modal class="fixed inset-0 z-50 hidden items-center justify-center bg-[#0f0e0c]/70 p-4 backdrop-blur-xs">
            <div class="w-full max-w-lg overflow-hidden rounded-3xl bg-white shadow-2xl">
                <div class="flex items-center justify-between border-b-2 border-[#c9a76e] bg-[#0f0e0c] px-6 py-4 text-white">
                    <h3 class="text-base font-bold text-[#c9a76e]">إنشاء عرض سعر جديد</h3>
                    <button type="button" onclick="closeModal('create-quote-modal')" class="rounded-lg p-1 text-stone-300 hover:bg-white/10">✕</button>
                </div>

                <form method="POST" action="{{ route('categories.quotes.store', $category) }}" enctype="multipart/form-data" class="space-y-4 p-6">
                    @csrf
                    <div>
                        <label class="mb-1.5 block text-sm font-semibold text-[#0f0e0c]">اسم العرض <span class="text-rose-500">*</span></label>
                        <input type="text" name="title" required
                               value="عرض {{ $quotes->count() + 1 }}"
                               placeholder="مثال: عرض 1 - شركة الإتقان"
                               class="w-full rounded-xl border border-stone-200 px-4 py-2.5 text-sm outline-none focus:border-[#c9a76e] focus:ring-4 focus:ring-[#c9a76e]/20">
                    </div>

                    <div>
                        <label class="mb-1.5 block text-sm font-semibold text-[#0f0e0c]">تاريخ عرض السعر <span class="text-rose-500">*</span></label>
                        <input type="date" name="quote_date" required value="{{ now()->toDateString() }}"
                               class="num-en w-full rounded-xl border border-stone-200 px-4 py-2.5 text-sm outline-none focus:border-[#c9a76e] focus:ring-4 focus:ring-[#c9a76e]/20">
                    </div>

                    <div>
                        <label class="mb-1.5 block text-sm font-semibold text-[#0f0e0c]">ملاحظات العرض (اختياري)</label>
                        <textarea name="notes" rows="3" placeholder="شروط الدفع، مدة التوريد، الضمان..."
                                  class="w-full rounded-xl border border-stone-200 px-4 py-2.5 text-sm outline-none focus:border-[#c9a76e] focus:ring-4 focus:ring-[#c9a76e]/20"></textarea>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-sm font-semibold text-[#0f0e0c]">مرفقات العرض (اختياري)</label>
                        <input type="file" name="attachments[]" multiple
                               accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.xls,.xlsx"
                               class="w-full rounded-xl border border-dashed border-[#c9a76e]/60 bg-[#faf8f4] px-4 py-3 text-xs text-stone-600 file:ml-3 file:rounded-lg file:border-0 file:bg-[#0f0e0c] file:px-3 file:py-1.5 file:text-xs file:font-bold file:text-[#c9a76e] hover:file:bg-[#24211c]">
                        <p class="mt-1 text-[11px] text-stone-400">يمكنك إرفاق ملف أو أكثر (PDF، صور، Word، Excel - بحد أقصى 10MB للملف).</p>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button type="button" onclick="closeModal('create-quote-modal')" class="rounded-xl px-4 py-2.5 text-sm font-semibold text-stone-600 hover:bg-stone-100">إلغاء</button>
                        <button type="submit" class="rounded-xl bg-[#c9a76e] px-6 py-2.5 text-sm font-extrabold text-[#0f0e0c] shadow-xs hover:bg-[#b8955b]">
                            تأكيد وإنشاء عمود العرض
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal: Import Items Preview -->
        <div id="import-items-modal" data-modal class="fixed inset-0 z-50 hidden items-center justify-center bg-[#0f0e0c]/70 p-4 backdrop-blur-xs">
            <div class="flex max-h-[90vh] w-full max-w-2xl flex-col overflow-hidden rounded-3xl bg-white shadow-2xl">
                <div class="flex items-center justify-between border-b-2 border-[#c9a76e] bg-[#0f0e0c] px-6 py-4 text-white">
                    <div>
                        <h3 class="text-base font-bold text-[#c9a76e]">معاينة استيراد البنود من الإكسل</h3>
                        <p id="import-file-name" class="mt-0.5 text-xs text-stone-300"></p>
                    </div>
                    <button type="button" onclick="closeModal('import-items-modal')" class="rounded-lg p-1 text-stone-300 hover:bg-white/10">✕</button>
                </div>

                <form id="import-confirm-form" method="POST" action="{{ route('categories.items.import-confirm', $category) }}" class="flex min-h-0 flex-1 flex-col">
                    @csrf
                    <div id="import-hidden-inputs"></div>

                    <div class="space-y-4 p-6">
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3">
                                <div class="text-xs font-semibold text-emerald-700">البنود الناجحة الجاهزة للإضافة</div>
                                <div id="import-valid-count" class="mt-1 text-2xl font-black text-emerald-900 tabular-nums">0</div>
                            </div>
                            <div class="rounded-2xl border border-stone-200 bg-[#faf8f4] px-4 py-3">
                                <div class="text-xs font-semibold text-stone-500">صفوف فارغة تم تجاهلها</div>
                                <div id="import-skipped-count" class="mt-1 text-2xl font-black text-stone-700 tabular-nums">0</div>
                            </div>
                        </div>

                        <div id="import-empty-warning" class="hidden rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-bold text-rose-700">
                            لم يتم العثور على بنود صالحة في العمود الأول من الملف. تأكد من وضع اسم البند في العمود A بدءاً من أول خلية.
                        </div>

                        <div class="max-h-80 overflow-y-auto rounded-2xl border border-stone-200">
                            <table class="w-full border-collapse text-right text-sm">
                                <thead class="sticky top-0 z-10 bg-[#f3efe7]">
                                    <tr class="border-b border-stone-200 text-xs font-extrabold text-[#0f0e0c]">
                                        <th class="w-14 border-l border-stone-200 px-3 py-2.5 text-center">م</th>
                                        <th class="border-l border-stone-200 px-4 py-2.5">اسم البند</th>
                                        <th class="w-36 px-4 py-2.5 text-center">الوحدة</th>
                                    </tr>
                                </thead>
                                <tbody id="import-preview-tbody" class="divide-y divide-stone-100"></tbody>
                            </table>
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-2 border-t border-stone-200 bg-stone-50 px-6 py-4">
                        <button type="button" onclick="closeModal('import-items-modal'); triggerImportItemsFile();"
                                class="rounded-xl border border-stone-300 bg-white px-4 py-2 text-xs font-bold text-[#0f0e0c] hover:bg-stone-100">
                            اختيار ملف آخر
                        </button>
                        <div class="flex items-center gap-2">
                            <button type="button" onclick="closeModal('import-items-modal')" class="rounded-xl px-4 py-2 text-sm font-semibold text-stone-600 hover:bg-stone-200/70">إلغاء</button>
                            <button id="import-confirm-submit-btn" type="submit"
                                    class="rounded-xl bg-emerald-600 px-6 py-2.5 text-sm font-extrabold text-white shadow-xs transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-50">
                                تأكيد الإضافة
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- Modal: Bulk Add Items -->
    @if ($permissions['manage_items'])
        <div id="bulk-items-modal" data-modal class="fixed inset-0 z-50 hidden items-center justify-center bg-[#0f0e0c]/70 p-4 backdrop-blur-xs">
            <div class="w-full max-w-lg overflow-hidden rounded-3xl bg-white shadow-2xl">
                <div class="flex items-center justify-between border-b-2 border-[#c9a76e] bg-[#0f0e0c] px-6 py-4 text-white">
                    <h3 class="text-base font-bold text-[#c9a76e]">إضافة بنود متعددة دفعة واحدة</h3>
                    <button type="button" onclick="closeModal('bulk-items-modal')" class="rounded-lg p-1 text-stone-300 hover:bg-white/10">✕</button>
                </div>

                <form method="POST" action="{{ route('categories.items.store', $category) }}" class="space-y-4 p-6">
                    @csrf
                    <div>
                        <label class="mb-1.5 block text-sm font-semibold text-[#0f0e0c]">أسماء البنود (كل بند في سطر منفصل) <span class="text-rose-500">*</span></label>
                        <textarea name="bulk_names" rows="6" required
                                  placeholder="مثال:&#10;ماسورة 4 بوصة&#10;محبس دفن إيطالي&#10;خلاط مغسلة"
                                  class="w-full rounded-xl border border-stone-200 px-4 py-2.5 text-sm outline-none focus:border-[#c9a76e] focus:ring-4 focus:ring-[#c9a76e]/20"></textarea>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-sm font-semibold text-[#0f0e0c]">وحدة افتراضية لهذه البنود (اختياري)</label>
                        <input type="text" name="unit" placeholder="مثال: حبة، متر، مقطوعية..."
                               class="w-full rounded-xl border border-stone-200 px-4 py-2.5 text-sm outline-none focus:border-[#c9a76e] focus:ring-4 focus:ring-[#c9a76e]/20">
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button type="button" onclick="closeModal('bulk-items-modal')" class="rounded-xl px-4 py-2.5 text-sm font-semibold text-stone-600 hover:bg-stone-100">إلغاء</button>
                        <button type="submit" class="rounded-xl bg-[#c9a76e] px-6 py-2.5 text-sm font-extrabold text-[#0f0e0c] shadow-xs hover:bg-[#b8955b]">إضافة البنود</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal: Edit Item -->
        <div id="edit-item-modal" data-modal class="fixed inset-0 z-50 hidden items-center justify-center bg-[#0f0e0c]/70 p-4 backdrop-blur-xs">
            <div class="w-full max-w-md overflow-hidden rounded-3xl bg-white shadow-2xl">
                <div class="flex items-center justify-between border-b-2 border-[#c9a76e] bg-[#0f0e0c] px-6 py-4 text-white">
                    <h3 class="text-base font-bold text-[#c9a76e]">تعديل البند</h3>
                    <button type="button" onclick="closeModal('edit-item-modal')" class="rounded-lg p-1 text-stone-300 hover:bg-white/10">✕</button>
                </div>

                <form id="edit-item-form" method="POST" action="" class="space-y-4 p-6">
                    @csrf
                    @method('PUT')
                    <div>
                        <label for="edit-item-position" class="mb-1.5 block text-sm font-semibold text-[#0f0e0c]">نقل إلى السطر (من 1 إلى {{ $items->count() }})</label>
                        <input id="edit-item-position" type="number" name="position" min="1" max="{{ $items->count() }}"
                               class="w-full rounded-xl border border-stone-200 px-4 py-2.5 text-sm outline-none focus:border-[#c9a76e]">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-semibold text-[#0f0e0c]">اسم البند</label>
                        <input id="edit-item-name" type="text" name="name" required
                               class="w-full rounded-xl border border-stone-200 px-4 py-2.5 text-sm outline-none focus:border-[#c9a76e]">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-semibold text-[#0f0e0c]">الوحدة (اختياري)</label>
                        <input id="edit-item-unit" type="text" name="unit"
                               class="w-full rounded-xl border border-stone-200 px-4 py-2.5 text-sm outline-none focus:border-[#c9a76e]">
                    </div>
                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button type="button" onclick="closeModal('edit-item-modal')" class="rounded-xl px-4 py-2.5 text-sm font-semibold text-stone-600 hover:bg-stone-100">إلغاء</button>
                        <button type="submit" class="rounded-xl bg-[#c9a76e] px-6 py-2.5 text-sm font-extrabold text-[#0f0e0c]">حفظ التعديل</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal: Import Items Preview -->
        <div id="import-items-modal" data-modal class="fixed inset-0 z-50 hidden items-center justify-center bg-[#0f0e0c]/70 p-4 backdrop-blur-xs">
            <div class="flex max-h-[90vh] w-full max-w-2xl flex-col overflow-hidden rounded-3xl bg-white shadow-2xl">
                <div class="flex items-center justify-between border-b-2 border-[#c9a76e] bg-[#0f0e0c] px-6 py-4 text-white">
                    <div>
                        <h3 class="text-base font-bold text-[#c9a76e]">معاينة استيراد البنود من الإكسل</h3>
                        <p id="import-file-name" class="mt-0.5 text-xs text-stone-300"></p>
                    </div>
                    <button type="button" onclick="closeModal('import-items-modal')" class="rounded-lg p-1 text-stone-300 hover:bg-white/10">✕</button>
                </div>

                <form id="import-confirm-form" method="POST" action="{{ route('categories.items.import-confirm', $category) }}" class="flex min-h-0 flex-1 flex-col">
                    @csrf
                    <div id="import-hidden-inputs"></div>

                    <div class="space-y-4 p-6">
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3">
                                <div class="text-xs font-semibold text-emerald-700">البنود الناجحة الجاهزة للإضافة</div>
                                <div id="import-valid-count" class="mt-1 text-2xl font-black text-emerald-900 tabular-nums">0</div>
                            </div>
                            <div class="rounded-2xl border border-stone-200 bg-[#faf8f4] px-4 py-3">
                                <div class="text-xs font-semibold text-stone-500">صفوف فارغة تم تجاهلها</div>
                                <div id="import-skipped-count" class="mt-1 text-2xl font-black text-stone-700 tabular-nums">0</div>
                            </div>
                        </div>

                        <div id="import-empty-warning" class="hidden rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-bold text-rose-700">
                            لم يتم العثور على بنود صالحة في العمود الأول من الملف. تأكد من وضع اسم البند في العمود A بدءاً من أول خلية.
                        </div>

                        <div class="max-h-80 overflow-y-auto rounded-2xl border border-stone-200">
                            <table class="w-full border-collapse text-right text-sm">
                                <thead class="sticky top-0 z-10 bg-[#f3efe7]">
                                    <tr class="border-b border-stone-200 text-xs font-extrabold text-[#0f0e0c]">
                                        <th class="w-14 border-l border-stone-200 px-3 py-2.5 text-center">م</th>
                                        <th class="border-l border-stone-200 px-4 py-2.5">اسم البند</th>
                                        <th class="w-36 px-4 py-2.5 text-center">الوحدة</th>
                                    </tr>
                                </thead>
                                <tbody id="import-preview-tbody" class="divide-y divide-stone-100"></tbody>
                            </table>
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-2 border-t border-stone-200 bg-stone-50 px-6 py-4">
                        <button type="button" onclick="closeModal('import-items-modal'); triggerImportItemsFile();"
                                class="rounded-xl border border-stone-300 bg-white px-4 py-2 text-xs font-bold text-[#0f0e0c] hover:bg-stone-100">
                            اختيار ملف آخر
                        </button>
                        <div class="flex items-center gap-2">
                            <button type="button" onclick="closeModal('import-items-modal')" class="rounded-xl px-4 py-2 text-sm font-semibold text-stone-600 hover:bg-stone-200/70">إلغاء</button>
                            <button id="import-confirm-submit-btn" type="submit"
                                    class="rounded-xl bg-emerald-600 px-6 py-2.5 text-sm font-extrabold text-white shadow-xs transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-50">
                                تأكيد الإضافة
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- Modal: Lock Quote -->
    @if ($permissions['lock_quotes'])
        <div id="lock-quote-modal" data-modal class="fixed inset-0 z-50 hidden items-center justify-center bg-[#0f0e0c]/70 p-4 backdrop-blur-xs">
            <div class="w-full max-w-md overflow-hidden rounded-3xl bg-white shadow-2xl">
                <div class="flex items-center justify-between border-b-2 border-emerald-500 bg-[#0f0e0c] px-6 py-4 text-white">
                    <h3 class="text-base font-bold text-emerald-400">إقفال عرض السعر</h3>
                    <button type="button" onclick="closeModal('lock-quote-modal')" class="rounded-lg p-1 text-stone-300 hover:bg-white/10">✕</button>
                </div>

                <form id="lock-quote-form" method="POST" action="" class="space-y-4 p-6">
                    @csrf
                    <div class="rounded-2xl border border-[#c9a76e]/50 bg-[#f7f2e8] p-3.5 text-xs leading-relaxed text-[#0f0e0c]">
                        عند إقفال العرض <span id="lock-quote-title" class="font-extrabold"></span> سيتم <strong>إغلاق تعديل الأسعار</strong> وحفظ تاريخ الإقفال، ويمكن لمن يملك صلاحية فك الإقفال إعادة فتحه لاحقاً عند الحاجة.
                    </div>

                    <div>
                        <label class="mb-1.5 block text-sm font-semibold text-[#0f0e0c]">تاريخ الإقفال <span class="text-rose-500">*</span></label>
                        <input id="lock-quote-date" type="date" name="locked_at" required value="{{ now()->toDateString() }}"
                               class="w-full rounded-xl border border-stone-200 px-4 py-2.5 text-sm outline-none focus:border-emerald-500 focus:ring-4 focus:ring-emerald-500/10">
                    </div>

                    <div>
                        <label class="mb-1.5 block text-sm font-semibold text-[#0f0e0c]">ملاحظات الإقفال (اختياري)</label>
                        <textarea name="lock_notes" rows="2" placeholder="أي ملاحظات مرتبطة بالإقفال..."
                                  class="w-full rounded-xl border border-stone-200 px-4 py-2.5 text-sm outline-none focus:border-emerald-500 focus:ring-4 focus:ring-emerald-500/10"></textarea>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button type="button" onclick="closeModal('lock-quote-modal')" class="rounded-xl px-4 py-2.5 text-sm font-semibold text-stone-600 hover:bg-stone-100">إلغاء</button>
                        <button type="submit" class="rounded-xl bg-emerald-600 px-6 py-2.5 text-sm font-bold text-white shadow-xs hover:bg-emerald-700">
                            تأكيد إقفال العرض
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal: Import Items Preview -->
        <div id="import-items-modal" data-modal class="fixed inset-0 z-50 hidden items-center justify-center bg-[#0f0e0c]/70 p-4 backdrop-blur-xs">
            <div class="flex max-h-[90vh] w-full max-w-2xl flex-col overflow-hidden rounded-3xl bg-white shadow-2xl">
                <div class="flex items-center justify-between border-b-2 border-[#c9a76e] bg-[#0f0e0c] px-6 py-4 text-white">
                    <div>
                        <h3 class="text-base font-bold text-[#c9a76e]">معاينة استيراد البنود من الإكسل</h3>
                        <p id="import-file-name" class="mt-0.5 text-xs text-stone-300"></p>
                    </div>
                    <button type="button" onclick="closeModal('import-items-modal')" class="rounded-lg p-1 text-stone-300 hover:bg-white/10">✕</button>
                </div>

                <form id="import-confirm-form" method="POST" action="{{ route('categories.items.import-confirm', $category) }}" class="flex min-h-0 flex-1 flex-col">
                    @csrf
                    <div id="import-hidden-inputs"></div>

                    <div class="space-y-4 p-6">
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3">
                                <div class="text-xs font-semibold text-emerald-700">البنود الناجحة الجاهزة للإضافة</div>
                                <div id="import-valid-count" class="mt-1 text-2xl font-black text-emerald-900 tabular-nums">0</div>
                            </div>
                            <div class="rounded-2xl border border-stone-200 bg-[#faf8f4] px-4 py-3">
                                <div class="text-xs font-semibold text-stone-500">صفوف فارغة تم تجاهلها</div>
                                <div id="import-skipped-count" class="mt-1 text-2xl font-black text-stone-700 tabular-nums">0</div>
                            </div>
                        </div>

                        <div id="import-empty-warning" class="hidden rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-bold text-rose-700">
                            لم يتم العثور على بنود صالحة في العمود الأول من الملف. تأكد من وضع اسم البند في العمود A بدءاً من أول خلية.
                        </div>

                        <div class="max-h-80 overflow-y-auto rounded-2xl border border-stone-200">
                            <table class="w-full border-collapse text-right text-sm">
                                <thead class="sticky top-0 z-10 bg-[#f3efe7]">
                                    <tr class="border-b border-stone-200 text-xs font-extrabold text-[#0f0e0c]">
                                        <th class="w-14 border-l border-stone-200 px-3 py-2.5 text-center">م</th>
                                        <th class="border-l border-stone-200 px-4 py-2.5">اسم البند</th>
                                        <th class="w-36 px-4 py-2.5 text-center">الوحدة</th>
                                    </tr>
                                </thead>
                                <tbody id="import-preview-tbody" class="divide-y divide-stone-100"></tbody>
                            </table>
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-2 border-t border-stone-200 bg-stone-50 px-6 py-4">
                        <button type="button" onclick="closeModal('import-items-modal'); triggerImportItemsFile();"
                                class="rounded-xl border border-stone-300 bg-white px-4 py-2 text-xs font-bold text-[#0f0e0c] hover:bg-stone-100">
                            اختيار ملف آخر
                        </button>
                        <div class="flex items-center gap-2">
                            <button type="button" onclick="closeModal('import-items-modal')" class="rounded-xl px-4 py-2 text-sm font-semibold text-stone-600 hover:bg-stone-200/70">إلغاء</button>
                            <button id="import-confirm-submit-btn" type="submit"
                                    class="rounded-xl bg-emerald-600 px-6 py-2.5 text-sm font-extrabold text-white shadow-xs transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-50">
                                تأكيد الإضافة
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- Modal: Quote Details & Attachments -->
    <div id="quote-details-modal" data-modal class="fixed inset-0 z-50 hidden items-center justify-center bg-[#0f0e0c]/70 p-4 backdrop-blur-xs">
        <div class="w-full max-w-xl overflow-hidden rounded-3xl bg-white shadow-2xl">
            <div class="flex items-center justify-between border-b-2 border-[#c9a76e] bg-[#0f0e0c] px-6 py-4 text-white">
                <h3 id="qd-header-title" class="text-base font-bold text-[#c9a76e]">تفاصيل عرض السعر</h3>
                <button type="button" onclick="closeModal('quote-details-modal')" class="rounded-lg p-1 text-stone-300 hover:bg-white/10">✕</button>
            </div>

            <div class="max-h-[80vh] space-y-5 overflow-y-auto p-6">
                <div class="grid gap-3 rounded-2xl bg-[#f7f2e8] p-4 text-xs sm:grid-cols-2">
                    <div>
                        <span class="text-stone-500">الحالة:</span>
                        <span id="qd-status" class="mr-1 font-bold text-[#0f0e0c]"></span>
                    </div>
                    <div>
                        <span class="text-stone-500">تاريخ عرض السعر:</span>
                        <span id="qd-quote-date" class="num-en mr-1 font-bold text-[#0f0e0c]"></span>
                    </div>
                    <div>
                        <span class="text-stone-500">أنشئ بواسطة:</span>
                        <span id="qd-creator" class="mr-1 font-bold text-[#0f0e0c]"></span>
                    </div>
                    <div id="qd-lock-box" class="hidden rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-emerald-900 sm:col-span-2">
                        <div class="font-bold">بيانات الإقفال:</div>
                        <div class="mt-1">تاريخ الإقفال: <span id="qd-locked-at" class="font-extrabold"></span> | بواسطة: <span id="qd-locker" class="font-bold"></span></div>
                        <div id="qd-lock-notes" class="mt-1 text-emerald-800"></div>
                    </div>
                </div>

                <div>
                    <h4 class="mb-2 text-sm font-bold text-[#0f0e0c]">المرفقات</h4>
                    <div id="qd-attachments" class="space-y-2"></div>
                </div>

                <div id="qd-readonly-notes" class="hidden">
                    <h4 class="mb-1 text-sm font-bold text-[#0f0e0c]">الملاحظات</h4>
                    <p id="qd-notes-text" class="rounded-xl bg-[#faf8f4] p-3 text-sm text-stone-700"></p>
                </div>

                @if ($permissions['create_quotes'])
                    <form id="qd-edit-form" method="POST" action="" enctype="multipart/form-data" class="hidden space-y-4 border-t border-stone-100 pt-4">
                        @csrf
                        @method('PUT')
                        <div>
                            <label class="mb-1 block text-xs font-bold text-[#0f0e0c]">تعديل اسم العرض</label>
                            <input id="qd-edit-title" type="text" name="title" required
                                   class="w-full rounded-xl border border-stone-200 px-3.5 py-2 text-sm outline-none focus:border-[#c9a76e]">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-bold text-[#0f0e0c]">تاريخ عرض السعر <span class="text-rose-500">*</span></label>
                            <input id="qd-edit-date" type="date" name="quote_date" required
                                   class="num-en w-full rounded-xl border border-stone-200 px-3.5 py-2 text-sm outline-none focus:border-[#c9a76e]">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-bold text-[#0f0e0c]">تعديل الملاحظات</label>
                            <textarea id="qd-edit-notes" name="notes" rows="2"
                                      class="w-full rounded-xl border border-stone-200 px-3.5 py-2 text-sm outline-none focus:border-[#c9a76e]"></textarea>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-bold text-[#0f0e0c]">إضافة مرفقات جديدة</label>
                            <input type="file" name="attachments[]" multiple
                                   accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.xls,.xlsx"
                                   class="w-full rounded-xl border border-dashed border-[#c9a76e]/60 bg-[#faf8f4] px-3 py-2 text-xs text-stone-600">
                        </div>
                        <div class="flex justify-end gap-2">
                            <button type="button" onclick="closeModal('quote-details-modal')" class="rounded-xl px-4 py-2 text-xs font-bold text-stone-600 hover:bg-stone-100">إغلاق</button>
                            <button type="submit" class="rounded-xl bg-[#c9a76e] px-5 py-2 text-xs font-extrabold text-[#0f0e0c] hover:bg-[#b8955b]">حفظ التعديلات</button>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    const quotesMeta = @json($quotesMeta);
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    const canEditQuotes = @json($permissions['create_quotes']);
    let compareModeActive = false;

    const itemRows = document.getElementById('item-rows');
    let savingOrder = false;

    function numberItems() {
        itemRows.querySelectorAll('.item-row').forEach((row, index) => {
            row.querySelector('.item-number').textContent = index + 1;
            row.querySelectorAll('[data-row-index]').forEach(input => input.dataset.rowIndex = index);
        });
    }

    itemRows?.addEventListener('pointerdown', event => {
        const grip = event.target.closest('.item-grip');
        if (!grip || savingOrder || event.button !== 0 || !event.isPrimary) return;
        event.preventDefault();
        const row = grip.closest('tr');
        const originalNext = row.nextElementSibling;
        const pointer = event.pointerId;
        itemRows.setPointerCapture(pointer);
        row.style.opacity = '0.55';
        let x = event.clientX, y = event.clientY, frame;

        function preview() {
            if (y < 40) window.scrollBy(0, -10);
            else if (y > window.innerHeight - 40) window.scrollBy(0, 10);
            const target = document.elementFromPoint(x, y)?.closest('.item-row');
            if (target && target !== row && target.parentElement === itemRows) {
                const bounds = target.getBoundingClientRect();
                const below = row.sectionRowIndex < target.sectionRowIndex;
                if (below === (y > bounds.top + bounds.height / 2)) {
                    itemRows.insertBefore(row, below ? target.nextElementSibling : target);
                    numberItems();
                }
            }
            frame = requestAnimationFrame(preview);
        }

        function move(e) {
            if (e.pointerId !== pointer) return;
            x = e.clientX;
            y = e.clientY;
        }

        function restore() {
            itemRows.insertBefore(row, originalNext);
            numberItems();
        }

        function escape(e) {
            if (e.key === 'Escape') finish({pointerId: pointer});
        }

        async function finish(e) {
            if (e.pointerId !== pointer) return;
            cancelAnimationFrame(frame);
            itemRows.removeEventListener('pointermove', move);
            itemRows.removeEventListener('pointerup', finish);
            itemRows.removeEventListener('lostpointercapture', finish);
            document.removeEventListener('keydown', escape);
            if (itemRows.hasPointerCapture(pointer)) itemRows.releasePointerCapture(pointer);
            row.style.opacity = '';
            if (row.nextElementSibling === originalNext) return;
            if (e.type !== 'pointerup') return restore();

            savingOrder = true;
            try {
                const response = await fetch(row.querySelector('[data-update-url]').dataset.updateUrl, {
                    method: 'PUT',
                    headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken},
                    body: JSON.stringify({position: row.sectionRowIndex + 1}),
                });
                if (!response.ok || !(await response.json()).item) throw new Error();
            } catch {
                restore();
                alert('تعذر حفظ ترتيب البنود. حدّث الصفحة وحاول مرة أخرى.');
            } finally {
                savingOrder = false;
            }
        }

        itemRows.addEventListener('pointermove', move);
        itemRows.addEventListener('pointerup', finish);
        itemRows.addEventListener('lostpointercapture', finish);
        document.addEventListener('keydown', escape);
        frame = requestAnimationFrame(preview);
    });

    function filterItemsTable(query) {
        const needle = query.trim().toLowerCase();
        document.querySelectorAll('.item-row').forEach((row) => {
            const name = row.dataset.itemName || '';
            row.classList.toggle('hidden', needle !== '' && !name.includes(needle));
        });
    }

    function recalculateQuoteTotal(quoteId) {
        let sum = 0;
        document.querySelectorAll(`.price-input[data-quote-id="${quoteId}"]`).forEach((input) => {
            const val = parseFloat(input.value);
            if (!isNaN(val) && val >= 0) {
                sum += val;
            }
        });
        const totalEl = document.getElementById(`quote-total-${quoteId}`);
        if (totalEl) {
            totalEl.textContent = sum.toLocaleString('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        }
    }

    async function saveSingleCellPrice(input) {
        const quoteId = input.dataset.quoteId;
        const itemId = input.dataset.itemId;
        const url = input.dataset.saveUrl;
        const statusEl = document.getElementById(`save-status-${quoteId}`);

        if (statusEl) {
            statusEl.textContent = 'جارٍ الحفظ...';
            statusEl.className = 'text-[11px] font-semibold text-[#9a7840]';
        }

        try {
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({
                    prices: [{
                        category_item_id: parseInt(itemId, 10),
                        price: input.value === '' ? null : parseFloat(input.value),
                    }],
                }),
            });

            if (!response.ok) {
                const err = await response.json().catch(() => ({}));
                throw new Error(err.message || 'تعذر حفظ السعر');
            }

            const data = await response.json();
            const totalEl = document.getElementById(`quote-total-${quoteId}`);
            if (totalEl && data.total !== undefined) {
                totalEl.textContent = Number(data.total).toLocaleString('en-US', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                });
            }

            input.classList.add('border-emerald-500', 'bg-emerald-50');
            setTimeout(() => {
                input.classList.remove('border-emerald-500', 'bg-emerald-50');
            }, 900);

            if (statusEl) {
                statusEl.textContent = '✓ تم الحفظ';
                statusEl.className = 'text-[11px] font-bold text-emerald-700';
            }
        } catch (error) {
            if (statusEl) {
                statusEl.textContent = error.message;
                statusEl.className = 'text-[11px] font-bold text-rose-600';
            }
        }
    }

    function handlePriceCellKeydown(event, input) {
        if (event.key === 'Enter' || event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            const quoteId = input.dataset.quoteId;
            const inputs = Array.from(document.querySelectorAll(`.price-input[data-quote-id="${quoteId}"]`));
            const currentIndex = inputs.indexOf(input);
            const nextIndex = event.key === 'ArrowUp' ? currentIndex - 1 : currentIndex + 1;

            if (nextIndex >= 0 && nextIndex < inputs.length) {
                inputs[nextIndex].focus();
                inputs[nextIndex].select();
            } else if (event.key === 'Enter') {
                input.blur();
            }
        }
    }

    function toggleQuoteMenu(key) {
        const target = document.getElementById(`quote-menu-${key}`);
        document.querySelectorAll('.quote-dropdown').forEach((menu) => {
            if (menu !== target) menu.classList.add('hidden');
        });
        if (target) target.classList.toggle('hidden');
    }

    document.addEventListener('click', (event) => {
        if (!event.target.closest('.quote-dropdown') && !event.target.closest('button[onclick^="toggleQuoteMenu"]')) {
            document.querySelectorAll('.quote-dropdown').forEach((menu) => menu.classList.add('hidden'));
        }
    });

    function openEditItemModal(updateUrl, name, unit, position) {
        const target = document.getElementById('edit-item-position');
        target.value = '';
        target.placeholder = 'السطر الحالي: ' + position;
        document.getElementById('edit-item-form').action = updateUrl;
        document.getElementById('edit-item-name').value = name || '';
        document.getElementById('edit-item-unit').value = unit || '';
        openModal('edit-item-modal');
    }

    function openLockQuoteModal(quoteId) {
        const meta = quotesMeta[quoteId];
        if (!meta) return;
        document.querySelectorAll('.quote-dropdown').forEach((m) => m.classList.add('hidden'));
        document.getElementById('lock-quote-form').action = meta.lock_url;
        document.getElementById('lock-quote-title').textContent = `«${meta.title}»`;
        openModal('lock-quote-modal');
    }

    function openQuoteDetailsModal(quoteId) {
        const meta = quotesMeta[quoteId];
        if (!meta) return;
        document.querySelectorAll('.quote-dropdown').forEach((m) => m.classList.add('hidden'));

        document.getElementById('qd-header-title').textContent = meta.title;
        document.getElementById('qd-status').textContent = meta.status_label;
        document.getElementById('qd-quote-date').textContent = meta.quote_date || '—';
        document.getElementById('qd-creator').textContent = meta.creator_name || '—';

        const lockBox = document.getElementById('qd-lock-box');
        if (meta.is_locked) {
            lockBox.classList.remove('hidden');
            document.getElementById('qd-locked-at').textContent = meta.locked_at || '—';
            document.getElementById('qd-locker').textContent = meta.locker_name || '—';
            document.getElementById('qd-lock-notes').textContent = meta.lock_notes ? `ملاحظات الإقفال: ${meta.lock_notes}` : '';
        } else {
            lockBox.classList.add('hidden');
        }

        const attContainer = document.getElementById('qd-attachments');
        attContainer.innerHTML = '';
        if (meta.attachments && meta.attachments.length > 0) {
            meta.attachments.forEach((att) => {
                const link = document.createElement('a');
                link.href = att.download_url;
                link.className = 'flex items-center justify-between rounded-xl border border-stone-200 bg-[#faf8f4] px-3.5 py-2.5 text-xs font-bold text-[#0f0e0c] transition hover:border-[#c9a76e] hover:bg-[#f7f2e8]';
                link.innerHTML = `<span class="truncate">📎 ${att.name}</span><span class="shrink-0 text-[11px] text-stone-500">${att.size} • تحميل</span>`;
                attContainer.appendChild(link);
            });
        } else {
            attContainer.innerHTML = '<div class="rounded-xl bg-[#faf8f4] p-3 text-xs text-stone-400">لا توجد مرفقات لهذا العرض.</div>';
        }

        const readonlyNotes = document.getElementById('qd-readonly-notes');
        const editForm = document.getElementById('qd-edit-form');

        if (!meta.is_locked && canEditQuotes && editForm) {
            readonlyNotes.classList.add('hidden');
            editForm.classList.remove('hidden');
            editForm.action = meta.update_url;
            document.getElementById('qd-edit-title').value = meta.title || '';
            document.getElementById('qd-edit-date').value = meta.quote_date || '';
            document.getElementById('qd-edit-notes').value = meta.notes || '';
        } else {
            if (editForm) editForm.classList.add('hidden');
            readonlyNotes.classList.remove('hidden');
            document.getElementById('qd-notes-text').textContent = meta.notes || 'لا توجد ملاحظات.';
        }

        openModal('quote-details-modal');
    }

    function toggleCompareMode(forceState = null) {
        compareModeActive = forceState !== null ? forceState : !compareModeActive;
        const form = document.getElementById('compare-form');
        const btnLabel = document.getElementById('toggle-compare-label');

        document.querySelectorAll('.compare-col').forEach((el) => {
            el.classList.toggle('hidden', !compareModeActive);
        });

        if (form) form.classList.toggle('hidden', !compareModeActive);
        if (btnLabel) btnLabel.textContent = compareModeActive ? 'إغلاق وضع المقارنة' : 'مقارنة الأسعار';

        updateCompareCounter();
    }

    function toggleCheckboxGroup(selector, checked) {
        document.querySelectorAll(selector).forEach((cb) => {
            cb.checked = checked;
        });
        updateCompareCounter();
    }

    function selectAllCompare(type) {
        const selector = type === 'items' ? '.compare-item-cb' : '.compare-quote-cb';
        const boxes = Array.from(document.querySelectorAll(selector));
        const allChecked = boxes.length > 0 && boxes.every((cb) => cb.checked);
        boxes.forEach((cb) => {
            cb.checked = !allChecked;
        });
        updateCompareCounter();
    }

    function updateCompareCounter() {
        const itemCount = document.querySelectorAll('.compare-item-cb:checked').length;
        const quoteCount = document.querySelectorAll('.compare-quote-cb:checked').length;
        const summary = document.getElementById('compare-selection-summary');
        if (summary) {
            summary.textContent = `تم تحديد ${itemCount} بند و ${quoteCount} عرض سعر للمقارنة.`;
        }
    }

    function validateCompareForm() {
        const selectedItems = Array.from(document.querySelectorAll('.compare-item-cb:checked')).map((cb) => cb.value);
        const selectedQuotes = Array.from(document.querySelectorAll('.compare-quote-cb:checked')).map((cb) => cb.value);

        if (selectedItems.length < 1) {
            alert('يرجى تحديد بند واحد على الأقل للمقارنة.');
            return false;
        }

        if (selectedQuotes.length < 2) {
            alert('يرجى تحديد عرضي سعر على الأقل لإجراء المقارنة.');
            return false;
        }

        const hiddenContainer = document.getElementById('compare-hidden-inputs');
        hiddenContainer.innerHTML = '';

        selectedItems.forEach((id) => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'item_ids[]';
            input.value = id;
            hiddenContainer.appendChild(input);
        });

        selectedQuotes.forEach((id) => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'quote_ids[]';
            input.value = id;
            hiddenContainer.appendChild(input);
        });

        return true;
    }

    function triggerImportItemsFile() {
        const fileInput = document.getElementById('import-items-file-input');
        if (!fileInput) return;
        fileInput.value = '';
        fileInput.click();
    }

    async function handleImportItemsFile(input) {
        const file = input.files && input.files[0];
        if (!file) return;

        const btn = document.getElementById('import-items-btn');
        const label = document.getElementById('import-items-btn-label');
        if (btn) btn.disabled = true;
        if (label) label.textContent = 'جارٍ قراءة الملف...';

        try {
            const formData = new FormData();
            formData.append('file', file);

            const response = await fetch('{{ route('categories.items.import-preview', $category) }}', {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: formData,
            });

            const data = await response.json().catch(() => ({}));
            if (!response.ok) {
                throw new Error(data.message || 'تعذر قراءة ملف الإكسل المرفق.');
            }

            renderImportPreviewModal(file.name, data);
        } catch (error) {
            alert(error.message || 'حدث خطأ أثناء قراءة الملف.');
        } finally {
            if (btn) btn.disabled = false;
            if (label) label.textContent = 'استيراد بنود';
        }
    }

    function renderImportPreviewModal(fileName, data) {
        const items = Array.isArray(data.valid_items) ? data.valid_items : [];
        const validCount = data.valid_count ?? items.length;
        const skippedCount = data.skipped_count ?? 0;

        document.getElementById('import-file-name').textContent = fileName;
        document.getElementById('import-valid-count').textContent = validCount;
        document.getElementById('import-skipped-count').textContent = skippedCount;

        const tbody = document.getElementById('import-preview-tbody');
        const hiddenContainer = document.getElementById('import-hidden-inputs');
        const emptyWarning = document.getElementById('import-empty-warning');
        const submitBtn = document.getElementById('import-confirm-submit-btn');

        tbody.innerHTML = '';
        hiddenContainer.innerHTML = '';

        if (items.length === 0) {
            emptyWarning.classList.remove('hidden');
            submitBtn.disabled = true;
        } else {
            emptyWarning.classList.add('hidden');
            submitBtn.disabled = false;

            items.forEach((item, idx) => {
                const tr = document.createElement('tr');
                tr.className = 'hover:bg-[#f7f2e8]/50';

                const seqTd = document.createElement('td');
                seqTd.className = 'border-l border-stone-100 px-3 py-2 text-center text-xs font-bold text-stone-500 tabular-nums';
                seqTd.textContent = String(idx + 1);

                const nameTd = document.createElement('td');
                nameTd.className = 'border-l border-stone-100 px-4 py-2 font-bold text-[#0f0e0c]';
                nameTd.textContent = item.name || '';

                const unitTd = document.createElement('td');
                unitTd.className = 'px-4 py-2 text-center text-xs font-semibold text-stone-600';
                unitTd.textContent = item.unit || '—';

                tr.appendChild(seqTd);
                tr.appendChild(nameTd);
                tr.appendChild(unitTd);
                tbody.appendChild(tr);

                const nameInput = document.createElement('input');
                nameInput.type = 'hidden';
                nameInput.name = `items[${idx}][name]`;
                nameInput.value = item.name || '';
                hiddenContainer.appendChild(nameInput);

                const unitInput = document.createElement('input');
                unitInput.type = 'hidden';
                unitInput.name = `items[${idx}][unit]`;
                unitInput.value = item.unit || '';
                hiddenContainer.appendChild(unitInput);
            });
        }

        openModal('import-items-modal');
    }

    @if ($focusQuoteId)
        window.addEventListener('DOMContentLoaded', () => {
            const firstInput = document.querySelector('.price-input[data-quote-id="{{ $focusQuoteId }}"]');
            if (firstInput) {
                firstInput.focus();
                firstInput.scrollIntoView({ behavior: 'smooth', block: 'center', inline: 'center' });
            }
        });
    @endif

    @if ($focusApprovalId)
        window.addEventListener('DOMContentLoaded', () => {
            const approvalCol = document.getElementById('approval-col-{{ $focusApprovalId }}');
            if (approvalCol) {
                approvalCol.scrollIntoView({ behavior: 'smooth', block: 'center', inline: 'center' });
            }
        });
    @endif
</script>
@endpush
