<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('naskah_gravures', function (Blueprint $table) {
            $table->id();

            // Identitas & Field Carry-Over (Kolom B - K di Book2)
            $table->string('no_job_aw', 50)->nullable()->index();          // Kolom B (non-unique)
            $table->string('article_name', 255)->index();                    // Kolom C
            $table->foreignId('customer_id')->constrained('customers');      // Kolom D
            $table->foreignId('sales_id')->nullable()->constrained('sales')->noActionOnDelete(); // Kolom E
            $table->string('no_mdg', 50)->nullable()->index();             // Kolom F
            $table->integer('color_proses')->default(0);                     // Kolom G
            $table->integer('total_color')->default(0);                      // Kolom H
            $table->string('status_order', 20)->default('NEW');              // Kolom I (NEW / CHANGE)
            $table->string('proses_type', 10)->nullable();                   // Kolom J (BM / BC / BN)
            $table->string('referensi_mdg', 50)->nullable();                 // Kolom K

            // Tahap 1: Proses Artwork (Kolom L - N)
            $table->date('artwork_date_in')->nullable();
            $table->date('artwork_date_out')->nullable();
            $table->integer('artwork_duration_days')->nullable();
            $table->string('artwork_remark', 255)->nullable();

            // Tahap 2: Ringkasan Koreksi (Kolom Y + counter dari naskah_revisions)
            $table->string('koreksi_remark', 255)->nullable();
            $table->integer('revision_count')->default(0);

            // Tahap 3: Black Print / Cromalin (Kolom Z - AB)
            $table->date('bp_date_in')->nullable();
            $table->date('bp_date_out')->nullable();
            $table->integer('bp_duration_days')->nullable();
            $table->string('bp_remark', 255)->nullable();

            // Status & Tracking Integrasi GCM
            $table->text('keterangan')->nullable();                          // Kolom AE
            $table->string('current_status', 50)->default('WAITING')->index();
            $table->boolean('is_cancelled')->default(false);
            $table->timestamp('transferred_to_gcm_at')->nullable();

            // Audit Users (noActionOnDelete wajib untuk SQL Server)
            $table->foreignId('created_by')->nullable()->constrained('users')->noActionOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->noActionOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('naskah_gravures');
    }
};