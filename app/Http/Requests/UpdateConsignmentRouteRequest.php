<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class UpdateConsignmentRouteRequest extends StoreConsignmentRouteRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $route = $this->route('consignmentRoute');
        $required = $this->isMethod('PATCH') ? ['sometimes', 'required'] : ['required'];

        return [
            'code' => [...$required, 'string', 'max:255', Rule::unique('consignment_routes', 'code')->ignore($route)],
            'name' => [...$required, 'string', 'max:255', Rule::unique('consignment_routes', 'name')->ignore($route)],
            'mileage' => [...$required, 'numeric', 'between:1,999999.99'],
            'description' => ['nullable', 'string', 'max:255'],
            'status' => ['sometimes', Rule::in(['active', 'inactive', 'banned'])],
        ];
    }
}
