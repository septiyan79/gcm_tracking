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
        // Tabel Utama Transaksi Order GCM Printing
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('no_order', 50)->nullable()->index();         // Kolom F: No. Order (SPK)
            $table->string('article_name', 255)->index();                 // Kolom B: Article (Nama Produk)
            $table->foreignId('customer_id')->constrained('customers');  // Kolom C: Customer
            
            // Ubah nullOnDelete() menjadi noActionOnDelete() khusus SQL Server
            $table->foreignId('sales_id')->nullable()->constrained('users')->noActionOnDelete();
            
            // Pelurusan Kolom E vs H
            $table->string('no_register_mdg', 50)->nullable();           // Kolom E: No. Register MDG
            $table->string('kode_profil_gravure', 50)->nullable();       // Kolom H: Profil Gravure (G-00A)
            
            // Atribut Order
            $table->string('status_order', 20)->default('NEW');          // Kolom G: Status Order (NEW / CHANGE)
            $table->string('acc_type', 20)->nullable();                  // Kolom I: ACC (SLS / CUST / GRV)
            
            // Spesifikasi Teknis Silinder & Mesin
            $table->decimal('lebar_material', 10, 2)->nullable();        // Kolom J: Lebar Material (mm)
            $table->decimal('width', 10, 2)->nullable();                 // Kolom K: WIDTH (mm)
            $table->decimal('circum', 10, 2)->nullable();                // Kolom L: CIRCUM (Keliling silinder mm)
            $table->decimal('pitch', 10, 2)->nullable();                 // Kolom M: PITCH (Panjang potong mm)
            $table->integer('total_color')->default(0);                  // Kolom N: Total Color
            $table->integer('color_proses')->default(0);                 // Kolom O: Silinder yang wajib dibuat
            
            // Rencana Cetak & Catatan
            $table->date('target_printing_date')->nullable()->index();   // Kolom Y: Tanggal Printing
            $table->text('notes')->nullable();                           // Kolom Z: KET
            
            // Status & Scoring Cache (Hasil Kalkulasi AY-BF)
            $table->integer('total_score')->default(0);                  // Kolom BE: Akumulasi Skor
            $table->string('current_status', 50)->default('WAITING')->index(); // Kolom AV / BF: Status Proses
            
            // Ubah nullOnDelete() menjadi noActionOnDelete()
            $table->foreignId('created_by')->nullable()->constrained('users')->noActionOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
