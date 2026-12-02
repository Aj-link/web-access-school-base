<?php

use App\Models\NarrativeReport;
use App\Support\NarrativeReports;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** ✅ Admin: one narrative report, read only. */
new #[Layout('layouts.admin')] class extends Component
{
    public NarrativeReport $report;

    public function mount(int $id): void
    {
        abort_unless(auth()->user()->can('reports.view-all'), 403);

        $this->report = NarrativeReport::with(['user', 'department', 'reviewer', 'request.items'])->findOrFail($id);
        abort_unless(NarrativeReports::canView(Auth::user(), $this->report), 403);
    }
};
