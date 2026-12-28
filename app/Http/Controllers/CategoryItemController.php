<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\CategoryItem;
use App\Services\SpreadsheetItemReader;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class CategoryItemController extends Controller
{
    public function store(Request $request, Category $category): RedirectResponse|JsonResponse
    {
        $this->authorize('manageItems', $category);

        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'unit' => ['nullable', 'string', 'max:50'],
            'bulk_names' => ['nullable', 'string', 'max:10000'],
        ]);

        $nextOrder = ((int) $category->items()->max('sort_order')) + 1;
        $created = [];

        if (! empty($validated['bulk_names'])) {
            $lines = preg_split('/\r\n|\r|\n/', $validated['bulk_names']) ?: [];
            foreach ($lines as $line) {
                $itemName = trim($line);
                if ($itemName === '') {
                    continue;
                }

                $created[] = CategoryItem::create([
                    'category_id' => $category->id,
                    'name' => mb_substr($itemName, 0, 255),
                    'unit' => $validated['unit'] ?? null,
                    'sort_order' => $nextOrder++,
                    'created_by' => $request->user()->id,
                ]);
            }
        } elseif (! empty(trim((string) ($validated['name'] ?? '')))) {
            $created[] = CategoryItem::create([
                'category_id' => $category->id,
                'name' => trim($validated['name']),
                'unit' => $validated['unit'] ?? null,
                'sort_order' => $nextOrder,
                'created_by' => $request->user()->id,
            ]);
        }

        if (count($created) === 0) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'يرجى إدخال اسم بند واحد على الأقل.'], 422);
            }

            return back()->withErrors(['name' => 'يرجى إدخال اسم بند واحد على الأقل.']);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'تمت إضافة البنود بنجاح.',
                'items' => $created,
            ], 201);
        }

        $msg = count($created) > 1
            ? 'تمت إضافة '.count($created).' بنود بنجاح.'
            : 'تمت إضافة البند بنجاح.';

        return back()->with('success', $msg);
    }

    public function update(Request $request, Category $category, CategoryItem $item): RedirectResponse|JsonResponse
    {
        abort_unless($item->category_id === $category->id, 404);
        $this->authorize('manageItems', $category);

        $validated = $request->validate([
            'position' => ['nullable', 'integer', 'min:1'],
            'name' => ['required_without:position', 'string', 'max:255'],
            'unit' => ['nullable', 'string', 'max:50'],
        ], [
            'name.required' => 'اسم البند مطلوب.',
        ]);

        DB::transaction(function () use ($category, $item, $validated) {
            if (isset($validated['position'])) {
                $rows = $category->items()->lockForUpdate()->get(['id', 'sort_order']);
                $target = (int) $validated['position'] - 1;
                if ($target >= $rows->count()) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'position' => 'رقم السطر أكبر من عدد البنود. حدّث الصفحة وحاول مرة أخرى.',
                    ]);
                }

                $current = $rows->search(fn ($row) => $row->is($item));
                abort_if($current === false, 404);
                $moving = $rows->splice($current, 1);
                $rows->splice($target, 0, $moving->all());
                foreach ($rows as $index => $row) {
                    if ($row->is($item)) {
                        $item->sort_order = $index + 1;
                    } elseif ((int) $row->sort_order !== $index + 1) {
                        $row->update(['sort_order' => $index + 1]);
                    }
                }
            }

            if (isset($validated['name'])) {
                $item->name = trim($validated['name']);
                $item->unit = $validated['unit'] ?? null;
            }
            $item->save();
        });

        if ($request->expectsJson()) {
            return response()->json(['message' => 'تم تحديث البند.', 'item' => $item]);
        }

        return back()->with('success', 'تم تحديث البند بنجاح.');
    }

    public function destroy(Request $request, Category $category, CategoryItem $item): RedirectResponse|JsonResponse
    {
        abort_unless($item->category_id === $category->id, 404);
        $this->authorize('manageItems', $category);

        $item->delete();

        if ($request->expectsJson()) {
            return response()->json(['message' => 'تم حذف البند.']);
        }

        return back()->with('success', 'تم حذف البند بنجاح.');
    }

    public function importPreview(Request $request, Category $category, SpreadsheetItemReader $reader): JsonResponse
    {
        $this->authorize('manageItems', $category);

        $validated = $request->validate([
            'file' => ['required', 'file', 'max:10240', 'extensions:xlsx,csv,txt'],
        ], [
            'file.required' => 'يرجى اختيار ملف الإكسل.',
            'file.extensions' => 'يرجى رفع ملف بصيغة Excel (.xlsx) أو CSV.',
            'file.max' => 'حجم الملف يجب ألا يتجاوز 10 ميجابايت.',
        ]);

        try {
            $file = $validated['file'];
            $result = $reader->parse(
                $file->getRealPath(),
                $file->getClientOriginalExtension()
            );

            return response()->json($result);
        } catch (Throwable $e) {
            return response()->json([
                'message' => $e->getMessage() ?: 'تعذر قراءة ملف الإكسل المرفق.',
            ], 422);
        }
    }

    public function importConfirm(Request $request, Category $category): RedirectResponse
    {
        $this->authorize('manageItems', $category);

        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.name' => ['required', 'string', 'max:255'],
            'items.*.unit' => ['nullable', 'string', 'max:50'],
        ], [
            'items.required' => 'لا توجد بنود صالحة للإضافة.',
            'items.min' => 'لا توجد بنود صالحة للإضافة.',
        ]);

        $userId = $request->user()->id;
        $inserted = 0;

        DB::transaction(function () use ($category, $validated, $userId, &$inserted): void {
            $nextOrder = ((int) $category->items()->max('sort_order')) + 1;

            foreach ($validated['items'] as $entry) {
                $name = trim((string) $entry['name']);
                if ($name === '') {
                    continue;
                }

                $unit = isset($entry['unit']) ? trim((string) $entry['unit']) : '';

                CategoryItem::create([
                    'category_id' => $category->id,
                    'name' => mb_substr($name, 0, 255),
                    'unit' => $unit !== '' ? mb_substr($unit, 0, 50) : null,
                    'sort_order' => $nextOrder++,
                    'created_by' => $userId,
                ]);

                $inserted++;
            }
        });

        if ($inserted === 0) {
            return back()->withErrors(['items' => 'لم يتم العثور على بنود صالحة للإضافة.']);
        }

        return back()->with('success', "تم استيراد وإضافة {$inserted} بند بنجاح.");
    }
}
