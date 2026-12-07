<?php

namespace App\Models;

use App\Enums\InstitutionType;
use App\Support\Like;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Institution extends Model
{
    use HasFactory, LogsActivity, SoftDeletes;

    protected $fillable = [
        'name', 'type', 'network', 'branch_no', 'district_id', 'address', 'phone', 'fax', 'email',
        'license_number', 'license_from', 'license_to', 'head_name',
        'responsible_name', 'responsible_position', 'responsible_phone', 'is_active',
    ];

    protected $attributes = ['is_active' => true];

    protected function casts(): array
    {
        return [
            'type' => InstitutionType::class,
            'license_from' => 'date',
            'license_to' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /** Name with branch number, so same-named branches can be told apart. */
    public function displayName(): string
    {
        if ($this->branch_no && ! str_contains($this->name, '№'.$this->branch_no)) {
            return $this->name.' ('.__('branch').' №'.$this->branch_no.')';
        }

        return $this->name;
    }

    public function licenseExpired(): bool
    {
        return $this->license_to !== null && $this->license_to->isPast();
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($term) {
            $like = Like::contains($term);
            $q->where('name', 'ilike', $like)
                ->orWhere('network', 'ilike', $like)
                ->orWhere('license_number', 'ilike', $like)
                ->orWhere('address', 'ilike', $like);
        });
    }
}
