<?php

namespace App\Http\Controllers;

use App\Enums\InstitutionType;
use App\Enums\ReportStatus;
use App\Models\Institution;
use App\Models\Report;
use App\Models\Substance;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        if (! $user->isSupervisor()) {
            return view('dashboard.institution', [
                'institution' => $user->institution,
                'returned' => Report::where('institution_id', $user->institution_id)->where('status', ReportStatus::Returned)->get(),
                'recent' => Report::where('institution_id', $user->institution_id)->latest('updated_at')->limit(8)->get(),
            ]);
        }

        $byType = Institution::query()
            ->where('is_active', true)
            ->selectRaw('type, count(*) as total')
            ->groupBy('type')
            ->pluck('total', 'type');

        return view('dashboard.supervisor', [
            'byType' => collect(InstitutionType::cases())->mapWithKeys(
                fn (InstitutionType $t) => [$t->label() => (int) ($byType[$t->value] ?? 0)]
            ),
            'total' => $byType->sum(),
            'substances' => Substance::where('is_active', true)->count(),
            'missingLicense' => Institution::where('is_active', true)->whereNull('license_number')->count(),
            'pendingReview' => Report::where('status', ReportStatus::Submitted)->count(),
            'recentReports' => Report::whereNotNull('submitted_at')->latest('submitted_at')->limit(10)->get(),
            'expiring' => Institution::where('is_active', true)
                ->whereNotNull('license_to')
                ->where('license_to', '<=', now()->addDays(60))
                ->orderBy('license_to')
                ->limit(10)
                ->get(),
        ]);
    }
}
