<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('naskah_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('naskah_gravure_id')->constrained('naskah_gravures')->cascadeOnDelete();
            $table->integer('revision_no'); // K1, K2, ..., Kn (tidak terbatas)
            $table->date('date_in')->nullable();
            $table->date('date_out')->nullable();
            $table->integer('duration_days')->nullable();
            $table->string('remark', 255)->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->noActionOnDelete();
            $table->timestamps();

            $table->unique(['naskah_gravure_id', 'revision_no']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('naskah_revisions');
    }
};