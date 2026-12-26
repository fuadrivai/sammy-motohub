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
        Schema::create('branch_sales_targets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('month');
            $table->unsignedInteger('target_units')->default(0);
            $table->decimal('target_revenue', 15, 2)->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['branch_id', 'year', 'month']);
        });

        $now = now();
        $existingAllocations = DB::table('sales_targets')
            ->select('branch_id', 'year', 'month')
            ->selectRaw('SUM(target_units) as target_units')
            ->selectRaw('SUM(target_revenue) as target_revenue')
            ->groupBy('branch_id', 'year', 'month')
            ->get();

        foreach ($existingAllocations as $allocation) {
            DB::table('branch_sales_targets')->insert([
                'branch_id' => $allocation->branch_id,
                'year' => $allocation->year,
                'month' => $allocation->month,
                'target_units' => $allocation->target_units,
                'target_revenue' => $allocation->target_revenue,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('branch_sales_targets');
    }
};
