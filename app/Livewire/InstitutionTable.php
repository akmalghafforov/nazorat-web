<?php

namespace App\Livewire;

use App\Enums\InstitutionType;
use App\Models\District;
use App\Models\Institution;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class InstitutionTable extends Component
{
    use AuthorizesRequests, WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public string $type = '';

    #[Url]
    public string $district = '';

    #[Url]
    public bool $inactive = false;

    #[Url(as: 'no_licence')]
    public bool $withoutLicence = false;

    public function mount(): void
    {
        $this->authorize('viewAny', Institution::class);
    }

    public function updated(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset('search', 'type', 'district', 'inactive', 'withoutLicence');
        $this->resetPage();
    }

    public function render()
    {
        $this->authorize('viewAny', Institution::class);
        $this->sanitizeFilters();

        $institutions = Institution::query()
            ->with('district')
            ->search($this->search)
            ->when($this->type, fn ($q) => $q->where('type', $this->type))
            ->when($this->district === 'none', fn ($q) => $q->whereNull('district_id'))
            ->when($this->district && $this->district !== 'none', fn ($q) => $q->where('district_id', $this->district))
            ->when(! $this->inactive, fn ($q) => $q->where('is_active', true))
            ->when($this->withoutLicence, fn ($q) => $q->whereNull('license_number'))
            ->orderBy('type')->orderBy('name')->orderBy('branch_no')
            ->paginate(25);

        return view('livewire.institution-table', [
            'institutions' => $institutions,
            'types' => InstitutionType::options(),
            'districts' => District::orderBy('name')->pluck('name', 'id'),
        ]);
    }

    /** Filters come from the URL: drop anything that is not a valid value. */
    private function sanitizeFilters(): void
    {
        $this->search = mb_substr(trim($this->search), 0, 100);
        if (! InstitutionType::tryFrom($this->type)) {
            $this->type = '';
        }
        if ($this->district !== 'none' && ! ctype_digit($this->district)) {
            $this->district = '';
        }
    }
}
