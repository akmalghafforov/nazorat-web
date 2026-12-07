<?php

namespace App\Services;

use App\Enums\ReportForm;
use App\Enums\ReportPeriod;
use App\Enums\ReportStatus;
use App\Enums\SubstanceCategory;
use App\Models\Institution;
use App\Models\Report;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SummaryService
{
    /**
     * Submission status of every active institution for one period.
     *
     * @return Collection<int, array{institution: Institution, reports: array<string, ?Report>}>
     */
    public function tracker(int $year, ReportPeriod $period, ?string $type = null, ?int $districtId = null): Collection
    {
        $institutions = Institution::query()
            ->where('is_active', true)
            ->when($type, fn (Builder $q) => $q->where('type', $type))
            ->when($districtId, fn (Builder $q) => $q->where('district_id', $districtId))
            ->with('district')
            ->orderBy('type')->orderBy('name')->orderBy('branch_no')
            ->get();

        $reports = Report::query()
            ->where('year', $year)
            ->where('period_months', $period->value)
            ->whereIn('institution_id', $institutions->pluck('id'))
            ->get()
            ->groupBy('institution_id');

        return $institutions->map(function (Institution $institution) use ($reports) {
            $byForm = ($reports[$institution->id] ?? collect())->keyBy(fn (Report $r) => $r->form->value);

            return [
                'institution' => $institution,
                'reports' => collect(ReportForm::cases())->mapWithKeys(fn (ReportForm $f) => [$f->value => $byForm[$f->value] ?? null])->all(),
            ];
        });
    }

    /** @return array<string, int> counts of received (submitted or accepted) reports per form */
    public function trackerTotals(Collection $tracker): array
    {
        $totals = ['institutions' => $tracker->count()];
        foreach (ReportForm::cases() as $form) {
            $totals[$form->value] = $tracker->filter(fn ($row) => in_array(
                $row['reports'][$form->value]?->status, [ReportStatus::Submitted, ReportStatus::Accepted], true
            ))->count();
        }

        return $totals;
    }

    /**
     * Regional totals per substance for one form and period.
     *
     * @param  array<int, string>  $statuses
     * @return Collection<string, Collection<int, object>> keyed by category, in form order
     */
    public function summary(int $year, ReportPeriod $period, ReportForm $form, array $statuses, ?string $type = null, ?int $districtId = null): Collection
    {
        $columns = match ($form) {
            ReportForm::Usage => [
                'SUM(rr.opening_qty) AS opening_qty', 'SUM(rr.received_qty) AS received_qty',
                'SUM(rr.used_qty) AS used_qty', 'SUM(rr.closing_qty) AS closing_qty',
            ],
            ReportForm::Destruction => ['SUM(rr.quantity) AS quantity', 'SUM(rr.pure_amount) AS pure_amount', 'MIN(rr.pure_unit) AS pure_unit'],
            ReportForm::Trade => ['SUM(rr.quantity) AS quantity', 'SUM(rr.pure_amount) AS pure_amount', 'MIN(rr.pure_unit) AS pure_unit', 'rr.from_country', 'rr.to_country'],
        };

        $groupBy = ['rr.category', 'LOWER(TRIM(rr.substance_name))', 'LOWER(TRIM(rr.dosage_form))'];
        if ($form === ReportForm::Trade) {
            $groupBy[] = 'rr.from_country';
            $groupBy[] = 'rr.to_country';
        }

        $rows = DB::table('report_rows as rr')
            ->join('reports as r', 'r.id', '=', 'rr.report_id')
            ->join('institutions as i', 'i.id', '=', 'r.institution_id')
            ->where('r.year', $year)
            ->where('r.period_months', $period->value)
            ->where('r.form', $form->value)
            ->whereIn('r.status', $statuses)
            ->whereNull('i.deleted_at')
            ->when($type, fn ($q) => $q->where('i.type', $type))
            ->when($districtId, fn ($q) => $q->where('i.district_id', $districtId))
            ->selectRaw(implode(', ', array_merge([
                'rr.category',
                '(ARRAY_AGG(rr.substance_name ORDER BY rr.id))[1] AS substance_name',
                '(ARRAY_AGG(rr.dosage_form ORDER BY rr.id))[1] AS dosage_form',
                'COUNT(DISTINCT r.institution_id) AS institutions',
            ], $columns)))
            ->groupByRaw(implode(', ', $groupBy))
            ->orderByRaw('LOWER((ARRAY_AGG(rr.substance_name ORDER BY rr.id))[1])')
            ->get()
            ->groupBy('category');

        return collect(SubstanceCategory::cases())
            ->mapWithKeys(fn (SubstanceCategory $c) => [$c->value => $rows->get($c->value, collect())]);
    }
}
