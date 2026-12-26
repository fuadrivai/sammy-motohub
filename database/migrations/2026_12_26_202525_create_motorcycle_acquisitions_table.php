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
        Schema::create('motorcycle_acquisitions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('motorcycle_id')->constrained()->cascadeOnDelete();
            $table->string('acquisition_type', 20);
            $table->date('acquired_at');
            $table->decimal('purchase_cost', 15, 2)->nullable();
            $table->string('condition', 10);
            $table->foreignId('location_id')->nullable()->constrained()->nullOnDelete();
            $table->string('seller_name')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['motorcycle_id', 'acquired_at']);
        });

        DB::table('motorcycles')
            ->select([
                'id',
                'arrival_date',
                'purchase_cost',
                'condition',
                'current_location_id',
                'created_at',
                'updated_at',
            ])
            ->orderBy('id')
            ->chunkById(500, function ($motorcycles): void {
                $acquisitions = $motorcycles->map(fn (object $motorcycle): array => [
                    'motorcycle_id' => $motorcycle->id,
                    'acquisition_type' => 'initial',
                    'acquired_at' => $motorcycle->arrival_date ?? substr($motorcycle->created_at, 0, 10),
                    'purchase_cost' => $motorcycle->purchase_cost,
                    'condition' => $motorcycle->condition,
                    'location_id' => $motorcycle->current_location_id,
                    'created_at' => $motorcycle->created_at,
                    'updated_at' => $motorcycle->updated_at,
                ])->all();

                DB::table('motorcycle_acquisitions')->insert($acquisitions);
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('motorcycle_acquisitions');
    }
};
