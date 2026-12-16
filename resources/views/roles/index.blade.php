@extends('layouts.app')

@section('title', 'الأدوار والصلاحيات - نظام مقارنة العروض')
@section('page_title', 'قسم الصلاحيات والأدوار')

@section('header_actions')
    <button type="button" onclick="openCreateRoleModal()"
            class="inline-flex items-center gap-2 rounded-xl bg-[#c9a76e] px-4 py-2 text-xs font-extrabold text-[#0f0e0c] shadow-xs transition hover:bg-[#b8955b] sm:text-sm">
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
        <div class="rounded-3xl border-b-4 border-[#c9a76e] bg-[#0f0e0c] p-6 text-white shadow-lg">
            <h2 class="text-xl font-extrabold text-[#c9a76e]">الأدوار والصلاحيات (Spatie Permissions)</h2>
            <p class="mt-1 text-sm text-stone-300">
                تحكم في الأدوار الوظيفية وصلاحيات إنشاء التصنيفات، إدارة البنود، إنشاء عروض الأسعار وإقفالها، واعتماد الأسعار.
            </p>
        </div>

        <div class="grid gap-5 md:grid-cols-2">
            @foreach ($roles as $role)
                <div class="flex flex-col justify-between rounded-3xl border border-stone-200 bg-white p-6 shadow-xs">
                    <div>
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <div class="flex items-center gap-2">
                                    <h3 class="text-base font-extrabold text-[#0f0e0c]">{{ $roleLabels[$role->name] ?? $role->name }}</h3>
                                    <span class="rounded-lg bg-[#f7f2e8] px-2 py-0.5 font-mono text-[11px] font-bold text-[#7c5f2e]">{{ $role->name }}</span>
                                </div>
                                <p class="mt-1 text-xs text-stone-400">عدد المستخدمين بهذا الدور: {{ $role->users_count }}</p>
                            </div>

                            <div class="flex items-center gap-1.5">
                                <button type="button" onclick="openEditRoleModal({{ $role->id }})"
                                        class="rounded-xl border border-stone-200 px-3 py-1.5 text-xs font-bold text-[#0f0e0c] transition hover:border-[#c9a76e] hover:bg-[#f7f2e8]">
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
                                <span class="inline-flex items-center rounded-lg bg-[#f7f2e8] px-2.5 py-1 text-xs font-semibold text-[#0f0e0c]">
                                    {{ $permissionLabels[$permission->name] ?? $permission->name }}
                                </span>
                            @empty
                                <span class="text-xs text-stone-400">لا توجد صلاحيات مفعلة لهذا الدور.</span>
                            @endforelse
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- Role Modal -->
    <div id="role-modal" data-modal class="fixed inset-0 z-50 hidden items-center justify-center bg-[#0f0e0c]/70 p-4 backdrop-blur-xs">
        <div class="w-full max-w-lg overflow-hidden rounded-3xl bg-white shadow-2xl">
            <div class="flex items-center justify-between border-b-2 border-[#c9a76e] bg-[#0f0e0c] px-6 py-4 text-white">
                <h3 id="role-modal-title" class="text-base font-bold text-[#c9a76e]">إضافة دور جديد</h3>
                <button type="button" onclick="closeModal('role-modal')" class="rounded-lg p-1 text-stone-300 hover:bg-white/10">✕</button>
            </div>

            <form id="role-form" method="POST" action="{{ route('roles.store') }}" class="space-y-4 p-6">
                @csrf
                <input id="role-method-input" type="hidden" name="_method" value="POST">

                <div>
                    <label class="mb-1.5 block text-xs font-bold text-[#0f0e0c]">اسم الدور (بالإنجليزية مثل: approver) <span class="text-rose-500">*</span></label>
                    <input id="r-name" type="text" name="name" required
                           class="w-full rounded-xl border border-stone-200 px-3.5 py-2.5 font-mono text-sm outline-none focus:border-[#c9a76e]">
                </div>

                <div>
                    <label class="mb-2 block text-xs font-bold text-[#0f0e0c]">الصلاحيات المرتبطة</label>
                    <div class="grid gap-2 sm:grid-cols-2">
                        @foreach ($permissions as $permission)
                            <label class="flex cursor-pointer items-center gap-2.5 rounded-xl border border-stone-200 p-2.5 text-xs font-semibold text-[#0f0e0c] hover:bg-[#f7f2e8]">
                                <input type="checkbox" name="permissions[]" value="{{ $permission->name }}"
                                       class="role-perm-cb h-4 w-4 rounded border-stone-300 text-[#0f0e0c]">
                                <span>{{ $permissionLabels[$permission->name] ?? $permission->name }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2">
                    <button type="button" onclick="closeModal('role-modal')" class="rounded-xl px-4 py-2.5 text-sm font-semibold text-stone-600 hover:bg-stone-100">إلغاء</button>
                    <button type="submit" class="rounded-xl bg-[#c9a76e] px-6 py-2.5 text-sm font-extrabold text-[#0f0e0c] shadow-xs hover:bg-[#b8955b]">حفظ الدور</button>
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
