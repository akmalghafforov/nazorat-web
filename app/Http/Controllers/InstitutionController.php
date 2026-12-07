<?php

namespace App\Http\Controllers;

use App\Enums\InstitutionType;
use App\Http\Requests\InstitutionRequest;
use App\Models\District;
use App\Models\Institution;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class InstitutionController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Institution::class);

        return view('institutions.index');
    }

    public function create(): View
    {
        $this->authorize('create', Institution::class);

        return view('institutions.form', $this->formData(new Institution(['is_active' => true])));
    }

    public function store(InstitutionRequest $request): RedirectResponse
    {
        $this->authorize('create', Institution::class);

        $institution = Institution::create($request->validated());

        return redirect()->route('institutions.show', $institution)->with('status', __('Saved.'));
    }

    public function show(Institution $institution): View
    {
        $this->authorize('view', $institution);

        return view('institutions.show', [
            'institution' => $institution->load(['district', 'users']),
        ]);
    }

    public function edit(Institution $institution): View
    {
        $this->authorize('update', $institution);

        return view('institutions.form', $this->formData($institution));
    }

    public function update(InstitutionRequest $request, Institution $institution): RedirectResponse
    {
        $this->authorize('update', $institution);

        $institution->update($request->validated());

        return redirect()->route('institutions.show', $institution)->with('status', __('Saved.'));
    }

    public function destroy(Institution $institution): RedirectResponse
    {
        $this->authorize('delete', $institution);

        $institution->delete();

        return redirect()->route('institutions.index')->with('status', __('Deleted.'));
    }

    private function formData(Institution $institution): array
    {
        return [
            'institution' => $institution,
            'types' => InstitutionType::options(),
            'districts' => District::orderBy('name')->pluck('name', 'id'),
        ];
    }
}
