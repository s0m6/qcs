<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public const PERMISSIONS = [
        'categories.view' => 'عرض التصنيفات',
        'categories.create' => 'إنشاء تصنيف جديد',
        'categories.edit' => 'تعديل التصنيفات',
        'categories.delete' => 'حذف التصنيفات',
        'items.manage' => 'إضافة وتعديل وحذف البنود',
        'quotes.view' => 'عرض أعمدة عروض الأسعار',
        'approvals.view' => 'عرض أعمدة الاعتمادات',
        'quotes.create' => 'إنشاء عروض الأسعار وإدخال الأسعار',
        'quotes.lock' => 'إقفال وفك إقفال عروض الأسعار',
        'prices.approve' => 'اعتماد الأسعار من المقارنة',
        'quotes.compare' => 'مقارنة عروض الأسعار',
        'users.manage' => 'إدارة المستخدمين',
        'roles.manage' => 'إدارة الأدوار والصلاحيات',
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        foreach (array_keys(self::PERMISSIONS) as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        $superAdmin = Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $superAdmin->syncPermissions(array_keys(self::PERMISSIONS));

        $manager = Role::firstOrCreate(['name' => 'procurement-manager', 'guard_name' => 'web']);
        $manager->syncPermissions([
            'categories.view',
            'categories.create',
            'categories.edit',
            'items.manage',
            'quotes.view',
            'approvals.view',
            'quotes.create',
            'quotes.lock',
            'prices.approve',
            'quotes.compare',
        ]);

        $editor = Role::firstOrCreate(['name' => 'quote-editor', 'guard_name' => 'web']);
        $editor->syncPermissions([
            'categories.view',
            'items.manage',
            'quotes.view',
            'approvals.view',
            'quotes.create',
            'quotes.compare',
        ]);

        $viewer = Role::firstOrCreate(['name' => 'viewer', 'guard_name' => 'web']);
        $viewer->syncPermissions([
            'categories.view',
            'quotes.view',
            'approvals.view',
            'quotes.compare',
        ]);

        $approvalsViewer = Role::firstOrCreate(['name' => 'approvals-viewer', 'guard_name' => 'web']);
        $approvalsViewer->syncPermissions([
            'categories.view',
            'approvals.view',
        ]);
    }
}
