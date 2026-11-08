<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Catalog of consultation types chosen when booking an appointment, loaded with the
     * initial types so every installation starts with them.
     */
    public function up(): void
    {
        Schema::create('consultation_types', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 100)->unique();
            $table->unsignedSmallInteger('duracion_minutos')->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        DB::statement('ALTER TABLE consultation_types ADD CONSTRAINT consultation_types_duracion_check CHECK (duracion_minutos IS NULL OR (duracion_minutos > 0 AND duracion_minutos % 15 = 0))');

        $now = now();

        DB::table('consultation_types')->insert(array_map(fn (array $type) => [...$type, 'activo' => true, 'created_at' => $now, 'updated_at' => $now], [
            ['nombre' => 'Revisión / control', 'duracion_minutos' => 30],
            ['nombre' => 'Consejería', 'duracion_minutos' => 30],
            ['nombre' => 'Primera consulta', 'duracion_minutos' => 45],
            ['nombre' => 'Procedimiento menor', 'duracion_minutos' => 60],
            ['nombre' => 'Cesárea', 'duracion_minutos' => null],
            ['nombre' => 'Parto natural', 'duracion_minutos' => null],
        ]));
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('consultation_types');
    }
};
