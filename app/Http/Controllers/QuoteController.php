<?php

namespace App\Http\Controllers;

use App\Enums\QuoteStatus;
use App\Models\Category;
use App\Models\Quote;
use App\Models\QuoteAttachment;
use App\Models\QuoteItemPrice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class QuoteController extends Controller
{
    public function store(Request $request, Category $category): RedirectResponse
    {
        $this->authorize('createQuotes', $category);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'quote_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'attachments' => ['nullable', 'array', 'max:10'],
            'attachments.*' => ['file', 'max:10240', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx,xls,xlsx'],
        ], [
            'title.required' => 'يرجى إدخال اسم عرض السعر.',
            'quote_date.required' => 'يرجى تحديد تاريخ عرض السعر.',
            'quote_date.date' => 'تاريخ عرض السعر غير صالح.',
            'attachments.*.mimes' => 'صيغ المرفقات المدعومة: PDF, JPG, PNG, WEBP, Word, Excel.',
            'attachments.*.max' => 'حجم كل مرفق يجب ألا يتجاوز 10 ميجابايت.',
        ]);

        $quote = Quote::create([
            'category_id' => $category->id,
            'title' => trim($validated['title']),
            'quote_date' => $validated['quote_date'],
            'notes' => $validated['notes'] ?? null,
            'sort_order' => $category->nextColumnSortOrder(),
            'status' => QuoteStatus::Open,
            'created_by' => $request->user()->id,
        ]);

        $this->storeUploadedAttachments($request, $quote);

        return back()
            ->with('success', "تم إنشاء عرض السعر «{$quote->title}» ويمكنك الآن إدخال الأسعار في العمود الخاص به.")
            ->with('focus_quote_id', $quote->id);
    }

    public function update(Request $request, Category $category, Quote $quote): RedirectResponse
    {
        abort_unless($quote->category_id === $category->id, 404);
        $this->authorize('createQuotes', $category);

        if ($quote->isLocked()) {
            return back()->withErrors(['quote' => 'هذا العرض مقفل ولا يمكن تعديل بياناته قبل فك الإقفال.']);
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'quote_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'attachments' => ['nullable', 'array', 'max:10'],
            'attachments.*' => ['file', 'max:10240', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx,xls,xlsx'],
        ], [
            'title.required' => 'يرجى إدخال اسم عرض السعر.',
            'quote_date.required' => 'يرجى تحديد تاريخ عرض السعر.',
            'quote_date.date' => 'تاريخ عرض السعر غير صالح.',
        ]);

        $quote->update([
            'title' => trim($validated['title']),
            'quote_date' => $validated['quote_date'],
            'notes' => $validated['notes'] ?? null,
        ]);

        $this->storeUploadedAttachments($request, $quote);

        return back()->with('success', "تم تحديث عرض السعر «{$quote->title}» بنجاح.");
    }

    public function savePrices(Request $request, Category $category, Quote $quote): JsonResponse
    {
        abort_unless($quote->category_id === $category->id, 404);
        $this->authorize('createQuotes', $category);

        if ($quote->isLocked()) {
            return response()->json([
                'message' => 'هذا العرض مقفل ولا يمكن تعديل أسعاره قبل فك الإقفال.',
            ], 422);
        }

        $validated = $request->validate([
            'prices' => ['required', 'array', 'min:1'],
            'prices.*.category_item_id' => ['required', 'integer'],
            'prices.*.price' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
        ]);

        $validItemIds = $category->items()->pluck('id')->flip();
        $userId = $request->user()->id;

        foreach ($validated['prices'] as $entry) {
            $itemId = (int) $entry['category_item_id'];
            if (! $validItemIds->has($itemId)) {
                continue;
            }

            $rawPrice = $entry['price'];
            $priceValue = ($rawPrice === null || $rawPrice === '') ? null : round((float) $rawPrice, 2);

            QuoteItemPrice::updateOrCreate(
                [
                    'quote_id' => $quote->id,
                    'category_item_id' => $itemId,
                ],
                [
                    'price' => $priceValue,
                    'updated_by' => $userId,
                ]
            );
        }

        $total = (float) $quote->prices()->whereNotNull('price')->sum('price');

        return response()->json([
            'saved' => true,
            'quote_id' => $quote->id,
            'total' => round($total, 2),
        ]);
    }

    public function lock(Request $request, Category $category, Quote $quote): RedirectResponse
    {
        abort_unless($quote->category_id === $category->id, 404);
        $this->authorize('lockQuotes', $category);

        if ($quote->isLocked()) {
            return back()->withErrors(['quote' => 'هذا العرض مقفل مسبقاً.']);
        }

        $validated = $request->validate([
            'locked_at' => ['required', 'date'],
            'lock_notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'locked_at.required' => 'يرجى تحديد تاريخ الإقفال.',
            'locked_at.date' => 'تاريخ الإقفال غير صالح.',
        ]);

        $quote->update([
            'status' => QuoteStatus::Locked,
            'locked_at' => $validated['locked_at'],
            'lock_notes' => $validated['lock_notes'] ?? null,
            'locked_by' => $request->user()->id,
        ]);

        return back()->with('success', "تم إقفال عرض السعر «{$quote->title}» بتاريخ {$validated['locked_at']} بنجاح.");
    }

    public function unlock(Category $category, Quote $quote): RedirectResponse
    {
        abort_unless($quote->category_id === $category->id, 404);
        $this->authorize('lockQuotes', $category);

        if (! $quote->isLocked()) {
            return back()->withErrors(['quote' => 'هذا العرض مفتوح بالفعل.']);
        }

        $quote->update([
            'status' => QuoteStatus::Open,
            'locked_at' => null,
            'lock_notes' => null,
            'locked_by' => null,
        ]);

        return back()->with('success', "تم فك إقفال عرض السعر «{$quote->title}» بنجاح ويمكن الآن تعديله.");
    }

    public function destroy(Category $category, Quote $quote): RedirectResponse
    {
        abort_unless($quote->category_id === $category->id, 404);
        $this->authorize('createQuotes', $category);

        if ($quote->isLocked()) {
            return back()->withErrors(['quote' => 'لا يمكن حذف عرض سعر مقفل قبل فك إقفاله.']);
        }

        foreach ($quote->attachments as $attachment) {
            Storage::disk('local')->delete($attachment->file_path);
        }

        $title = $quote->title;
        $quote->delete();

        return back()->with('success', "تم حذف عرض السعر «{$title}».");
    }

    public function downloadAttachment(Category $category, Quote $quote, QuoteAttachment $attachment): StreamedResponse
    {
        abort_unless($quote->category_id === $category->id && $attachment->quote_id === $quote->id, 404);
        abort_unless(auth()->user()->canInCategory($category, 'view_quotes'), 403);

        abort_unless(Storage::disk('local')->exists($attachment->file_path), 404);

        return Storage::disk('local')->download($attachment->file_path, $attachment->original_name);
    }

    private function storeUploadedAttachments(Request $request, Quote $quote): void
    {
        if (! $request->hasFile('attachments')) {
            return;
        }

        foreach ($request->file('attachments') as $file) {
            $path = $file->store("quote-attachments/{$quote->id}", 'local');

            QuoteAttachment::create([
                'quote_id' => $quote->id,
                'original_name' => $file->getClientOriginalName(),
                'file_path' => $path,
                'mime_type' => $file->getClientMimeType(),
                'file_size' => $file->getSize(),
            ]);
        }
    }
}
