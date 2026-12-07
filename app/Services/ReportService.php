<?php

namespace App\Services;

use App\Enums\ReportForm;
use App\Enums\ReportPeriod;
use App\Enums\ReportStatus;
use App\Models\Institution;
use App\Models\Report;
use App\Models\ReportRow;
use App\Models\User;
use App\Support\Qty;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ReportService
{
    /**
     * Create a draft report. Requisites are copied from the institution.
     * For the Usage form, opening stock is carried over from the closing stock of
     * the previous year's annual report, and items from earlier periods of the
     * same year are listed so nothing is forgotten.
     */
    public function create(Institution $institution, ReportForm $form, int $year, ReportPeriod $period, User $by): Report
    {
        return DB::transaction(function () use ($institution, $form, $year, $period, $by) {
            $report = new Report($institution->only(Report::REQUISITES) + ['compiled_on' => now()->toDateString()]);
            $report->forceFill([
                'institution_id' => $institution->id,
                'form' => $form,
                'year' => $year,
                'period_months' => $period,
                'institution_name' => $institution->displayName(),
                'created_by' => $by->id,
            ])->save();

            if ($form === ReportForm::Usage) {
                $this->carryOver($report);
            }

            return $report;
        });
    }

    private function carryOver(Report $report): void
    {
        $previousYear = Report::query()
            ->where('institution_id', $report->institution_id)
            ->where('form', ReportForm::Usage)
            ->where('year', $report->year - 1)
            ->orderByDesc('period_months')
            ->with('rows')
            ->first();

        $earlierThisYear = Report::query()
            ->where('institution_id', $report->institution_id)
            ->where('form', ReportForm::Usage)
            ->where('year', $report->year)
            ->where('period_months', '<', $report->period_months->value)
            ->orderByDesc('period_months')
            ->with('rows')
            ->first();

        /** @var Collection<string, array> $items */
        $items = collect();

        foreach ($previousYear?->rows ?? [] as $row) {
            if ((float) $row->closing_qty == 0.0) {
                continue;
            }
            $items[$row->matchKey()] = $this->rowSeed($row) + ['opening_qty' => $row->closing_qty];
        }

        foreach ($earlierThisYear?->rows ?? [] as $row) {
            // Same year, cumulative from 1 January: the opening stock is the same.
            $items[$row->matchKey()] = $this->rowSeed($row) + ['opening_qty' => $row->opening_qty ?? 0];
        }

        $position = 0;
        foreach ($items->sortBy(fn ($i) => [$i['category'], mb_strtolower($i['substance_name'])]) as $item) {
            $report->rows()->create($item + [
                'position' => $position++,
                'received_qty' => 0,
                'used_qty' => 0,
                'closing_qty' => $item['opening_qty'],
            ]);
        }
    }

    private function rowSeed(ReportRow $row): array
    {
        return [
            'substance_id' => $row->substance_id,
            'category' => $row->category->value,
            'substance_name' => $row->substance_name,
            'dosage_form' => $row->dosage_form,
            'unit' => $row->unit,
        ];
    }

    /**
     * Replace the report rows with validated data.
     *
     * @param  array<int, array<string, mixed>>  $rows
     */
    public function saveRows(Report $report, array $rows): void
    {
        DB::transaction(function () use ($report, $rows) {
            $report->rows()->delete();

            foreach (array_values($rows) as $i => $row) {
                if ($report->form === ReportForm::Usage) {
                    $row['closing_qty'] = self::closing($row);
                }
                $report->rows()->create($row + ['position' => $i]);
            }

            $report->touch();
        });
    }

    /** Closing stock = opening + received − used, in integer thousandths. */
    public static function closing(array $row): string
    {
        $closing = Qty::scaled($row['opening_qty'] ?? 0) + Qty::scaled($row['received_qty'] ?? 0) - Qty::scaled($row['used_qty'] ?? 0);

        return number_format(Qty::unscaled($closing), 3, '.', '');
    }

    public function submit(Report $report, User $by): void
    {
        $report->forceFill([
            'status' => ReportStatus::Submitted,
            'submitted_by' => $by->id,
            'submitted_at' => now(),
        ])->save();
    }

    public function accept(Report $report, User $by, ?string $comment = null): void
    {
        $report->forceFill([
            'status' => ReportStatus::Accepted,
            'reviewed_by' => $by->id,
            'reviewed_at' => now(),
            'review_comment' => $comment,
        ])->save();
    }

    public function returnForCorrection(Report $report, User $by, string $comment): void
    {
        $report->forceFill([
            'status' => ReportStatus::Returned,
            'reviewed_by' => $by->id,
            'reviewed_at' => now(),
            'review_comment' => $comment,
        ])->save();
    }

    /** Re-open an accepted report: it goes back to the institution for correction. */
    public function reopen(Report $report, User $by, string $comment): void
    {
        $this->returnForCorrection($report, $by, $comment);
    }
}
