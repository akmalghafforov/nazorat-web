<?php

namespace App\Http\Controllers;

use App\Enums\SubstanceCategory;
use App\Models\Substance;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SubstanceController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Substance::class);

        return view('substances.index');
    }

    public function create(): View
    {
        $this->authorize('create', Substance::class);

        return view('substances.form', [
            'substance' => new Substance(['is_active' => true]),
            'categories' => SubstanceCategory::options(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Substance::class);

        Substance::create($this->validated($request));

        return redirect()->route('substances.index')->with('status', __('Saved.'));
    }

    public function edit(Substance $substance): View
    {
        $this->authorize('update', $substance);

        return view('substances.form', [
            'substance' => $substance,
            'categories' => SubstanceCategory::options(),
        ]);
    }

    public function update(Request $request, Substance $substance): RedirectResponse
    {
        $this->authorize('update', $substance);

        $substance->update($this->validated($request, $substance));

        return redirect()->route('substances.index')->with('status', __('Saved.'));
    }

    public function destroy(Substance $substance): RedirectResponse
    {
        $this->authorize('delete', $substance);

        $substance->delete();

        return redirect()->route('substances.index')->with('status', __('Deleted.'));
    }

    private function validated(Request $request, ?Substance $substance = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255',
                Rule::unique('substances')->ignore($substance)
                    ->where('dosage_form', $request->input('dosage_form'))
                    ->where('strength', $request->input('strength'))],
            'inn' => ['nullable', 'string', 'max:255'],
            'category' => ['required', Rule::enum(SubstanceCategory::class)],
            'dosage_form' => ['required', 'string', 'max:255'],
            'strength' => ['nullable', 'string', 'max:255'],
            'unit' => ['required', 'string', 'max:32'],
            'pure_per_unit' => ['nullable', 'numeric', 'min:0'],
            'pure_unit' => ['nullable', 'required_with:pure_per_unit', 'string', 'max:16'],
        ]);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
