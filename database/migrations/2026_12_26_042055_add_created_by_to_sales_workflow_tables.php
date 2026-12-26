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
        foreach (['sales_order_documents', 'sales_surveys', 'credit_applications', 'sales_payments', 'sales_deliveries'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->foreignId('created_by_id')->nullable()->constrained('users')->nullOnDelete();
            });
        }

        Schema::table('sales_deliveries', function (Blueprint $table) {
            $table->foreignId('confirmed_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->index(['delivered_at', 'sales_order_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sales_deliveries', function (Blueprint $table) {
            $table->dropIndex(['delivered_at', 'sales_order_id']);
            $table->dropConstrainedForeignId('confirmed_by_id');
        });

        foreach (['sales_deliveries', 'sales_payments', 'credit_applications', 'sales_surveys', 'sales_order_documents'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropConstrainedForeignId('created_by_id');
            });
        }
    }
};
