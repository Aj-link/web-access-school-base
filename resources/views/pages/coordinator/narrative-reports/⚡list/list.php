<?php

use App\Traits\ListsNarrativeReports;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** ✅ Program Head: my department's narrative reports — review, noted, missing. */
new #[Layout('layouts.coordinator')] class extends Component
{
    use ListsNarrativeReports;

    public function mount(): void
    {
        abort_unless(auth()->user()->can('reports.view-department'), 403);
        $this->normalizeTab();
    }

    protected function departmentScope(): ?int
    {
        return (int) Auth::user()->department_id;
    }
};
