@extends('layouts.app')

@section('title', $category->name . ' - ميزان العروض')
@section('page_title', 'جدول التصنيف: ' . $category->name)

@section('header_actions')
    <a href="{{ route('categories.index') }}"
       class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-bold text-slate-700 transition hover:bg-slate-50">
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
        $quotesMeta = $quotes->mapWithKeys(function ($quote) use ($category) {
            return [
                $quote->id => [
                    'id' => $quote->id,
                    'title' => $quote->title,
                    'notes' => $quote->notes,
                    'status' => $quote->status->value,
                    'status_label' => $quote->status->label(),
                    'is_approved' => $quote->isApproved(),
                    'approved_at' => $quote->approved_at?->format('Y-m-d'),
                    'approval_notes' => $quote->approval_notes,
                    'approver_name' => $quote->approver?->name,
                    'creator_name' => $quote->creator?->name,
                    'created_at' => $quote->created_at?->format('Y-m-d H:i'),
                    'update_url' => route('categories.quotes.update', [$category, $quote]),
                    'approve_url' => route('categories.quotes.approve', [$category, $quote]),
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
        <!-- Category Gradient Banner -->
        <div class="rounded-3xl bg-gradient-to-l {{ $theme['gradient'] }} p-6 text-white shadow-lg">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div class="space-y-1">
                    <div class="flex items-center gap-2 text-xs font-semibold text-white/80">
                        <a href="{{ route('categories.index') }}" class="hover:underline">التصنيفات</a>
                        <span>/</span>
                        <span>{{ $category->name }}</span>
                    </div>
                    <h2 class="text-2xl font-extrabold">{{ $category->name }}</h2>
                    @if ($category->description)
                        <p class="text-sm text-white/85">{{ $category->description }}</p>
                    @endif
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <div class="rounded-2xl bg-white/15 px-4 py-2 text-center backdrop-blur-xs">
                        <div class="text-[11px] text-white/80">عدد البنود</div>
                        <div class="text-lg font-extrabold tabular-nums">{{ $items->count() }}</div>
                    </div>
                    <div class="rounded-2xl bg-white/15 px-4 py-2 text-center backdrop-blur-xs">
                        <div class="text-[11px] text-white/80">عروض الأسعار</div>
                        <div class="text-lg font-extrabold tabular-nums">{{ $quotes->count() }}</div>
                    </div>
                    <div class="rounded-2xl bg-white/15 px-4 py-2 text-center backdrop-blur-xs">
                        <div class="text-[11px] text-white/80">العروض المعتمدة</div>
                        <div class="text-lg font-extrabold tabular-nums">{{ $quotes->where('status', \App\Enums\QuoteStatus::Approved)->count() }}</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Clean Action Toolbar (No Button Clutter) -->
        <div class="flex flex-col gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs lg:flex-row lg:items-center lg:justify-between">
            <div class="relative flex-1 max-w-sm">
                <svg class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
                <input id="item-search-input" type="text" oninput="filterItemsTable(this.value)"
                       placeholder="ابحث باسم البند..."
                       class="w-full rounded-xl border border-slate-200 bg-slate-50 py-2 pr-10 pl-4 text-sm outline-none transition focus:border-indigo-500 focus:bg-white focus:ring-4 focus:ring-indigo-500/10">
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                @if ($permissions['manage_items'])
                    <button type="button" onclick="openModal('bulk-items-modal')"
                            class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-700 transition hover:border-indigo-300 hover:bg-indigo-50/50 hover:text-indigo-700 sm:text-sm">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                        </svg>
                        <span>إضافة بنود</span>
                    </button>
                @endif

                @if ($permissions['create_quotes'])
                    <button type="button" onclick="openModal('create-quote-modal')"
                            class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-l from-indigo-600 via-blue-600 to-violet-600 px-4 py-2.5 text-xs font-bold text-white shadow-md shadow-indigo-500/25 transition hover:brightness-110 sm:text-sm">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 13h6m-3-3v6m5 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        <span>إنشاء عرض سعر</span>
                    </button>
                @endif

                @if ($permissions['compare'] && $quotes->count() >= 2 && $items->count() >= 1)
                    <button id="toggle-compare-btn" type="button" onclick="toggleCompareMode()"
                            class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-l from-emerald-600 to-teal-600 px-4 py-2.5 text-xs font-bold text-white shadow-md shadow-emerald-500/20 transition hover:brightness-110 sm:text-sm">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                        </svg>
                        <span id="toggle-compare-label">مقارنة الأسعار</span>
                    </button>
                @endif
            </div>
        </div>

        <!-- Compare Selection Action Bar (shown when Compare Mode is active) -->
        @if ($permissions['compare'] && $quotes->count() >= 2 && $items->count() >= 1)
            <form id="compare-form" method="GET" action="{{ route('categories.compare', $category) }}" target="_blank"
                  onsubmit="return validateCompareForm()"
                  class="hidden rounded-2xl border border-emerald-200 bg-gradient-to-l from-emerald-50 via-teal-50 to-white p-4 shadow-sm">
                <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                    <div class="space-y-1">
                        <div class="flex items-center gap-2 text-sm font-extrabold text-emerald-900">
                            <span class="flex h-6 w-6 items-center justify-center rounded-lg bg-emerald-600 text-xs text-white">⚖</span>
                            <span>وضع المقارنة: حدد البنود وعروض الأسعار المطلوب مقارنتها</span>
                        </div>
                        <p id="compare-selection-summary" class="text-xs font-semibold text-emerald-700">
                            لم يتم التحديد بعد — اختر بنداً واحداً على الأقل وعرضين على الأقل.
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" onclick="selectAllCompare('items')"
                                class="rounded-lg border border-emerald-200 bg-white px-3 py-1.5 text-xs font-bold text-emerald-800 hover:bg-emerald-100/60">
                            تحديد/إلغاء كل البنود
                        </button>
                        <button type="button" onclick="selectAllCompare('quotes')"
                                class="rounded-lg border border-emerald-200 bg-white px-3 py-1.5 text-xs font-bold text-emerald-800 hover:bg-emerald-100/60">
                            تحديد/إلغاء كل العروض
                        </button>
                        <button type="button" onclick="toggleCompareMode(false)"
                                class="rounded-lg px-3 py-1.5 text-xs font-bold text-slate-600 hover:bg-slate-100">
                            إلغاء
                        </button>
                        <button type="submit"
                                class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-l from-emerald-600 to-teal-600 px-5 py-2 text-xs font-extrabold text-white shadow-md hover:brightness-110 sm:text-sm">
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
        <div class="overflow-hidden rounded-3xl border border-slate-200/90 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[680px] border-collapse text-right text-sm">
                    <thead>
                        <tr class="border-b border-slate-200 bg-slate-100/90 text-slate-700">
                            <!-- Compare Checkbox Header -->
                            <th class="compare-col hidden w-12 px-3 py-4 text-center">
                                <input type="checkbox" onclick="toggleCheckboxGroup('.compare-item-cb', this.checked)"
                                       title="تحديد كل البنود"
                                       class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                            </th>

                            <!-- Auto Sequence Header -->
                            <th class="sticky right-0 z-10 w-16 border-l border-slate-200 bg-slate-100 px-3 py-4 text-center text-xs font-extrabold text-slate-600">
                                م
                            </th>

                            <!-- Item Name Header -->
                            <th class="sticky right-16 z-10 min-w-[230px] border-l border-slate-200 bg-slate-100 px-4 py-4 text-xs font-extrabold text-slate-700">
                                البند
                            </th>

                            <!-- Dynamic Quote Columns -->
                            @forelse ($quotes as $quote)
                                @php
                                    $isApproved = $quote->isApproved();
                                @endphp
                                <th class="min-w-[210px] border-l border-slate-200 px-4 py-3 align-top {{ $isApproved ? 'bg-emerald-50/70' : 'bg-white' }}">
                                    <div class="space-y-2">
                                        <div class="flex items-start justify-between gap-2">
                                            <div class="flex items-start gap-2 min-w-0">
                                                <input type="checkbox"
                                                       value="{{ $quote->id }}"
                                                       onchange="updateCompareCounter()"
                                                       class="compare-col compare-quote-cb mt-1 hidden h-4 w-4 shrink-0 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                                                <div class="min-w-0">
                                                    <div class="truncate text-sm font-extrabold text-slate-900" title="{{ $quote->title }}">
                                                        {{ $quote->title }}
                                                    </div>
                                                    <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                                        <span class="inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-[11px] font-bold {{ $quote->status->badgeClasses() }}">
                                                            @if ($isApproved)
                                                                <span>🔒 معتمد</span>
                                                            @else
                                                                <span>مسودة</span>
                                                            @endif
                                                        </span>
                                                        @if ($quote->attachments->isNotEmpty())
                                                            <button type="button" onclick="openQuoteDetailsModal({{ $quote->id }})"
                                                                    class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-600 hover:bg-indigo-50 hover:text-indigo-700">
                                                                <span>📎 {{ $quote->attachments->count() }}</span>
                                                            </button>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Compact Dropdown Menu (Keeps UI clean) -->
                                            <div class="relative shrink-0">
                                                <button type="button" onclick="toggleQuoteMenu({{ $quote->id }})"
                                                        class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-200/70 hover:text-slate-700">
                                                    <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20">
                                                        <path d="M10 6a2 2 0 110-4 2 2 0 010 4zM10 12a2 2 0 110-4 2 2 0 010 4zM10 18a2 2 0 110-4 2 2 0 010 4z" />
                                                    </svg>
                                                </button>
                                                <div id="quote-menu-{{ $quote->id }}" class="quote-dropdown hidden absolute left-0 z-30 mt-1 w-48 overflow-hidden rounded-2xl border border-slate-200 bg-white py-1.5 text-xs shadow-xl">
                                                    <button type="button" onclick="openQuoteDetailsModal({{ $quote->id }})"
                                                            class="flex w-full items-center gap-2 px-3.5 py-2 text-right font-semibold text-slate-700 hover:bg-slate-50">
                                                        <span>تفاصيل العرض والمرفقات</span>
                                                    </button>
                                                    @if (! $isApproved && $permissions['approve_quotes'])
                                                        <button type="button" onclick="openApproveQuoteModal({{ $quote->id }})"
                                                                class="flex w-full items-center gap-2 px-3.5 py-2 text-right font-semibold text-emerald-700 hover:bg-emerald-50">
                                                            <span>اعتماد وإقفال العرض</span>
                                                        </button>
                                                    @endif
                                                    @if (! $isApproved && $permissions['create_quotes'])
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

                                        <!-- Approval Date or Quick Approve Pill -->
                                        @if ($isApproved)
                                            <div class="rounded-lg bg-emerald-100/80 px-2.5 py-1 text-[11px] font-bold text-emerald-800">
                                                تاريخ الاعتماد: {{ $quote->approved_at?->format('Y-m-d') }}
                                            </div>
                                        @else
                                            <div class="flex items-center justify-between gap-2">
                                                <span id="save-status-{{ $quote->id }}" class="text-[11px] font-semibold text-slate-400">
                                                    {{ $permissions['create_quotes'] ? 'حفظ تلقائي للأسعار' : 'بانتظار الاعتماد' }}
                                                </span>
                                                @if ($permissions['approve_quotes'])
                                                    <button type="button" onclick="openApproveQuoteModal({{ $quote->id }})"
                                                            class="rounded-lg bg-emerald-600 px-2.5 py-1 text-[11px] font-bold text-white transition hover:bg-emerald-700">
                                                        اعتماد
                                                    </button>
                                                @endif
                                            </div>
                                        @endif
                                    </div>
                                </th>
                            @empty
                                <th class="px-6 py-4 text-center text-xs font-semibold text-slate-400">
                                    لم يتم إنشاء عروض أسعار بعد — اضغط على «إنشاء عرض سعر» لإضافة أول عمود
                                </th>
                            @endforelse
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100">
                        @forelse ($items as $index => $item)
                            <tr class="item-row group transition hover:bg-indigo-50/30" data-item-name="{{ mb_strtolower($item->name) }}">
                                <!-- Compare Checkbox Cell -->
                                <td class="compare-col hidden px-3 py-3 text-center">
                                    <input type="checkbox"
                                           value="{{ $item->id }}"
                                           onchange="updateCompareCounter()"
                                           class="compare-item-cb h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                                </td>

                                <!-- Auto Sequential Number -->
                                <td class="sticky right-0 z-10 border-l border-slate-200 bg-white px-3 py-3 text-center text-xs font-extrabold text-slate-500 tabular-nums group-hover:bg-indigo-50/40">
                                    {{ $index + 1 }}
                                </td>

                                <!-- Item Name -->
                                <td class="sticky right-16 z-10 border-l border-slate-200 bg-white px-4 py-3 group-hover:bg-indigo-50/40">
                                    <div class="flex items-center justify-between gap-2">
                                        <div class="min-w-0">
                                            <div class="font-bold text-slate-900">{{ $item->name }}</div>
                                            @if ($item->unit)
                                                <span class="mt-0.5 inline-block rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-500">
                                                    {{ $item->unit }}
                                                </span>
                                            @endif
                                        </div>

                                        @if ($permissions['manage_items'])
                                            <div class="flex shrink-0 items-center gap-1 opacity-0 transition group-hover:opacity-100 focus-within:opacity-100">
                                                <button type="button"
                                                        onclick='openEditItemModal(@json($item->id), @json($item->name), @json($item->unit))'
                                                        title="تعديل البند"
                                                        class="rounded-lg p-1 text-slate-400 hover:bg-indigo-100 hover:text-indigo-700">
                                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                                    </svg>
                                                </button>
                                                <form method="POST" action="{{ route('categories.items.destroy', [$category, $item]) }}"
                                                      onsubmit="return confirm('هل تريد حذف البند «{{ $item->name }}»؟')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" title="حذف البند"
                                                            class="rounded-lg p-1 text-slate-400 hover:bg-rose-100 hover:text-rose-700">
                                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                        </svg>
                                                    </button>
                                                </form>
                                            </div>
                                        @endif
                                    </div>
                                </td>

                                <!-- Dynamic Quote Price Cells -->
                                @if ($quotes->isEmpty())
                                    <td class="px-6 py-3 text-center text-xs text-slate-400">—</td>
                                @else
                                    @foreach ($quotes as $quote)
                                        @php
                                            $price = $priceMap[$quote->id][$item->id] ?? null;
                                            $canEditCell = ! $quote->isApproved() && $permissions['create_quotes'];
                                        @endphp
                                        <td class="border-l border-slate-100 px-3 py-2.5 {{ $quote->isApproved() ? 'bg-emerald-50/30' : '' }}">
                                            @if ($canEditCell)
                                                <input type="number"
                                                       step="0.01"
                                                       min="0"
                                                       value="{{ $price !== null ? number_format($price, 2, '.', '') : '' }}"
                                                       placeholder="أدخل السعر..."
                                                       data-quote-id="{{ $quote->id }}"
                                                       data-item-id="{{ $item->id }}"
                                                       data-row-index="{{ $index }}"
                                                       data-save-url="{{ route('categories.quotes.prices', [$category, $quote]) }}"
                                                       oninput="recalculateQuoteTotal({{ $quote->id }})"
                                                       onchange="saveSingleCellPrice(this)"
                                                       onkeydown="handlePriceCellKeydown(event, this)"
                                                       class="price-input w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3 py-2 text-left text-sm font-bold text-slate-900 tabular-nums outline-none transition focus:border-indigo-500 focus:bg-white focus:ring-4 focus:ring-indigo-500/10">
                                            @else
                                                <div class="flex items-center justify-between rounded-xl px-3 py-2 text-sm font-bold tabular-nums {{ $quote->isApproved() ? 'bg-emerald-100/40 text-emerald-900' : 'bg-slate-50 text-slate-700' }}">
                                                    @if ($quote->isApproved())
                                                        <span class="text-xs text-emerald-600" title="سعر مقفل">🔒</span>
                                                    @else
                                                        <span></span>
                                                    @endif
                                                    <span>{{ $price !== null ? number_format($price, 2) : '—' }}</span>
                                                </div>
                                            @endif
                                        </td>
                                    @endforeach
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ 3 + max(1, $quotes->count()) }}" class="px-6 py-10 text-center text-sm text-slate-500">
                                    لا توجد بنود في هذا التصنيف بعد. أضف البند الأول من الأسفل أو من زر «إضافة بنود».
                                </td>
                            </tr>
                        @endforelse
                    </tbody>

                    <tfoot>
                        <!-- Inline Quick Add Row -->
                        @if ($permissions['manage_items'])
                            <tr class="border-t border-slate-200 bg-indigo-50/40">
                                <td class="compare-col hidden"></td>
                                <td class="sticky right-0 z-10 border-l border-slate-200 bg-indigo-50 px-3 py-3 text-center text-xs font-bold text-indigo-600">
                                    +
                                </td>
                                <td class="sticky right-16 z-10 border-l border-slate-200 bg-indigo-50 px-3 py-2.5">
                                    <form method="POST" action="{{ route('categories.items.store', $category) }}" class="flex items-center gap-2">
                                        @csrf
                                        <input type="text" name="name" required placeholder="أضف بنداً جديداً واضغط Enter..."
                                               class="w-full rounded-xl border border-indigo-200 bg-white px-3 py-2 text-xs font-semibold text-slate-800 outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20">
                                        <input type="text" name="unit" placeholder="الوحدة"
                                               class="w-20 shrink-0 rounded-xl border border-indigo-200 bg-white px-2.5 py-2 text-xs text-slate-700 outline-none focus:border-indigo-500">
                                        <button type="submit"
                                                class="shrink-0 rounded-xl bg-indigo-600 px-3 py-2 text-xs font-bold text-white transition hover:bg-indigo-700">
                                            إضافة
                                        </button>
                                    </form>
                                </td>
                                <td colspan="{{ max(1, $quotes->count()) }}" class="px-4 py-2.5 text-xs text-slate-500">
                                    يمكنك إضافة البنود واحداً تلو الآخر من هنا أو إضافة عدة بنود دفعة واحدة من زر «إضافة بنود».
                                </td>
                            </tr>
                        @endif

                        <!-- Totals Row -->
                        @if ($quotes->isNotEmpty())
                            <tr class="border-t-2 border-slate-300 bg-slate-900 text-white">
                                <td class="compare-col hidden"></td>
                                <td class="sticky right-0 z-10 border-l border-slate-700 bg-slate-900 px-3 py-3.5 text-center text-xs font-bold">
                                    Σ
                                </td>
                                <td class="sticky right-16 z-10 border-l border-slate-700 bg-slate-900 px-4 py-3.5 text-xs font-extrabold">
                                    الإجمالي الكلي لكل عرض
                                </td>
                                @foreach ($quotes as $quote)
                                    <td class="border-l border-slate-700 px-4 py-3.5 text-left text-base font-extrabold tabular-nums">
                                        <span id="quote-total-{{ $quote->id }}">{{ number_format($quote->totalAmount(), 2) }}</span>
                                    </td>
                                @endforeach
                            </tr>
                        @endif
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal: Create Quote -->
    @if ($permissions['create_quotes'])
        <div id="create-quote-modal" data-modal class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs">
            <div class="w-full max-w-lg overflow-hidden rounded-3xl bg-white shadow-2xl">
                <div class="flex items-center justify-between bg-gradient-to-l from-indigo-600 to-violet-600 px-6 py-4 text-white">
                    <h3 class="text-base font-bold">إنشاء عرض سعر جديد</h3>
                    <button type="button" onclick="closeModal('create-quote-modal')" class="rounded-lg p-1 hover:bg-white/15">✕</button>
                </div>

                <form method="POST" action="{{ route('categories.quotes.store', $category) }}" enctype="multipart/form-data" class="space-y-4 p-6">
                    @csrf
                    <div>
                        <label class="mb-1.5 block text-sm font-semibold text-slate-700">اسم العرض <span class="text-rose-500">*</span></label>
                        <input type="text" name="title" required
                               value="عرض {{ $quotes->count() + 1 }}"
                               placeholder="مثال: عرض 1 - شركة الإتقان"
                               class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10">
                    </div>

                    <div>
                        <label class="mb-1.5 block text-sm font-semibold text-slate-700">ملاحظات العرض (اختياري)</label>
                        <textarea name="notes" rows="3" placeholder="شروط الدفع، مدة التوريد، الضمان..."
                                  class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"></textarea>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-sm font-semibold text-slate-700">مرفقات العرض (اختياري)</label>
                        <input type="file" name="attachments[]" multiple
                               accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.xls,.xlsx"
                               class="w-full rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-3 text-xs text-slate-600 file:ml-3 file:rounded-lg file:border-0 file:bg-indigo-600 file:px-3 file:py-1.5 file:text-xs file:font-bold file:text-white hover:file:bg-indigo-700">
                        <p class="mt-1 text-[11px] text-slate-400">يمكنك إرفاق ملف أو أكثر (PDF، صور، Word، Excel - بحد أقصى 10MB للملف).</p>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button type="button" onclick="closeModal('create-quote-modal')" class="rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-100">إلغاء</button>
                        <button type="submit" class="rounded-xl bg-gradient-to-l from-indigo-600 to-violet-600 px-6 py-2.5 text-sm font-bold text-white shadow-md hover:brightness-110">
                            تأكيد وإنشاء عمود العرض
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- Modal: Bulk Add Items -->
    @if ($permissions['manage_items'])
        <div id="bulk-items-modal" data-modal class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs">
            <div class="w-full max-w-lg overflow-hidden rounded-3xl bg-white shadow-2xl">
                <div class="flex items-center justify-between bg-gradient-to-l from-slate-800 to-indigo-900 px-6 py-4 text-white">
                    <h3 class="text-base font-bold">إضافة بنود متعددة دفعة واحدة</h3>
                    <button type="button" onclick="closeModal('bulk-items-modal')" class="rounded-lg p-1 hover:bg-white/15">✕</button>
                </div>

                <form method="POST" action="{{ route('categories.items.store', $category) }}" class="space-y-4 p-6">
                    @csrf
                    <div>
                        <label class="mb-1.5 block text-sm font-semibold text-slate-700">أسماء البنود (كل بند في سطر منفصل) <span class="text-rose-500">*</span></label>
                        <textarea name="bulk_names" rows="6" required
                                  placeholder="مثال:&#10;ماسورة 4 بوصة&#10;محبس دفن إيطالي&#10;خلاط مغسلة"
                                  class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"></textarea>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-sm font-semibold text-slate-700">وحدة افتراضية لهذه البنود (اختياري)</label>
                        <input type="text" name="unit" placeholder="مثال: حبة، متر، مقطوعية..."
                               class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10">
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button type="button" onclick="closeModal('bulk-items-modal')" class="rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-100">إلغاء</button>
                        <button type="submit" class="rounded-xl bg-gradient-to-l from-indigo-600 to-violet-600 px-6 py-2.5 text-sm font-bold text-white shadow-md">إضافة البنود</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal: Edit Item -->
        <div id="edit-item-modal" data-modal class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs">
            <div class="w-full max-w-md overflow-hidden rounded-3xl bg-white shadow-2xl">
                <div class="flex items-center justify-between bg-gradient-to-l from-slate-800 to-indigo-900 px-6 py-4 text-white">
                    <h3 class="text-base font-bold">تعديل البند</h3>
                    <button type="button" onclick="closeModal('edit-item-modal')" class="rounded-lg p-1 hover:bg-white/15">✕</button>
                </div>

                <form id="edit-item-form" method="POST" action="" class="space-y-4 p-6">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="mb-1.5 block text-sm font-semibold text-slate-700">اسم البند</label>
                        <input id="edit-item-name" type="text" name="name" required
                               class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm outline-none focus:border-indigo-500">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-semibold text-slate-700">الوحدة (اختياري)</label>
                        <input id="edit-item-unit" type="text" name="unit"
                               class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm outline-none focus:border-indigo-500">
                    </div>
                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button type="button" onclick="closeModal('edit-item-modal')" class="rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-100">إلغاء</button>
                        <button type="submit" class="rounded-xl bg-indigo-600 px-6 py-2.5 text-sm font-bold text-white">حفظ التعديل</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- Modal: Approve Quote -->
    @if ($permissions['approve_quotes'])
        <div id="approve-quote-modal" data-modal class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs">
            <div class="w-full max-w-md overflow-hidden rounded-3xl bg-white shadow-2xl">
                <div class="flex items-center justify-between bg-gradient-to-l from-emerald-600 to-teal-600 px-6 py-4 text-white">
                    <h3 class="text-base font-bold">اعتماد عرض السعر</h3>
                    <button type="button" onclick="closeModal('approve-quote-modal')" class="rounded-lg p-1 hover:bg-white/15">✕</button>
                </div>

                <form id="approve-quote-form" method="POST" action="" class="space-y-4 p-6">
                    @csrf
                    <div class="rounded-2xl border border-amber-200 bg-amber-50 p-3.5 text-xs leading-relaxed text-amber-900">
                        <strong>تنبيه مهم:</strong> عند اعتماد العرض <span id="approve-quote-title" class="font-extrabold"></span> سيتم <strong>إقفال جميع الأسعار</strong> نهائياً ولن يمكن تعديلها أو حذف العرض، وسيُربط تاريخ الاعتماد بمعلومات العرض.
                    </div>

                    <div>
                        <label class="mb-1.5 block text-sm font-semibold text-slate-700">تاريخ الاعتماد <span class="text-rose-500">*</span></label>
                        <input id="approve-quote-date" type="date" name="approved_at" required value="{{ now()->toDateString() }}"
                               class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm outline-none focus:border-emerald-500 focus:ring-4 focus:ring-emerald-500/10">
                    </div>

                    <div>
                        <label class="mb-1.5 block text-sm font-semibold text-slate-700">ملاحظات الاعتماد (اختياري)</label>
                        <textarea name="approval_notes" rows="2" placeholder="أي ملاحظات مرتبطة بالاعتماد..."
                                  class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm outline-none focus:border-emerald-500 focus:ring-4 focus:ring-emerald-500/10"></textarea>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button type="button" onclick="closeModal('approve-quote-modal')" class="rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-100">إلغاء</button>
                        <button type="submit" class="rounded-xl bg-gradient-to-l from-emerald-600 to-teal-600 px-6 py-2.5 text-sm font-bold text-white shadow-md hover:brightness-110">
                            تأكيد الاعتماد وإقفال الأسعار
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- Modal: Quote Details & Attachments -->
    <div id="quote-details-modal" data-modal class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs">
        <div class="w-full max-w-xl overflow-hidden rounded-3xl bg-white shadow-2xl">
            <div class="flex items-center justify-between bg-gradient-to-l from-slate-800 to-indigo-900 px-6 py-4 text-white">
                <h3 id="qd-header-title" class="text-base font-bold">تفاصيل عرض السعر</h3>
                <button type="button" onclick="closeModal('quote-details-modal')" class="rounded-lg p-1 hover:bg-white/15">✕</button>
            </div>

            <div class="max-h-[80vh] space-y-5 overflow-y-auto p-6">
                <!-- Info Summary -->
                <div class="grid gap-3 rounded-2xl bg-slate-50 p-4 text-xs sm:grid-cols-2">
                    <div>
                        <span class="text-slate-400">الحالة:</span>
                        <span id="qd-status" class="mr-1 font-bold text-slate-900"></span>
                    </div>
                    <div>
                        <span class="text-slate-400">أنشئ بواسطة:</span>
                        <span id="qd-creator" class="mr-1 font-bold text-slate-900"></span>
                    </div>
                    <div id="qd-approval-box" class="hidden sm:col-span-2 rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-emerald-900">
                        <div class="font-bold">بيانات الاعتماد:</div>
                        <div class="mt-1">تاريخ الاعتماد: <span id="qd-approved-at" class="font-extrabold"></span> | بواسطة: <span id="qd-approver" class="font-bold"></span></div>
                        <div id="qd-approval-notes" class="mt-1 text-emerald-800"></div>
                    </div>
                </div>

                <!-- Attachments List -->
                <div>
                    <h4 class="mb-2 text-sm font-bold text-slate-800">المرفقات</h4>
                    <div id="qd-attachments" class="space-y-2"></div>
                </div>

                <!-- Editable Form (Draft + permission) or Read-Only Notes -->
                <div id="qd-readonly-notes" class="hidden">
                    <h4 class="mb-1 text-sm font-bold text-slate-800">الملاحظات</h4>
                    <p id="qd-notes-text" class="rounded-xl bg-slate-50 p-3 text-sm text-slate-700"></p>
                </div>

                @if ($permissions['create_quotes'])
                    <form id="qd-edit-form" method="POST" action="" enctype="multipart/form-data" class="hidden space-y-4 border-t border-slate-100 pt-4">
                        @csrf
                        @method('PUT')
                        <div>
                            <label class="mb-1 block text-xs font-bold text-slate-700">تعديل اسم العرض</label>
                            <input id="qd-edit-title" type="text" name="title" required
                                   class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm outline-none focus:border-indigo-500">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-bold text-slate-700">تعديل الملاحظات</label>
                            <textarea id="qd-edit-notes" name="notes" rows="2"
                                      class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm outline-none focus:border-indigo-500"></textarea>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-bold text-slate-700">إضافة مرفقات جديدة</label>
                            <input type="file" name="attachments[]" multiple
                                   accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.xls,.xlsx"
                                   class="w-full rounded-xl border border-dashed border-slate-300 bg-slate-50 px-3 py-2 text-xs text-slate-600">
                        </div>
                        <div class="flex justify-end gap-2">
                            <button type="button" onclick="closeModal('quote-details-modal')" class="rounded-xl px-4 py-2 text-xs font-bold text-slate-600 hover:bg-slate-100">إغلاق</button>
                            <button type="submit" class="rounded-xl bg-indigo-600 px-5 py-2 text-xs font-bold text-white hover:bg-indigo-700">حفظ التعديلات</button>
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
            statusEl.className = 'text-[11px] font-semibold text-indigo-600';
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

            input.classList.add('border-emerald-400', 'bg-emerald-50/40');
            setTimeout(() => {
                input.classList.remove('border-emerald-400', 'bg-emerald-50/40');
            }, 900);

            if (statusEl) {
                statusEl.textContent = '✓ تم الحفظ';
                statusEl.className = 'text-[11px] font-bold text-emerald-600';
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

    function toggleQuoteMenu(quoteId) {
        const target = document.getElementById(`quote-menu-${quoteId}`);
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

    function openEditItemModal(id, name, unit) {
        document.getElementById('edit-item-form').action = `/categories/{{ $category->id }}/items/${id}`;
        document.getElementById('edit-item-name').value = name || '';
        document.getElementById('edit-item-unit').value = unit || '';
        openModal('edit-item-modal');
    }

    function openApproveQuoteModal(quoteId) {
        const meta = quotesMeta[quoteId];
        if (!meta) return;
        document.querySelectorAll('.quote-dropdown').forEach((m) => m.classList.add('hidden'));
        document.getElementById('approve-quote-form').action = meta.approve_url;
        document.getElementById('approve-quote-title').textContent = `«${meta.title}»`;
        openModal('approve-quote-modal');
    }

    function openQuoteDetailsModal(quoteId) {
        const meta = quotesMeta[quoteId];
        if (!meta) return;
        document.querySelectorAll('.quote-dropdown').forEach((m) => m.classList.add('hidden'));

        document.getElementById('qd-header-title').textContent = meta.title;
        document.getElementById('qd-status').textContent = meta.status_label;
        document.getElementById('qd-creator').textContent = meta.creator_name || '—';

        const approvalBox = document.getElementById('qd-approval-box');
        if (meta.is_approved) {
            approvalBox.classList.remove('hidden');
            document.getElementById('qd-approved-at').textContent = meta.approved_at || '—';
            document.getElementById('qd-approver').textContent = meta.approver_name || '—';
            document.getElementById('qd-approval-notes').textContent = meta.approval_notes ? `ملاحظات الاعتماد: ${meta.approval_notes}` : '';
        } else {
            approvalBox.classList.add('hidden');
        }

        const attContainer = document.getElementById('qd-attachments');
        attContainer.innerHTML = '';
        if (meta.attachments && meta.attachments.length > 0) {
            meta.attachments.forEach((att) => {
                const link = document.createElement('a');
                link.href = att.download_url;
                link.className = 'flex items-center justify-between rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-xs font-bold text-slate-700 transition hover:border-indigo-300 hover:bg-indigo-50/50 hover:text-indigo-700';
                link.innerHTML = `<span class="truncate">📎 ${att.name}</span><span class="shrink-0 text-[11px] text-slate-400">${att.size} • تحميل</span>`;
                attContainer.appendChild(link);
            });
        } else {
            attContainer.innerHTML = '<div class="rounded-xl bg-slate-50 p-3 text-xs text-slate-400">لا توجد مرفقات لهذا العرض.</div>';
        }

        const readonlyNotes = document.getElementById('qd-readonly-notes');
        const editForm = document.getElementById('qd-edit-form');

        if (!meta.is_approved && canEditQuotes && editForm) {
            readonlyNotes.classList.add('hidden');
            editForm.classList.remove('hidden');
            editForm.action = meta.update_url;
            document.getElementById('qd-edit-title').value = meta.title || '';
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

    // Automatically focus first price cell when a new quote is created
    @if ($focusQuoteId)
        window.addEventListener('DOMContentLoaded', () => {
            const firstInput = document.querySelector('.price-input[data-quote-id="{{ $focusQuoteId }}"]');
            if (firstInput) {
                firstInput.focus();
                firstInput.scrollIntoView({ behavior: 'smooth', block: 'center', inline: 'center' });
            }
        });
    @endif
</script>
@endpush
