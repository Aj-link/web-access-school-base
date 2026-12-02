<?php

use App\Models\Department;
use App\Traits\ListsNarrativeReports;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/** ✅ Admin: every department's narrative reports (read only). */
new #[Layout('layouts.admin')] class extends Component
{
    use ListsNarrativeReports;

    #[Url]
    public string $department = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('reports.view-all'), 403);
        $this->normalizeTab();
    }

    public function updatingDepartment(): void
    {
        $this->resetPage();
    }

    protected function departmentScope(): ?int
    {
        return $this->department !== '' ? (int) $this->department : null;
    }

    #[Computed]
    public function departments()
    {
        return Department::orderBy('department_name')->get(['id', 'department_name']);
    }
};
