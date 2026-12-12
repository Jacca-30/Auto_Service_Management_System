<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('repair_orders', function (Blueprint $table) {
            $table->enum('status', [
                'pending',
                'accepted',
                'declined',
                'diagnosing',
                'awaiting_approval',
                'in_repair',
                'completed',
                'cancelled',
            ])->default('pending')->change();
        });
    }

    public function down(): void
    {
        DB::table('repair_orders')
            ->where('status', 'cancelled')
            ->update(['status' => 'declined']);

        Schema::table('repair_orders', function (Blueprint $table) {
            $table->enum('status', [
                'pending',
                'accepted',
                'declined',
                'diagnosing',
                'awaiting_approval',
                'in_repair',
                'completed',
            ])->default('pending')->change();
        });
    }
};
