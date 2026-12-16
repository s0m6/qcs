@extends('layouts.app')

@section('title', 'التصنيفات - نظام مقارنة العروض')
@section('page_title', 'التصنيفات')

@section('header_actions')
    @can('create', \App\Models\Category::class)
        <button type="button" onclick="openModal('create-category-modal')"
                class="inline-flex items-center gap-2 rounded-xl bg-[#c9a76e] px-4 py-2 text-xs font-extrabold text-[#0f0e0c] shadow-xs transition hover:bg-[#b8955b] sm:text-sm">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
            </svg>
            <span>إنشاء تصنيف جديد</span>
        </button>
    @endcan
@endsection

@section('content')
    <div class="space-y-6">
        <!-- Solid Obsidian & Gold Overview Banner -->
        <div class="relative overflow-hidden rounded-3xl border-b-4 border-[#c9a76e] bg-[#0f0e0c] p-6 text-white shadow-lg">
            <div class="relative z-10 flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between">
                <div class="max-w-xl space-y-1.5">
                    <span class="inline-flex items-center rounded-full border border-[#c9a76e]/40 bg-[#c9a76e]/15 px-3 py-1 text-xs font-bold text-[#c9a76e]">
                        منصة إدارة ومقارنة الأسعار
                    </span>
                    <h2 class="text-xl font-extrabold sm:text-2xl">تصنيفات عروض الأسعار</h2>
                    <p class="text-sm text-stone-300">
                        اختر التصنيف لإضافة البنود، إنشاء عروض الأسعار كأعمدة متقابلة، إقفالها وتثبيت تواريخها، وإجراء المقارنات واعتماد أقل الأسعار.
                    </p>
                </div>

                <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                    <div class="rounded-2xl border border-white/10 bg-[#1a1814] px-4 py-3">
                        <div class="text-xs text-stone-400">التصنيفات</div>
                        <div class="mt-1 text-2xl font-extrabold text-[#c9a76e] tabular-nums">{{ $stats['categories_count'] }}</div>
                    </div>
                    <div class="rounded-2xl border border-white/10 bg-[#1a1814] px-4 py-3">
                        <div class="text-xs text-stone-400">البنود</div>
                        <div class="mt-1 text-2xl font-extrabold text-white tabular-nums">{{ $stats['items_count'] }}</div>
                    </div>
                    <div class="rounded-2xl border border-white/10 bg-[#1a1814] px-4 py-3">
                        <div class="text-xs text-stone-400">عروض الأسعار</div>
                        <div class="mt-1 text-2xl font-extrabold text-white tabular-nums">{{ $stats['quotes_count'] }}</div>
                    </div>
                    <div class="rounded-2xl border border-[#c9a76e]/30 bg-[#1a1814] px-4 py-3">
                        <div class="text-xs text-[#c9a76e]">اعتمادات الأسعار</div>
                        <div class="mt-1 text-2xl font-extrabold text-emerald-400 tabular-nums">{{ $stats['price_approvals_count'] }}</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Categories Grid -->
        @if ($categories->isEmpty())
            <div class="rounded-3xl border border-dashed border-[#c9a76e]/50 bg-white p-12 text-center shadow-xs">
                <div class="mx-auto mb-3 flex h-14 w-14 items-center justify-center rounded-2xl bg-[#f7f2e8] text-[#0f0e0c]">
                    <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                    </svg>
                </div>
                <h3 class="text-base font-bold text-[#0f0e0c]">لا توجد تصنيفات متاحة حالياً</h3>
                <p class="mt-1 text-sm text-stone-500">يمكنك إنشاء تصنيف جديد للبدء في إضافة البنود وعروض الأسعار.</p>
                @can('create', \App\Models\Category::class)
                    <button type="button" onclick="openModal('create-category-modal')"
                            class="mt-5 inline-flex items-center gap-2 rounded-xl bg-[#c9a76e] px-5 py-2.5 text-sm font-extrabold text-[#0f0e0c] shadow-sm hover:bg-[#b8955b]">
                        <span>إنشاء أول تصنيف</span>
                    </button>
                @endcan
            </div>
        @else
            <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($categories as $category)
                    @php $theme = $category->theme(); @endphp
                    <div class="group relative flex flex-col overflow-hidden rounded-3xl border border-stone-200 bg-white shadow-xs transition duration-200 hover:-translate-y-0.5 hover:border-[#c9a76e] hover:shadow-lg">
                        <!-- Top Solid Accent -->
                        <div class="h-2.5 w-full {{ $theme['solid'] }}"></div>

                        <div class="flex flex-1 flex-col p-6">
                            <div class="flex items-start justify-between gap-3">
                                <a href="{{ route('categories.show', $category) }}" class="flex-1">
                                    <h3 class="text-lg font-extrabold text-[#0f0e0c] transition group-hover:text-[#9a7840]">
                                        {{ $category->name }}
                                    </h3>
                                </a>

                                @if (auth()->user()->can('update', $category) || auth()->user()->can('delete', $category))
                                    <div class="flex items-center gap-1">
                                        @can('update', $category)
                                            <button type="button"
                                                    onclick='openEditCategoryModal(@json($category->id), @json($category->name), @json($category->description), @json($category->color))'
                                                    title="تعديل التصنيف"
                                                    class="rounded-lg p-1.5 text-stone-400 transition hover:bg-[#f7f2e8] hover:text-[#0f0e0c]">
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
                                                        class="rounded-lg p-1.5 text-stone-400 transition hover:bg-rose-50 hover:text-rose-600">
                                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                    </svg>
                                                </button>
                                            </form>
                                        @endcan
                                    </div>
                                @endif
                            </div>

                            <p class="mt-2 line-clamp-2 flex-1 text-sm text-stone-500">
                                {{ $category->description ?: 'تصنيف مخصص لإدارة البنود ومقارنة عروض الأسعار.' }}
                            </p>

                            <!-- Metrics -->
                            <div class="mt-5 grid grid-cols-3 gap-2 rounded-2xl {{ $theme['soft'] }} p-3 text-center">
                                <div>
                                    <div class="text-xs text-stone-500">البنود</div>
                                    <div class="mt-0.5 text-base font-extrabold text-[#0f0e0c] tabular-nums">{{ $category->items_count }}</div>
                                </div>
                                <div class="border-x border-stone-200/80">
                                    <div class="text-xs text-stone-500">العروض</div>
                                    <div class="mt-0.5 text-base font-extrabold text-[#0f0e0c] tabular-nums">{{ $category->quotes_count }}</div>
                                </div>
                                <div>
                                    <div class="text-xs text-stone-500">المقفل / الاعتمادات</div>
                                    <div class="mt-0.5 text-base font-extrabold text-emerald-700 tabular-nums">
                                        {{ $category->locked_quotes_count }} / {{ $category->price_approvals_count }}
                                    </div>
                                </div>
                            </div>

                            <a href="{{ route('categories.show', $category) }}"
                               class="mt-4 inline-flex items-center justify-center gap-2 rounded-xl bg-[#0f0e0c] px-4 py-2.5 text-sm font-bold text-[#c9a76e] transition hover:bg-[#c9a76e] hover:text-[#0f0e0c]">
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
        <div id="create-category-modal" data-modal class="fixed inset-0 z-50 hidden items-center justify-center bg-[#0f0e0c]/70 p-4 backdrop-blur-xs">
            <div class="w-full max-w-lg overflow-hidden rounded-3xl bg-white shadow-2xl">
                <div class="flex items-center justify-between border-b-2 border-[#c9a76e] bg-[#0f0e0c] px-6 py-4 text-white">
                    <h3 class="text-base font-bold text-[#c9a76e]">إنشاء تصنيف جديد</h3>
                    <button type="button" onclick="closeModal('create-category-modal')" class="rounded-lg p-1 text-stone-300 hover:bg-white/10">✕</button>
                </div>

                <form method="POST" action="{{ route('categories.store') }}" class="space-y-4 p-6">
                    @csrf
                    <div>
                        <label class="mb-1.5 block text-sm font-semibold text-[#0f0e0c]">اسم التصنيف <span class="text-rose-500">*</span></label>
                        <input type="text" name="name" required placeholder="مثال: سباكة، كهرباء، دهانات..."
                               class="w-full rounded-xl border border-stone-200 px-4 py-2.5 text-sm outline-none focus:border-[#c9a76e] focus:ring-4 focus:ring-[#c9a76e]/20">
                    </div>

                    <div>
                        <label class="mb-1.5 block text-sm font-semibold text-[#0f0e0c]">وصف مختصر (اختياري)</label>
                        <textarea name="description" rows="2" placeholder="وصف موجز لمجال التصنيف..."
                                  class="w-full rounded-xl border border-stone-200 px-4 py-2.5 text-sm outline-none focus:border-[#c9a76e] focus:ring-4 focus:ring-[#c9a76e]/20"></textarea>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-semibold text-[#0f0e0c]">لون التصنيف</label>
                        <div class="grid grid-cols-3 gap-2.5">
                            @foreach ($colorThemes as $key => $theme)
                                <label class="cursor-pointer">
                                    <input type="radio" name="color" value="{{ $key }}" {{ $loop->first ? 'checked' : '' }} class="peer sr-only">
                                    <div class="flex items-center gap-2 rounded-xl border border-stone-200 p-2 text-xs font-semibold text-[#0f0e0c] transition peer-checked:border-[#c9a76e] peer-checked:bg-[#f7f2e8] peer-checked:ring-2 peer-checked:ring-[#c9a76e]/40">
                                        <span class="h-5 w-5 shrink-0 rounded-lg {{ $theme['solid'] }}"></span>
                                        <span class="truncate">{{ $theme['label'] }}</span>
                                    </div>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button type="button" onclick="closeModal('create-category-modal')" class="rounded-xl px-4 py-2.5 text-sm font-semibold text-stone-600 hover:bg-stone-100">إلغاء</button>
                        <button type="submit" class="rounded-xl bg-[#c9a76e] px-6 py-2.5 text-sm font-extrabold text-[#0f0e0c] shadow-xs hover:bg-[#b8955b]">حفظ التصنيف</button>
                    </div>
                </form>
            </div>
        </div>
    @endcan

    <!-- Edit Category Modal -->
    <div id="edit-category-modal" data-modal class="fixed inset-0 z-50 hidden items-center justify-center bg-[#0f0e0c]/70 p-4 backdrop-blur-xs">
        <div class="w-full max-w-lg overflow-hidden rounded-3xl bg-white shadow-2xl">
            <div class="flex items-center justify-between border-b-2 border-[#c9a76e] bg-[#0f0e0c] px-6 py-4 text-white">
                <h3 class="text-base font-bold text-[#c9a76e]">تعديل التصنيف</h3>
                <button type="button" onclick="closeModal('edit-category-modal')" class="rounded-lg p-1 text-stone-300 hover:bg-white/10">✕</button>
            </div>

            <form id="edit-category-form" method="POST" action="" class="space-y-4 p-6">
                @csrf
                @method('PUT')
                <div>
                    <label class="mb-1.5 block text-sm font-semibold text-[#0f0e0c]">اسم التصنيف</label>
                    <input id="edit-cat-name" type="text" name="name" required
                           class="w-full rounded-xl border border-stone-200 px-4 py-2.5 text-sm outline-none focus:border-[#c9a76e] focus:ring-4 focus:ring-[#c9a76e]/20">
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-semibold text-[#0f0e0c]">وصف مختصر</label>
                    <textarea id="edit-cat-description" name="description" rows="2"
                              class="w-full rounded-xl border border-stone-200 px-4 py-2.5 text-sm outline-none focus:border-[#c9a76e] focus:ring-4 focus:ring-[#c9a76e]/20"></textarea>
                </div>

                <div>
                    <label class="mb-2 block text-sm font-semibold text-[#0f0e0c]">لون التصنيف</label>
                    <div class="grid grid-cols-3 gap-2.5">
                        @foreach ($colorThemes as $key => $theme)
                            <label class="cursor-pointer">
                                <input type="radio" name="color" value="{{ $key }}" class="edit-cat-color peer sr-only">
                                <div class="flex items-center gap-2 rounded-xl border border-stone-200 p-2 text-xs font-semibold text-[#0f0e0c] transition peer-checked:border-[#c9a76e] peer-checked:bg-[#f7f2e8] peer-checked:ring-2 peer-checked:ring-[#c9a76e]/40">
                                    <span class="h-5 w-5 shrink-0 rounded-lg {{ $theme['solid'] }}"></span>
                                    <span class="truncate">{{ $theme['label'] }}</span>
                                </div>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2">
                    <button type="button" onclick="closeModal('edit-category-modal')" class="rounded-xl px-4 py-2.5 text-sm font-semibold text-stone-600 hover:bg-stone-100">إلغاء</button>
                    <button type="submit" class="rounded-xl bg-[#c9a76e] px-6 py-2.5 text-sm font-extrabold text-[#0f0e0c] shadow-xs hover:bg-[#b8955b]">تحديث</button>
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
        const radios = Array.from(document.querySelectorAll('.edit-cat-color'));
        const hasMatch = radios.some((radio) => radio.value === color);
        radios.forEach((radio, index) => {
            radio.checked = hasMatch ? (radio.value === color) : (index === 0);
        });
        openModal('edit-category-modal');
    }
</script>
@endpush
