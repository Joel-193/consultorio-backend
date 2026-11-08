<?php

namespace App\Http\Requests;

use App\Models\Appointment;
use App\Models\BusinessHour;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class AvailableSlotsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', BusinessHour::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'date' => ['required', 'date_format:Y-m-d'],
            'ignore_appointment_id' => ['nullable', 'integer', 'exists:appointments,id'],
        ];
    }

    /**
     * Appointment being edited: its own range does not count as taken.
     */
    public function ignoredAppointment(): ?Appointment
    {
        return Appointment::find($this->validated('ignore_appointment_id'));
    }

    public function selectedDate(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->input('date'));
    }
}
