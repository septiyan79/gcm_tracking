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
        // Tabel Riwayat Skor Transparan (Representasi Kolom AY sampai BF di Excel)
        Schema::create('order_stage_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained('orders')->cascadeOnDelete();
            $table->integer('score_bp')->default(0);          // Kolom AY: SELESAI BP (1/0)
            $table->integer('score_tool_link')->default(0);   // Kolom AZ: PROSES TOOL LINK (1/0)
            $table->integer('score_so')->default(0);          // Kolom BA: PROSES SO (1/0)
            $table->integer('score_mdg')->default(0);         // Kolom BB: MDG (1/0)
            $table->integer('score_cylinder')->default(0);    // Kolom BC: CYLINDER (1/0)
            $table->integer('score_siap_cetak')->default(0);  // Kolom BD: SIAP CETAK (6/0)
            $table->integer('total_score')->default(0);       // Kolom BE: JUMLAH (SUM AY..BD)
            $table->string('calculated_status', 50)->default('WAITING'); // Kolom BF / AV: Status Hasil
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_stage_scores');
    }
};
