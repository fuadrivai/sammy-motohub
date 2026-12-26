<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('motorcycles', function (Blueprint $table) {
            $table->id();
            $table->string('stock_code')->unique();
            $table->foreignId('motorcycle_model_id')->constrained()->restrictOnDelete();
            $table->string('engine_number')->unique();
            $table->string('chassis_number')->unique();
            $table->unsignedSmallInteger('production_year')->nullable();
            $table->string('condition', 10);
            $table->string('color')->nullable();
            $table->foreignId('current_location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->string('stock_status', 30)->default('available');
            $table->decimal('purchase_cost', 15, 2)->nullable();
            $table->decimal('selling_price', 15, 2)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('motorcycles');
    }
};
