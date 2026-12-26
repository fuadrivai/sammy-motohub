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
        Schema::table('motorcycles', function (Blueprint $table) {
            Schema::table('motorcycles', function (Blueprint $table) {
                $table->foreignId('motorcycle_variant_id')->nullable()->after('motorcycle_model_id')->constrained('motorcycle_variants')->nullOnDelete();
                $table->foreignId('motorcycle_color_id')->nullable()->after('motorcycle_variant_id')->constrained('motorcycle_colors')->nullOnDelete();
            });
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('motorcycles', function (Blueprint $table) {
            Schema::table('motorcycles', function (Blueprint $table) {
                $table->dropConstrainedForeignId('motorcycle_color_id');
                $table->dropConstrainedForeignId('motorcycle_variant_id');
            });
        });
    }
};
