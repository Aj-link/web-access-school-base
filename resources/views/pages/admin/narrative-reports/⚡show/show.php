<?php

use App\Models\NarrativeReport;
use App\Support\NarrativeReports;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * ✅ Admin: one narrative report. After the Program Head notes it, the Admin notes it too —
 *    the Admin's name then fills the "Received by" line on the printout.
 */
new #[Layout('layouts.admin')] class extends Component
{
    public NarrativeReport $report;

    public function mount(int $id): void
    {
        abort_unless(auth()->user()->can('reports.view-all'), 403);

        $this->report = $this->find($id);
    }

    protected function find(int $id): NarrativeReport
    {
        $report = NarrativeReport::with(['user', 'department', 'reviewer', 'adminNoter', 'request.items'])->findOrFail($id);
        abort_unless(NarrativeReports::canView(Auth::user(), $report), 403);

        return $report;
    }

    public function note(): void
    {
        abort_unless(Auth::user()->can('reports.view-all'), 403);

        $this->report = $this->find($this->report->id);   // fresh: it may have changed meanwhile

        if (! $this->report->canAdminNote()) {
            session()->flash('error', $this->report->admin_noted_at
                ? 'This report was already noted by the Admin.'
                : 'The Program Head has to note this report first.');
            return;
        }

        $this->report->update([
            'admin_noted_by' => Auth::id(),
            'admin_noted_at' => now(),
        ]);

        $this->report = $this->find($this->report->id);
        NarrativeReports::notifyAdminNoted($this->report);

        session()->flash('success', 'Report noted. Your name now shows on the "Received by" line when it is printed.');
    }
};
