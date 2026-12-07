<?php

namespace App\Services;

use App\Enums\OperationType;
use App\Enums\ReportForm;
use App\Models\Institution;
use App\Models\Operation;
use App\Models\Report;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class JournalService
{
    public const HOME_COUNTRY = 'Тоҷикистон';

    /**
     * Record one operation. Stock can never go below zero on any date.
     *
     * @param  array<string, mixed>  $data  validated input
     */
    public function record(Institution $institution, array $data, User $by): Operation
    {
        return DB::transaction(function () use ($institution, $data, $by) {
            // Serialise writes per institution so two clerks cannot overdraw the same stock.
            DB::statement('SELECT pg_advisory_xact_lock(?)', [$institution->id]);

            $type = OperationType::from($data['type']);
            $data['institution_id'] = $institution->id;
            $data['created_by'] = $by->id;
            $data['item_key'] = Operation::itemKey($data['substance_id'] ?? null, $data['substance_name'], $data['dosage_form'], $data['category']);

            if ($type === OperationType::OpeningBalance) {
                $date = CarbonImmutable::parse($data['operation_date']);
                $exists = Operation::active()->where('institution_id', $institution->id)
                    ->where('item_key', $data['item_key'])
                    ->whereYear('operation_date', $date->year)
                    ->exists();
                if ($exists) {
                    throw ValidationException::withMessages(['type' => __('The opening balance must be entered before any other movement of this item in the year.')]);
                }
            }

            if ($type->sign() < 0) {
                $this->assertStockSuffices($institution, $data['item_key'], $data['operation_date'], (float) $data['quantity']);
            }

            return Operation::create($data);
        });
    }

    public function cancel(Operation $operation, User $by, string $reason): void
    {
        DB::transaction(function () use ($operation, $by, $reason) {
            DB::statement('SELECT pg_advisory_xact_lock(?)', [$operation->institution_id]);

            // Cancelling an incoming entry must not leave later outflows uncovered.
            if ($operation->type->sign() > 0) {
                $this->assertStockSuffices($operation->institution, $operation->item_key, $operation->operation_date->toDateString(), (float) $operation->quantity, asRemoval: $operation->id);
            }

            $operation->update(['cancelled_at' => now(), 'cancelled_by' => $by->id, 'cancel_reason' => $reason]);
        });
    }

    /**
     * Running balance must stay >= 0 from the given date onward after taking $quantity out
     * on that date (or, with $asRemoval, after removing that incoming entry).
     */
    private function assertStockSuffices(Institution $institution, string $itemKey, string $date, float $quantity, ?int $asRemoval = null): void
    {
        $milli = fn ($v) => (int) round((float) $v * 1000);
        $ops = Operation::active()
            ->where('institution_id', $institution->id)
            ->where('item_key', $itemKey)
            ->when($asRemoval, fn ($q) => $q->where('id', '!=', $asRemoval))
            ->orderBy('operation_date')->orderBy('id')
            ->get(['operation_date', 'type', 'quantity']);

        $balance = 0;
        $before = $ops->filter(fn ($o) => $o->operation_date->toDateString() <= $date);
        foreach ($before as $o) {
            $balance += $o->type->sign() * $milli($o->quantity);
        }
        if (! $asRemoval) {
            $balance -= $milli($quantity);
        }
        $min = $balance;
        foreach ($ops->filter(fn ($o) => $o->operation_date->toDateString() > $date) as $o) {
            $balance += $o->type->sign() * $milli($o->quantity);
            $min = min($min, $balance);
        }

        if ($min < 0) {
            throw ValidationException::withMessages([
                'quantity' => __('Not enough stock: the balance of this item would fall below zero. Check the item, unit and recorded receipts.'),
            ]);
        }
    }

    /**
     * Current (or as-of) stock per item.
     *
     * @return Collection<int, object>
     */
    public function stock(Institution $institution, ?string $asOf = null): Collection
    {
        return DB::table('operations')
            ->where('institution_id', $institution->id)
            ->whereNull('cancelled_at')
            ->when($asOf, fn ($q) => $q->where('operation_date', '<=', $asOf))
            ->selectRaw('item_key, category, (ARRAY_AGG(substance_name ORDER BY id))[1] AS substance_name, (ARRAY_AGG(dosage_form ORDER BY id))[1] AS dosage_form, (ARRAY_AGG(unit ORDER BY id))[1] AS unit, SUM('.Operation::signedSql().') AS balance, MAX(operation_date) AS last_movement')
            ->groupBy('item_key', 'category')
            ->orderBy('category')->orderByRaw('LOWER((ARRAY_AGG(substance_name ORDER BY id))[1])')
            ->get();
    }

    /**
     * Fill a report's rows from the journal for its year and period (1 January to the end of the period).
     *
     * @return array<int, array<string, mixed>>
     */
    public function rowsForReport(Report $report): array
    {
        $from = CarbonImmutable::create($report->year, 1, 1);
        $to = $from->addMonths($report->period_months->value)->subDay();

        $base = fn () => Operation::active()->where('institution_id', $report->institution_id);

        return match ($report->form) {
            ReportForm::Usage => $this->usageRows($base, $from, $to),
            ReportForm::Destruction => $base()
                ->where('type', OperationType::Destruction)
                ->whereBetween('operation_date', [$from, $to])
                ->get()
                ->groupBy(fn ($o) => $o->item_key.'|'.mb_strtolower(trim((string) $o->reason)))
                ->map(fn ($ops) => $this->item($ops->first()) + [
                    'quantity' => $this->sum($ops, 'quantity'),
                    'pure_amount' => $ops->whereNotNull('pure_amount')->isEmpty() ? null : $this->sum($ops, 'pure_amount', 6),
                    'pure_unit' => $ops->first()->pure_unit,
                    'reason' => $ops->first()->reason,
                ])->values()->all(),
            ReportForm::Trade => $base()
                ->whereIn('type', [OperationType::Import, OperationType::Export])
                ->whereBetween('operation_date', [$from, $to])
                ->get()
                ->groupBy(fn ($o) => $o->item_key.'|'.$o->type->value.'|'.mb_strtolower(trim((string) $o->country)))
                ->map(fn ($ops) => $this->item($ops->first()) + [
                    'quantity' => $this->sum($ops, 'quantity'),
                    'pure_amount' => $ops->whereNotNull('pure_amount')->isEmpty() ? null : $this->sum($ops, 'pure_amount', 6),
                    'pure_unit' => $ops->first()->pure_unit,
                    'from_country' => $ops->first()->type === OperationType::Import ? $ops->first()->country : self::HOME_COUNTRY,
                    'to_country' => $ops->first()->type === OperationType::Export ? $ops->first()->country : self::HOME_COUNTRY,
                ])->values()->all(),
        };
    }

    private function usageRows(callable $base, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $ops = $base()->where('operation_date', '<=', $to)->orderBy('operation_date')->get();
        $rows = [];

        foreach ($ops->groupBy('item_key') as $itemOps) {
            $opening = $received = $used = 0;
            foreach ($itemOps as $o) {
                $q = (int) round((float) $o->quantity * 1000);
                $inPeriod = $o->operation_date->gte($from);
                if (! $inPeriod || $o->type === OperationType::OpeningBalance) {
                    $opening += $o->type->sign() * $q;
                } elseif ($o->type->sign() > 0) {
                    $received += $q;
                } elseif ($o->type->sign() < 0) {
                    $used += $q; // dispensed, destroyed or exported
                }
            }
            if ($opening === 0 && $received === 0 && $used === 0) {
                continue;
            }
            $rows[] = $this->item($itemOps->first()) + [
                'opening_qty' => $opening / 1000,
                'received_qty' => $received / 1000,
                'used_qty' => $used / 1000,
            ];
        }

        usort($rows, fn ($a, $b) => mb_strtolower($a['substance_name']) <=> mb_strtolower($b['substance_name']));

        return $rows;
    }

    private function item(Operation $o): array
    {
        return [
            'substance_id' => $o->substance_id,
            'category' => $o->category->value,
            'substance_name' => $o->substance_name,
            'dosage_form' => $o->dosage_form,
            'unit' => $o->unit,
        ];
    }

    private function sum(Collection $ops, string $field, int $decimals = 3): float
    {
        $f = 10 ** $decimals;

        return $ops->sum(fn ($o) => (int) round((float) $o->{$field} * $f)) / $f;
    }
}
