<?php

namespace App\Models;

use App\Enums\OperationType;
use App\Enums\SubstanceCategory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Operation extends Model
{
    use LogsActivity;

    protected $fillable = [
        'institution_id', 'operation_date', 'type', 'substance_id', 'item_key', 'category', 'substance_name',
        'dosage_form', 'unit', 'quantity', 'pure_amount', 'pure_unit', 'counterparty', 'patient_code',
        'prescription_no', 'prescriber', 'reason', 'country', 'attachment_path', 'attachment_name', 'note',
        'created_by', 'cancelled_at', 'cancelled_by', 'cancel_reason',
    ];

    protected function casts(): array
    {
        return [
            'operation_date' => 'date',
            'type' => OperationType::class,
            'category' => SubstanceCategory::class,
            'quantity' => 'decimal:3',
            'pure_amount' => 'decimal:6',
            'cancelled_at' => 'datetime',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['type', 'operation_date', 'substance_name', 'quantity', 'cancelled_at', 'cancel_reason'])
            ->logOnlyDirty();
    }

    public static function itemKey(?int $substanceId, string $name, string $dosageForm, string $category): string
    {
        return $substanceId
            ? 's:'.$substanceId
            : 'n:'.mb_strtolower(trim(preg_replace('/\s+/u', ' ', $name))).'|'.mb_strtolower(trim($dosageForm)).'|'.$category;
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->whereNull('cancelled_at');
    }

    /** Signed quantity expression for SQL sums. */
    public static function signedSql(string $alias = ''): string
    {
        $p = $alias ? $alias.'.' : '';
        $plus = implode("','", array_map(fn ($t) => $t->value, array_filter(OperationType::cases(), fn ($t) => $t->sign() > 0)));
        $minus = implode("','", array_map(fn ($t) => $t->value, array_filter(OperationType::cases(), fn ($t) => $t->sign() < 0)));

        return "CASE WHEN {$p}type IN ('{$plus}') THEN {$p}quantity WHEN {$p}type IN ('{$minus}') THEN -{$p}quantity ELSE 0 END";
    }
}
