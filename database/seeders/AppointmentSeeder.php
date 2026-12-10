<?php

namespace Database\Seeders;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\BusinessHour;
use App\Models\Consultation;
use App\Models\ConsultationType;
use App\Models\Patient;
use App\Models\ScheduleBlock;
use App\Models\User;
use App\Services\AgendaService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Seeder;

/**
 * Appointments as the secretary would book them: inside the shifts, outside closures and
 * without overlaps, on the 15 minute grid. Past ones were attended (with consultation;
 * PaymentSeeder charges them), missed or cancelled; today's and future ones are scheduled.
 */
class AppointmentSeeder extends Seeder
{
    /** Fictitious diagnoses: text, ICD-10 code and treatment. */
    private const array DIAGNOSTICOS = [
        ['Examen ginecológico de rutina sin hallazgos anormales', 'Z01.4', 'Ninguno.'],
        ['Supervisión de embarazo normal', 'Z34.0', 'Ácido fólico 1 mg cada día.'],
        ['Vaginitis aguda', 'N76.0', 'Clotrimazol óvulos por 6 noches.'],
        ['Dismenorrea primaria', 'N94.6', 'Ibuprofeno 400 mg cada 8 horas por 3 días.'],
        ['Infección de vías urinarias', 'N39.0', 'Nitrofurantoína 100 mg cada 12 horas por 5 días.'],
        ['Consejería anticonceptiva', 'Z30.0', 'Inicio de anticonceptivo oral combinado.'],
    ];

    /** @var Collection<int, ConsultationType> */
    private Collection $types;

    /** @var array<string, list<array{0: int, 1: int}>> Ranges taken on past days, by date. */
    private array $pastTaken = [];

    public function __construct(private readonly AgendaService $agenda) {}

    public function run(): void
    {
        $medico = User::where('email', UserSeeder::MEDICO)->firstOrFail();
        $secretaria = User::where('email', UserSeeder::SECRETARIA)->firstOrFail();
        $this->types = ConsultationType::active()->whereNotNull('duracion_minutos')->get()->keyBy('nombre');
        $patients = Patient::all();

        foreach ($patients as $i => $patient) {
            // History: a first visit and, for most, a follow-up.
            foreach ($i % 3 === 0 ? [1] : [1, 2] as $visit) {
                $this->pastAppointment($patient, $visit, $medico, $secretaria);
            }
        }

        // Today's appointments that already started and still wait for the physician to mark them
        // attended (with a consultation) or no-show.
        foreach (fake()->randomElements($patients->all(), min(2, $patients->count())) as $patient) {
            $this->startedTodayAppointment($patient, $secretaria);
        }

        // Today, only in the time still ahead (if the clinic attends today).
        foreach (fake()->randomElements($patients->all(), min(4, $patients->count())) as $patient) {
            $this->upcomingAppointment($patient, $secretaria, CarbonImmutable::today(), CarbonImmutable::today());
        }

        // Next three weeks: one scheduled appointment per patient.
        foreach ($patients as $patient) {
            $this->upcomingAppointment($patient, $secretaria, CarbonImmutable::today()->addDay(), CarbonImmutable::today()->addDays(21));
        }

        // A couple of future appointments were cancelled: they free their range again.
        $futuras = Appointment::where('estado', AppointmentStatus::Programada)->whereDate('fecha', '>', today())
            ->orderBy('fecha')->orderBy('hora_inicio')->get();
        collect(fake()->randomElements($futuras->all(), min(2, $futuras->count())))
            ->each(fn (Appointment $appointment) => $appointment->update(['estado' => AppointmentStatus::Cancelada, 'observaciones' => 'Cancelada por la paciente.']));
    }

    private function pastAppointment(Patient $patient, int $visit, User $medico, User $secretaria): void
    {
        $type = $visit === 1 ? $this->types['Primera consulta'] : fake()->randomElement($this->types->except('Primera consulta')->all());
        $slot = $this->pastSlot($type->duracion_minutos);

        if ($slot === null) {
            return;
        }

        [$fecha, $inicio, $fin] = $slot;
        $outcome = fake()->randomElement([...array_fill(0, 15, AppointmentStatus::Atendida), AppointmentStatus::NoAsistio, AppointmentStatus::NoAsistio, AppointmentStatus::Cancelada]);

        $appointment = Appointment::create([
            'patient_id' => $patient->id,
            'registrado_por' => $secretaria->id,
            'consultation_type_id' => $type->id,
            'fecha' => $fecha,
            'hora_inicio' => $inicio,
            'hora_fin' => $fin,
            'motivo' => $visit === 1 ? 'Primera consulta ginecológica' : fake()->randomElement(['Control', 'Revisión de exámenes', 'Control prenatal', 'Dolor pélvico']),
            'estado' => $outcome,
            'observaciones' => $outcome === AppointmentStatus::Cancelada ? 'La paciente avisó que no podía asistir.' : null,
        ]);

        if ($outcome !== AppointmentStatus::Atendida) {
            return;
        }

        [$diagnostico, $cie10, $tratamiento] = fake()->randomElement(self::DIAGNOSTICOS);

        Consultation::factory()->for($patient)->create([
            'appointment_id' => $appointment->id,
            'medico_id' => $medico->id,
            'fecha' => $fecha,
            'motivo' => $appointment->motivo,
            'examen_fisico' => fake()->randomElement([
                'Abdomen blando, depresible, no doloroso. Especuloscopia sin alteraciones.',
                'PA 110/70, FC 76. Mamas sin nódulos palpables. Genitales externos normales.',
                'Útero en anteversoflexión, tamaño normal. Anexos no palpables.',
                'Leucorrea blanquecina, sin mal olor. Cérvix sin lesiones visibles.',
            ]),
            'diagnostico' => $diagnostico,
            'cie10' => $cie10,
            'tratamiento' => $tratamiento,
            'indicaciones' => fake()->randomElement(['Control en un mes.', 'Traer resultados de laboratorio en la próxima cita.', 'Acudir por emergencia si presenta sangrado abundante.', 'Control en tres meses.']),
        ]);
    }

