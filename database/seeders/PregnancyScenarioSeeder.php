<?php

namespace Database\Seeders;

use App\Enums\PregnancyClosureReason;
use App\Enums\PregnancyStatus;
use App\Enums\UserRole;
use App\Models\Notification;
use App\Models\Patient;
use App\Models\Pregnancy;
use App\Models\PrenatalControl;
use App\Models\User;
use App\Services\PregnancyNotifier;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

/**
 * Fictitious pregnancy scenarios to see the closure rules and the "pregnancy without
 * closure" notification working in development (log in as medico@consultorio.test).
 * Only DatabaseSeeder calls it in local/testing; it can also be run on its own:
 *
 * php artisan db:seed --class=PregnancyScenarioSeeder
 *
 * Idempotent: it does nothing if the scenarios already exist. Never load real data here.
 */
class PregnancyScenarioSeeder extends Seeder
{
    public const MARCA = 'Escenario de prueba:';

    public function __construct(private readonly PregnancyNotifier $notifier) {}

    public function run(): void
    {
        if (Pregnancy::where('observaciones', 'like', self::MARCA.'%')->exists()) {
            return;
        }

        $candidatas = Patient::doesntHave('pregnancies')->orderBy('id')->get();
        $patients = collect(fake()->randomElements($candidatas->all(), min(5, $candidatas->count())));

        if ($patients->count() < 5) {
            $patients = $patients->concat(Patient::factory(5 - $patients->count())->create());
        }

        [$normal, $antiguo, $parto, $perdida, $abandono] = $patients->all();
        $today = CarbonImmutable::today();

        // 1. Ongoing and recent.
        $this->pregnancy($normal, $today->subWeeks(10), [8], 'embarazo en curso normal');

        // 2. Ongoing for 47 weeks without an outcome: the daily check notifies the physician (unread).
        $this->pregnancy($antiguo, $today->subWeeks(47), [8, 14, 20], 'dejó de venir; sin cierre');
        $this->notifier->notifyPregnanciesWithoutClosure();

        // 3. Closed by birth.
        $this->pregnancy($parto, $today->subWeeks(60), [8, 13, 18, 23, 28, 32, 36, 38], 'cerrado por parto', PregnancyClosureReason::Parto, 39);

        // 4. Closed by a miscarriage and, after it, a new ongoing pregnancy (the legitimate case).
        $this->pregnancy($perdida, $today->subWeeks(30), [8], 'cerrado por aborto espontáneo', PregnancyClosureReason::AbortoEspontaneo, 9);
        $this->pregnancy($perdida, $today->subWeeks(14), [8, 12], 'nuevo embarazo tras la pérdida');

        // 5. Closed by abandonment after the physician read the notification (read).
        $abandoned = $this->pregnancy($abandono, $today->subWeeks(50), [8, 14, 20], 'dejó de asistir; cerrado por abandono');
        $this->notifyAsRead($abandoned, $today->subDays(3));
        $abandoned->update([
            'estado' => PregnancyStatus::Finalizado,
            'motivo_cierre' => PregnancyClosureReason::Abandono,
            'fecha_cierre' => $abandoned->fum->copy()->addWeeks(20),
            'observaciones_cierre' => 'Dejó de asistir después del control de la semana 20. Sin desenlace conocido.',
        ]);
    }

    /**
     * @param  list<int>  $controlWeeks  Weeks of gestation of each prenatal control.
     */
    private function pregnancy(Patient $patient, CarbonImmutable $fum, array $controlWeeks, string $descripcion, ?PregnancyClosureReason $motivo = null, ?int $semanasCierre = null): Pregnancy
    {
        $pregnancy = Pregnancy::factory()->for($patient)->create([
            'fum' => $fum->toDateString(),
            'estado' => $motivo ? PregnancyStatus::Finalizado : PregnancyStatus::EnCurso,
            'motivo_cierre' => $motivo,
            'fecha_cierre' => $motivo ? $fum->addWeeks($semanasCierre)->toDateString() : null,
            'observaciones' => self::MARCA.' '.$descripcion.'.',
        ]);

        foreach ($controlWeeks as $weeks) {
            PrenatalControl::factory()->for($pregnancy)->create(['fecha' => $fum->addWeeks($weeks)->toDateString()]);
        }

        return $pregnancy;
    }

    /**
     * A notification the physician received some days ago and already read.
     */
    private function notifyAsRead(Pregnancy $pregnancy, CarbonImmutable $when): void
    {
        $physicians = User::where('activo', true)->where('rol', UserRole::Medico)->pluck('id')->all();

        if ($physicians === []) {
            return;
        }

        $notification = $this->notifier->notify($pregnancy, $physicians);
        $notification->forceFill(['created_at' => $when, 'updated_at' => $when])->save();
        $notification->recipients()->update(['leida_en' => $when->addHours(2)]);
    }
}
