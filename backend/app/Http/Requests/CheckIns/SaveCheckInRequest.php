<?php

namespace App\Http\Requests\CheckIns;

use App\Models\CheckIn;

class SaveCheckInRequest extends CheckInDateRequest
{
    public function rules(): array
    {
        $rules = parent::rules();

        if ($this->habit->isCountType()) {
            $rules['count'] = ['required', 'integer', 'between:1,'.CheckIn::MAX_COUNT];
        }

        $rules['note'] = ['nullable', 'string', 'max:255'];

        return $rules;
    }

    /**
     * Jenis centang selalu bernilai 1. Catatan hanya diubah jika dikirim.
     */
    public function checkInData(): array
    {
        $data = [
            'count' => $this->habit->isCountType() ? (int) $this->validated('count') : 1,
        ];

        if ($this->has('note')) {
            $data['note'] = $this->validated('note');
        }

        return $data;
    }
}