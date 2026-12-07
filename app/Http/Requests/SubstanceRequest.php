<?php

namespace App\Http\Requests;

use App\Enums\SubstanceCategory;
use App\Models\Substance;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Create or edit an item of the substance catalogue (supervisors only). */
class SubstanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        $substance = $this->route('substance');

        return $substance instanceof Substance
            ? $this->user()->can('update', $substance)
            : $this->user()->can('create', Substance::class);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255',
                Rule::unique('substances')->ignore($this->route('substance'))
                    ->where('dosage_form', (string) $this->input('dosage_form'))
                    ->where('strength', $this->input('strength'))],
            'inn' => ['nullable', 'string', 'max:255'],
            'category' => ['required', Rule::enum(SubstanceCategory::class)],
            'dosage_form' => ['required', 'string', 'max:255'],
            'strength' => ['nullable', 'string', 'max:255'],
            'unit' => ['required', 'string', 'max:32'],
            'pure_per_unit' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'pure_unit' => ['nullable', 'required_with:pure_per_unit', 'string', 'max:16'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, mixed> */
    public function substanceData(): array
    {
        return ['is_active' => $this->boolean('is_active')] + $this->validated();
    }
}
