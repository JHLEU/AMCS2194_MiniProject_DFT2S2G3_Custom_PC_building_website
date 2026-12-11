<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->enum('order_status', [
                'Pending',
                'Paid',
                'Assembling',
                'Testing',
                'Ready to Ship',
                'Shipped',
                'Completed',
                'Cancelled',
            ])->default('Pending')->change();
        });
    }

    public function down(): void
    {
        DB::table('orders')
            ->where('order_status', 'Ready to Ship')
            ->update(['order_status' => 'Testing']);

        Schema::table('orders', function (Blueprint $table) {
            $table->enum('order_status', [
                'Pending',
                'Paid',
                'Assembling',
                'Testing',
                'Shipped',
                'Completed',
                'Cancelled',
            ])->default('Pending')->change();
        });
    }
};
