<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AppBannerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $imageRule = $this->route('appBanner')
            ? ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096']
            : ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'];

        return [
            'title' => ['required', 'string', 'max:190'],
            'link' => ['nullable', 'string', 'max:500'],
            'sort' => ['nullable', 'integer', 'min:0'],
            'status' => ['required', 'integer'],
            'image' => $imageRule,
        ];
    }
}
