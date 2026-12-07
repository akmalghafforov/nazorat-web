<?php

namespace App\Livewire;

use App\Enums\ReportForm;
use App\Enums\SubstanceCategory;
use App\Models\Report;
use App\Models\Substance;
use App\Services\ReportService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ReportEditor extends Component
{
    use AuthorizesRequests;

    #[Locked]
    public int $reportId;

    /** @var array<string, mixed> */
    public array $header = [];

    /** @var array<int, array<string, mixed>> */
    public array $rows = [];

    public bool $dirty = false;

    /** Time of the last successful save in this session, shown next to the Save button. */
    public ?string $savedAt = null;

    private const HEADER_FIELDS = Report::EDITABLE_HEADER;

    private const ROW_FIELDS = [
        'substance_id', 'category', 'substance_name', 'dosage_form', 'unit',
        'opening_qty', 'received_qty', 'used_qty',
        'quantity', 'pure_amount', 'pure_unit', 'reason', 'from_country', 'to_country',
    ];

    public function mount(Report $report): void
    {
        $this->authorize('update', $report);
        $this->reportId = $report->id;

        foreach (self::HEADER_FIELDS as $field) {
            $value = $report->{$field};
            $this->header[$field] = $value instanceof \DateTimeInterface ? $value->format('Y-m-d') : $value;
        }

        foreach ($report->rows as $row) {
            $data = [];
            foreach (self::ROW_FIELDS as $field) {
                $value = $row->{$field};
                $data[$field] = $value instanceof SubstanceCategory ? $value->value : $value;
            }
            $this->rows[] = $data;
        }
    }

    public function report(): Report
    {
        return Report::findOrFail($this->reportId);
    }

    public function updated(string $name): void
    {
        $this->dirty = true;

        // Picking a catalogue item fills in its name, dosage form and units.
        if (preg_match('/^rows\.(\d+)\.substance_id$/', $name, $m) && isset($this->rows[(int) $m[1]])) {
            $i = (int) $m[1];
            $substance = is_numeric($this->rows[$i]['substance_id'] ?? null) ? Substance::find($this->rows[$i]['substance_id']) : null;
            if ($substance) {
                $this->rows[$i]['substance_name'] = trim($substance->name.' '.($substance->strength ?? ''));
                $this->rows[$i]['dosage_form'] = $substance->dosage_form;
                $this->rows[$i]['unit'] = $substance->unit;
                $this->rows[$i]['category'] = $substance->category->value;
                $this->rows[$i]['pure_unit'] = $substance->pure_unit;
            } else {
                $this->rows[$i]['substance_id'] = null;
            }
        }

        // Pure substance is filled from the catalogue when the quantity changes and it is still empty.
        if (preg_match('/^rows\.(\d+)\.quantity$/', $name, $m) && isset($this->rows[(int) $m[1]])) {
            $i = (int) $m[1];
            $substance = is_numeric($this->rows[$i]['substance_id'] ?? null) ? Substance::find($this->rows[$i]['substance_id']) : null;
            if ($substance?->pure_per_unit !== null && is_numeric($this->rows[$i]['quantity'] ?? null)) {
                $this->rows[$i]['pure_amount'] = rtrim(rtrim(number_format((float) $this->rows[$i]['quantity'] * (float) $substance->pure_per_unit, 6, '.', ''), '0'), '.');
                $this->rows[$i]['pure_unit'] = $substance->pure_unit;
            }
        }
    }

    public function addRow(string $category): void
    {
        abort_unless(SubstanceCategory::tryFrom($category), 422);

        $row = array_fill_keys(self::ROW_FIELDS, null);
        $row['category'] = $category;
        if ($this->report()->form === ReportForm::Usage) {
            $row['opening_qty'] = 0;
            $row['received_qty'] = 0;
            $row['used_qty'] = 0;
        }
        $this->rows[] = $row;
        $this->dirty = true;
    }

    public function removeRow(int $index): void
    {
        unset($this->rows[$index]);
        $this->rows = array_values($this->rows);
        $this->dirty = true;
    }

    public function save(ReportService $service): void
    {
        $report = $this->report();
        $this->authorize('update', $report);

        $this->persist($report, $service);
        $this->dirty = false;
        $this->savedAt = now()->format('H:i');
    }

    public function submit(ReportService $service)
    {
        $report = $this->report();
        $this->authorize('submit', $report);

        $this->persist($report, $service);

        $this->validate([
            'header.head_name' => ['required'],
            'header.responsible_name' => ['required'],
            'header.compiled_on' => ['required', 'date'],
        ], attributes: $this->attributeNames());

        $service->submit($report, auth()->user());
        $this->dirty = false;

        session()->flash('status', __('Report submitted to the supervision service.'));

        return $this->redirectRoute('reports.show', $report);
    }

    private function persist(Report $report, ReportService $service): void
    {
        // Only the known header keys are ever written: the browser can add any key to a public array.
        $this->header = Arr::only($this->header, self::HEADER_FIELDS);
        $this->rows = array_values(array_map(fn ($row) => is_array($row) ? Arr::only($row, self::ROW_FIELDS) : [], $this->rows));

        $this->validate($this->rules($report->form), attributes: $this->attributeNames());

        if ($report->form === ReportForm::Usage) {
            $errors = [];
            foreach ($this->rows as $i => $row) {
                if ((float) ReportService::closing($row) < 0) {
                    $errors["rows.$i.used_qty"] = __('Used quantity is more than opening stock plus receipts.');
                }
            }
            if ($errors) {
                throw ValidationException::withMessages($errors);
            }
        }

        $report->update(array_map(fn ($v) => $v === '' ? null : $v, Arr::only($this->header, self::HEADER_FIELDS)));

        $form = $report->form;
        $rows = array_map(function (array $row) use ($form) {
            $row = array_map(fn ($v) => $v === '' ? null : $v, Arr::only($row, self::ROW_FIELDS));
            // Clear the columns this form does not use.
            foreach (array_diff(ReportForm::ALL_VALUE_FIELDS, $form->valueFields()) as $field) {
                $row[$field] = null;
            }

            return $row;
        }, $this->rows);

        // Keep the official group order.
        $order = array_flip(array_map(fn ($c) => $c->value, SubstanceCategory::cases()));
        usort($rows, fn ($a, $b) => $order[$a['category']] <=> $order[$b['category']]);

        $service->saveRows($report, $rows);
    }

    private function rules(ReportForm $form): array
    {
        $rules = [
            'header.email' => ['nullable', 'email', 'max:255'],
            'header.address' => ['nullable', 'string', 'max:500'],
            'header.phone' => ['nullable', 'string', 'max:64'],
            'header.fax' => ['nullable', 'string', 'max:64'],
            'header.license_number' => ['nullable', 'string', 'max:128'],
            'header.license_from' => ['nullable', 'date', 'after_or_equal:1990-01-01', 'before_or_equal:2100-12-31'],
            'header.license_to' => ['nullable', 'date', 'after_or_equal:header.license_from', 'before_or_equal:2100-12-31'],
            'header.head_name' => ['nullable', 'string', 'max:255'],
            'header.responsible_name' => ['nullable', 'string', 'max:255'],
            'header.responsible_position' => ['nullable', 'string', 'max:255'],
            'header.responsible_phone' => ['nullable', 'string', 'max:64'],
            'header.compiled_on' => ['nullable', 'date', 'after_or_equal:2020-01-01', 'before_or_equal:2100-12-31'],

            'rows' => ['array', 'max:500'],
            'rows.*' => ['array'],
            'rows.*.substance_id' => ['nullable', 'integer', 'exists:substances,id'],
            'rows.*.category' => ['required', Rule::enum(SubstanceCategory::class)],
            'rows.*.substance_name' => ['required', 'string', 'max:255'],
            'rows.*.dosage_form' => ['required', 'string', 'max:255'],
            'rows.*.unit' => ['nullable', 'string', 'max:32'],
        ];

        return $rules + $form->rowRules();
    }

    private function attributeNames(): array
    {
        return [
            'header.email' => __('Email'),
            'header.license_to' => __('Valid to'),
            'header.license_from' => __('Valid from'),
            'header.head_name' => __('Head of institution'),
            'header.responsible_name' => __('Responsible for reporting'),
            'header.compiled_on' => __('Date compiled'),
            'rows.*.substance_name' => __('Name'),
            'rows.*.dosage_form' => __('Dosage form'),
            'rows.*.opening_qty' => __('Opening stock'),
            'rows.*.received_qty' => __('Received'),
            'rows.*.used_qty' => __('Used'),
            'rows.*.quantity' => __('Quantity'),
            'rows.*.pure_amount' => __('Pure substance'),
            'rows.*.pure_unit' => __('Pure substance unit'),
            'rows.*.reason' => __('Reason for destruction'),
            'rows.*.from_country' => __('From country'),
            'rows.*.to_country' => __('To country'),
        ];
    }

    public function render()
    {
        $report = $this->report();
        $substances = Substance::where('is_active', true)->orderBy('category')->orderBy('name')->get();

        return view('livewire.report-editor', [
            'report' => $report,
            'categories' => SubstanceCategory::cases(),
            'substances' => $substances,
            'catalogue' => $substances->groupBy(fn (Substance $s) => $s->category->value)
                ->map(fn ($group) => $group->mapWithKeys(fn (Substance $s) => [$s->id => $s->fullName()])),
            'canSubmit' => auth()->user()->can('submit', $report),
        ]);
    }
}
