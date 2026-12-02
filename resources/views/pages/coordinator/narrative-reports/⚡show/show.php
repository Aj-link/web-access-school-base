<?php

use App\Models\NarrativeReport;
use App\Support\NarrativeReports;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** ✅ Program Head: read one narrative report, then Note it or Return it for revision. */
new #[Layout('layouts.coordinator')] class extends Component
{
    public NarrativeReport $report;

    public string $reviewRemarks = '';
    public bool $returning = false;

    public function mount(int $id): void
    {
        abort_unless(auth()->user()->can('reports.view-department'), 403);

        $this->report = $this->find($id);
    }

    protected function find(int $id): NarrativeReport
    {
        $report = NarrativeReport::with(['user', 'department', 'reviewer', 'request.items'])->findOrFail($id);
        abort_unless(NarrativeReports::canView(Auth::user(), $report), 403);

        return $report;
    }

    public function canReview(): bool
    {
        return $this->report->status === NarrativeReport::SUBMITTED
            && NarrativeReports::canReview(Auth::user(), $this->report);
    }

    public function note(): void
    {
        $this->review(NarrativeReport::NOTED);
    }

    public function returnForRevision(): void
    {
        $this->validate(
            ['reviewRemarks' => 'required|string|min:5|max:1000'],
            ['reviewRemarks.required' => 'Tell the faculty member what to fix.', 'reviewRemarks.min' => 'Tell the faculty member what to fix.']
        );

        $this->review(NarrativeReport::RETURNED);
    }

    protected function review(string $status): void
    {
        $this->report = $this->find($this->report->id);   // fresh: it may have been edited meanwhile

        if (! $this->canReview()) {
            session()->flash('error', 'This report was already reviewed or changed. Please check it again.');
            return;
        }

        $this->validate(['reviewRemarks' => 'nullable|string|max:1000']);

        $this->report->update([
            'status'         => $status,
            'reviewed_by'    => Auth::id(),
            'reviewed_at'    => now(),
            'review_remarks' => trim($this->reviewRemarks) ?: null,
        ]);

        $this->report = $this->find($this->report->id);
        NarrativeReports::notifyReviewed($this->report);

        $this->reset('reviewRemarks', 'returning');
        session()->flash('success', $status === NarrativeReport::NOTED
            ? 'Report noted. ' . ($this->report->user->name ?? 'The faculty member') . ' was told.'
            : 'Report returned for revision. ' . ($this->report->user->name ?? 'The faculty member') . ' was told what to fix.');
    }
};
