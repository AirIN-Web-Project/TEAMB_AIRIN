<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTechnicianRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('technicians', 'email'),
                Rule::unique('users', 'email'),
            ],
            'province' => ['required', 'string', Rule::exists('regions', 'province')],
            'region_id' => [
                'required',
                'integer',
                Rule::exists('regions', 'id')->where('province', $this->input('province')),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Full name is required.',
            'name.max' => 'The full name may not be greater than 100 characters.',
            'email.required' => 'E-mail is required.',
            'email.email' => 'Enter a valid e-mail address.',
            'email.unique' => 'This e-mail is already in use. Enter a different e-mail.',
            'province.required' => 'Select a province.',
            'province.exists' => 'Select a valid province.',
            'region_id.required' => 'Select an assigned region.',
            'region_id.exists' => 'Select a city or regency in the selected province.',
        ];
    }
}
