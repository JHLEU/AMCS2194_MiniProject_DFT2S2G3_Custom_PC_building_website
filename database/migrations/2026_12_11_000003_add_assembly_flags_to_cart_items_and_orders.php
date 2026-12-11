<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cart_items', function (Blueprint $table) {
            $table->boolean('is_pc_build')->default(false)->after('quantity');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->boolean('requires_assembly')->default(true)->after('total_cost_amount');
        });
    }

    public function down(): void
    {
        Schema::table('cart_items', function (Blueprint $table) {
            $table->dropColumn('is_pc_build');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('requires_assembly');
        });
    }
};
