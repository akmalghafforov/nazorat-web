<?php

namespace App\Http\Requests;

use App\Enums\InstitutionType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InstitutionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // checked in the controller through the policy
    }

    public function rules(): array
    {
        $supervisor = $this->user()->isSupervisor();

        return [
            // Only supervisors may change identity fields.
            'name' => [Rule::requiredIf($supervisor), 'prohibited_unless:_supervisor,1', 'string', 'max:500'],
            'type' => [Rule::requiredIf($supervisor), 'prohibited_unless:_supervisor,1', Rule::enum(InstitutionType::class)],
            'network' => ['nullable', 'prohibited_unless:_supervisor,1', 'string', 'max:500'],
            'branch_no' => ['nullable', 'prohibited_unless:_supervisor,1', 'string', 'max:32'],
            'district_id' => ['nullable', 'prohibited_unless:_supervisor,1', 'exists:districts,id'],
            'is_active' => ['sometimes', 'prohibited_unless:_supervisor,1', 'boolean'],
            'license_number' => ['nullable', 'prohibited_unless:_supervisor,1', 'string', 'max:128'],
            'license_from' => ['nullable', 'prohibited_unless:_supervisor,1', 'date'],
            'license_to' => ['nullable', 'prohibited_unless:_supervisor,1', 'date', 'after_or_equal:license_from'],

            'address' => ['nullable', 'string', 'max:500'],
            'phone' => ['nullable', 'string', 'max:64'],
            'fax' => ['nullable', 'string', 'max:64'],
            'email' => ['nullable', 'email', 'max:255'],
            'head_name' => ['nullable', 'string', 'max:255'],
            'responsible_name' => ['nullable', 'string', 'max:255'],
            'responsible_position' => ['nullable', 'string', 'max:255'],
            'responsible_phone' => ['nullable', 'string', 'max:64'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['_supervisor' => $this->user()->isSupervisor() ? '1' : '0']);
    }

    public function validated($key = null, $default = null): mixed
    {
        $data = parent::validated($key, $default);
        if ($key === null && $this->user()->isSupervisor()) {
            $data['is_active'] = $this->boolean('is_active');
        }

        return $data;
    }
}
