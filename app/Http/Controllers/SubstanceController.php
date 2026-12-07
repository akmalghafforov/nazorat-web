<?php

namespace App\Http\Controllers;

use App\Enums\SubstanceCategory;
use App\Http\Requests\SubstanceRequest;
use App\Models\Substance;
use Illuminate\Http\RedirectResponse;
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
            'suggestions' => $this->suggestions(),
        ]);
    }

    public function store(SubstanceRequest $request): RedirectResponse
    {
        Substance::create($request->substanceData());

        return redirect()->route('substances.index')->with('status', __('Saved.'));
    }

    public function edit(Substance $substance): View
    {
        $this->authorize('update', $substance);

        return view('substances.form', [
            'substance' => $substance,
            'categories' => SubstanceCategory::options(),
            'suggestions' => $this->suggestions(),
        ]);
    }

    public function update(SubstanceRequest $request, Substance $substance): RedirectResponse
    {
        $substance->update($request->substanceData());

        return redirect()->route('substances.index')->with('status', __('Saved.'));
    }

    public function destroy(Substance $substance): RedirectResponse
    {
        $this->authorize('delete', $substance);

        $substance->delete();

        return redirect()->route('substances.index')->with('status', __('Deleted.'));
    }

    /**
     * Values already used in the catalogue, offered as suggestions so units stay consistent.
     *
     * @return array{dosage_form: array<int, string>, unit: array<int, string>, pure_unit: array<int, string>}
     */
    private function suggestions(): array
    {
        $values = fn (string $column): array => Substance::query()->whereNotNull($column)->where($column, '!=', '')
            ->distinct()->orderBy($column)->limit(200)->pluck($column)->all();

        return ['dosage_form' => $values('dosage_form'), 'unit' => $values('unit'), 'pure_unit' => $values('pure_unit')];
    }
}
