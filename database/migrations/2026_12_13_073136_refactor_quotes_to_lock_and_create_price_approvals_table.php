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
        Schema::table('quotes', function (Blueprint $table): void {
            $table->renameColumn('approved_at', 'locked_at');
            $table->renameColumn('approval_notes', 'lock_notes');
            $table->renameColumn('approved_by', 'locked_by');
            $table->unsignedInteger('sort_order')->default(0)->after('notes');
        });

        Schema::table('quotes', function (Blueprint $table): void {
            $table->string('status', 20)->default('open')->change();
        });

        DB::table('quotes')->where('status', 'approved')->update(['status' => 'locked']);
        DB::table('quotes')->where('status', 'draft')->update(['status' => 'open']);

        $quotesByCategory = DB::table('quotes')
            ->select('id', 'category_id')
            ->orderBy('category_id')
            ->orderBy('id')
            ->get()
            ->groupBy('category_id');

        foreach ($quotesByCategory as $rows) {
            foreach ($rows as $index => $row) {
                DB::table('quotes')
                    ->where('id', $row->id)
                    ->update(['sort_order' => $index + 1]);
            }
        }

        Schema::table('category_user', function (Blueprint $table): void {
            $table->renameColumn('can_approve_quotes', 'can_lock_quotes');
        });

        Schema::table('category_user', function (Blueprint $table): void {
            $table->boolean('can_approve_prices')->default(false)->after('can_lock_quotes');
        });

        DB::table('category_user')->update([
            'can_approve_prices' => DB::raw('can_lock_quotes'),
        ]);

        $now = now();
        $oldPermId = DB::table('permissions')
            ->where('name', 'quotes.approve')
            ->where('guard_name', 'web')
            ->value('id');

        if ($oldPermId) {
            DB::table('permissions')
                ->where('id', $oldPermId)
                ->update(['name' => 'quotes.lock', 'updated_at' => $now]);

            $priceApproveId = DB::table('permissions')
                ->where('name', 'prices.approve')
                ->where('guard_name', 'web')
                ->value('id');

            if (! $priceApproveId) {
                $priceApproveId = DB::table('permissions')->insertGetId([
                    'name' => 'prices.approve',
                    'guard_name' => 'web',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $roleIds = DB::table('role_has_permissions')
                ->where('permission_id', $oldPermId)
                ->pluck('role_id');

            foreach ($roleIds as $roleId) {
                $exists = DB::table('role_has_permissions')
                    ->where('permission_id', $priceApproveId)
                    ->where('role_id', $roleId)
                    ->exists();

                if (! $exists) {
                    DB::table('role_has_permissions')->insert([
                        'permission_id' => $priceApproveId,
                        'role_id' => $roleId,
                    ]);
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
        $lockPermId = DB::table('permissions')
            ->where('name', 'quotes.lock')
            ->where('guard_name', 'web')
            ->value('id');

        if ($lockPermId) {
            DB::table('permissions')
                ->where('id', $lockPermId)
                ->update(['name' => 'quotes.approve', 'updated_at' => now()]);

            DB::table('permissions')
                ->where('name', 'prices.approve')
                ->where('guard_name', 'web')
                ->delete();

            app()[PermissionRegistrar::class]->forgetCachedPermissions();
        }

        Schema::table('category_user', function (Blueprint $table): void {
            $table->dropColumn('can_approve_prices');
            $table->renameColumn('can_lock_quotes', 'can_approve_quotes');
        });

        DB::table('quotes')->where('status', 'locked')->update(['status' => 'approved']);
        DB::table('quotes')->where('status', 'open')->update(['status' => 'draft']);

        Schema::table('quotes', function (Blueprint $table): void {
            $table->string('status', 20)->default('draft')->change();
            $table->dropColumn('sort_order');
            $table->renameColumn('locked_at', 'approved_at');
            $table->renameColumn('lock_notes', 'approval_notes');
            $table->renameColumn('locked_by', 'approved_by');
        });
    }
};
