<?php

namespace App\Livewire;

use App\Enums\InstitutionType;
use App\Models\District;
use App\Models\Institution;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class InstitutionTable extends Component
{
    use WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public string $type = '';

    #[Url]
    public string $district = '';

    #[Url]
    public bool $inactive = false;

    public function updated(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $institutions = Institution::query()
            ->with('district')
            ->search($this->search)
            ->when($this->type, fn ($q) => $q->where('type', $this->type))
            ->when($this->district === 'none', fn ($q) => $q->whereNull('district_id'))
            ->when($this->district && $this->district !== 'none', fn ($q) => $q->where('district_id', $this->district))
            ->when(! $this->inactive, fn ($q) => $q->where('is_active', true))
            ->orderBy('type')->orderBy('name')->orderBy('branch_no')
            ->paginate(25);

        return view('livewire.institution-table', [
            'institutions' => $institutions,
            'types' => InstitutionType::options(),
            'districts' => District::orderBy('name')->pluck('name', 'id'),
        ]);
    }
}
