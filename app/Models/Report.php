<?php

namespace App\Models;

use App\Enums\ReportForm;
use App\Enums\ReportPeriod;
use App\Enums\ReportStatus;
use App\Enums\SubstanceCategory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Report extends Model
{
    use LogsActivity;

    /** Requisites copied from the institution into the report header/footer. */
    public const REQUISITES = [
        'email', 'address', 'phone', 'fax', 'license_number', 'license_from', 'license_to',
        'head_name', 'responsible_name', 'responsible_position', 'responsible_phone',
    ];

    /** Header fields that report editors may change. */
    public const EDITABLE_HEADER = [...self::REQUISITES, 'compiled_on'];

    /**
     * Ownership and workflow columns (institution_id, status, created_by, submitted_*, reviewed_*,
     * review_comment) are deliberately not fillable: ReportService sets them with forceFill().
     */
    protected $fillable = [
        'email', 'address', 'phone', 'fax', 'license_number', 'license_from', 'license_to',
        'head_name', 'responsible_name', 'responsible_position', 'responsible_phone', 'compiled_on',
    ];

    protected $attributes = ['status' => ReportStatus::Draft->value];

    protected function casts(): array
    {
        return [
            'form' => ReportForm::class,
            'period_months' => ReportPeriod::class,
            'status' => ReportStatus::class,
            'license_from' => 'date',
            'license_to' => 'date',
            'compiled_on' => 'date',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['status', 'review_comment'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public function rows(): HasMany
    {
        return $this->hasMany(ReportRow::class)->orderBy('position')->orderBy('id');
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function isEditable(): bool
    {
        return $this->status->editable();
    }

    public function title(): string
    {
        return $this->form->label().' · '.$this->year.' · '.$this->period_months->label();
    }

    /**
     * Rows grouped in the order of the official form, every group present.
     *
     * @return Collection<string, Collection<int, ReportRow>>
     */
    public function rowsByCategory(): Collection
    {
        $rows = $this->rows->groupBy(fn (ReportRow $r) => $r->category->value);

        return collect(SubstanceCategory::cases())
            ->mapWithKeys(fn (SubstanceCategory $c) => [$c->value => $rows->get($c->value, collect())]);
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $user->isSupervisor() ? $query : $query->where('institution_id', $user->institution_id);
    }
}
