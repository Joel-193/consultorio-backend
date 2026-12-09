<?php

namespace App\Http\Requests;

use App\Enums\PregnancyClosureReason;
use App\Enums\PregnancyRisk;
use App\Enums\PregnancyStatus;
use App\Models\Pregnancy;
use App\Services\AgendaService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StorePregnancyRequest extends FormRequest
{
    /**
     * Message shown when the patient already has an ongoing pregnancy.
     */
    public const ONGOING_TAKEN_MESSAGE = 'La paciente ya tiene un embarazo en curso. Ciérrelo primero indicando el motivo: '.PregnancyClosureReason::OPCIONES.'.';

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create', Pregnancy::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'patient_id' => ['required', 'integer', Rule::exists('patients', 'id')->withoutTrashed()],
            ...self::clinicalRules(),
        ];
    }

    /**
     * Rules shared with the update request (where every field is optional).
     *
     * @return array<string, array<mixed>>
     */
    public static function clinicalRules(bool $partial = false): array
    {
        $required = $partial ? ['sometimes', 'required'] : ['required'];

        return [
            'fum' => [...$required, 'date_format:Y-m-d', 'after_or_equal:1900-01-01', 'before_or_equal:today'],
            'estado' => ['sometimes', 'required', Rule::enum(PregnancyStatus::class)],
            'riesgo' => ['sometimes', 'required', Rule::enum(PregnancyRisk::class)],
            'observaciones' => ['nullable', 'string', 'max:5000'],
            ...self::closureRules(),
        ];
    }

    /**
     * Closure fields: required only when an ongoing pregnancy is closed (see validatePregnancy).
     *
     * @return array<string, array<mixed>>
     */
    public static function closureRules(): array
    {
        return [
            'motivo_cierre' => ['nullable', Rule::enum(PregnancyClosureReason::class)],
            'fecha_cierre' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'observaciones_cierre' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * Get the "after" validation callables for the request: only one ongoing
     * pregnancy per patient, consistent closure data and no overlap with the
     * patient's other pregnancies.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['patient_id', 'fum', 'estado', 'motivo_cierre', 'fecha_cierre'])) {
                    return;
                }

                self::validatePregnancy($validator, $this->integer('patient_id'), [
                    'fum' => $this->input('fum'),
                    'estado' => $this->enum('estado', PregnancyStatus::class, PregnancyStatus::EnCurso),
                    'motivo_cierre' => $this->enum('motivo_cierre', PregnancyClosureReason::class),
                    'fecha_cierre' => $this->input('fecha_cierre'),
                    'observaciones_cierre' => $this->input('observaciones_cierre'),
                ], ongoingKey: 'patient_id');
            },
        ];
    }

    /**
     * Validate the pregnancy as it would be saved.
     *
     * @param  array{fum: string, estado: PregnancyStatus, motivo_cierre: ?PregnancyClosureReason, fecha_cierre: ?string, observaciones_cierre: ?string}  $state
     * @param  bool  $closing  Whether an ongoing pregnancy is being closed (reason and date are required).
     */
    public static function validatePregnancy(Validator $validator, int $patientId, array $state, string $ongoingKey, ?Pregnancy $current = null, bool $closing = false): void
    {
        $errors = $validator->errors();

        if ($state['estado'] === PregnancyStatus::EnCurso) {
            if ($state['motivo_cierre'] || $state['fecha_cierre'] || filled($state['observaciones_cierre'])) {
                $errors->add('motivo_cierre', 'Solo un embarazo finalizado tiene datos de cierre.');
            }

            $ongoing = Pregnancy::where('patient_id', $patientId)
                ->when($current, fn ($query) => $query->whereKeyNot($current->id))
                ->where('estado', PregnancyStatus::EnCurso)
                ->first();

            if ($ongoing) {
                $errors->add($ongoingKey, self::ongoingTakenMessage($ongoing));

                return;
            }

            if (self::exceedsMaxWeeks($state['fum'])) {
                $errors->add('fum', self::tooOldMessage());
            }
        } else {
            self::validateClosure($validator, $state, $current, $closing);
        }

        if ($errors->hasAny(['fum', 'fecha_cierre', $ongoingKey])) {
            return;
        }

        $end = Pregnancy::endDateFor($state['fum'], $state['estado'], $state['fecha_cierre']);
        $other = Pregnancy::firstOverlapping($patientId, $state['fum'], $end, $current?->id);

        if ($other) {
            $key = $state['fecha_cierre'] && $other->fum->gt(CarbonImmutable::parse($state['fum'])) ? 'fecha_cierre' : 'fum';
            $errors->add($key, $other->overlapMessage($state['fum']));
        }
    }

    /**
     * Reason, date and notes of a finished pregnancy.
     *
     * @param  array{fum: string, estado: PregnancyStatus, motivo_cierre: ?PregnancyClosureReason, fecha_cierre: ?string, observaciones_cierre: ?string}  $state
     */
    private static function validateClosure(Validator $validator, array $state, ?Pregnancy $current, bool $closing): void
    {
        $errors = $validator->errors();
        $motivo = $state['motivo_cierre'];

        if ($closing && ! $motivo) {
            $errors->add('motivo_cierre', 'Indique el motivo de cierre: '.PregnancyClosureReason::OPCIONES.'.');
        }

        if ($closing && ! $state['fecha_cierre']) {
            $errors->add('fecha_cierre', 'Indique la fecha de cierre (para abandono o traslado, la del último control o cita).');
        }

        if ($motivo === PregnancyClosureReason::Otro && blank($state['observaciones_cierre'])) {
            $errors->add('observaciones_cierre', 'Describa el motivo de cierre.');
        }

        if (! $state['fecha_cierre']) {
            return;
        }

        $fum = CarbonImmutable::parse($state['fum']);
        $fecha = CarbonImmutable::parse($state['fecha_cierre']);
        $lastControl = $current?->prenatalControls()->max('fecha');

        if ($fecha->lt($fum)) {
            $errors->add('fecha_cierre', 'La fecha de cierre no puede ser anterior a la FUM ('.AgendaService::formatDate($fum).').');
        } elseif ($motivo?->endsGestation() && $fecha->gt($fum->addWeeks(Pregnancy::MAX_SEMANAS_GESTACION + 1))) {
            $errors->add('fecha_cierre', 'En esa fecha el embarazo tendría más de '.Pregnancy::MAX_SEMANAS_GESTACION.' semanas.');
        } elseif ($lastControl && $fecha->lt($lastControl)) {
            $errors->add('fecha_cierre', 'Hay controles prenatales posteriores a esa fecha (el último, el '.AgendaService::formatDate(CarbonImmutable::parse($lastControl)).').');
        }
    }

    /**
     * Explain that the ongoing pregnancy has to be closed first, and how old it is.
     */
    public static function ongoingTakenMessage(Pregnancy $ongoing): string
    {
        $semanas = $ongoing->weeksOn();
        $mensaje = self::ONGOING_TAKEN_MESSAGE.' Embarazo en curso: FUM '.AgendaService::formatDate($ongoing->fum).", {$semanas} semanas.";

        return $ongoing->isProbablyAbandoned()
            ? $mensaje.' Lleva más de '.Pregnancy::SEMANAS_SIN_CIERRE.' semanas sin desenlace: probablemente se abandonó.'
            : $mensaje;
    }

    /**
     * Whether a pregnancy with this FUM would already be past the longest plausible gestation.
     */
    public static function exceedsMaxWeeks(string $fum): bool
    {
        return CarbonImmutable::parse($fum)->addWeeks(Pregnancy::MAX_SEMANAS_GESTACION + 1)->lte(today());
    }

    /**
     * Message shown when an ongoing pregnancy would have an impossible gestational age.
     */
    public static function tooOldMessage(): string
    {
        return 'Con esa FUM el embarazo tendría más de '.Pregnancy::MAX_SEMANAS_GESTACION.' semanas. Regístrelo como finalizado.';
    }
}
