<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Lepas Foreign Key lama yang mengarah ke tabel users
        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['sales_id']);
        });

        // 2. Kosongkan sementara agar tidak bentrok dengan FK baru saat migrasi
        DB::table('orders')->update(['sales_id' => null]);

        // 3. Pasang Foreign Key baru yang mengarah ke tabel sales
        Schema::table('orders', function (Blueprint $table) {
            $table->foreign('sales_id')->references('id')->on('sales')->noActionOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['sales_id']);
        });

        DB::table('orders')->update(['sales_id' => null]);

        Schema::table('orders', function (Blueprint $table) {
            $table->foreign('sales_id')->references('id')->on('users')->noActionOnDelete();
        });
    }
};