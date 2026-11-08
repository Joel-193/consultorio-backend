<?php

namespace Database\Seeders;

use App\Enums\AppointmentStatus;
use App\Enums\ScheduleBlockType;
use App\Models\Appointment;
use App\Models\ScheduleBlock;
use App\Models\User;
use App\Services\AgendaService;
use App\Services\ScheduleNotifier;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Seeder;

/**
 * Physician absences, registered after the appointments as the physician would: one over an
 * existing appointment leaves it to reschedule and notifies the secretary.
 */
class AbsenceSeeder extends Seeder
{
    public function __construct(private readonly AgendaService $agenda, private readonly ScheduleNotifier $notifier) {}

    public function run(): void
    {
        $medico = User::where('email', UserSeeder::MEDICO)->firstOrFail();
        $today = CarbonImmutable::today();

        // History: a past meeting (no notification; it is over).
        $this->absence($medico, $today->subDays(10), $today->subDays(10), '15:00', '17:00', 'Reunión en el hospital', notify: false);

        // A short errand over the first upcoming appointment from tomorrow on: it stays to reschedule.
        $target = Appointment::where('estado', AppointmentStatus::Programada)
            ->whereDate('fecha', '>', $today)
            ->orderBy('fecha')->orderBy('hora_inicio')
            ->first();

        if ($target) {
            $start = intdiv($target->startMinutes(), 60) * 60;
            $this->absence($medico, $target->fecha, $target->fecha, AgendaService::formatMinutes($start), AgendaService::formatMinutes(max($start + 60, $target->endMinutes())), 'Compras de insumos');
        }

        // A two-day congress in three weeks.
        $congreso = $today->addWeeks(3)->startOfWeek()->addDays(3);
        $this->absence($medico, $congreso, $congreso->addDay(), null, null, 'Congreso de ginecología');
    }

    private function absence(User $medico, CarbonInterface $desde, CarbonInterface $hasta, ?string $inicio, ?string $fin, string $motivo, bool $notify = true): void
    {
        $block = ScheduleBlock::create([
            'tipo' => ScheduleBlockType::AusenciaMedico,
            'fecha_inicio' => $desde,
            'fecha_fin' => $hasta,
            'hora_inicio' => $inicio,
            'hora_fin' => $fin,
            'motivo' => $motivo,
            'registrado_por' => $medico->id,
        ]);

        if ($notify) {
            $this->notifier->blockSaved($medico, $block, true, $this->agenda->affectedAppointments($block));
        }
    }
}
