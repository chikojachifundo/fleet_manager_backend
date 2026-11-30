<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateUserRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return !$this->has('two_factor_enabled')
            || $this->user()->group === 'admins'
            || $this->user()->is($this->route('user'));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => 'required',
            'email' => 'required|email',
            'group' => 'string|required',
            'status' => 'string|required',
            'two_factor_enabled' => ['sometimes', 'boolean'],
        ];
    }
}
