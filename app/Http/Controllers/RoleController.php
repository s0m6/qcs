<?php

namespace App\Http\Controllers;

use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleController extends Controller
{
    public const ROLE_LABELS = [
        'super-admin' => 'مدير النظام (كامل الصلاحيات)',
        'procurement-manager' => 'مدير المشتريات واعتماد الأسعار',
        'quote-editor' => 'مدخل عروض الأسعار',
        'viewer' => 'مطلع فقط',
        'approvals-viewer' => 'مطلع على الاعتمادات فقط',
    ];

    public function index(Request $request): View
    {
        abort_unless($request->user()->hasRole('super-admin') || $request->user()->can('roles.manage'), 403);

        $roles = Role::with('permissions')
            ->withCount('users')
            ->orderBy('id')
            ->get();

        $permissions = Permission::orderBy('id')->get();

        return view('roles.index', [
            'roles' => $roles,
            'permissions' => $permissions,
            'permissionLabels' => RolesAndPermissionsSeeder::PERMISSIONS,
            'roleLabels' => self::ROLE_LABELS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasRole('super-admin') || $request->user()->can('roles.manage'), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:64', 'alpha_dash', 'unique:roles,name'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['exists:permissions,name'],
        ], [
            'name.required' => 'يرجى إدخال اسم الدور (بالأحرف الإنجليزية أو الشرطات).',
            'name.alpha_dash' => 'اسم الدور يجب أن يحتوي على أحرف إنجليزية وأرقام أو شرطات فقط (مثال: category-reviewer).',
            'name.unique' => 'هذا الدور موجود مسبقاً.',
        ]);

        $role = Role::create([
            'name' => $validated['name'],
            'guard_name' => 'web',
        ]);

        $role->syncPermissions($validated['permissions'] ?? []);
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        return back()->with('success', "تم إنشاء الدور «{$role->name}» بنجاح.");
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        abort_unless($request->user()->hasRole('super-admin') || $request->user()->can('roles.manage'), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:64', 'alpha_dash', Rule::unique('roles', 'name')->ignore($role->id)],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['exists:permissions,name'],
        ]);

        if ($role->name === 'super-admin') {
            $role->syncPermissions(array_keys(RolesAndPermissionsSeeder::PERMISSIONS));
            app()[PermissionRegistrar::class]->forgetCachedPermissions();

            return back()->with('success', 'تم تحديث صلاحيات دور مدير النظام (مفعلة بالكامل دائماً).');
        }

        $role->update(['name' => $validated['name']]);
        $role->syncPermissions($validated['permissions'] ?? []);
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        return back()->with('success', "تم تحديث صلاحيات الدور «{$role->name}» بنجاح.");
    }

    public function destroy(Request $request, Role $role): RedirectResponse
    {
        abort_unless($request->user()->hasRole('super-admin') || $request->user()->can('roles.manage'), 403);

        if ($role->name === 'super-admin') {
            return back()->withErrors(['role' => 'لا يمكن حذف دور مدير النظام الأساسي.']);
        }

        if ($role->users()->count() > 0) {
            return back()->withErrors(['role' => 'لا يمكن حذف دور مرتبط بمستخدمين حاليين، يرجى تغيير أدوارهم أولاً.']);
        }

        $name = $role->name;
        $role->delete();
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        return back()->with('success', "تم حذف الدور «{$name}».");
    }
}
