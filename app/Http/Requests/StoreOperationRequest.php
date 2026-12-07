<?php

namespace App\Http\Requests;

use App\Enums\InstitutionType;
use App\Enums\OperationType;
use App\Enums\SubstanceCategory;
use App\Models\Institution;
use App\Models\Operation;
use App\Models\Substance;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** A new entry in an institution's operations journal. */
class StoreOperationRequest extends FormRequest
{
    /** Keys never flashed back to the form after a failed submission. */
    private array $doNotFlash = ['attachment'];

    public function authorize(): bool
    {
        return $this->user()->can('create', Operation::class);
    }

    public function institution(): Institution
    {
        return $this->user()->institution;
    }

    public function operationType(): ?OperationType
    {
        return OperationType::tryFrom((string) $this->input('type'));
    }

    /** Dispensing in a retail pharmacy needs a prescription number, prescriber and a copy of the prescription. */
    public function needsPrescription(): bool
    {
        return $this->operationType() === OperationType::Dispense
            && $this->institution()->type === InstitutionType::RetailPharmacy;
    }

    /**
     * Picking a catalogue item fills the item fields from it, and computes the pure substance amount
     * when the user left it empty. A computed amount is validated, but never flashed back as if typed.
     */
    protected function prepareForValidation(): void
    {
        if (! $this->filled('substance_id')) {
            return;
        }
        $substance = Substance::find($this->input('substance_id'));
        if (! $substance) {
            return;
        }

        $this->merge([
            'substance_name' => trim($substance->name.' '.($substance->strength ?? '')),
            'dosage_form' => $substance->dosage_form,
            'unit' => $substance->unit,
            'category' => $substance->category->value,
        ]);

        if ($substance->pure_per_unit !== null && ! $this->filled('pure_amount') && is_numeric($this->input('quantity'))) {
            $this->merge([
                'pure_amount' => round((float) $this->input('quantity') * (float) $substance->pure_per_unit, 6),
                'pure_unit' => $substance->pure_unit,
            ]);
            array_push($this->doNotFlash, 'pure_amount', 'pure_unit');
        }
    }

    public function rules(): array
    {
        $type = $this->operationType();
        $requiredIf = fn (bool $condition): string => $condition ? 'required' : 'nullable';
        $isTrade = in_array($type, [OperationType::Import, OperationType::Export], true);

        return [
            'type' => ['required', Rule::enum(OperationType::class)],
            'operation_date' => array_merge(
                ['required', 'date', 'after_or_equal:2020-01-01', 'before_or_equal:today'],
                $type === OperationType::OpeningBalance ? ['date_format:Y-m-d'] : [],
            ),
            'substance_id' => ['nullable', 'integer', 'exists:substances,id'],
            'category' => ['required', Rule::enum(SubstanceCategory::class)],
            'substance_name' => ['required', 'string', 'max:255'],
            'dosage_form' => ['required', 'string', 'max:255'],
            'unit' => ['nullable', 'string', 'max:32'],
            'quantity' => ['required', 'numeric', 'gt:0', 'max:9999999999'],
            'pure_amount' => [$requiredIf($type === OperationType::Destruction || $isTrade), 'numeric', 'min:0', 'max:9999999999'],
            'pure_unit' => ['nullable', 'required_with:pure_amount', 'string', 'max:16'],
            'counterparty' => [$requiredIf($type === OperationType::Receipt), 'string', 'max:500'],
            'patient_code' => [$requiredIf(in_array($type, [OperationType::Dispense, OperationType::PrescriptionIssued], true)), 'string', 'max:128'],
            'prescription_no' => [$requiredIf($this->needsPrescription() || $type === OperationType::PrescriptionIssued), 'string', 'max:128'],
            'prescriber' => [$requiredIf($this->needsPrescription()), 'string', 'max:500'],
            'reason' => [$requiredIf($type === OperationType::Destruction), 'string', 'max:500'],
            'country' => [$requiredIf($isTrade), 'string', 'max:128'],
            'attachment' => [$requiredIf($this->needsPrescription()), 'file', 'mimes:jpg,jpeg,png,pdf', 'max:3072'],
            'note' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /** The opening balance of the year is entered on 1 January. */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('operation_date') || $this->operationType() !== OperationType::OpeningBalance) {
                    return;
                }
                if (substr((string) $this->input('operation_date'), 5) !== '01-01') {
                    $validator->errors()->add('operation_date', __('The opening balance is entered on 1 January.'));
                }
            },
        ];
    }

    /** Input that may be flashed back to the form. */
    public function flashable(): array
    {
        return $this->except($this->doNotFlash);
    }
}
