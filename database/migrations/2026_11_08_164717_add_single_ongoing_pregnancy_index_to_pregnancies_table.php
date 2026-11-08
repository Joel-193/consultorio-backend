<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * A patient can have only one ongoing pregnancy. The partial unique index also
 * stops two simultaneous requests from registering two of them.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::statement("CREATE UNIQUE INDEX pregnancies_patient_en_curso_unique ON pregnancies (patient_id) WHERE estado = 'en_curso' AND deleted_at IS NULL");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS pregnancies_patient_en_curso_unique');
    }
};
