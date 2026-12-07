<?php

namespace App\Livewire;

use App\Enums\SubstanceCategory;
use App\Models\Substance;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class SubstanceTable extends Component
{
    use AuthorizesRequests, WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public string $category = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Substance::class);
    }

    public function updated(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $this->authorize('viewAny', Substance::class);
        // Filters come from the URL: drop anything that is not a valid value.
        $this->search = mb_substr(trim($this->search), 0, 100);
        if (! SubstanceCategory::tryFrom($this->category)) {
            $this->category = '';
        }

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
