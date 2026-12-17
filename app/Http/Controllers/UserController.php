<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->hasRole('super-admin') || $request->user()->can('users.manage'), 403);

        $users = User::with(['roles', 'categories'])
            ->latest()
            ->get();

        $roles = Role::orderBy('id')->get();
        $categories = Category::orderBy('name')->get();

        return view('users.index', [
            'users' => $users,
            'roles' => $roles,
            'categories' => $categories,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasRole('super-admin') || $request->user()->can('users.manage'), 403);

        $request->merge([
            'email' => mb_strtolower(trim((string) $request->input('email', ''))),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'role' => ['required', 'exists:roles,name'],
            'has_all_categories' => ['nullable', 'boolean'],
            'category_permissions' => ['nullable', 'array'],
        ], [
            'name.required' => 'يرجى إدخال اسم المستخدم.',
            'email.required' => 'يرجى إدخال البريد الإلكتروني.',
            'email.unique' => 'البريد الإلكتروني مستخدم مسبقاً.',
            'password.required' => 'يرجى إدخال كلمة المرور.',
            'password.min' => 'كلمة المرور يجب أن تكون 6 أحرف على الأقل.',
        ]);

        $user = User::create([
            'name' => trim($validated['name']),
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'has_all_categories' => (bool) ($validated['has_all_categories'] ?? false),
        ]);

        $user->syncRoles([$validated['role']]);
        $this->syncCategoryPermissions($user, $request->input('category_permissions', []));

        return back()->with('success', "تم إنشاء المستخدم «{$user->name}» بنجاح.");
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        abort_unless($request->user()->hasRole('super-admin') || $request->user()->can('users.manage'), 403);

        $request->merge([
            'email' => mb_strtolower(trim((string) $request->input('email', ''))),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:6'],
            'role' => ['required', 'exists:roles,name'],
            'has_all_categories' => ['nullable', 'boolean'],
            'category_permissions' => ['nullable', 'array'],
        ], [
            'name.required' => 'يرجى إدخال اسم المستخدم.',
            'email.required' => 'يرجى إدخال البريد الإلكتروني.',
            'email.unique' => 'البريد الإلكتروني مستخدم مسبقاً.',
            'password.min' => 'كلمة المرور يجب أن تكون 6 أحرف على الأقل.',
        ]);

        $data = [
            'name' => trim($validated['name']),
            'email' => $validated['email'],
            'has_all_categories' => (bool) ($validated['has_all_categories'] ?? false),
        ];

        if (! empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        $user->update($data);
        $user->syncRoles([$validated['role']]);
        $this->syncCategoryPermissions($user, $request->input('category_permissions', []));

        return back()->with('success', "تم تحديث صلاحيات وبيانات «{$user->name}» بنجاح.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        abort_unless($request->user()->hasRole('super-admin') || $request->user()->can('users.manage'), 403);

        if ($request->user()->id === $user->id) {
            return back()->withErrors(['user' => 'لا يمكنك حذف حسابك الشخصي أثناء تسجيل الدخول.']);
        }

        if ($user->hasRole('super-admin') && User::role('super-admin')->count() <= 1) {
            return back()->withErrors(['user' => 'لا يمكن حذف آخر مدير نظام في التطبيق.']);
        }

        $name = $user->name;
        $user->delete();

        return back()->with('success', "تم حذف المستخدم «{$name}».");
    }

    /**
     * @param  array<int|string, array<string, mixed>>  $categoryPermissions
     */
    private function syncCategoryPermissions(User $user, array $categoryPermissions): void
    {
        if ($user->has_all_categories) {
            $user->categories()->detach();

            return;
        }

        $syncData = [];
        $validCategoryIds = Category::pluck('id')->flip();

        foreach ($categoryPermissions as $categoryId => $perms) {
            $catId = (int) $categoryId;
            if (! $validCategoryIds->has($catId) || ! is_array($perms)) {
                continue;
            }

            $canView = ! empty($perms['can_view']);
            $canManageItems = ! empty($perms['can_manage_items']);
            $canCreateQuotes = ! empty($perms['can_create_quotes']);
            $canLockQuotes = ! empty($perms['can_lock_quotes']);
            $canApprovePrices = ! empty($perms['can_approve_prices']);
            $canViewApprovalsOnly = ! empty($perms['can_view_approvals_only']);

            if ($canViewApprovalsOnly) {
                $syncData[$catId] = [
                    'can_view' => true,
                    'can_manage_items' => false,
                    'can_create_quotes' => false,
                    'can_lock_quotes' => false,
                    'can_approve_prices' => false,
                    'can_view_approvals_only' => true,
                ];
            } elseif ($canView || $canManageItems || $canCreateQuotes || $canLockQuotes || $canApprovePrices) {
                $syncData[$catId] = [
                    'can_view' => $canView || $canManageItems || $canCreateQuotes || $canLockQuotes || $canApprovePrices,
                    'can_manage_items' => $canManageItems,
                    'can_create_quotes' => $canCreateQuotes,
                    'can_lock_quotes' => $canLockQuotes,
                    'can_approve_prices' => $canApprovePrices,
                    'can_view_approvals_only' => false,
                ];
            }
        }

        $user->categories()->sync($syncData);
    }
}
