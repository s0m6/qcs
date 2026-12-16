<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('category_user', function (Blueprint $table): void {
            $table->boolean('can_view_approvals_only')->default(false)->after('can_approve_prices');
        });

        $now = now();
        $categoriesViewId = DB::table('permissions')
            ->where('name', 'categories.view')
            ->where('guard_name', 'web')
            ->value('id');

        if ($categoriesViewId) {
            foreach (['quotes.view', 'approvals.view'] as $permName) {
                $permId = DB::table('permissions')
                    ->where('name', $permName)
                    ->where('guard_name', 'web')
                    ->value('id');

                if (! $permId) {
                    $permId = DB::table('permissions')->insertGetId([
                        'name' => $permName,
                        'guard_name' => 'web',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }

                $roleIds = DB::table('role_has_permissions')
                    ->where('permission_id', $categoriesViewId)
                    ->pluck('role_id');

                foreach ($roleIds as $roleId) {
                    $exists = DB::table('role_has_permissions')
                        ->where('permission_id', $permId)
                        ->where('role_id', $roleId)
                        ->exists();

                    if (! $exists) {
                        DB::table('role_has_permissions')->insert([
                            'permission_id' => $permId,
                            'role_id' => $roleId,
                        ]);
                    }
                }
            }

            app()[PermissionRegistrar::class]->forgetCachedPermissions();
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('permissions')
            ->whereIn('name', ['quotes.view', 'approvals.view'])
            ->where('guard_name', 'web')
            ->delete();

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        Schema::table('category_user', function (Blueprint $table): void {
            $table->dropColumn('can_view_approvals_only');
        });
    }
};
