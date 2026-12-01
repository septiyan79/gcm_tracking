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
        // Tabel Matrix Silinder 1 s/d 9 (Kolom P sampai X di Excel)
        Schema::create('order_cylinders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->tinyInteger('color_index');          // Nomor silinder: 1 sampai 9
            $table->boolean('is_processed')->default(false); // 1 = Dibuat/proses baru, 0 = Pakai lama
            $table->string('color_name', 50)->nullable(); // Nama warna (Cyan, Magenta, Gold, White, dll)
            $table->timestamps();
            
            $table->unique(['order_id', 'color_index']); // Satu entri per nomor silinder per order
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_cylinders');
    }
};
