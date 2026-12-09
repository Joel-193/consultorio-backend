<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Indexes for the foreign keys used in joins and filters (M9), and CHECK constraints that
 * keep the database honest even when the application is bypassed (M11).
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->index('consultation_id');
            $table->index('service_id');
        });

        Schema::table('consultations', function (Blueprint $table) {
            $table->index('medico_id');
        });

        Schema::table('appointments', function (Blueprint $table) {
            $table->index('consultation_type_id');
            $table->index('registrado_por');
        });

        Schema::table('schedule_blocks', function (Blueprint $table) {
            $table->index('registrado_por');
        });

        Schema::table('notifications', function (Blueprint $table) {
            $table->index('creado_por');
        });

        Schema::table('cash_closings', function (Blueprint $table) {
            $table->index('cerrado_por');
        });

        DB::statement("CREATE INDEX notifications_embarazo_id_index ON notifications (((datos->>'embarazo_id')::bigint))");

        DB::statement(
            "ALTER TABLE patients ADD CONSTRAINT patients_estado_civil_check CHECK (estado_civil IS NULL OR estado_civil IN ('soltera', 'casada', 'union_libre', 'divorciada', 'viuda'))",
        );
        DB::statement('ALTER TABLE payments ADD CONSTRAINT payments_monto_check CHECK (monto > 0)');
        DB::statement('ALTER TABLE services ADD CONSTRAINT services_precio_check CHECK (precio >= 0)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('ALTER TABLE services DROP CONSTRAINT IF EXISTS services_precio_check');
        DB::statement('ALTER TABLE payments DROP CONSTRAINT IF EXISTS payments_monto_check');
        DB::statement('ALTER TABLE patients DROP CONSTRAINT IF EXISTS patients_estado_civil_check');
        DB::statement('DROP INDEX IF EXISTS notifications_embarazo_id_index');

        Schema::table('cash_closings', fn (Blueprint $table) => $table->dropIndex(['cerrado_por']));
        Schema::table('notifications', fn (Blueprint $table) => $table->dropIndex(['creado_por']));
        Schema::table('schedule_blocks', fn (Blueprint $table) => $table->dropIndex(['registrado_por']));
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropIndex(['registrado_por']);
            $table->dropIndex(['consultation_type_id']);
        });
        Schema::table('consultations', fn (Blueprint $table) => $table->dropIndex(['medico_id']));
        Schema::table('payments', function (Blueprint $table) {
            $table->dropIndex(['service_id']);
            $table->dropIndex(['consultation_id']);
        });
    }
};
