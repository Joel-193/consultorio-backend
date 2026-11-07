<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Persistent notifications about schedule changes that leave appointments to reschedule.
 * One row per notification plus one row per recipient, so each user keeps its own read state.
 * Not Laravel's database notification channel: `notifications` has its own columns here.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->string('tipo', 30);
            $table->string('titulo');
            $table->text('mensaje');
            $table->foreignId('creado_por')->constrained('users')->restrictOnDelete();
            $table->jsonb('datos');
            $table->timestamps();

            $table->index('created_at');
        });

        DB::statement("ALTER TABLE notifications ADD CONSTRAINT notifications_tipo_check CHECK (tipo IN ('turno_editado', 'turno_eliminado', 'bloqueo_creado', 'bloqueo_editado'))");

        Schema::create('notification_recipients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('notification_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->timestamp('leida_en')->nullable();

            $table->unique(['notification_id', 'user_id']);
            $table->index(['user_id', 'leida_en']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notification_recipients');
        Schema::dropIfExists('notifications');
    }
};
