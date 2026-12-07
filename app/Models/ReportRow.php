<?php

namespace App\Models;

use App\Enums\SubstanceCategory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportRow extends Model
{
    protected $fillable = [
        'report_id', 'substance_id', 'category', 'position', 'substance_name', 'dosage_form', 'unit',
        'opening_qty', 'received_qty', 'used_qty', 'closing_qty',
        'quantity', 'pure_amount', 'pure_unit', 'reason', 'from_country', 'to_country',
    ];

    protected function casts(): array
    {
        return [
            'category' => SubstanceCategory::class,
            'opening_qty' => 'decimal:3',
            'received_qty' => 'decimal:3',
            'used_qty' => 'decimal:3',
            'closing_qty' => 'decimal:3',
            'quantity' => 'decimal:3',
            'pure_amount' => 'decimal:6',
        ];
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class);
    }

    public function substance(): BelongsTo
    {
        return $this->belongsTo(Substance::class);
    }

    /** Key used to match the same item across periods. */
    public function matchKey(): string
    {
        return $this->substance_id
            ? 's:'.$this->substance_id
            : 'n:'.mb_strtolower(trim($this->substance_name)).'|'.mb_strtolower(trim($this->dosage_form)).'|'.$this->category->value;
    }
}
