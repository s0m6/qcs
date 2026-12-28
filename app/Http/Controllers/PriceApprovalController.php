<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\PriceApproval;
use App\Services\QuoteComparisonService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\Process\Process;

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
            'prices' => ['nullable', 'array'],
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

        $submittedPrices = $request->input('prices', []);
        $snapshot = $result['snapshot'];
        $anyModified = false;
        $totalApproved = 0.0;
        $hasAnyPrice = false;

        foreach ($snapshot['items'] as &$sItem) {
            $itemId = (int) $sItem['category_item_id'];
            $systemMin = $sItem['min_price'] !== null ? round((float) $sItem['min_price'], 2) : null;
            $approvedPrice = $systemMin;

            if (is_array($submittedPrices) && array_key_exists($itemId, $submittedPrices)) {
                $raw = $this->normalizeDigits((string) $submittedPrices[$itemId]);
                $approvedPrice = ($raw === '' || ! is_numeric($raw)) ? null : round(max(0, (float) $raw), 2);
            }

            $itemModified = ($systemMin === null && $approvedPrice !== null)
                || ($systemMin !== null && $approvedPrice === null)
                || ($systemMin !== null && $approvedPrice !== null && abs($systemMin - $approvedPrice) > 0.001);

            if ($itemModified) {
                $anyModified = true;
            }

            if ($approvedPrice !== null) {
                $hasAnyPrice = true;
                $totalApproved += $approvedPrice;
            }

            $sItem['system_min_price'] = $systemMin;
            $sItem['approved_price'] = $approvedPrice;
            $sItem['min_price'] = $approvedPrice;
            $sItem['is_modified'] = $itemModified;
        }
        unset($sItem);

        if (! $hasAnyPrice) {
            return back()->withErrors([
                'approve' => 'لا توجد أسعار مدخلة لاعتمادها في البنود المحددة.',
            ]);
        }

        $totalApproved = round($totalApproved, 2);
        $snapshot['is_modified'] = $anyModified;
        $snapshot['total_approved'] = $totalApproved;

        $nextNumber = $category->priceApprovals()->count() + 1;
        $title = trim((string) ($validated['title'] ?? ''));
        if ($title === '') {
            $title = "اعتماد سعر #{$nextNumber}";
        }

        $approval = PriceApproval::create([
            'category_id' => $category->id,
            'title' => $title,
            'notes' => $validated['notes'] ?? null,
            'total_amount' => $totalApproved,
            'is_modified' => $anyModified,
            'sort_order' => $category->nextColumnSortOrder(),
            'snapshot' => $snapshot,
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ]);

        $statusMsg = $anyModified
            ? "تم اعتماد السعر «{$approval->title}» (مع تعديل بعض الأسعار يدوياً) وإضافته كعمود في التصنيف بنجاح."
            : "تم اعتماد السعر «{$approval->title}» (بناءً على أقل أسعار النظام) وإضافته كعمود في التصنيف بنجاح.";

        return redirect()
            ->route('categories.show', $category)
            ->with('success', $statusMsg)
            ->with('focus_approval_id', $approval->id);
    }

    public function show(Category $category, PriceApproval $priceApproval): View
    {
        abort_unless($priceApproval->category_id === $category->id, 404);
        abort_unless(auth()->user()->canInCategory($category, 'view_approvals'), 403);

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

    public function pdf(Request $request, Category $category, PriceApproval $priceApproval): BinaryFileResponse|RedirectResponse
    {
        abort_unless($priceApproval->category_id === $category->id, 404);
        abort_unless($request->user()->canInCategory($category, 'view_approvals'), 403);

        $submittedPrices = $request->input('prices', []);
        $snapshotItems = $priceApproval->snapshot['items'] ?? [];

        $rows = [];
        $total = 0.0;
        $isModified = (bool) $priceApproval->is_modified;

        foreach ($snapshotItems as $index => $sItem) {
            $savedPrice = $sItem['approved_price'] ?? $sItem['min_price'] ?? null;
            $orig = $savedPrice !== null ? round((float) $savedPrice, 2) : null;

            $price = $orig;
            if (is_array($submittedPrices) && array_key_exists($index, $submittedPrices)) {
                $raw = $this->normalizeDigits((string) $submittedPrices[$index]);
                $price = ($raw === '' || ! is_numeric($raw)) ? null : round(max(0, (float) $raw), 2);
                if (($orig === null && $price !== null) || ($orig !== null && $price === null) || ($orig !== null && $price !== null && abs($orig - $price) > 0.001)) {
                    $isModified = true;
                }
            }

            if ($price !== null) {
                $total += $price;
            }

            $rows[] = [
                'seq' => $index + 1,
                'winning_titles' => $sItem['winning_quote_titles'] ?? [],
                'name' => $sItem['name'] ?? '—',
                'unit' => $sItem['unit'] ?? null,
                'price' => $price,
            ];
        }

        $html = view('categories.price-approval-pdf', [
            'showWinner' => $request->boolean('show_winner'),
            'category' => $category,
            'approval' => $priceApproval,
            'rows' => $rows,
            'total' => round($total, 2),
            'isModified' => $isModified,
            'generatedAt' => now()->format('Y-m-d H:i'),
        ])->render();

        $browser = $this->findHeadlessBrowser();
        if ($browser === null) {
            return back()->withErrors(['pdf' => 'تعذر العثور على متصفح لتوليد ملف PDF على الخادم.']);
        }

        $tmpDir = storage_path('app/tmp_pdf');
        File::ensureDirectoryExists($tmpDir);

        $token = Str::uuid()->toString();
        $htmlPath = $tmpDir.DIRECTORY_SEPARATOR."approval_{$token}.html";
        $pdfPath = $tmpDir.DIRECTORY_SEPARATOR."approval_{$token}.pdf";
        $profileDir = $tmpDir.DIRECTORY_SEPARATOR."profile_{$token}";

        try {
            File::put($htmlPath, $html);

            $fileUrl = 'file:///'.str_replace('\\', '/', $htmlPath);
            $process = new Process([
                $browser,
                '--headless=new',
                '--disable-gpu',
                '--no-sandbox',
                "--user-data-dir={$profileDir}",
                "--print-to-pdf={$pdfPath}",
                '--no-pdf-header-footer',
                $fileUrl,
            ]);
            $process->setTimeout(30);
            $process->run();

            if (! File::exists($pdfPath) || File::size($pdfPath) === 0) {
                return back()->withErrors(['pdf' => 'تعذر إنشاء ملف PDF، يرجى المحاولة مرة أخرى.']);
            }

            $safeName = Str::slug($category->name.'-'.$priceApproval->title);
            $downloadName = ($safeName !== '' ? $safeName : 'price-approval-'.$priceApproval->id).'.pdf';

            return response()
                ->download($pdfPath, $downloadName, ['Content-Type' => 'application/pdf'])
                ->deleteFileAfterSend(true);
        } finally {
            File::delete($htmlPath);
            File::deleteDirectory($profileDir);
        }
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

    private function normalizeDigits(string $value): string
    {
        $arabic = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩', '٫', '،'];
        $english = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '.', '.'];

        return trim(str_replace($arabic, $english, $value));
    }

    private function findHeadlessBrowser(): ?string
    {
        $candidates = [
            'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
            'C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe',
            'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe',
            'C:\\Program Files\\Microsoft\\Edge\\Application\\msedge.exe',
        ];

        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }
}
