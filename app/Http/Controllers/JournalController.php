<?php

namespace App\Http\Controllers;

use App\Enums\InstitutionType;
use App\Enums\OperationType;
use App\Enums\SubstanceCategory;
use App\Models\Institution;
use App\Models\Operation;
use App\Models\Substance;
use App\Services\JournalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class JournalController extends Controller
{
    public function __construct(private readonly JournalService $journal) {}

    public function index(Request $request): View
    {
        $institution = $this->institutionFor($request);
        $filters = $request->validate([
            'type' => ['nullable', Rule::enum(OperationType::class)],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'q' => ['nullable', 'string', 'max:100'],
            'cancelled' => ['nullable', 'boolean'],
        ]);

        $operations = $institution
            ? Operation::query()
                ->where('institution_id', $institution->id)
                ->with(['author', 'canceller'])
                ->when($filters['type'] ?? null, fn ($q, $v) => $q->where('type', $v))
                ->when($filters['from'] ?? null, fn ($q, $v) => $q->where('operation_date', '>=', $v))
                ->when($filters['to'] ?? null, fn ($q, $v) => $q->where('operation_date', '<=', $v))
                ->when($filters['q'] ?? null, fn ($q, $v) => $q->where(fn ($w) => $w
                    ->where('substance_name', 'ilike', "%{$v}%")->orWhere('prescription_no', 'ilike', "%{$v}%")
                    ->orWhere('patient_code', 'ilike', "%{$v}%")->orWhere('counterparty', 'ilike', "%{$v}%")))
                ->when(! ($filters['cancelled'] ?? false), fn ($q) => $q->whereNull('cancelled_at'))
                ->orderByDesc('operation_date')->orderByDesc('id')
                ->paginate(50)->withQueryString()
            : null;

        return view('journal.index', [
            'institution' => $institution,
            'operations' => $operations,
            'filters' => $filters,
            'institutions' => $request->user()->isSupervisor() ? Institution::orderBy('name')->get() : collect(),
        ]);
    }

    public function stock(Request $request): View
    {
        $institution = $this->institutionFor($request);
        $asOf = $request->validate(['as_of' => ['nullable', 'date']])['as_of'] ?? null;

        return view('journal.stock', [
            'institution' => $institution,
            'asOf' => $asOf,
            'stock' => $institution ? $this->journal->stock($institution, $asOf) : collect(),
            'institutions' => $request->user()->isSupervisor() ? Institution::orderBy('name')->get() : collect(),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Operation::class);
        $institution = $request->user()->institution;

        return view('journal.create', [
            'institution' => $institution,
            'types' => OperationType::options(),
            'categories' => SubstanceCategory::options(),
            'substances' => Substance::where('is_active', true)->orderBy('category')->orderBy('name')->get(),
            'knownItems' => $this->journal->stock($institution),
            'prescriptionRequired' => $institution->type === InstitutionType::RetailPharmacy,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Operation::class);
        $institution = $request->user()->institution;
        $type = OperationType::tryFrom((string) $request->input('type'));

        // Pick a catalogue item or a previously used item: fill the item fields from it.
        if ($request->filled('substance_id') && $substance = Substance::find($request->input('substance_id'))) {
            $request->merge([
                'substance_name' => trim($substance->name.' '.($substance->strength ?? '')),
                'dosage_form' => $substance->dosage_form,
                'unit' => $substance->unit,
                'category' => $substance->category->value,
            ]);
            if ($substance->pure_per_unit !== null && ! $request->filled('pure_amount') && is_numeric($request->input('quantity'))) {
                // Computed here so it is validated, but never flashed back as if the user typed it.
                $request->merge([
                    'pure_amount' => round((float) $request->input('quantity') * (float) $substance->pure_per_unit, 6),
                    'pure_unit' => $substance->pure_unit,
                ]);
                $computedPure = true;
            }
        }

        $needsPrescription = $type === OperationType::Dispense && $institution->type === InstitutionType::RetailPharmacy;

        $computedPure ??= false;
        $validator = validator($request->all(), [
            'type' => ['required', Rule::enum(OperationType::class)],
            'operation_date' => ['required', 'date', 'before_or_equal:today',
                $type === OperationType::OpeningBalance ? 'date_format:Y-m-d' : 'nullable'],
            'substance_id' => ['nullable', 'exists:substances,id'],
            'category' => ['required', Rule::enum(SubstanceCategory::class)],
            'substance_name' => ['required', 'string', 'max:255'],
            'dosage_form' => ['required', 'string', 'max:255'],
            'unit' => ['nullable', 'string', 'max:32'],
            'quantity' => ['required', 'numeric', 'gt:0', 'max:9999999999'],
            'pure_amount' => [in_array($type, [OperationType::Destruction, OperationType::Import, OperationType::Export], true) ? 'required' : 'nullable', 'numeric', 'min:0'],
            'pure_unit' => ['nullable', 'required_with:pure_amount', 'string', 'max:16'],
            'counterparty' => [$type === OperationType::Receipt ? 'required' : 'nullable', 'string', 'max:500'],
            'patient_code' => [in_array($type, [OperationType::Dispense, OperationType::PrescriptionIssued], true) ? 'required' : 'nullable', 'string', 'max:128'],
            'prescription_no' => [$needsPrescription || $type === OperationType::PrescriptionIssued ? 'required' : 'nullable', 'string', 'max:128'],
            'prescriber' => [$needsPrescription ? 'required' : 'nullable', 'string', 'max:500'],
            'reason' => [$type === OperationType::Destruction ? 'required' : 'nullable', 'string', 'max:500'],
            'country' => [in_array($type, [OperationType::Import, OperationType::Export], true) ? 'required' : 'nullable', 'string', 'max:128'],
            'attachment' => [$needsPrescription ? 'required' : 'nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:3072'],
            'note' => ['nullable', 'string', 'max:2000'],
        ], attributes: []);

        if ($validator->fails()) {
            $except = ['attachment'];
            if ($computedPure) {
                array_push($except, 'pure_amount', 'pure_unit');
            }

            return back()->withErrors($validator)->withInput($request->except($except));
        }
        $data = $validator->validated();

        if ($type === OperationType::OpeningBalance && substr($data['operation_date'], 5) !== '01-01') {
            return back()->withInput()->withErrors(['operation_date' => __('The opening balance is entered on 1 January.')]);
        }

        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $data['attachment_path'] = $file->store('prescriptions/'.$institution->id, 'local');
            $data['attachment_name'] = mb_substr($file->getClientOriginalName(), 0, 255);
        }
        unset($data['attachment']);

        try {
            $this->journal->record($institution, $data, $request->user());
        } catch (\Throwable $e) {
            if (isset($data['attachment_path'])) {
                Storage::disk('local')->delete($data['attachment_path']);
            }
            if ($e instanceof ValidationException) {
                $except = $computedPure ? ['attachment', 'pure_amount', 'pure_unit'] : ['attachment'];

                return back()->withErrors($e->errors())->withInput($request->except($except));
            }
            throw $e;
        }

        return redirect()->route('journal.index')->with('status', __('Recorded in the journal.'));
    }

    public function cancel(Request $request, Operation $operation): RedirectResponse
    {
        $this->authorize('cancel', $operation);
        $data = $request->validate(['cancel_reason' => ['required', 'string', 'max:500']]);

        $this->journal->cancel($operation, $request->user(), $data['cancel_reason']);

        return back()->with('status', __('The entry was cancelled.'));
    }

    public function attachment(Operation $operation): StreamedResponse
    {
        $this->authorize('view', $operation);
        abort_unless($operation->attachment_path && Storage::disk('local')->exists($operation->attachment_path), 404);

        return Storage::disk('local')->download($operation->attachment_path, $operation->attachment_name ?? basename($operation->attachment_path));
    }

    private function institutionFor(Request $request): ?Institution
    {
        $user = $request->user();
        if (! $user->isSupervisor()) {
            abort_unless($user->institution_id, 403);

            return $user->institution;
        }

        return $request->filled('institution') ? Institution::findOrFail($request->integer('institution')) : null;
    }
}
