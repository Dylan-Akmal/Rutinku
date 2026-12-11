<?php

namespace App\Http\Requests\CheckIns;

use App\Models\CheckIn;
use App\Models\Habit;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Validator;

/**
 * Dipakai langsung untuk membatalkan check-in, dan menjadi dasar SaveCheckInRequest.
 */
class CheckInDateRequest extends FormRequest
{
    protected ?Habit $habit = null;

    protected function prepareForValidation(): void
    {
        // Tanggal berasal dari URL, digabung ke data agar bisa divalidasi seperti input biasa.
        $this->merge(['date' => $this->route('date')]);
    }

    public function authorize(): bool
    {
        // Kepemilikan dan status arsip dicek sebelum validasi.
        $this->habit = Habit::ownedBy($this->user())->findOrFail($this->route('habit'));

        if ($this->habit->isArchived()) {
            throw new HttpResponseException(response()->json([
                'message' => 'Kebiasaan yang diarsipkan tidak bisa dicatat. Pulihkan dulu kebiasaannya.',
            ], 409));
        }

        return true;
    }

    public function rules(): array
    {
        $today = today();

        return [
            'date' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:'.$today->copy()->subDays(CheckIn::BACKFILL_DAYS)->toDateString(),
                'before_or_equal:'.$today->toDateString(),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'date.date_format' => 'Tanggal harus berformat TTTT-BB-HH, misalnya 2026-12-11.',
            'date.after_or_equal' => 'Check-in hanya bisa dicatat untuk hari ini dan '.CheckIn::BACKFILL_DAYS.' hari sebelumnya.',
            'date.before_or_equal' => 'Tidak bisa mencatat check-in untuk tanggal yang akan datang.',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->has('date')) {
                    return;
                }

                if (Carbon::parse($this->input('date'))->lt($this->habit->start_date)) {
                    $validator->errors()->add('date', 'Tanggal ini sebelum kebiasaan dimulai.');
                }
            },
        ];
    }

    public function habit(): Habit
    {
        return $this->habit;
    }

    public function checkDate(): string
    {
        return $this->validated('date');
    }
}