<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSparePartCodeRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'code' => ['required', Rule::unique('spare_part_codes', 'code')->ignore($this->route('sparePartCode'))],
            'name' => 'required|string',
            'model' => 'nullable|string|min:3',
            'manufacturer' => 'nullable|string|min:3',
            'description' => 'nullable|string|min:3',
        ];
    }
}
