<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;
use Spatie\Activitylog\Models\Activity;

class AuditController extends Controller
{
    public function __invoke(Request $request): View
    {
        abort_unless($request->user()->isSupervisor(), 403);

        return view('audit.index', [
            'activities' => Activity::with('causer')->latest()->paginate(50),
        ]);
    }
}
