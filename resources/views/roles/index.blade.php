@extends('layouts.app')

@section('title', 'الأدوار والصلاحيات - ميزان العروض')
@section('page_title', 'قسم الصلاحيات والأدوار')

@section('header_actions')
    <button type="button" onclick="openCreateRoleModal()"
            class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-l from-indigo-600 via-blue-600 to-violet-600 px-4 py-2 text-xs font-bold text-white shadow-md shadow-indigo-500/25 transition hover:brightness-110 sm:text-sm">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
        </svg>
        <span>إضافة دور جديد</span>
    </button>
@endsection

@section('content')
    @php
        $rolesPayload = $roles->mapWithKeys(fn ($r) => [
            $r->id => [
                'id' => $r->id,
                'name' => $r->name,
                'permissions' => $r->permissions->pluck('name')->values(),
            ],
        ]);
    @endphp

    <div class="space-y-6">
        <div class="rounded-3xl bg-gradient-to-l from-slate-900 via-indigo-950 to-violet-900 p-6 text-white shadow-lg">
            <h2 class="text-xl font-extrabold">الأدوار والصلاحيات (Spatie Permissions)</h2>
            <p class="mt-1 text-sm text-indigo-100/80">
                تحكم في الأدوار الوظيفية وصلاحيات إنشاء التصنيفات، إدارة البنود، إنشاء عروض الأسعار، واعتمادها.
            </p>
        </div>

        <div class="grid gap-5 md:grid-cols-2">
            @foreach ($roles as $role)
                <div class="flex flex-col justify-between rounded-3xl border border-slate-200 bg-white p-6 shadow-xs">
                    <div>
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <div class="flex items-center gap-2">
                                    <h3 class="text-base font-extrabold text-slate-900">{{ $roleLabels[$role->name] ?? $role->name }}</h3>
                                    <span class="rounded-lg bg-slate-100 px-2 py-0.5 font-mono text-[11px] font-bold text-slate-600">{{ $role->name }}</span>
                                </div>
                                <p class="mt-1 text-xs text-slate-400">عدد المستخدمين بهذا الدور: {{ $role->users_count }}</p>
                            </div>

                            <div class="flex items-center gap-1.5">
                                <button type="button" onclick="openEditRoleModal({{ $role->id }})"
                                        class="rounded-xl border border-slate-200 px-3 py-1.5 text-xs font-bold text-slate-700 transition hover:border-indigo-300 hover:bg-indigo-50 hover:text-indigo-700">
                                    تعديل
                                </button>
                                @if ($role->name !== 'super-admin')
                                    <form method="POST" action="{{ route('roles.destroy', $role) }}"
                                          onsubmit="return confirm('هل تريد حذف الدور {{ $role->name }}؟')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="rounded-xl border border-rose-200 px-3 py-1.5 text-xs font-bold text-rose-600 hover:bg-rose-50">
                                            حذف
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>

                        <div class="mt-4 flex flex-wrap gap-1.5">
                            @forelse ($role->permissions as $permission)
                                <span class="inline-flex items-center rounded-lg bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-800">
                                    {{ $permissionLabels[$permission->name] ?? $permission->name }}
                                </span>
                            @empty
                                <span class="text-xs text-slate-400">لا توجد صلاحيات مفعلة لهذا الدور.</span>
                            @endforelse
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- Role Modal -->
    <div id="role-modal" data-modal class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs">
        <div class="w-full max-w-lg overflow-hidden rounded-3xl bg-white shadow-2xl">
            <div class="flex items-center justify-between bg-gradient-to-l from-indigo-600 to-violet-600 px-6 py-4 text-white">
                <h3 id="role-modal-title" class="text-base font-bold">إضافة دور جديد</h3>
                <button type="button" onclick="closeModal('role-modal')" class="rounded-lg p-1 hover:bg-white/15">✕</button>
            </div>

            <form id="role-form" method="POST" action="{{ route('roles.store') }}" class="space-y-4 p-6">
                @csrf
                <input id="role-method-input" type="hidden" name="_method" value="POST">

                <div>
                    <label class="mb-1.5 block text-xs font-bold text-slate-700">اسم الدور (بالإنجليزية مثل: approver) <span class="text-rose-500">*</span></label>
                    <input id="r-name" type="text" name="name" required
                           class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm font-mono outline-none focus:border-indigo-500">
                </div>

                <div>
                    <label class="mb-2 block text-xs font-bold text-slate-700">الصلاحيات المرتبطة</label>
                    <div class="grid gap-2 sm:grid-cols-2">
                        @foreach ($permissions as $permission)
                            <label class="flex cursor-pointer items-center gap-2.5 rounded-xl border border-slate-200 p-2.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                <input type="checkbox" name="permissions[]" value="{{ $permission->name }}"
                                       class="role-perm-cb h-4 w-4 rounded border-slate-300 text-indigo-600">
                                <span>{{ $permissionLabels[$permission->name] ?? $permission->name }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2">
                    <button type="button" onclick="closeModal('role-modal')" class="rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-100">إلغاء</button>
                    <button type="submit" class="rounded-xl bg-gradient-to-l from-indigo-600 to-violet-600 px-6 py-2.5 text-sm font-bold text-white shadow-md">حفظ الدور</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    const rolesPayload = @json($rolesPayload);

    function openCreateRoleModal() {
        const form = document.getElementById('role-form');
        form.action = '{{ route('roles.store') }}';
        document.getElementById('role-method-input').value = 'POST';
        document.getElementById('role-modal-title').textContent = 'إضافة دور جديد';
        const nameInput = document.getElementById('r-name');
        nameInput.value = '';
        nameInput.readOnly = false;
        document.querySelectorAll('.role-perm-cb').forEach((cb) => cb.checked = false);
        openModal('role-modal');
    }

    function openEditRoleModal(roleId) {
        const r = rolesPayload[roleId];
        if (!r) return;
        const form = document.getElementById('role-form');
        form.action = `/roles/${roleId}`;
        document.getElementById('role-method-input').value = 'PUT';
        document.getElementById('role-modal-title').textContent = `تعديل الدور: ${r.name}`;
        const nameInput = document.getElementById('r-name');
        nameInput.value = r.name;
        nameInput.readOnly = r.name === 'super-admin';

        document.querySelectorAll('.role-perm-cb').forEach((cb) => {
            cb.checked = r.permissions.includes(cb.value);
        });
        openModal('role-modal');
    }
</script>
@endpush
