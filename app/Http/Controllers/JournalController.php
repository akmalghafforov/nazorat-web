<?php

namespace App\Http\Controllers;

use App\Enums\InstitutionType;
use App\Enums\OperationType;
use App\Enums\SubstanceCategory;
use App\Http\Requests\StoreOperationRequest;
use App\Models\Institution;
use App\Models\Operation;
use App\Models\Substance;
use App\Services\JournalService;
use App\Services\PrescriptionStorage;
use App\Support\Like;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class JournalController extends Controller
{
    public function __construct(
        private readonly JournalService $journal,
        private readonly PrescriptionStorage $prescriptions,
    ) {}

    public function index(Request $request): View
    {
        $institution = $this->institutionFor($request);
        $filters = $request->validate([
            'type' => ['nullable', Rule::enum(OperationType::class)],
            'from' => ['nullable', 'date', 'after_or_equal:2000-01-01', 'before_or_equal:2100-12-31'],
            'to' => ['nullable', 'date', 'after_or_equal:2000-01-01', 'before_or_equal:2100-12-31'],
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
                    ->where('substance_name', 'ilike', Like::contains($v))->orWhere('prescription_no', 'ilike', Like::contains($v))
                    ->orWhere('patient_code', 'ilike', Like::contains($v))->orWhere('counterparty', 'ilike', Like::contains($v))))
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
        $asOf = $request->validate(['as_of' => ['nullable', 'date', 'after_or_equal:2000-01-01', 'before_or_equal:2100-12-31']])['as_of'] ?? null;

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

    public function store(StoreOperationRequest $request): RedirectResponse
    {
        $institution = $request->institution();
        $data = Arr::except($request->validated(), ['attachment']);

        $attachment = null;
        try {
            if ($request->hasFile('attachment')) {
                $attachment = $this->prescriptions->store($request->file('attachment'), $institution);
            }
            $this->journal->record($institution, $data, $request->user(), $attachment);
        } catch (\Throwable $e) {
            if ($attachment) {
                Storage::disk('local')->delete($attachment['path']);
            }
            if ($e instanceof ValidationException) {
                return back()->withErrors($e->errors())->withInput($request->flashable());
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

        return Storage::disk('local')->download(
            $operation->attachment_path,
            $operation->attachment_name ?? basename($operation->attachment_path),
            ['Cache-Control' => 'no-store, private'],
        );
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
