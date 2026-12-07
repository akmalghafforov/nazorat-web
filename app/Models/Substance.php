<?php

namespace App\Models;

use App\Enums\SubstanceCategory;
use App\Support\Like;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Substance extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'name', 'inn', 'category', 'dosage_form', 'strength', 'unit', 'pure_per_unit', 'pure_unit', 'is_active',
    ];

    protected $attributes = ['is_active' => true];

    protected function casts(): array
    {
        return [
            'category' => SubstanceCategory::class,
            'pure_per_unit' => 'decimal:6',
            'is_active' => 'boolean',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    public function fullName(): string
    {
        return trim($this->name.' '.($this->strength ?? '').' — '.$this->dosage_form);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($term) {
            $like = Like::contains($term);
            $q->where('name', 'ilike', $like)->orWhere('inn', 'ilike', $like);
        });
    }
}
