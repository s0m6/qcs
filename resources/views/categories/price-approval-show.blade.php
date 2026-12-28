@extends('layouts.app')

@section('title', $approval->title . ' - ' . $category->name)
@section('page_title', 'تفاصيل اعتماد السعر: ' . $approval->title)

@section('header_actions')
    <div class="flex items-center gap-2">
        <button type="button" onclick="openPrintPdfModal()"
                class="no-print inline-flex items-center gap-1.5 rounded-xl bg-[#c9a76e] px-3.5 py-2 text-xs font-extrabold text-[#0f0e0c] shadow-xs transition hover:bg-[#b8955b]">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
            </svg>
            <span>تصدير PDF</span>
        </button>
        <a href="{{ route('categories.show', $category) }}"
           class="no-print inline-flex items-center gap-1.5 rounded-xl border border-stone-200 bg-white px-3.5 py-2 text-xs font-bold text-[#0f0e0c] transition hover:bg-[#f7f2e8]">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            <span>العودة لجدول التصنيف</span>
        </a>
    </div>
@endsection

@section('content')
    <!-- Screen View (hidden when printing PDF) -->
    <div class="no-print space-y-6">
        <!-- Header Banner -->
        <div class="rounded-3xl border-b-4 border-[#c9a76e] bg-[#0f0e0c] p-6 text-white shadow-lg">
            <div class="flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
                <div class="space-y-1.5">
                    <div class="flex items-center gap-2 text-xs font-semibold text-[#c9a76e]">
                        <a href="{{ route('categories.index') }}" class="hover:underline">التصنيفات</a>
                        <span>/</span>
                        <a href="{{ route('categories.show', $category) }}" class="hover:underline">{{ $category->name }}</a>
                        <span>/</span>
                        <span>تفاصيل اعتماد السعر</span>
                    </div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <span class="inline-flex items-center rounded-full bg-[#c9a76e] px-3 py-0.5 text-xs font-extrabold text-[#0f0e0c]">
                            ✓ اعتماد سعر
                        </span>
                        @if ($approval->is_modified)
                            <span class="inline-flex items-center rounded-full bg-amber-400/20 border border-amber-400/40 px-3 py-0.5 text-xs font-extrabold text-amber-300">
                                تم تعديل بعض الأسعار يدوياً وقت الاعتماد
                            </span>
                        @else
                            <span class="inline-flex items-center rounded-full bg-emerald-400/20 border border-emerald-400/40 px-3 py-0.5 text-xs font-extrabold text-emerald-300">
                                بناءً على أقل أسعار النظام
                            </span>
                        @endif
                        <h2 class="text-2xl font-extrabold">{{ $approval->title }}</h2>
                    </div>
                    @if ($approval->notes)
                        <p class="text-sm text-stone-300">{{ $approval->notes }}</p>
                    @endif
                </div>

                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                    <div class="rounded-2xl border border-white/10 bg-[#1a1814] px-4 py-2.5">
                        <div class="text-[11px] text-stone-400">تاريخ ووقت الاعتماد</div>
                        <div class="mt-0.5 text-sm font-extrabold text-white tabular-nums">{{ $approval->approved_at?->format('Y-m-d H:i') }}</div>
                    </div>
                    <div class="rounded-2xl border border-white/10 bg-[#1a1814] px-4 py-2.5">
                        <div class="text-[11px] text-stone-400">اعتمد بواسطة</div>
                        <div class="mt-0.5 truncate text-sm font-extrabold text-white">{{ $approval->approver?->name ?? '—' }}</div>
                    </div>
                    <div class="col-span-2 rounded-2xl border border-[#c9a76e]/40 bg-[#1a1814] px-4 py-2.5 sm:col-span-1">
                        <div class="text-[11px] text-[#c9a76e]">إجمالي الأسعار المعتمدة</div>
                        <div class="mt-0.5 text-lg font-black text-emerald-400 tabular-nums">{{ number_format((float) $approval->total_amount, 2) }}</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Snapshot Notice -->
        <div class="flex flex-col gap-3 rounded-2xl border border-[#c9a76e]/40 bg-[#f7f2e8] px-5 py-3.5 text-xs font-semibold text-[#6e5529] sm:flex-row sm:items-center sm:justify-between">
            <div>
                🔒 هذه الصفحة تعرض <strong>الأرقام والبيانات المحفوظة لحظة الاعتماد</strong> (Snapshot) ولا تتأثر بأي تعديلات أو إقفال/فك إقفال لاحق على عروض الأسعار.
            </div>
            @if ($canApprovePrices)
                <form method="POST" action="{{ route('categories.price-approvals.destroy', [$category, $approval]) }}"
                      onsubmit="return confirm('هل تريد حذف عمود اعتماد السعر «{{ $approval->title }}»؟')" class="shrink-0">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="rounded-xl border border-rose-300 bg-white px-3 py-1.5 text-xs font-bold text-rose-600 hover:bg-rose-50">
                        حذف الاعتماد
                    </button>
                </form>
            @endif
        </div>

        <!-- Detailed Snapshot Items Table -->
        <div class="overflow-hidden rounded-3xl border border-stone-200 bg-white shadow-xs">
            <div class="border-b border-stone-200 bg-[#f3efe7] px-6 py-4">
                <h3 class="text-sm font-extrabold text-[#0f0e0c]">تفاصيل أسعار البنود المعتمدة وقت الاعتماد</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[720px] border-collapse text-right text-sm">
                    <thead>
                        <tr class="border-b border-stone-200 bg-[#faf8f4] text-xs font-extrabold text-[#0f0e0c]">
                            <th class="w-14 border-l border-stone-200 px-3 py-3.5 text-center">م</th>
                            <th class="min-w-[200px] border-l border-stone-200 px-4 py-3.5">البند</th>
                            @foreach ($snapshotQuotes as $sq)
                                <th class="border-l border-stone-200 px-4 py-3.5 text-center">{{ $sq['title'] ?? '—' }}</th>
                            @endforeach
                            <th class="border-l border-stone-200 bg-emerald-50 px-4 py-3.5 text-center text-emerald-900">السعر المعتمد</th>
                            <th class="bg-[#f7f2e8] px-4 py-3.5 text-center text-[#0f0e0c]">العرض صاحب أقل سعر</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach ($snapshotItems as $index => $sItem)
                            @php
                                $winningIds = $sItem['winning_quote_ids'] ?? [];
                                $quotePrices = $sItem['quote_prices'] ?? [];
                                $approvedPrice = $sItem['approved_price'] ?? $sItem['min_price'] ?? null;
                                $systemMin = $sItem['system_min_price'] ?? null;
                                $itemModified = ! empty($sItem['is_modified']);
                                $winningTitles = $sItem['winning_quote_titles'] ?? [];
                            @endphp
                            <tr class="hover:bg-[#f7f2e8]/50">
                                <td class="border-l border-stone-100 px-3 py-3 text-center text-xs font-bold text-stone-500 tabular-nums">
                                    {{ $index + 1 }}
                                </td>
                                <td class="border-l border-stone-100 px-4 py-3">
                                    <div class="font-bold text-[#0f0e0c]">{{ $sItem['name'] ?? '—' }}</div>
                                    @if (! empty($sItem['unit']))
                                        <div class="text-[11px] text-stone-400">{{ $sItem['unit'] }}</div>
                                    @endif
                                </td>

                                @foreach ($snapshotQuotes as $sq)
                                    @php
                                        $qId = (string) ($sq['id'] ?? '');
                                        $qPrice = $quotePrices[$qId] ?? null;
                                        $isWinner = in_array((int) $qId, $winningIds, true);
                                    @endphp
                                    <td class="border-l border-stone-100 px-4 py-3 text-center font-bold tabular-nums {{ $isWinner ? 'bg-emerald-50 text-emerald-800 font-extrabold' : 'text-stone-700' }}">
                                        {{ $qPrice !== null ? number_format((float) $qPrice, 2) : '—' }}
                                    </td>
                                @endforeach

                                <td class="border-l border-stone-100 px-4 py-3 text-center text-sm font-black tabular-nums {{ $itemModified ? 'bg-amber-50 text-amber-900' : 'bg-emerald-50/70 text-emerald-800' }}">
                                    <div>{{ $approvedPrice !== null ? number_format((float) $approvedPrice, 2) : '—' }}</div>
                                    @if ($itemModified && $systemMin !== null)
                                        <div class="mt-0.5 text-[10px] font-bold text-amber-700">
                                            أقل سعر بالنظام: <span class="num-en">{{ number_format((float) $systemMin, 2) }}</span>
                                        </div>
                                    @endif
                                </td>
                                <td class="bg-[#fcfaf5] px-4 py-3 text-center text-xs font-bold text-[#0f0e0c]">
                                    @if (count($winningTitles) > 0)
                                        <div class="flex flex-wrap items-center justify-center gap-1">
                                            @foreach ($winningTitles as $wTitle)
                                                <span class="rounded-lg bg-[#0f0e0c] px-2.5 py-1 text-[11px] font-bold text-[#c9a76e]">
                                                    {{ $wTitle }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @else
                                        <span class="text-stone-400">—</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal: Pre-Print / Save PDF Price Review -->
    <div id="print-pdf-modal" data-modal class="no-print fixed inset-0 z-50 hidden items-center justify-center bg-[#0f0e0c]/70 p-4 backdrop-blur-xs">
        <form method="POST" action="{{ route('categories.price-approvals.pdf', [$category, $approval]) }}"
              id="pdf-export-form"
              class="flex max-h-[90vh] w-full max-w-2xl flex-col overflow-hidden rounded-3xl bg-white shadow-2xl">
            @csrf
            <div class="flex items-center justify-between border-b-2 border-[#c9a76e] bg-[#0f0e0c] px-6 py-4 text-white">
                <div>
                    <h3 class="text-base font-bold text-[#c9a76e]">تجهيز وتصدير ملف PDF</h3>
                    <p class="mt-0.5 text-xs text-stone-300">يمكنك مراجعة الأسعار أو تعديلها لملف الـ PDF فقط دون التأثير على بيانات النظام.</p>
                </div>
                <button type="button" onclick="closeModal('print-pdf-modal')" class="rounded-lg p-1 text-stone-300 hover:bg-white/10">✕</button>
            </div>

            <div class="flex-1 space-y-4 overflow-y-auto p-6">
                <div class="flex flex-wrap items-center justify-between gap-2 rounded-2xl border border-stone-200 bg-[#faf8f4] px-4 py-3 text-xs">
                    <div class="flex items-center gap-2">
                        <span class="font-bold text-stone-600">حالة بيانات الملف:</span>
                        <span id="pdf-source-badge" class="rounded-full bg-emerald-100 px-3 py-1 font-extrabold text-emerald-800">
                            تسعير معتمد (وفق بيانات النظام)
                        </span>
                    </div>
                    <button type="button" onclick="resetPdfPrices()"
                            class="rounded-lg border border-stone-300 bg-white px-3 py-1 font-bold text-[#0f0e0c] hover:bg-stone-100">
                        استعادة أسعار النظام
                    </button>
                </div>

                <label class="flex items-center gap-2 text-sm font-semibold text-stone-700">
                    <input type="checkbox" name="show_winner" value="1" class="h-4 w-4 rounded border-stone-300">
                    إظهار عمود «صاحب أقل سعر» في ملف PDF
                </label>

                <div class="overflow-hidden rounded-2xl border border-stone-200">
                    <table class="w-full border-collapse text-right text-sm">
                        <thead>
                            <tr class="border-b border-stone-200 bg-[#f3efe7] text-xs font-extrabold text-[#0f0e0c]">
                                <th class="w-12 border-l border-stone-200 px-3 py-2.5 text-center">م</th>
                                <th class="border-l border-stone-200 px-4 py-2.5">اسم البند</th>
                                <th class="w-44 px-4 py-2.5 text-center">السعر</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100">
                            @foreach ($snapshotItems as $index => $sItem)
                                @php
                                    $minPrice = $sItem['min_price'] ?? null;
                                    $rawVal = $minPrice !== null ? number_format((float) $minPrice, 2, '.', '') : '';
                                @endphp
                                <tr class="hover:bg-[#f7f2e8]/40">
                                    <td lang="en" class="border-l border-stone-100 px-3 py-2.5 text-center text-xs font-bold text-stone-500 tabular-nums">
                                        {{ $index + 1 }}
                                    </td>
                                    <td class="border-l border-stone-100 px-4 py-2.5">
                                        <div class="font-bold text-[#0f0e0c]">{{ $sItem['name'] ?? '—' }}</div>
                                        @if (! empty($sItem['unit']))
                                            <div class="text-[11px] text-stone-400">{{ $sItem['unit'] }}</div>
                                        @endif
                                    </td>
                                    <td class="px-3 py-2">
                                        <input type="text"
                                               name="prices[{{ $index }}]"
                                               value="{{ $rawVal }}"
                                               data-index="{{ $index }}"
                                               data-original="{{ $rawVal }}"
                                               oninput="sanitizeEnglishDigits(this); updatePdfPreviewState()"
                                               lang="en"
                                               inputmode="decimal"
                                               dir="ltr"
                                               placeholder="0.00"
                                               class="pdf-price-input num-en w-full rounded-xl border border-stone-200 bg-[#faf8f4] px-3 py-1.5 text-center text-sm font-bold text-[#0f0e0c] tabular-nums outline-none transition focus:border-[#c9a76e] focus:bg-white focus:ring-2 focus:ring-[#c9a76e]/25">
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="border-t border-stone-200 bg-[#f7f2e8] text-xs font-extrabold text-[#0f0e0c]">
                                <td colspan="2" class="border-l border-stone-200 px-4 py-2.5">إجمالي الأسعار في ملف PDF</td>
                                <td id="pdf-modal-total" lang="en" class="num-en px-4 py-2.5 text-center text-sm font-black text-emerald-800 tabular-nums">
                                    {{ number_format((float) $approval->total_amount, 2) }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 border-t border-stone-200 bg-stone-50 px-6 py-4">
                <button type="button" onclick="closeModal('print-pdf-modal')" class="rounded-xl px-4 py-2 text-sm font-semibold text-stone-600 hover:bg-stone-200/70">إلغاء</button>
                <span role="alert" id="pdf-error" class="text-sm text-rose-700"></span>
                <button type="submit" aria-live="polite"
                        class="inline-flex items-center gap-2 rounded-xl bg-[#0f0e0c] px-6 py-2.5 text-sm font-extrabold text-[#c9a76e] shadow-xs transition hover:bg-[#24211c]">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <span>إنشاء وتحميل ملف PDF</span>
                    <span hidden>
                        <svg width="18" height="18" style="display:inline-block;vertical-align:middle" viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="3" stroke-dasharray="42 15">
                                <animateTransform attributeName="transform" type="rotate" from="0 12 12" to="360 12 12" dur="0.8s" repeatCount="indefinite"/>
                            </circle>
                        </svg>
                        جارٍ تجهيز وتحميل الملف…
                    </span>
                </button>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
<script>
    const pdfForm = document.getElementById('pdf-export-form');
    pdfForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const button = pdfForm.querySelector('button[type="submit"]');
        if (button.disabled) return;
        const error = document.getElementById('pdf-error');
        const [label, progress] = button.querySelectorAll('span');
        function setLoading(active) {
            button.disabled = active;
            button.querySelector('svg').style.display = active ? 'none' : '';
            label.hidden = active;
            progress.hidden = !active;
        }

        error.textContent = '';
        setLoading(true);
        try {
            const response = await fetch(pdfForm.action, {method: 'POST', body: new FormData(pdfForm)});
            if (!response.ok || !response.headers.get('Content-Type')?.includes('application/pdf')) {
                throw new Error('PDF unavailable');
            }
            const file = await response.blob();
            if (!file.size) throw new Error('Empty PDF');
            const link = document.createElement('a');
            const disposition = response.headers.get('Content-Disposition') || '';
            link.download = disposition.match(/filename="?([^";]+)"?/i)?.[1] || 'price-approval.pdf';
            link.href = URL.createObjectURL(file);
            document.body.append(link);
            link.click();
            link.remove();
            setTimeout(() => URL.revokeObjectURL(link.href), 60000);
            closeModal('print-pdf-modal');
        } catch {
            error.textContent = 'تعذّر تحميل ملف PDF. حاول مرة أخرى.';
        } finally {
            setLoading(false);
        }
    });

    function openPrintPdfModal() {
        updatePdfPreviewState();
        openModal('print-pdf-modal');
    }

    function sanitizeEnglishDigits(input) {
        const arabic = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩', '٫', '،'];
        const english = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '.', '.'];
        let val = input.value;
        arabic.forEach((ch, idx) => {
            val = val.split(ch).join(english[idx]);
        });
        val = val.replace(/[^0-9.]/g, '');
        if (input.value !== val) {
            input.value = val;
        }
    }

    function resetPdfPrices() {
        document.querySelectorAll('.pdf-price-input').forEach((input) => {
            input.value = input.dataset.original || '';
        });
        updatePdfPreviewState();
    }

    const approvalModifiedInDb = @json((bool) $approval->is_modified);

    function updatePdfPreviewState() {
        const inputs = Array.from(document.querySelectorAll('.pdf-price-input'));
        let modified = approvalModifiedInDb;
        let total = 0;

        inputs.forEach((input) => {
            const orig = input.dataset.original || '';
            const cur = input.value.trim();

            const origNum = orig === '' ? null : parseFloat(orig);
            const curNum = cur === '' ? null : parseFloat(cur);

            if ((origNum === null && curNum !== null) || (origNum !== null && curNum === null) || (origNum !== null && curNum !== null && Math.abs(origNum - curNum) > 0.001)) {
                modified = true;
            }

            if (curNum !== null && !isNaN(curNum) && curNum >= 0) {
                total += curNum;
            }
        });

        const badge = document.getElementById('pdf-source-badge');
        if (badge) {
            if (modified) {
                badge.textContent = 'تسعير معدل (خاص بالملف فقط)';
                badge.className = 'rounded-full bg-amber-100 px-3 py-1 font-extrabold text-amber-800';
            } else {
                badge.textContent = 'تسعير معتمد (وفق بيانات النظام)';
                badge.className = 'rounded-full bg-emerald-100 px-3 py-1 font-extrabold text-emerald-800';
            }
        }

        const modalTotal = document.getElementById('pdf-modal-total');
        if (modalTotal) {
            modalTotal.textContent = total.toLocaleString('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        }
    }
</script>
@endpush
