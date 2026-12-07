<?php

namespace App\Http\Requests;

use App\Enums\ReportForm;
use App\Enums\ReportPeriod;
use App\Models\Institution;
use App\Models\Report;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Start a new report. Supervisors pick the institution; institution staff report for their own. */
class StoreReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Report::class);
    }

    public function rules(): array
    {
        $supervisor = $this->user()->isSupervisor();

        return [
            'form' => ['required', Rule::enum(ReportForm::class)],
            'year' => ['required', 'integer', 'between:2020,'.(now()->year + 1)],
            'period' => ['required', Rule::enum(ReportPeriod::class)],
            'institution_id' => $supervisor
                ? ['required', 'integer', Rule::exists('institutions', 'id')->whereNull('deleted_at')->where('is_active', true)]
                : ['prohibited'],
        ];
    }

    public function institution(): Institution
    {
        return $this->user()->isSupervisor()
            ? Institution::where('is_active', true)->findOrFail($this->validated('institution_id'))
            : $this->user()->activeInstitution();
    }

    public function reportForm(): ReportForm
    {
        return ReportForm::from($this->validated('form'));
    }

    public function period(): ReportPeriod
    {
        return ReportPeriod::from((int) $this->validated('period'));
    }
}
