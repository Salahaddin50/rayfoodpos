<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CashbackRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'             => [
                'required',
                'string',
                'max:190',
                Rule::unique('cashbacks', 'name')->ignore($this->route('cashback.id')),
            ],
            'description'      => ['nullable', 'string'],
            'cashback_percent'  => ['required', 'numeric', 'min:0', 'max:100'],
            'min_redeem_amount' => ['nullable', 'numeric', 'min:0'],
            'status'           => ['required', 'numeric', 'max:24'],
            'start_date'       => ['nullable', 'string', 'max:190'],
            'end_date'         => ['nullable', 'string', 'max:190'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $start = request('start_date');
            $end = request('end_date');
            if ($start && $start !== 'null' && $end && $end !== 'null') {
                if (strtotime($end) < strtotime($start)) {
                    $validator->errors()->add('end_date', "End date can't be older than Start date.");
                }
            }
        });
    }
}
