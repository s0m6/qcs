@extends('layouts.app')

@section('title', 'التصنيفات - ميزان العروض')
@section('page_title', 'التصنيفات')

@section('header_actions')
    @can('create', \App\Models\Category::class)
        <button type="button" onclick="openModal('create-category-modal')"
                class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-l from-indigo-600 via-blue-600 to-violet-600 px-4 py-2 text-xs font-bold text-white shadow-md shadow-indigo-500/25 transition hover:brightness-110 sm:text-sm">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
            </svg>
            <span>إنشاء تصنيف جديد</span>
        </button>
    @endcan
@endsection

@section('content')
    <div class="space-y-6">
        <!-- Gradient Overview Banner -->
        <div class="relative overflow-hidden rounded-3xl bg-gradient-to-l from-indigo-700 via-violet-700 to-slate-900 p-6 text-white shadow-xl">
            <div class="relative z-10 flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between">
                <div class="max-w-xl space-y-1.5">
                    <span class="inline-flex items-center rounded-full bg-white/15 px-3 py-1 text-xs font-semibold text-indigo-100 backdrop-blur-xs">
                        منصة إدارة ومقارنة الأسعار
                    </span>
                    <h2 class="text-xl font-extrabold sm:text-2xl">تصنيفات عروض الأسعار</h2>
                    <p class="text-sm text-indigo-100/85">
                        اختر التصنيف لإضافة البنود، إنشاء عروض الأسعار كأعمدة متقابلة، اعتمادها وتثبيت تواريخها، وإجراء المقارنات الدقيقة.
                    </p>
                </div>

                <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                    <div class="rounded-2xl border border-white/10 bg-white/10 px-4 py-3 backdrop-blur-md">
                        <div class="text-xs text-indigo-100/80">التصنيفات</div>
                        <div class="mt-1 text-2xl font-extrabold tabular-nums">{{ $stats['categories_count'] }}</div>
                    </div>
                    <div class="rounded-2xl border border-white/10 bg-white/10 px-4 py-3 backdrop-blur-md">
                        <div class="text-xs text-indigo-100/80">البنود</div>
                        <div class="mt-1 text-2xl font-extrabold tabular-nums">{{ $stats['items_count'] }}</div>
                    </div>
                    <div class="rounded-2xl border border-white/10 bg-white/10 px-4 py-3 backdrop-blur-md">
                        <div class="text-xs text-indigo-100/80">عروض الأسعار</div>
                        <div class="mt-1 text-2xl font-extrabold tabular-nums">{{ $stats['quotes_count'] }}</div>
                    </div>
                    <div class="rounded-2xl border border-white/10 bg-emerald-400/20 px-4 py-3 backdrop-blur-md">
                        <div class="text-xs text-emerald-100">المعتمدة</div>
                        <div class="mt-1 text-2xl font-extrabold tabular-nums text-emerald-200">{{ $stats['approved_quotes_count'] }}</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Categories Grid -->
        @if ($categories->isEmpty())
            <div class="rounded-3xl border border-dashed border-slate-300 bg-white p-12 text-center shadow-xs">
                <div class="mx-auto mb-3 flex h-14 w-14 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600">
                    <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                    </svg>
                </div>
                <h3 class="text-base font-bold text-slate-900">لا توجد تصنيفات متاحة حالياً</h3>
                <p class="mt-1 text-sm text-slate-500">يمكنك إنشاء تصنيف جديد للبدء في إضافة البنود وعروض الأسعار.</p>
                @can('create', \App\Models\Category::class)
                    <button type="button" onclick="openModal('create-category-modal')"
                            class="mt-5 inline-flex items-center gap-2 rounded-xl bg-gradient-to-l from-indigo-600 to-violet-600 px-5 py-2.5 text-sm font-bold text-white shadow-md">
                        <span>إنشاء أول تصنيف</span>
                    </button>
                @endcan
            </div>
        @else
            <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($categories as $category)
                    @php $theme = $category->theme(); @endphp
                    <div class="group relative flex flex-col overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-sm transition duration-200 hover:-translate-y-0.5 hover:shadow-xl">
                        <!-- Top Gradient Accent -->
                        <div class="h-2.5 w-full bg-gradient-to-l {{ $theme['gradient'] }}"></div>

                        <div class="flex flex-1 flex-col p-6">
                            <div class="flex items-start justify-between gap-3">
                                <a href="{{ route('categories.show', $category) }}" class="flex-1">
                                    <h3 class="text-lg font-extrabold text-slate-900 transition group-hover:text-indigo-600">
                                        {{ $category->name }}
                                    </h3>
                                </a>

                                @if (auth()->user()->can('update', $category) || auth()->user()->can('delete', $category))
                                    <div class="flex items-center gap-1">
                                        @can('update', $category)
                                            <button type="button"
                                                    onclick='openEditCategoryModal(@json($category->id), @json($category->name), @json($category->description), @json($category->color))'
                                                    title="تعديل التصنيف"
                                                    class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-indigo-600">
                                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                                </svg>
                                            </button>
                                        @endcan
                                        @can('delete', $category)
                                            <form method="POST" action="{{ route('categories.destroy', $category) }}"
                                                  onsubmit="return confirm('هل أنت متأكد من حذف تصنيف {{ $category->name }} وجميع بنوده وعروضه؟')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" title="حذف التصنيف"
                                                        class="rounded-lg p-1.5 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600">
                                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                    </svg>
                                                </button>
                                            </form>
                                        @endcan
                                    </div>
                                @endif
                            </div>

                            <p class="mt-2 line-clamp-2 flex-1 text-sm text-slate-500">
                                {{ $category->description ?: 'تصنيف مخصص لإدارة البنود ومقارنة عروض الأسعار.' }}
                            </p>

                            <!-- Metrics -->
                            <div class="mt-5 grid grid-cols-3 gap-2 rounded-2xl bg-gradient-to-l {{ $theme['soft'] }} p-3 text-center">
                                <div>
                                    <div class="text-xs text-slate-500">البنود</div>
                                    <div class="mt-0.5 text-base font-extrabold text-slate-900 tabular-nums">{{ $category->items_count }}</div>
                                </div>
                                <div class="border-x border-slate-200/70">
                                    <div class="text-xs text-slate-500">العروض</div>
                                    <div class="mt-0.5 text-base font-extrabold text-slate-900 tabular-nums">{{ $category->quotes_count }}</div>
                                </div>
                                <div>
                                    <div class="text-xs text-slate-500">المعتمد</div>
                                    <div class="mt-0.5 text-base font-extrabold text-emerald-600 tabular-nums">{{ $category->approved_quotes_count }}</div>
                                </div>
                            </div>

                            <a href="{{ route('categories.show', $category) }}"
                               class="mt-4 inline-flex items-center justify-center gap-2 rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-indigo-600">
                                <span>فتح جدول التصنيف</span>
                                <svg class="h-4 w-4 rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                                </svg>
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <!-- Create Category Modal -->
    @can('create', \App\Models\Category::class)
        <div id="create-category-modal" data-modal class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs">
            <div class="w-full max-w-lg overflow-hidden rounded-3xl bg-white shadow-2xl">
                <div class="flex items-center justify-between bg-gradient-to-l from-indigo-600 to-violet-600 px-6 py-4 text-white">
                    <h3 class="text-base font-bold">إنشاء تصنيف جديد</h3>
                    <button type="button" onclick="closeModal('create-category-modal')" class="rounded-lg p-1 hover:bg-white/15">✕</button>
                </div>

                <form method="POST" action="{{ route('categories.store') }}" class="space-y-4 p-6">
                    @csrf
                    <div>
                        <label class="mb-1.5 block text-sm font-semibold text-slate-700">اسم التصنيف <span class="text-rose-500">*</span></label>
                        <input type="text" name="name" required placeholder="مثال: سباكة، كهرباء، دهانات..."
                               class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10">
                    </div>

                    <div>
                        <label class="mb-1.5 block text-sm font-semibold text-slate-700">وصف مختصر (اختياري)</label>
                        <textarea name="description" rows="2" placeholder="وصف موجز لمجال التصنيف..."
                                  class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"></textarea>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-semibold text-slate-700">لون التدرج</label>
                        <div class="grid grid-cols-3 gap-2.5">
                            @foreach ($colorThemes as $key => $theme)
                                <label class="cursor-pointer">
                                    <input type="radio" name="color" value="{{ $key }}" {{ $loop->first ? 'checked' : '' }} class="peer sr-only">
                                    <div class="flex items-center gap-2 rounded-xl border border-slate-200 p-2 text-xs font-semibold text-slate-700 transition peer-checked:border-indigo-600 peer-checked:ring-2 peer-checked:ring-indigo-500/30">
                                        <span class="h-5 w-5 shrink-0 rounded-lg bg-gradient-to-br {{ $theme['gradient'] }}"></span>
                                        <span class="truncate">{{ $theme['label'] }}</span>
                                    </div>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button type="button" onclick="closeModal('create-category-modal')" class="rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-100">إلغاء</button>
                        <button type="submit" class="rounded-xl bg-gradient-to-l from-indigo-600 to-violet-600 px-6 py-2.5 text-sm font-bold text-white shadow-md hover:brightness-110">حفظ التصنيف</button>
                    </div>
                </form>
            </div>
        </div>
    @endcan

    <!-- Edit Category Modal -->
    <div id="edit-category-modal" data-modal class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs">
        <div class="w-full max-w-lg overflow-hidden rounded-3xl bg-white shadow-2xl">
            <div class="flex items-center justify-between bg-gradient-to-l from-slate-800 to-indigo-900 px-6 py-4 text-white">
                <h3 class="text-base font-bold">تعديل التصنيف</h3>
                <button type="button" onclick="closeModal('edit-category-modal')" class="rounded-lg p-1 hover:bg-white/15">✕</button>
            </div>

            <form id="edit-category-form" method="POST" action="" class="space-y-4 p-6">
                @csrf
                @method('PUT')
                <div>
                    <label class="mb-1.5 block text-sm font-semibold text-slate-700">اسم التصنيف</label>
                    <input id="edit-cat-name" type="text" name="name" required
                           class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10">
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-semibold text-slate-700">وصف مختصر</label>
                    <textarea id="edit-cat-description" name="description" rows="2"
                              class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"></textarea>
                </div>

                <div>
                    <label class="mb-2 block text-sm font-semibold text-slate-700">لون التدرج</label>
                    <div class="grid grid-cols-3 gap-2.5">
                        @foreach ($colorThemes as $key => $theme)
                            <label class="cursor-pointer">
                                <input type="radio" name="color" value="{{ $key }}" class="edit-cat-color peer sr-only">
                                <div class="flex items-center gap-2 rounded-xl border border-slate-200 p-2 text-xs font-semibold text-slate-700 transition peer-checked:border-indigo-600 peer-checked:ring-2 peer-checked:ring-indigo-500/30">
                                    <span class="h-5 w-5 shrink-0 rounded-lg bg-gradient-to-br {{ $theme['gradient'] }}"></span>
                                    <span class="truncate">{{ $theme['label'] }}</span>
                                </div>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2">
                    <button type="button" onclick="closeModal('edit-category-modal')" class="rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-100">إلغاء</button>
                    <button type="submit" class="rounded-xl bg-gradient-to-l from-indigo-600 to-violet-600 px-6 py-2.5 text-sm font-bold text-white shadow-md">تحديث</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function openEditCategoryModal(id, name, description, color) {
        const form = document.getElementById('edit-category-form');
        form.action = `/categories/${id}`;
        document.getElementById('edit-cat-name').value = name || '';
        document.getElementById('edit-cat-description').value = description || '';
        document.querySelectorAll('.edit-cat-color').forEach((radio) => {
            radio.checked = radio.value === color;
        });
        openModal('edit-category-modal');
    }
</script>
@endpush
