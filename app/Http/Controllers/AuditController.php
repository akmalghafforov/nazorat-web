<?php

namespace App\Http\Controllers;

use App\Models\Institution;
use App\Models\Operation;
use App\Models\Report;
use App\Models\Substance;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Spatie\Activitylog\Models\Activity;

class AuditController extends Controller
{
    public function __invoke(Request $request): View
    {
        abort_unless($request->user()->isSupervisor(), 403);

        $filters = $request->validate([
            'user' => ['nullable', 'integer', 'min:1', 'max:2147483647'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $activities = Activity::with(['causer', 'subject'])
            ->when($filters['user'] ?? null, fn ($q, $v) => $q->where('causer_type', User::class)->where('causer_id', $v))
            ->when($filters['from'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
            ->when($filters['to'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '<=', $v))
            ->latest()
            ->paginate(50)
            ->withQueryString();

        return view('audit.index', [
            'activities' => $activities,
            'filters' => $filters,
            'users' => User::orderBy('name')->pluck('name', 'id'),
            'subjects' => [
                Institution::class => __('Institution'),
                Report::class => __('Report'),
                Operation::class => __('Operation'),
                Substance::class => __('Substance'),
                User::class => __('User'),
            ],
        ]);
    }
}
