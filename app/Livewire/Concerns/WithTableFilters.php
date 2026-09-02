<?php

namespace App\Livewire\Concerns;

use Livewire\WithPagination;

trait WithTableFilters
{
    use WithPagination;

    public string $search = '';

    public string $status = '';

    public string $ownerId = '';

    public string $tagId = '';

    public string $sortField = 'created_at';

    public string $sortDirection = 'desc';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function updatedOwnerId(): void
    {
        $this->resetPage();
    }

    public function updatedTagId(): void
    {
        $this->resetPage();
    }

    public function sortBy(string $field): void
    {
        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'asc';
        }

        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->search = '';
        $this->status = '';
        $this->ownerId = '';
        $this->tagId = '';
        $this->resetPage();
    }

    protected function applySearchFilter($query, array $columns): void
    {
        if ($this->search === '') {
            return;
        }

        $term = $this->search;

        $query->where(function ($builder) use ($columns, $term): void {
            foreach ($columns as $column) {
                $builder->orWhere($column, 'like', "%{$term}%");
            }
        });
    }
}
