@extends('layouts.app')

@section('title', 'إدارة المستخدمين - ميزان العروض')
@section('page_title', 'قسم المستخدمين')

@section('header_actions')
    <button type="button" onclick="openCreateUserModal()"
            class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-l from-indigo-600 via-blue-600 to-violet-600 px-4 py-2 text-xs font-bold text-white shadow-md shadow-indigo-500/25 transition hover:brightness-110 sm:text-sm">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
        </svg>
        <span>إضافة مستخدم جديد</span>
    </button>
@endsection

@section('content')
    @php
        $usersPayload = $users->mapWithKeys(function ($u) {
            return [
                $u->id => [
                    'id' => $u->id,
                    'name' => $u->name,
                    'email' => $u->email,
                    'role' => $u->roles->first()?->name ?? '',
                    'has_all_categories' => (bool) $u->has_all_categories,
                    'categories' => $u->categories->mapWithKeys(fn ($c) => [
                        $c->id => [
                            'can_view' => (bool) $c->pivot->can_view,
                            'can_manage_items' => (bool) $c->pivot->can_manage_items,
                            'can_create_quotes' => (bool) $c->pivot->can_create_quotes,
                            'can_approve_quotes' => (bool) $c->pivot->can_approve_quotes,
                        ],
                    ]),
                ],
            ];
        });
    @endphp

    <div class="space-y-6">
        <!-- Info Banner -->
        <div class="rounded-3xl bg-gradient-to-l from-slate-900 via-indigo-950 to-violet-900 p-6 text-white shadow-lg">
            <h2 class="text-xl font-extrabold">إدارة المستخدمين وصلاحيات التصنيفات</h2>
            <p class="mt-1 text-sm text-indigo-100/80">
                يمكنك منح المستخدم صلاحية شاملة على كل التصنيفات، أو تخصيص صلاحياته داخل تصنيف معين (مثل إنشاء عروض أسعار السباكة فقط أو اعتمادها).
            </p>
        </div>

        <!-- Users Table -->
        <div class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-xs">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[760px] border-collapse text-right text-sm">
                    <thead>
                        <tr class="border-b border-slate-200 bg-slate-50 text-xs font-extrabold text-slate-600">
                            <th class="px-5 py-4">المستخدم</th>
                            <th class="px-5 py-4">البريد الإلكتروني</th>
                            <th class="px-5 py-4">الدور الوظيفي</th>
                            <th class="px-5 py-4">نطاق التصنيفات</th>
                            <th class="px-5 py-4 text-center">إجراءات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($users as $user)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-5 py-4 font-bold text-slate-900">{{ $user->name }}</td>
                                <td class="px-5 py-4 font-mono text-xs text-slate-600">{{ $user->email }}</td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex rounded-full bg-indigo-50 px-3 py-1 text-xs font-bold text-indigo-700">
                                        {{ $user->roles->first()?->name ?? 'بدون دور' }}
                                    </span>
                                </td>
                                <td class="px-5 py-4">
                                    @if ($user->hasRole('super-admin') || $user->has_all_categories)
                                        <span class="inline-flex rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700">
                                            جميع التصنيفات
                                        </span>
                                    @elseif ($user->categories->isEmpty())
                                        <span class="text-xs text-slate-400">لا توجد تصنيفات مخصصة</span>
                                    @else
                                        <div class="flex flex-wrap gap-1.5">
                                            @foreach ($user->categories as $cat)
                                                @php
                                                    $perms = [];
                                                    if ($cat->pivot->can_manage_items) $perms[] = 'بنود';
                                                    if ($cat->pivot->can_create_quotes) $perms[] = 'عروض';
                                                    if ($cat->pivot->can_approve_quotes) $perms[] = 'اعتماد';
                                                    if (empty($perms)) $perms[] = 'عرض';
                                                @endphp
                                                <span class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-slate-50 px-2 py-0.5 text-[11px] font-semibold text-slate-700">
                                                    <strong>{{ $cat->name }}:</strong>
                                                    <span class="text-indigo-600">{{ implode(' + ', $perms) }}</span>
                                                </span>
                                            @endforeach
                                        </div>
                                    @endif
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex items-center justify-center gap-2">
                                        <button type="button" onclick="openEditUserModal({{ $user->id }})"
                                                class="rounded-xl border border-slate-200 px-3 py-1.5 text-xs font-bold text-slate-700 transition hover:border-indigo-300 hover:bg-indigo-50 hover:text-indigo-700">
                                            تعديل
                                        </button>
                                        @if (auth()->id() !== $user->id)
                                            <form method="POST" action="{{ route('users.destroy', $user) }}"
                                                  onsubmit="return confirm('هل تريد حذف المستخدم {{ $user->name }}؟')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                        class="rounded-xl border border-rose-200 px-3 py-1.5 text-xs font-bold text-rose-600 transition hover:bg-rose-50">
                                                    حذف
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- User Create / Edit Modal -->
    <div id="user-modal" data-modal class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs">
        <div class="w-full max-w-2xl overflow-hidden rounded-3xl bg-white shadow-2xl">
            <div class="flex items-center justify-between bg-gradient-to-l from-indigo-600 to-violet-600 px-6 py-4 text-white">
                <h3 id="user-modal-title" class="text-base font-bold">إضافة مستخدم جديد</h3>
                <button type="button" onclick="closeModal('user-modal')" class="rounded-lg p-1 hover:bg-white/15">✕</button>
            </div>

            <form id="user-form" method="POST" action="{{ route('users.store') }}" class="max-h-[82vh] space-y-4 overflow-y-auto p-6">
                @csrf
                <input id="user-method-input" type="hidden" name="_method" value="POST">

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-xs font-bold text-slate-700">الاسم الكامل <span class="text-rose-500">*</span></label>
                        <input id="u-name" type="text" name="name" required
                               class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500">
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-bold text-slate-700">البريد الإلكتروني <span class="text-rose-500">*</span></label>
                        <input id="u-email" type="email" name="email" required
                               class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500">
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-bold text-slate-700">
                            كلمة المرور <span id="u-pass-hint" class="font-normal text-slate-400"></span>
                        </label>
                        <input id="u-password" type="password" name="password"
                               class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500">
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-bold text-slate-700">الدور الوظيفي <span class="text-rose-500">*</span></label>
                        <select id="u-role" name="role" required
                                class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500">
                            @foreach ($roles as $role)
                                <option value="{{ $role->name }}">{{ $role->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- Category Access Scope -->
                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                    <div class="mb-3 text-xs font-extrabold text-slate-800">صلاحيات الوصول للتصنيفات</div>
                    <div class="flex flex-wrap gap-4">
                        <label class="flex cursor-pointer items-center gap-2 text-xs font-bold text-slate-700">
                            <input id="scope-all" type="radio" name="has_all_categories" value="1" onchange="toggleCategoryMatrix()"
                                   class="h-4 w-4 text-indigo-600">
                            <span>صلاحية على جميع التصنيفات (حسب الدور)</span>
                        </label>
                        <label class="flex cursor-pointer items-center gap-2 text-xs font-bold text-slate-700">
                            <input id="scope-custom" type="radio" name="has_all_categories" value="0" checked onchange="toggleCategoryMatrix()"
                                   class="h-4 w-4 text-indigo-600">
                            <span>تخصيص الصلاحيات لكل تصنيف</span>
                        </label>
                    </div>

                    <div id="category-matrix-wrapper" class="mt-4 overflow-hidden rounded-xl border border-slate-200 bg-white">
                        @if ($categories->isEmpty())
                            <div class="p-4 text-center text-xs text-slate-400">لا توجد تصنيفات منشأة بعد.</div>
                        @else
                            <table class="w-full border-collapse text-right text-xs">
                                <thead>
                                    <tr class="border-b border-slate-200 bg-slate-100 text-slate-700">
                                        <th class="px-3 py-2.5 font-extrabold">التصنيف</th>
                                        <th class="px-3 py-2.5 text-center font-bold">عرض</th>
                                        <th class="px-3 py-2.5 text-center font-bold">إدارة البنود</th>
                                        <th class="px-3 py-2.5 text-center font-bold">إنشاء عروض وأسعار</th>
                                        <th class="px-3 py-2.5 text-center font-bold">اعتماد العروض</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach ($categories as $category)
                                        <tr>
                                            <td class="px-3 py-2.5 font-bold text-slate-800">{{ $category->name }}</td>
                                            <td class="px-3 py-2.5 text-center">
                                                <input type="checkbox" name="category_permissions[{{ $category->id }}][can_view]" value="1"
                                                       data-cat-id="{{ $category->id }}" data-perm="can_view"
                                                       class="cat-perm-cb h-4 w-4 rounded border-slate-300 text-indigo-600">
                                            </td>
                                            <td class="px-3 py-2.5 text-center">
                                                <input type="checkbox" name="category_permissions[{{ $category->id }}][can_manage_items]" value="1"
                                                       data-cat-id="{{ $category->id }}" data-perm="can_manage_items"
                                                       class="cat-perm-cb h-4 w-4 rounded border-slate-300 text-indigo-600">
                                            </td>
                                            <td class="px-3 py-2.5 text-center">
                                                <input type="checkbox" name="category_permissions[{{ $category->id }}][can_create_quotes]" value="1"
                                                       data-cat-id="{{ $category->id }}" data-perm="can_create_quotes"
                                                       class="cat-perm-cb h-4 w-4 rounded border-slate-300 text-indigo-600">
                                            </td>
                                            <td class="px-3 py-2.5 text-center">
                                                <input type="checkbox" name="category_permissions[{{ $category->id }}][can_approve_quotes]" value="1"
                                                       data-cat-id="{{ $category->id }}" data-perm="can_approve_quotes"
                                                       class="cat-perm-cb h-4 w-4 rounded border-slate-300 text-emerald-600">
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @endif
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2">
                    <button type="button" onclick="closeModal('user-modal')" class="rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-100">إلغاء</button>
                    <button type="submit" class="rounded-xl bg-gradient-to-l from-indigo-600 to-violet-600 px-6 py-2.5 text-sm font-bold text-white shadow-md">حفظ المستخدم</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    const usersPayload = @json($usersPayload);

    function toggleCategoryMatrix() {
        const allChecked = document.getElementById('scope-all').checked;
        document.getElementById('category-matrix-wrapper').classList.toggle('opacity-40', allChecked);
        document.getElementById('category-matrix-wrapper').classList.toggle('pointer-events-none', allChecked);
    }

    function openCreateUserModal() {
        const form = document.getElementById('user-form');
        form.action = '{{ route('users.store') }}';
        document.getElementById('user-method-input').value = 'POST';
        document.getElementById('user-modal-title').textContent = 'إضافة مستخدم جديد';
        document.getElementById('u-name').value = '';
        document.getElementById('u-email').value = '';
        document.getElementById('u-password').value = '';
        document.getElementById('u-password').required = true;
        document.getElementById('u-pass-hint').textContent = '(مطلوبة)';
        document.getElementById('u-role').selectedIndex = 0;
        document.getElementById('scope-custom').checked = true;
        document.querySelectorAll('.cat-perm-cb').forEach((cb) => cb.checked = false);
        toggleCategoryMatrix();
        openModal('user-modal');
    }

    function openEditUserModal(userId) {
        const u = usersPayload[userId];
        if (!u) return;

        const form = document.getElementById('user-form');
        form.action = `/users/${userId}`;
        document.getElementById('user-method-input').value = 'PUT';
        document.getElementById('user-modal-title').textContent = `تعديل المستخدم: ${u.name}`;
        document.getElementById('u-name').value = u.name;
        document.getElementById('u-email').value = u.email;
        document.getElementById('u-password').value = '';
        document.getElementById('u-password').required = false;
        document.getElementById('u-pass-hint').textContent = '(اتركها فارغة للإبقاء على الحالية)';
        document.getElementById('u-role').value = u.role;

        if (u.has_all_categories) {
            document.getElementById('scope-all').checked = true;
        } else {
            document.getElementById('scope-custom').checked = true;
        }

        document.querySelectorAll('.cat-perm-cb').forEach((cb) => {
            const catId = cb.dataset.catId;
            const perm = cb.dataset.perm;
            cb.checked = !!(u.categories && u.categories[catId] && u.categories[catId][perm]);
        });

        toggleCategoryMatrix();
        openModal('user-modal');
    }
</script>
@endpush
