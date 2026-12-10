<?php

namespace App\Http\Requests\Habits;

use App\Models\Habit;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveHabitRequest extends FormRequest
{
    private ?Habit $habit = null;

    public function authorize(): bool
    {
        $id = $this->route('habit');

        if ($id !== null) {
            // Cek kepemilikan sebelum validasi: kebiasaan yang tidak ada atau milik orang lain langsung 404.
            $this->habit = Habit::ownedBy($this->user())->findOrFail($id);
        }

        return true;
    }

    public function habit(): ?Habit
    {
        return $this->habit;
    }

    protected function prepareForValidation(): void
    {
        $merge = [];

        if (is_string($this->name)) {
            $merge['name'] = trim($this->name);
        }
        if (is_string($this->unit)) {
            $merge['unit'] = trim($this->unit);
        }
        if (is_string($this->color)) {
            $merge['color'] = strtoupper(trim($this->color));
        }
        if ($this->reminder_time === '') {
            $merge['reminder_time'] = null;
        }

        $this->merge($merge);
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:60',
                Rule::unique('habits', 'name')
                    ->where('user_id', $this->user()->id)
                    ->ignore($this->route('habit')),
            ],
            'emoji' => ['required', 'string', 'max:16'],
            'color' => ['required', 'string', Rule::in(Habit::COLORS)],
            'goal_type' => ['required', Rule::in([Habit::GOAL_CHECK, Habit::GOAL_COUNT])],
            'target_count' => ['exclude_unless:goal_type,count', 'required', 'integer', 'between:2,999'],
            'unit' => ['exclude_unless:goal_type,count', 'required', 'string', 'max:20'],
            'frequency_type' => [
                'required',
                Rule::in([Habit::FREQ_DAILY, Habit::FREQ_WEEKDAYS, Habit::FREQ_TIMES_PER_WEEK]),
            ],
            'days_of_week' => ['exclude_unless:frequency_type,weekdays', 'required', 'array', 'min:1', 'max:6'],
            'days_of_week.*' => ['exclude_unless:frequency_type,weekdays', 'integer', 'distinct', 'between:1,7'],
            'times_per_week' => ['exclude_unless:frequency_type,times_per_week', 'required', 'integer', 'between:1,6'],
            'reminder_time' => ['nullable', 'date_format:H:i'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.unique' => 'Kamu sudah punya kebiasaan dengan nama ini.',
            'days_of_week.max' => 'Pilih paling banyak 6 hari. Untuk setiap hari, gunakan frekuensi setiap hari.',
            'reminder_time.date_format' => 'Jam pengingat harus berformat JJ:MM, misalnya 07:30.',
        ];
    }

    /**
     * Data siap simpan: field yang tidak relevan dengan jenis dan frekuensi dikosongkan.
     */
    public function habitData(): array
    {
        $data = $this->validated();

        if ($data['goal_type'] === Habit::GOAL_CHECK) {
            $data['target_count'] = 1;
            $data['unit'] = null;
        }

        if ($data['frequency_type'] === Habit::FREQ_WEEKDAYS) {
            $days = array_map('intval', $data['days_of_week']);
            sort($days);
            $data['days_of_week'] = $days;
        } else {
            $data['days_of_week'] = null;
        }

        if ($data['frequency_type'] !== Habit::FREQ_TIMES_PER_WEEK) {
            $data['times_per_week'] = null;
        }

        $data['reminder_time'] = $data['reminder_time'] ?? null;

        return $data;
    }
}