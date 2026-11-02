<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreIssueCategoryRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     * Authorization is already enforced by the 'admin' route middleware.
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
            'name'             => ['required', 'string', 'max:100', 'unique:issue_categories,name'],
            'default_priority' => ['required', 'in:low,medium,high,urgent'],
            'target_hours'     => ['required', 'integer', 'min:1'],
            'description'      => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Get custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required'             => 'Category name is required.',
            'name.unique'               => 'Category name is already in use. Please use a different name.',
            'default_priority.required' => 'Priority is required.',
            'default_priority.in'       => 'Priority is required.',
            'target_hours.required'     => 'Target time must be greater than 0 hours.',
            'target_hours.integer'      => 'Target time must be greater than 0 hours.',
            'target_hours.min'          => 'Target time must be greater than 0 hours.',
        ];
    }
}
