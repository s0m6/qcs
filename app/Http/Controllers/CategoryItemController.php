<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\CategoryItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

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
            'name' => ['required', 'string', 'max:255'],
            'unit' => ['nullable', 'string', 'max:50'],
        ], [
            'name.required' => 'اسم البند مطلوب.',
        ]);

        $item->update([
            'name' => trim($validated['name']),
            'unit' => $validated['unit'] ?? null,
        ]);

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
}
