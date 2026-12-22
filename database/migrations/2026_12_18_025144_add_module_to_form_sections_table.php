<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('form_sections', function (Blueprint $table) {
            $table->string('module', 30)->default('GCM')->after('section_code')->index();
        });
    }

    public function down(): void
    {
        Schema::table('form_sections', function (Blueprint $table) {
            $table->dropIndex(['module']);
            $table->dropColumn('module');
        });
    }
};