<?php

use App\Models\NarrativeReport;
use App\Support\NarrativeReports;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * ✅ Printable narrative report.
 *    Who may open it: the faculty member who wrote it · the Program Head of that department · the Admin.
 */
new class extends Component
{
    public NarrativeReport $report;

    public function mount(int $id): void
    {
        $this->report = NarrativeReport::with(['user', 'department', 'reviewer', 'adminNoter', 'request.items'])->findOrFail($id);

        abort_unless(NarrativeReports::canView(Auth::user(), $this->report), 403);
    }
};
