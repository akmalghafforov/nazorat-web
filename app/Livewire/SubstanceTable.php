<?php

namespace App\Livewire;

use App\Enums\SubstanceCategory;
use App\Models\Substance;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class SubstanceTable extends Component
{
    use WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public string $category = '';

    public function updated(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        return view('livewire.substance-table', [
            'substances' => Substance::query()
                ->search($this->search)
                ->when($this->category, fn ($q) => $q->where('category', $this->category))
                ->orderBy('category')->orderBy('name')
                ->paginate(25),
            'categories' => SubstanceCategory::options(),
        ]);
    }
}
