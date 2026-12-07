<?php

namespace App\Http\Controllers;

use App\Models\Report;
use App\Services\ReportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ReportReviewController extends Controller
{
    public function __construct(private readonly ReportService $reports) {}

    public function accept(Request $request, Report $report): RedirectResponse
    {
        $this->authorize('review', $report);
        $data = $request->validate(['comment' => ['nullable', 'string', 'max:2000']]);

        $this->reports->accept($report, $request->user(), $data['comment'] ?? null);

        return redirect()->route('reports.show', $report)->with('status', __('Report accepted.'));
    }

    public function return(Request $request, Report $report): RedirectResponse
    {
        $this->authorize('review', $report);
        $data = $request->validate(['comment' => ['required', 'string', 'max:2000']]);

        $this->reports->returnForCorrection($report, $request->user(), $data['comment']);

        return redirect()->route('reports.show', $report)->with('status', __('Report returned for correction.'));
    }

    public function reopen(Request $request, Report $report): RedirectResponse
    {
        $this->authorize('reopen', $report);
        $data = $request->validate(['comment' => ['required', 'string', 'max:2000']]);

        $this->reports->reopen($report, $request->user(), $data['comment']);

        return redirect()->route('reports.show', $report)->with('status', __('Report returned for correction.'));
    }
}
