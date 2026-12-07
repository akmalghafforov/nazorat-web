<?php

namespace App\Http\Controllers;

use App\Enums\InstitutionType;
use App\Enums\ReportForm;
use App\Enums\ReportPeriod;
use App\Enums\ReportStatus;
use App\Models\District;
use App\Services\ExcelExporter;
use App\Services\SummaryService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Supervision screens: submission tracker and regional summary. */
class OversightController extends Controller
{
    public function __construct(private readonly SummaryService $summaries, private readonly ExcelExporter $excel) {}

    public function tracker(Request $request)
    {
        abort_unless($request->user()->isSupervisor(), 403);
        $f = $this->filters($request);

        $all = $this->summaries->tracker($f['year'], $f['period'], $f['type'], $f['district']);
        $tracker = match ($request->query('show')) {
            'missing' => $all->filter(fn ($row) => ! in_array($row['reports']['usage']?->status, [ReportStatus::Submitted, ReportStatus::Accepted], true)),
            'pending' => $all->filter(fn ($row) => collect($row['reports'])->contains(fn ($r) => $r?->status === ReportStatus::Submitted)),
            default => $all,
        };

        if ($request->query('export') === 'xlsx') {
            return $this->excel->tracker($tracker, 'Пешниҳоди ҳисоботҳо · '.$f['year'].' · '.$f['period']->formText(), $this->meta($f));
        }

        return view('oversight.tracker', $f + [
            'rows' => $tracker,
            'totals' => $this->summaries->trackerTotals($all),
            'show' => $request->query('show'),
        ] + $this->options());
    }

    public function summary(Request $request)
    {
        abort_unless($request->user()->isSupervisor(), 403);
        $f = $this->filters($request);
        $form = ReportForm::tryFrom((string) $request->query('form')) ?? ReportForm::Usage;
        $includeSubmitted = $request->boolean('include_submitted');
        $statuses = $includeSubmitted
            ? [ReportStatus::Accepted->value, ReportStatus::Submitted->value]
            : [ReportStatus::Accepted->value];

        $summary = $this->summaries->summary($f['year'], $f['period'], $form, $statuses, $f['type'], $f['district']);

        if ($request->query('export') === 'xlsx') {
            $meta = $this->meta($f);
            $meta[] = ['Ҳисоботҳо', $includeSubmitted ? 'қабулшуда ва пешниҳодшуда' : 'танҳо қабулшуда'];

            return $this->excel->summary($summary, $form, 'Ҷамъбасти минтақавӣ: '.$form->officialTitle().' БАРОИ СОЛИ '.$f['year'], $meta);
        }

        return view('oversight.summary', $f + [
            'form' => $form,
            'summary' => $summary,
            'includeSubmitted' => $includeSubmitted,
        ] + $this->options());
    }

    private function filters(Request $request): array
    {
        $data = $request->validate([
            'year' => ['nullable', 'integer', 'between:2020,2100'],
            'period' => ['nullable', Rule::enum(ReportPeriod::class)],
            'type' => ['nullable', Rule::enum(InstitutionType::class)],
            'district' => ['nullable', 'integer', 'min:1', 'max:2147483647'],
        ]);

        // With no period chosen, open on the period institutions are reporting on now.
        [$currentYear, $currentPeriod] = ReportPeriod::current();
        $chosen = isset($data['year']) || isset($data['period']);

        return [
            'year' => (int) ($data['year'] ?? ($chosen ? now()->year : $currentYear)),
            'period' => ReportPeriod::tryFrom((int) ($data['period'] ?? 0)) ?? ($chosen ? ReportPeriod::Year : $currentPeriod),
            'type' => $data['type'] ?? null,
            'district' => isset($data['district']) ? (int) $data['district'] : null,
        ];
    }

    private function meta(array $f): array
    {
        return array_values(array_filter([
            ['Давра', $f['period']->formText().', '.$f['year']],
            $f['type'] ? ['Навъи муассиса', InstitutionType::from($f['type'])->label()] : null,
            $f['district'] ? ['Шаҳр / ноҳия', District::find($f['district'])?->name] : null,
            ['Сана', now()->format('d.m.Y H:i')],
        ]));
    }

    private function options(): array
    {
        $years = range(now()->year + 1, 2024);

        return [
            'years' => array_combine($years, $years),
            'types' => InstitutionType::options(),
            'districts' => District::orderBy('name')->pluck('name', 'id'),
        ];
    }
}