    /**
     * Pick a free range on a working day of the last two months.
     *
     * @return array{0: string, 1: string, 2: string}|null
     */
    private function pastSlot(int $duration): ?array
    {
        for ($try = 0; $try < 50; $try++) {
            $fecha = CarbonImmutable::today()->subDays(fake()->numberBetween(1, 60));
            $closed = ScheduleBlock::overlappingDates($fecha, $fecha)->whereNull('hora_inicio')->exists();
            $shifts = BusinessHour::forDate($fecha);

            if ($closed || $shifts->isEmpty()) {
                continue;
            }

            $shift = fake()->randomElement($shifts->all());
            $starts = range(AgendaService::toMinutes($shift->hora_inicio), AgendaService::toMinutes($shift->hora_fin) - $duration, AgendaService::PASO_MINUTOS);
            $start = fake()->randomElement($starts);
            $end = $start + $duration;
            $key = $fecha->toDateString();
            $taken = collect($this->pastTaken[$key] ?? [])->contains(fn (array $range) => $start < $range[1] && $range[0] < $end);

            if (! $taken) {
                $this->pastTaken[$key][] = [$start, $end];

                return [$key, AgendaService::formatMinutes($start), AgendaService::formatMinutes($end)];
            }
        }

        return null;
    }

    /**
     * Book a scheduled appointment today that already started (if the clinic attends today
     * and some time of a shift is past), as the physician finds it when the patient arrives.
     */
    private function startedTodayAppointment(Patient $patient, User $secretaria): void
    {
        $today = CarbonImmutable::today();
        $now = CarbonImmutable::now();
        $nowMinutes = $now->hour * 60 + $now->minute;
        $duration = $this->agenda->appointmentDuration();

        // Days with any closure or absence are skipped: those appointments would be to reschedule.
        if ($this->agenda->closedDayReason($today) !== null || ScheduleBlock::overlappingDates($today, $today)->exists()) {
            return;
        }

        $taken = Appointment::whereDate('fecha', $today)->where('estado', AppointmentStatus::Programada)->get()
            ->map(fn (Appointment $appointment) => [$appointment->startMinutes(), $appointment->endMinutes()]);

        $starts = BusinessHour::forDate($today)
            ->flatMap(fn (BusinessHour $shift) => range(
                AgendaService::toMinutes($shift->hora_inicio),
                AgendaService::toMinutes($shift->hora_fin) - $duration,
                AgendaService::PASO_MINUTOS,
            ))
            ->filter(fn (int $start) => $start < $nowMinutes
                && ! $taken->contains(fn (array $range) => $start < $range[1] && $range[0] < $start + $duration))
            ->values();

        if ($starts->isEmpty()) {
            return;
        }

        $start = fake()->randomElement($starts->all());

        Appointment::create([
            'patient_id' => $patient->id,
            'registrado_por' => $secretaria->id,
            'consultation_type_id' => null,
            'fecha' => $today->toDateString(),
            'hora_inicio' => AgendaService::formatMinutes($start),
            'hora_fin' => AgendaService::formatMinutes($start + $duration),
            'motivo' => 'Control',
            'estado' => AppointmentStatus::Programada,
        ]);
    }

    /**
     * Book the first suitable free range between two dates, using the same free ranges the
     * appointment form offers. Some appointments have no type (30 minutes by default).
     */
    private function upcomingAppointment(Patient $patient, User $secretaria, CarbonImmutable $from, CarbonImmutable $to): void
    {
        $type = fake()->boolean(85) ? fake()->randomElement($this->types->all()) : null;
        $duration = $type?->duracion_minutos ?? $this->agenda->appointmentDuration();

        for ($try = 0; $try < 30; $try++) {
            $fecha = $from->addDays(fake()->numberBetween(0, $from->diffInDays($to)));
            $starts = collect($this->agenda->freeIntervals($fecha))
                ->flatMap(fn (array $interval) => $duration <= $interval[1] - $interval[0]
                    ? range($interval[0], $interval[1] - $duration, AgendaService::PASO_MINUTOS)
                    : [])
                ->all();

            if ($starts === []) {
                continue;
            }

            $start = fake()->randomElement($starts);

            Appointment::create([
                'patient_id' => $patient->id,
                'registrado_por' => $secretaria->id,
                'consultation_type_id' => $type?->id,
                'fecha' => $fecha->toDateString(),
                'hora_inicio' => AgendaService::formatMinutes($start),
                'hora_fin' => AgendaService::formatMinutes($start + $duration),
                'motivo' => fake()->optional(0.7)->randomElement(['Control', 'Control prenatal', 'Ecografía', 'Resultados de laboratorio']),
                'estado' => AppointmentStatus::Programada,
            ]);

            return;
        }
    }
}
