<?php

namespace App\Http\Requests;

use App\Models\IssueCategory;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateIssueCategoryRequest extends FormRequest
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
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $category = $this->route('issue_category');
        $categoryId = $category instanceof IssueCategory ? $category->id : $category;

        return [
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('issue_categories', 'name')->ignore($categoryId),
            ],
            'default_priority' => ['required', 'in:low,medium,high,urgent'],
            'target_hours' => ['required', 'integer', 'min:1'],
            'description' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'category name',
            'default_priority' => 'priority',
            'target_hours' => 'target handling time',
            'description' => 'description',
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Category name is required.',
            'name.unique' => 'The category name has already been taken.',
            'default_priority.required' => 'Priority is required.',
            'default_priority.in' => 'The selected priority is invalid.',
            'target_hours.required' => StoreIssueCategoryRequest::POSITIVE_TARGET_TIME_MESSAGE,
            'target_hours.integer' => 'Target time must be greater than 0 hours.',
            'target_hours.min' => 'The target handling time must be at least 1.',
        ];
    }
}
