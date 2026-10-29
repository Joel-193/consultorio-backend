<?php

namespace App\Http\Requests;

use App\Models\Appointment;
use App\Services\AgendaService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreAppointmentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create', Appointment::class);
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
            'fecha' => ['required', 'date_format:Y-m-d'],
            'hora' => ['required', 'date_format:H:i'],
            'motivo' => ['nullable', 'string', 'max:1000'],
            'observaciones' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * Reject slots outside business hours, on blocked days, in the past or already taken.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(AgendaService $agenda): array
    {
        return [
            function (Validator $validator) use ($agenda): void {
                if ($validator->errors()->hasAny(['fecha', 'hora'])) {
                    return;
                }

                $reason = $agenda->unavailabilityReason(CarbonImmutable::parse($this->input('fecha')), $this->input('hora'));

                if ($reason) {
                    $validator->errors()->add($reason['campo'], $reason['mensaje']);
                }
            },
        ];
    }
}
