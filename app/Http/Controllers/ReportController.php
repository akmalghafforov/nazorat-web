<?php

namespace App\Http\Controllers;

use App\Enums\ReportForm;
use App\Enums\ReportPeriod;
use App\Enums\ReportStatus;
use App\Models\Institution;
use App\Models\Report;
use App\Services\ExcelExporter;
use App\Services\JournalService;
use App\Services\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function __construct(private readonly ReportService $reports) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $filters = $request->validate([
            'year' => ['nullable', 'integer'],
            'period' => ['nullable', Rule::enum(ReportPeriod::class)],
            'form' => ['nullable', Rule::enum(ReportForm::class)],
            'status' => ['nullable', Rule::enum(ReportStatus::class)],
            'institution' => ['nullable', 'integer'],
        ]);

        $reports = Report::query()
            ->visibleTo($user)
            ->with('institution')
            ->withCount('rows')
            ->when($filters['year'] ?? null, fn ($q, $v) => $q->where('year', $v))
            ->when($filters['period'] ?? null, fn ($q, $v) => $q->where('period_months', $v))
            ->when($filters['form'] ?? null, fn ($q, $v) => $q->where('form', $v))
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($user->isSupervisor() && ($filters['institution'] ?? null), fn ($q) => $q->where('institution_id', $filters['institution']))
            ->orderByDesc('year')->orderByDesc('period_months')->orderBy('institution_name')->orderBy('form')
            ->paginate(30)
            ->withQueryString();

        return view('reports.index', [
            'reports' => $reports,
            'filters' => $filters,
            'years' => $this->years(),
            'institutions' => $user->isSupervisor() ? Institution::orderBy('name')->get() : collect(),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Report::class);

        return view('reports.create', [
            'years' => $this->years(),
            'institutions' => $request->user()->isSupervisor()
                ? Institution::where('is_active', true)->orderBy('name')->get()
                : collect(),
            'defaultPeriod' => $this->currentPeriod(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Report::class);
        $user = $request->user();

        $data = $request->validate([
            'form' => ['required', Rule::enum(ReportForm::class)],
            'year' => ['required', 'integer', 'between:2020,'.(now()->year + 1)],
            'period' => ['required', Rule::enum(ReportPeriod::class)],
            'institution_id' => [Rule::requiredIf($user->isSupervisor()), 'nullable', 'exists:institutions,id'],
        ]);

        $institution = $user->isSupervisor()
            ? Institution::findOrFail($data['institution_id'])
            : $user->institution;

        $existing = Report::where([
            'institution_id' => $institution->id,
            'form' => $data['form'],
            'year' => $data['year'],
            'period_months' => $data['period'],
        ])->first();

        if ($existing) {
            return redirect()->route('reports.show', $existing)->with('status', __('This report already exists.'));
        }

        $report = $this->reports->create(
            $institution,
            ReportForm::from($data['form']),
            (int) $data['year'],
            ReportPeriod::from((int) $data['period']),
            $user,
        );

        return redirect()->route('reports.edit', $report);
    }

    public function show(Report $report): View
    {
        $this->authorize('view', $report);

        return view('reports.show', ['report' => $report->load(['rows', 'institution', 'submitter', 'reviewer'])]);
    }

    public function edit(Report $report): View|RedirectResponse
    {
        if (! $report->isEditable()) {
            return redirect()->route('reports.show', $report);
        }
        $this->authorize('update', $report);

        return view('reports.edit', ['report' => $report]);
    }

    public function destroy(Report $report): RedirectResponse
    {
        $this->authorize('delete', $report);
        $report->delete();

        return redirect()->route('reports.index')->with('status', __('Deleted.'));
    }

    public function print(Report $report): View
    {
        $this->authorize('view', $report);

        return view('reports.print', ['report' => $report->load('rows'), 'pdf' => false]);
    }

    public function pdf(Report $report): Response
    {
        $this->authorize('view', $report);

        $pdf = Pdf::loadView('reports.print', ['report' => $report->load('rows'), 'pdf' => true])
            ->setPaper('a4', $report->form === ReportForm::Usage ? 'landscape' : 'portrait');

        $name = sprintf('nazorat-%s-%d-%dm-%d.pdf', $report->form->value, $report->year, $report->period_months->value, $report->institution_id);

        return $pdf->download($name);
    }

    /** Replace the rows of an editable report with totals computed from the operations journal. */
    public function fillFromJournal(Report $report, JournalService $journal): RedirectResponse
    {
        $this->authorize('update', $report);

        $this->reports->saveRows($report, $journal->rowsForReport($report));

        return redirect()->route('reports.edit', $report)->with('status', __('Rows were filled from the operations journal. Check them before submitting.'));
    }

    public function xlsx(Report $report, ExcelExporter $excel)
    {
        $this->authorize('view', $report);

        return $excel->report($report->load('rows'));
    }

    /** @return array<int, int> */
    private function years(): array
    {
        $years = range(now()->year + 1, 2024);

        return array_combine($years, $years);
    }

    /** The period most likely being reported now (the last finished one). */
    private function currentPeriod(): array
    {
        $month = now()->month;

        return match (true) {
            $month <= 3 => [now()->year - 1, ReportPeriod::Year->value],
            $month <= 6 => [now()->year, ReportPeriod::Q1->value],
            $month <= 9 => [now()->year, ReportPeriod::H1->value],
            default => [now()->year, ReportPeriod::M9->value],
        };
    }
}
