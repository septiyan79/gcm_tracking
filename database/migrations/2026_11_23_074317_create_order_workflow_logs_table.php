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
        // Tabel Riwayat Tanggal In/Out, Durasi, dan Remark untuk 5 Tahapan Proses
        Schema::create('order_workflow_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->string('stage_type', 50); // BLACK_PRINT, TOOL_LINK, SO_DOCUMENT, MDG, CYLINDER_MAKING
            $table->date('date_in')->nullable();
            $table->date('date_out')->nullable();
            $table->integer('duration_days')->nullable();  // Selisih hari: date_out - date_in
            $table->integer('target_h2_days')->nullable(); // Khusus Cylinder: date_out - target_printing_date
            $table->string('remark', 255)->nullable();
            
            // Gunakan noActionOnDelete()
            $table->foreignId('updated_by')->nullable()->constrained('users')->noActionOnDelete();
            $table->timestamps();
            
            $table->unique(['order_id', 'stage_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_workflow_logs');
    }
};
