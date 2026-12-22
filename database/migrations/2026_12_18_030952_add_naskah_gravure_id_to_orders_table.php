<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('naskah_gravure_id')
                ->nullable()
                ->after('id')
                ->constrained('naskah_gravures')
                ->noActionOnDelete();
            $table->index('naskah_gravure_id');

            $table->boolean('is_cylinder_matrix_updated')
                ->default(false)
                ->after('color_proses');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['naskah_gravure_id']);
            $table->dropIndex(['naskah_gravure_id']);
            $table->dropColumn(['naskah_gravure_id', 'is_cylinder_matrix_updated']);
        });
    }
};