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
        // Tabel Master 7 Seksi Input Form
        Schema::create('form_sections', function (Blueprint $table) {
            $table->string('section_code', 50)->primary(); // ORDER_INFO, CYLINDER_SPECS, dll.
            $table->string('section_name', 100);
            $table->string('description', 255)->nullable();
            $table->integer('sort_order')->default(1);
            $table->timestamps();
        });
        // Tabel Hak Akses per User terhadap tiap Seksi Form
        Schema::create('user_section_permissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('section_code', 50);
            $table->foreign('section_code')->references('section_code')->on('form_sections')->cascadeOnDelete();
            $table->boolean('can_view')->default(true);  // 1 = Boleh Lihat
            $table->boolean('can_edit')->default(false); // 1 = Boleh Input/Simpan, 0 = Read Only
            $table->unique(['user_id', 'section_code']); // Cegah duplikasi aturan
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_section_permissions');
        Schema::dropIfExists('form_sections');
    }
};
