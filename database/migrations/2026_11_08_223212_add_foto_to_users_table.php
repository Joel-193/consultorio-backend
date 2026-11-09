<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Optional profile photo, stored as a data URI (the SPA shrinks it to 256×256 before uploading).
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->text('foto')->nullable()->after('activo');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('foto');
        });
    }
};
