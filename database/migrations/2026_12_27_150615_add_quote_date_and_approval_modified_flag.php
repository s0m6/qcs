<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('quotes', function (Blueprint $table): void {
            $table->date('quote_date')->nullable()->after('notes');
        });

        DB::table('quotes')
            ->whereNull('quote_date')
            ->update([
                'quote_date' => DB::raw('DATE(created_at)'),
            ]);

        Schema::table('price_approvals', function (Blueprint $table): void {
            $table->boolean('is_modified')->default(false)->after('total_amount');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('price_approvals', function (Blueprint $table): void {
            $table->dropColumn('is_modified');
        });

        Schema::table('quotes', function (Blueprint $table): void {
            $table->dropColumn('quote_date');
        });
    }
};
