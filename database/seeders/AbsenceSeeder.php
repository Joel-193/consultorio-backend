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

        // History (no notification; it is over): a meeting, a personal errand, a two-day course and a short leave.
        $this->absence($medico, $today->subDays(10), $today->subDays(10), '15:00', '17:00', 'Reunión en el hospital', notify: false);
        $this->absence($medico, $this->workday($today->subDays(24)), $this->workday($today->subDays(24)), '09:00', '11:00', 'Trámite personal', notify: false);
        $curso = $this->workday($today->subDays(52));
        $this->absence($medico, $curso, $curso->addDay(), null, null, 'Curso de actualización en ecografía', notify: false);
        $this->absence($medico, $this->workday($today->subDays(80)), $this->workday($today->subDays(80)), '15:00', '19:00', 'Permiso personal', notify: false);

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

    /**
     * The day itself from Monday to Thursday, or the Monday after (a two-day absence then fits in the week).
     */
    private function workday(CarbonImmutable $day): CarbonImmutable
    {
        return $day->dayOfWeekIso <= 4 ? $day : $day->next(CarbonInterface::MONDAY);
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
